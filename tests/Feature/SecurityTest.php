<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PayoutReleaser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Regression tests for the security review (December 2026).
 * Each test reproduces an attack that used to work and checks that it is now blocked.
 *
 * Run only these:   php artisan test --filter=SecurityTest
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(string $email = 'admin@example.com'): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function guideWithBalance(float $price = 500): array
    {
        $g = DB::table('guide_data')->where('is_active', true)->first();
        DB::table('settings')->where('key', 'min_payout_amount')->update(['value' => '0']);
        $start = now()->subHours(40);
        DB::table('bookings')->insert(['traveler_id' => User::where('email', 'user1@example.com')->value('id'), 'guide_id' => $g->id, 'booking_date' => $start->toDateString(), 'start_time' => $start->format('H:i:s'), 'duration_minutes' => 60, 'guests' => 1, 'price_total' => $price, 'commission_amount' => 0, 'currency' => 'EUR', 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
        app(PayoutReleaser::class)->release();

        return [$g, User::findOrFail($g->user_id)];
    }

    /* ---------- High ---------- */

    public function test_google_sign_in_kicks_out_whoever_pre_registered_the_address(): void
    {
        config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);

        // An attacker signs up with the victim's address and a password they know.
        $this->post('/register', ['name' => 'Victim', 'email' => 'victim@gmail.com', 'password' => 'Att4cker!pass#2026', 'password_confirmation' => 'Att4cker!pass#2026']);
        $before = User::where('email', 'victim@gmail.com')->firstOrFail();

        // The real owner later uses "Continue with Google".
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 't']),
            'openidconnect.googleapis.com/*' => Http::response(['email' => 'victim@gmail.com', 'email_verified' => true, 'name' => 'Victim']),
        ]);
        $this->withSession(['google_oauth_state' => 'abc'])->get('/auth/google/callback?state=abc&code=c')->assertRedirect('/');

        $after = $before->fresh();
        $this->assertNotNull($after->email_verified_at);
        $this->assertFalse(Hash::check('Att4cker!pass#2026', $after->password));    // attacker's password is gone
        $this->assertNotSame($before->remember_token, $after->remember_token);       // and so are their "remember me" cookies

        $this->post('/logout');
        $this->post('/login', ['email' => 'victim@gmail.com', 'password' => 'Att4cker!pass#2026'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_iban_change_needs_password_notifies_and_pauses_withdrawals(): void
    {
        [$g, $u] = $this->guideWithBalance();
        $this->actingAs($u);

        $this->post('/guide/settings', ['iban' => 'DE89370400440532013000'])->assertSessionHasErrors('current_password');
        $this->post('/guide/settings', ['iban' => 'DE89370400440532013000', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertNull(DB::table('guide_data')->where('id', $g->id)->value('payout_iban'));

        $this->post('/guide/settings', ['iban' => 'DE89370400440532013000', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('notifications')->where('user_id', $u->id)->where('type', 'payout_account_changed')->count());

        $payouts = DB::table('payouts')->where('guide_id', $g->id)->count();
        $this->post('/guide/withdraw')->assertSessionHasErrors('action');           // paused right after the change
        $this->assertSame($payouts, DB::table('payouts')->where('guide_id', $g->id)->count());

        $this->travel(49)->hours();
        $this->post('/guide/withdraw')->assertSessionHas('status');                  // fine once the pause is over

        // Saving the same IBAN again (or none) does not need the password and does not restart the pause.
        $this->post('/guide/settings', ['iban' => 'DE89 3704 0044 0532 0130 00', 'phone' => '+36 1 234 5678'])->assertSessionHasNoErrors();
    }

    public function test_suspension_and_restriction_end_existing_sessions(): void
    {
        // Traveler: logged in, then suspended.
        $this->post('/login', ['email' => 'user1@example.com', 'password' => 'password'])->assertSessionHasNoErrors();
        DB::table('users')->where('email', 'user1@example.com')->update(['status' => 'suspended']);
        $this->app['auth']->forgetGuards(); // a real next request loads the user fresh from the database
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        // Restricted email: out as well.
        $this->actingAs(User::where('email', 'user7@example.com')->firstOrFail());
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();

        // Guides can be suspended from the admin workspace now, and lose access at once.
        $guide = User::where('role', User::ROLE_GUIDE)->where('status', 'active')->firstOrFail();
        $this->actingAs($this->admin('moderator@example.com'))
            ->post("/admin/travelers/{$guide->id}/status", ['status' => 'suspended'])->assertSessionHas('status');
        $this->assertSame('suspended', $guide->fresh()->status);
        $this->actingAs($guide->fresh())->post('/guide/withdraw')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_password_change_logs_out_other_sessions(): void
    {
        $this->post('/login', ['email' => 'user2@example.com', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->get('/')->assertOk();

        // The password is reset somewhere else (e.g. by the real owner after a leak).
        User::where('email', 'user2@example.com')->firstOrFail()->forceFill(['password' => Hash::make('N3w!password#2026')])->save();
        $this->app['auth']->forgetGuards(); // a real next request loads the user fresh from the database

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_demo_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        $this->app->make(\Database\Seeders\DatabaseSeeder::class)->run();
    }

    /* ---------- Medium ---------- */

    public function test_admin_tabs_follow_team_roles(): void
    {
        $this->actingAs($this->admin('support@example.com'));
        $this->get('/dashboard?tab=settings')->assertOk()->assertDontSee('admin@example.com')->assertDontSee('Settings & Roles');
        $this->get('/dashboard?tab=applications')->assertOk()->assertDontSee('Guide Applications');
        $this->get('/dashboard?tab=payments')->assertOk()->assertSee('Payments & Payouts');  // support releases payouts

        $this->actingAs($this->admin('moderator@example.com'));
        $this->get('/dashboard?tab=payments')->assertOk()->assertDontSee('Payments & Payouts');
        $this->get('/dashboard?tab=bookings')->assertOk()->assertDontSee('admin/bookings/', false);

        // An admin without a team role only gets the overview.
        $bare = $this->admin('support@example.com');
        $bare->forceFill(['admin_role' => null])->save();
        $this->actingAs($bare->fresh())->get('/dashboard?tab=travelers')->assertOk()->assertDontSee('Flag account');
    }

    public function test_admin_money_actions_are_audited(): void
    {
        $id = DB::table('bookings')->whereIn('status', ['confirmed', 'completed'])->value('id');
        $this->actingAs($this->admin('support@example.com'))->post("/admin/bookings/$id/refund")->assertSessionHas('status');

        $log = DB::table('admin_audit_logs')->where('action', 'booking.refund')->first();
        $this->assertNotNull($log);
        $this->assertSame((int) $this->admin('support@example.com')->id, (int) $log->admin_id);
        $this->assertSame($id, (int) $log->target_id);

        $this->actingAs($this->admin())->post('/admin/commission', ['rate' => 12])->assertSessionHas('status');
        $this->assertSame(1, DB::table('admin_audit_logs')->where('action', 'settings.commission')->count());
    }

    public function test_booking_status_is_rechecked_under_lock(): void
    {
        // A booking the traveler already cancelled cannot be accepted afterwards (and later paid out).
        $b = DB::table('bookings')->where('status', 'pending')->first();
        DB::table('bookings')->where('id', $b->id)->update(['status' => 'cancelled']);
        $guide = User::findOrFail(DB::table('guide_data')->where('id', $b->guide_id)->value('user_id'));
        $this->actingAs($guide)->post("/guide/bookings/{$b->id}/accept")->assertSessionHasErrors('action');
        $this->assertSame('cancelled', DB::table('bookings')->where('id', $b->id)->value('status'));
    }

    public function test_security_headers(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_password_guessing_from_many_ips_is_limited_per_account(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.$i"])
                ->post('/login', ['email' => 'user3@example.com', 'password' => "wrong-$i"]);
        }

        // Even the right password from a brand-new IP is refused for now.
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])
            ->post('/login', ['email' => 'user3@example.com', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    /* ---------- Low ---------- */

    public function test_sign_up_does_not_reveal_existing_accounts(): void
    {
        $new = $this->post('/register', ['name' => 'Someone', 'email' => 'brand.new@gmail.com', 'password' => 'Str0ng!pass#2026', 'password_confirmation' => 'Str0ng!pass#2026']);
        $taken = $this->post('/register', ['name' => 'Someone', 'email' => 'admin@example.com', 'password' => 'Str0ng!pass#2026', 'password_confirmation' => 'Str0ng!pass#2026']);

        foreach ([$new, $taken] as $response) {
            $response->assertRedirect('/login')->assertSessionHasNoErrors()->assertSessionHas('status', \App\Http\Controllers\Auth\AuthController::SIGNUP_STATUS);
        }
        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
        $this->assertTrue(Hash::check('password', $this->admin()->password));             // existing account untouched
        $this->assertSame(1, DB::table('notifications')->where('user_id', $this->admin()->id)->where('type', 'signup_attempt')->count());

        // The guide sign-up form behaves the same way.
        $before = DB::table('guide_applications')->count();
        $this->post('/become-a-guide', ['name' => 'X', 'email' => 'user1@example.com', 'password' => 'Str0ng!pass#2026', 'password_confirmation' => 'Str0ng!pass#2026', 'city_id' => DB::table('cities')->value('id'), 'bio' => str_repeat('a', 60), 'sample_tour_title' => 'Walk', 'sample_tour_description' => str_repeat('b', 60)])
            ->assertRedirect('/login')->assertSessionHasNoErrors();
        $this->assertSame($before, DB::table('guide_applications')->count());
    }

    public function test_tour_covers_are_uploads_only_and_replaced_files_are_deleted(): void
    {
        Storage::fake('public');
        $g = DB::table('guide_data')->where('is_active', true)->first();
        $this->actingAs(User::findOrFail($g->user_id));
        $payload = ['title' => 'Cover walk', 'description' => 'A nice walk.', 'duration_minutes' => 60, 'price_per_hour' => 20, 'max_group_size' => 4, 'meeting_point_name' => 'Square', 'status' => 'draft'];

        $this->post('/guide/tours', $payload + ['cover_image_url' => 'https://tracker.example/pixel.png'])->assertSessionHasNoErrors();
        $tour = DB::table('tours')->where('title', 'Cover walk')->first();
        $this->assertSame(0, DB::table('tour_images')->where('tour_id', $tour->id)->count());   // URL ignored

        $this->put("/guide/tours/{$tour->id}", $payload + ['cover_image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $first = DB::table('tour_images')->where('tour_id', $tour->id)->value('url');
        $this->put("/guide/tours/{$tour->id}", $payload + ['cover_image' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(substr($first, strlen('/storage/')));
    }

    public function test_tour_count_is_capped(): void
    {
        $g = DB::table('guide_data')->where('is_active', true)->first();
        $have = DB::table('tours')->where('guide_id', $g->id)->count();
        for ($i = $have; $i < \App\Http\Controllers\Guide\GuideDashboardController::MAX_TOURS; $i++) {
            DB::table('tours')->insert(['guide_id' => $g->id, 'city_id' => $g->city_id, 'title' => "T$i", 'description' => 'x', 'duration_minutes' => 60, 'price_per_hour' => 10, 'max_group_size' => 2, 'meeting_point_name' => 'x', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->actingAs(User::findOrFail($g->user_id))
            ->post('/guide/tours', ['title' => 'One too many', 'description' => 'x', 'duration_minutes' => 60, 'price_per_hour' => 10, 'max_group_size' => 2, 'meeting_point_name' => 'x', 'status' => 'draft'])
            ->assertSessionHasErrors('action');
        $this->assertSame(0, DB::table('tours')->where('title', 'One too many')->count());
    }

    public function test_geoip_must_use_https(): void
    {
        config(['services.geoip.url' => 'http://ip-api.com/json/{ip}']);
        Http::fake();
        $g = DB::table('guide_data')->where('is_active', true)->first();
        DB::table('guide_data')->where('id', $g->id)->update(['verified' => false]);

        $this->actingAs(User::findOrFail($g->user_id))->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->post('/guide/verify-location')->assertSessionHasErrors('action');
        Http::assertNothingSent();
        $this->assertFalse((bool) DB::table('guide_data')->where('id', $g->id)->value('verified'));
    }

    public function test_partial_paypal_refund_holds_the_booking_instead_of_refunding_it(): void
    {
        config(['services.paypal.client_id' => 'id', 'services.paypal.client_secret' => 'secret', 'services.paypal.webhook_id' => 'wh']);
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);

        $booking = DB::table('bookings')->where('status', 'confirmed')->first();
        DB::table('payments')->where('booking_id', $booking->id)->delete();
        DB::table('payments')->insert(['booking_id' => $booking->id, 'provider' => 'paypal', 'provider_ref' => 'CAP123', 'amount' => 100, 'currency' => 'EUR', 'status' => 'paid', 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $event = fn (string $refunded) => [
            'event_type' => 'PAYMENT.CAPTURE.REFUNDED',
            'resource'   => [
                'amount' => ['value' => $refunded, 'currency_code' => 'EUR'],
                'links'  => [['rel' => 'up', 'href' => 'https://api.paypal.com/v2/payments/captures/CAP123']],
            ],
        ];

        $this->postJson('/paypal/webhook', $event('30.00'))->assertOk();
        $this->assertSame('disputed', DB::table('bookings')->where('id', $booking->id)->value('status'));
        $this->assertSame('paid', DB::table('payments')->where('booking_id', $booking->id)->value('status'));

        $this->postJson('/paypal/webhook', $event('100.00'))->assertOk();
        $this->assertSame('refunded', DB::table('payments')->where('booking_id', $booking->id)->value('status'));
        $this->assertSame('refunded', DB::table('bookings')->where('id', $booking->id)->value('status'));
    }

    public function test_content_links_cannot_point_off_site_with_double_slash(): void
    {
        $block = DB::table('content_blocks')->value('id');
        $this->actingAs($this->admin('moderator@example.com'));
        foreach (['//evil.example', '/\\evil.example'] as $link) {
            $this->post('/admin/content', ['blocks' => [$block => ['title' => 'x', 'link' => $link]]])->assertSessionHasErrors("blocks.$block.link");
        }
        $this->post('/admin/content', ['blocks' => [$block => ['title' => 'x', 'link' => '/about']]])->assertSessionHasNoErrors();
    }
}

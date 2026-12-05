<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlowTest extends TestCase
{
    use RefreshDatabase;

    /** Tests run against the seeded demo data. */
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function guideUser(): User
    {
        // active guide with a pending upcoming booking
        $id = DB::table('bookings')->join('guide_data', 'guide_data.id', '=', 'bookings.guide_id')
            ->where('bookings.status', 'pending')->value('guide_data.user_id');
        return User::findOrFail($id);
    }

    private function guideRow(User $u): object { return DB::table('guide_data')->where('user_id', $u->id)->first(); }

    public function test_guest_pages_load(): void
    {
        foreach (['/', '/login', '/register', '/forgot-password', '/reset-password/abc?email=a@b.c'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/auth/google/redirect')->assertRedirect('/login')->assertSessionHasErrors('email');
    }

    public function test_login_flow_and_dashboard_tabs(): void
    {
        $u = $this->guideUser();
        $this->post('/login', ['email' => $u->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => strtoupper($u->email), 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
        foreach (['', '?tab=bookings', '?tab=bookings&q=a&status=pending', '?tab=calendar', '?tab=tours', '?tab=tours&new=1', '?tab=earnings', '?tab=reviews', '?tab=messages', '?tab=profile', '?tab=settings'] as $q) {
            $this->get('/dashboard'.$q)->assertOk()->assertSee('Guide workspace');
        }
        $tour = DB::table('tours')->where('guide_id', $this->guideRow($u)->id)->value('id');
        $this->get('/dashboard?tab=tours&edit='.$tour)->assertOk()->assertSee('Edit tour');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_unverified_user_sees_verify_page(): void
    {
        $u = User::where('email', 'user10@example.com')->firstOrFail();
        $this->actingAs($u)->get('/dashboard')->assertRedirect('/email/verify');
        $this->actingAs($u)->get('/email/verify')->assertOk()->assertSee('user10@example.com');
    }

    public function test_register_creates_traveler(): void
    {
        $this->post('/register', ['name' => 'New Person', 'email' => 'new.person@gmail.com', 'password' => 'Xq7!vLp2#zRt9', 'password_confirmation' => 'Xq7!vLp2#zRt9'])
            ->assertSessionHasNoErrors()->assertRedirect('/login');
        $this->assertSame(0, (int) User::where('email', 'new.person@gmail.com')->value('role'));
    }

    public function test_accept_and_decline_booking(): void
    {
        $u = $this->guideUser(); $g = $this->guideRow($u);
        $pending = DB::table('bookings')->where('guide_id', $g->id)->where('status', 'pending')->pluck('id');
        $this->actingAs($u)->post("/guide/bookings/{$pending[0]}/accept")->assertRedirect('/dashboard?tab=bookings')->assertSessionHas('status');
        $this->assertSame('confirmed', DB::table('bookings')->where('id', $pending[0])->value('status'));
        // can't accept twice
        $this->actingAs($u)->post("/guide/bookings/{$pending[0]}/accept")->assertSessionHasErrors('action');

        // someone else's booking → 404
        $foreign = DB::table('bookings')->where('guide_id', '!=', $g->id)->where('status', 'pending')->value('id');
        if ($foreign) {
            $this->actingAs($u)->post("/guide/bookings/$foreign/accept")->assertNotFound();
            $this->actingAs($u)->post("/guide/bookings/$foreign/decline")->assertNotFound();
            $this->assertSame('pending', DB::table('bookings')->where('id', $foreign)->value('status'));
        }

        $mine = DB::table('bookings')->insertGetId(['traveler_id' => DB::table('users')->where('role', 0)->value('id'), 'guide_id' => $g->id, 'booking_date' => now()->addDays(9)->toDateString(), 'start_time' => '09:00:00', 'duration_minutes' => 60, 'guests' => 1, 'price_total' => 10, 'commission_amount' => 1.5, 'currency' => 'EUR', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($u)->post("/guide/bookings/$mine/decline")->assertSessionHas('status');
        $row = DB::table('bookings')->find($mine);
        $this->assertSame('cancelled', $row->status);
        $this->assertSame($u->id, (int) $row->cancelled_by);
    }

    public function test_non_guides_are_blocked(): void
    {
        $traveler = User::where('email', 'user1@example.com')->firstOrFail();
        $this->actingAs($traveler)->get('/dashboard')->assertOk()->assertDontSee('Guide workspace');
        $this->actingAs($traveler)->post('/guide/profile', ['bio' => 'x'])->assertForbidden();
        $this->actingAs($traveler)->post('/guide/settings')->assertForbidden();
        $this->post('/logout');
        auth()->logout();
        $this->post('/guide/profile', ['bio' => 'x'])->assertRedirect('/login');
    }

    public function test_availability(): void
    {
        $u = $this->guideUser(); $g = $this->guideRow($u);
        $date = now()->addDays(40)->toDateString();
        $this->actingAs($u)->post('/guide/availability', ['date' => $date, 'times' => ['09:00'], 'new_time' => '16:30'])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(2, DB::table('availability_slots')->where('guide_id', $g->id)->whereDate('date', $date)->count());
        // mark 09:00 booked, then untick everything: booked one must survive
        DB::table('availability_slots')->where('guide_id', $g->id)->whereDate('date', $date)->where('start_time', '09:00:00')->update(['is_booked' => true]);
        $this->actingAs($u)->post('/guide/availability', ['date' => $date])->assertSessionHasNoErrors();
        $left = DB::table('availability_slots')->where('guide_id', $g->id)->whereDate('date', $date)->get();
        $this->assertCount(1, $left);
        $this->assertSame('09:00', substr($left[0]->start_time, 0, 5));
        $this->get('/dashboard?tab=calendar&month='.substr($date, 0, 7).'&date='.$date)->assertOk();
        $this->actingAs($u)->post('/guide/availability', ['date' => now()->subDay()->toDateString(), 'times' => ['09:00']])->assertSessionHasErrors('date');
        $this->actingAs($u)->post('/guide/availability', ['date' => $date, 'times' => ['9am']])->assertSessionHasErrors('times.0');
    }

    public function test_tours_crud(): void
    {
        $u = $this->guideUser(); $g = $this->guideRow($u);
        \Illuminate\Support\Facades\Storage::fake('public');
        $payload = ['title' => 'Test walk', 'description' => 'A nice walk.', 'duration_minutes' => 90, 'price_per_hour' => '22.50', 'max_group_size' => 5, 'meeting_point_name' => 'Main square', 'status' => 'active', 'cover_image' => \Illuminate\Http\UploadedFile::fake()->image('cover.jpg', 800, 600)];
        $this->actingAs($u)->post('/guide/tours', $payload)->assertSessionHasNoErrors()->assertRedirect('/dashboard?tab=tours');
        $tour = DB::table('tours')->where('guide_id', $g->id)->where('title', 'Test walk')->first();
        $this->assertNotNull($tour);
        $this->assertSame((int) $g->city_id, (int) $tour->city_id);
        $this->assertSame(1, DB::table('tour_images')->where('tour_id', $tour->id)->count());
        $this->actingAs($u)->put("/guide/tours/{$tour->id}", ['title' => 'Renamed'] + $payload)->assertSessionHasNoErrors();
        $this->assertSame('Renamed', DB::table('tours')->where('id', $tour->id)->value('title'));
        $this->actingAs($u)->post("/guide/tours/{$tour->id}/status", ['status' => 'paused'])->assertSessionHas('status');
        $this->assertSame('paused', DB::table('tours')->where('id', $tour->id)->value('status'));
        $this->actingAs($u)->post("/guide/tours/{$tour->id}/status", ['status' => 'draft'])->assertSessionHasErrors('status');
        // validation + foreign venue + foreign tour
        $this->actingAs($u)->post('/guide/tours', ['title' => ''] + $payload)->assertSessionHasErrors('title');
        $otherVenue = DB::table('venues_events')->where('city_id', '!=', $g->city_id)->value('id');
        $this->actingAs($u)->post('/guide/tours', ['venue_event_id' => $otherVenue] + $payload)->assertSessionHasErrors('venue_event_id');
        $foreign = DB::table('tours')->where('guide_id', '!=', $g->id)->value('id');
        $this->actingAs($u)->put("/guide/tours/$foreign", $payload)->assertNotFound();
        $this->actingAs($u)->post("/guide/tours/$foreign/status", ['status' => 'paused'])->assertNotFound();
        $this->get('/dashboard?tab=tours')->assertOk()->assertSee('Renamed');

        // unapproved guide can't publish
        $inactive = DB::table('guide_data')->where('is_active', false)->whereNotNull('city_id')->first();
        $iu = User::findOrFail($inactive->user_id);
        $this->actingAs($iu)->post('/guide/tours', ['title' => 'Sneaky'] + $payload)->assertSessionHasNoErrors();
        $this->assertSame('draft', DB::table('tours')->where('title', 'Sneaky')->value('status'));
        $draft = DB::table('tours')->where('title', 'Sneaky')->value('id');
        $this->actingAs($iu)->post("/guide/tours/$draft/status", ['status' => 'active'])->assertSessionHasErrors('action');
    }

    public function test_review_reply(): void
    {
        $r = DB::table('reviews')->where('status', 'visible')->whereNull('guide_reply')->first();
        $u = User::findOrFail(DB::table('guide_data')->where('id', $r->guide_id)->value('user_id'));
        $this->actingAs($u)->post("/guide/reviews/{$r->id}/reply", ['guide_reply' => ' Thanks! '])->assertSessionHas('status');
        $this->assertSame('Thanks!', DB::table('reviews')->where('id', $r->id)->value('guide_reply'));
        $this->actingAs($u)->post("/guide/reviews/{$r->id}/reply", ['guide_reply' => ''])->assertSessionHasErrors('guide_reply');
        $foreign = DB::table('reviews')->where('guide_id', '!=', $r->guide_id)->value('id');
        $this->actingAs($u)->post("/guide/reviews/$foreign/reply", ['guide_reply' => 'x'])->assertNotFound();
    }

    public function test_profile_and_settings(): void
    {
        $u = $this->guideUser(); $g = $this->guideRow($u);
        $langs = DB::table('languages')->whereIn('code', ['hu', 'de'])->pluck('id')->all();
        $this->actingAs($u)->post('/guide/profile', ['bio' => 'Hello there', 'default_meeting_point' => 'Clock tower', 'languages' => $langs])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertEqualsCanonicalizing($langs, DB::table('guide_languages')->where('guide_id', $g->id)->pluck('language_id')->all());
        $this->assertSame('Clock tower', $this->guideRow($u)->default_meeting_point);
        $this->actingAs($u)->post('/guide/profile', ['languages' => [999999]])->assertSessionHasErrors('languages.0');
        $this->get('/dashboard?tab=profile')->assertOk()->assertSee('Clock tower')->assertSee('Hello there');

        $settings = ['phone' => '+36 30 123 4567', 'preferred_language' => 'hu', 'booking_alerts' => '1', 'iban' => 'hu42 1177 3016 1111 1018 0000 0000'];
        $this->actingAs($u)->post('/guide/settings', $settings)->assertSessionHasErrors('current_password');   // changing the IBAN needs the password
        $this->actingAs($u)->post('/guide/settings', $settings + ['current_password' => 'password'])->assertSessionHasNoErrors()->assertSessionHas('status');
        $row = $this->guideRow($u);
        $this->assertTrue((bool) $row->notify_booking_requests);
        $this->assertFalse((bool) $row->notify_meetup_reminders);
        $this->assertStringNotContainsString('1177', $row->payout_iban);
        $this->assertSame('HU42117730161111101800000000', \Illuminate\Support\Facades\Crypt::decryptString($row->payout_iban));
        $this->assertSame('hu', DB::table('users')->where('id', $u->id)->value('preferred_language'));
        $this->get('/dashboard?tab=settings')->assertOk()->assertSee('HU42 1177')->assertDontSee('3016');
        $this->get('/dashboard?tab=earnings')->assertOk()->assertSee('HU42');
        // empty iban keeps saved one; bad iban rejected
        $this->actingAs($u)->post('/guide/settings', ['phone' => ''])->assertSessionHasNoErrors();
        $this->assertNotNull($this->guideRow($u)->payout_iban);
        $this->actingAs($u)->post('/guide/settings', ['iban' => 'not-an-iban'])->assertSessionHasErrors('iban');
        $this->actingAs($u)->post('/guide/settings', ['phone' => '<script>'])->assertSessionHasErrors('phone');
    }

    public function test_google_login(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);
        $r = $this->get('/auth/google/redirect');
        $r->assertRedirectContains('accounts.google.com');
        $state = session('google_oauth_state');
        // wrong state
        $this->get('/auth/google/callback?code=abc&state=nope')->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok']),
            'openidconnect.googleapis.com/*' => Http::response(['email' => 'Fresh.User@gmail.com', 'email_verified' => true, 'name' => 'Fresh User']),
        ]);
        $this->get('/auth/google/redirect');
        $state = session('google_oauth_state');
        $this->get('/auth/google/callback?code=abc&state='.$state)->assertRedirect('/');
        $u = User::where('email', 'fresh.user@gmail.com')->firstOrFail();
        $this->assertAuthenticatedAs($u);
        $this->assertSame(0, (int) $u->role);
        $this->assertNotNull($u->email_verified_at);
    }

    public function test_google_rejects_unverified_email(): void
    {
        config(['services.google.client_id' => 'cid', 'services.google.client_secret' => 'sec']);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'tok']),
            'openidconnect.googleapis.com/*' => Http::response(['email' => 'admin@example.com', 'email_verified' => false]),
        ]);
        $this->get('/auth/google/redirect');
        $this->get('/auth/google/callback?code=abc&state='.session('google_oauth_state'))->assertRedirect('/login');
        $this->assertGuest();
    }
}

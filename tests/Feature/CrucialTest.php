<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The few things that must work for CouchToGuide to be usable.
 * Each test does one real action and checks that the expected result comes back.
 *
 * Run only these:   php artisan test --filter=CrucialTest
 *
 * They run on a throw-away database filled with the seed data
 * (database/seeders), so your real data is never touched.
 */
class CrucialTest extends TestCase
{
    use RefreshDatabase;

    /** Fill the test database with the demo data before the tests. */
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // no need to build CSS/JS for tests
    }

    /* ------------------------------------------------------------------ */
    /*  Logins                                                             */
    /* ------------------------------------------------------------------ */

    public function test_traveler_can_log_in_and_sees_their_dashboard(): void
    {
        $response = $this->post('/login', ['email' => 'user1@example.com', 'password' => 'password']);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('My bookings');
    }

    public function test_guide_can_log_in_and_sees_the_guide_workspace(): void
    {
        $this->post('/login', ['email' => 'guide1@example.com', 'password' => 'password']);

        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Guide workspace');
    }

    public function test_admin_can_log_in_and_sees_the_admin_workspace(): void
    {
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password']);

        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Operations summary');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $response = $this->post('/login', ['email' => 'user1@example.com', 'password' => 'not-the-password']);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_unverified_user_is_sent_to_the_verify_screen(): void
    {
        // user10 is seeded without a verified email address
        $this->post('/login', ['email' => 'user10@example.com', 'password' => 'password']);

        $this->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/')->assertRedirect('/email/verify');
    }

    /* ------------------------------------------------------------------ */
    /*  Sign-up                                                            */
    /* ------------------------------------------------------------------ */

    public function test_traveler_can_register(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Test Traveler',
            'email'                 => 'test.traveler@gmail.com',
            'password'              => 'Xq7!vLp2#zRt9',
            'password_confirmation' => 'Xq7!vLp2#zRt9',
        ]);

        // Not logged in yet: new and already-registered addresses get the same answer.
        $response->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'test.traveler@gmail.com', 'role' => User::ROLE_USER]);
    }

    public function test_guide_application_creates_a_pending_application_not_a_guide(): void
    {
        $response = $this->post('/become-a-guide', [
            'name'                    => 'Test Guide',
            'email'                   => 'test.guide@gmail.com',
            'password'                => 'Xq7!vLp2#zRt9',
            'password_confirmation'   => 'Xq7!vLp2#zRt9',
            'city_id'                 => DB::table('cities')->value('id'),
            'bio'                     => 'I have lived in this city my whole life and love showing it to visitors.',
            'sample_tour_title'       => 'Old town evening walk',
            'sample_tour_description' => 'We meet at the main square and walk through the old streets for two hours.',
        ]);

        $response->assertRedirect('/login');

        $user = User::where('email', 'test.guide@gmail.com')->firstOrFail();
        $this->assertSame(User::ROLE_USER, (int) $user->role); // still a traveler until an admin approves
        $this->assertDatabaseHas('guide_applications', ['user_id' => $user->id, 'status' => 'pending']);
    }

    /* ------------------------------------------------------------------ */
    /*  Public pages and search                                            */
    /* ------------------------------------------------------------------ */

    public function test_home_page_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('CouchToGuide');
    }

    public function test_search_returns_active_guides(): void
    {
        $guideName = $this->activeGuideName();

        // There is more than one page of guides, so look the guide up by name.
        $this->get('/search?type=guides&q='.urlencode($guideName))->assertOk()->assertSee($guideName);
    }

    public function test_search_by_keyword_finds_a_tour_and_ignores_upper_or_lower_case(): void
    {
        $tour = $this->bookableTour();

        $this->get('/search?type=tours&q='.urlencode(strtoupper($tour->title)))
            ->assertOk()
            ->assertSee($tour->title);
    }

    public function test_search_with_no_match_shows_no_tours(): void
    {
        $tour = $this->bookableTour();

        $this->get('/search?type=tours&q=zzzz-nothing-like-this')
            ->assertOk()
            ->assertDontSee($tour->title);
    }

    public function test_guide_profile_page_shows_the_guide_and_a_book_button(): void
    {
        $tour = $this->bookableTour();

        $this->get('/guide/'.$tour->guide_id)
            ->assertOk()
            ->assertSee($tour->title)
            ->assertSee('/tours/'.$tour->id.'/book', false);
    }

    public function test_unknown_guide_gives_404(): void
    {
        $this->get('/guide/999999')->assertNotFound();
    }

    /* ------------------------------------------------------------------ */
    /*  Booking and payment (PayPal is simulated, no real money moves)     */
    /* ------------------------------------------------------------------ */

    public function test_booking_page_needs_login(): void
    {
        $tour = $this->bookableTour();

        $this->get('/tours/'.$tour->id.'/book')->assertRedirect('/login');
    }

    public function test_traveler_can_book_and_pay_for_a_tour(): void
    {
        $tour = $this->bookableTour();
        $slot = $this->freeSlotFor($tour);
        $price = number_format($tour->price_per_hour * $tour->duration_minutes / 60, 2, '.', '');
        $this->fakePayPal($price);

        $traveler = User::where('email', 'user1@example.com')->firstOrFail();
        $this->actingAs($traveler);

        // 1) submitting the form sends the traveler to PayPal
        $this->post('/tours/'.$tour->id.'/book', ['slot_id' => $slot, 'guests' => 2])
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=TEST-ORDER');

        // 2) PayPal sends them back → booking and payment are saved
        $this->get('/bookings/paypal/return?token=TEST-ORDER')->assertRedirect('/dashboard');

        $booking = DB::table('bookings')->where('traveler_id', $traveler->id)->orderByDesc('id')->first();
        $this->assertSame('pending', $booking->status);            // waits for the guide
        $this->assertSame(2, (int) $booking->guests);
        $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'provider' => 'paypal', 'status' => 'paid']);
        $this->assertDatabaseHas('availability_slots', ['id' => $slot, 'is_booked' => true]);

        // 3) and the traveler sees it in "My bookings"
        $this->get('/dashboard')->assertOk()->assertSee($tour->title);
    }

    /* ------------------------------------------------------------------ */
    /*  Approvals                                                          */
    /* ------------------------------------------------------------------ */

    public function test_guide_can_accept_a_pending_booking(): void
    {
        $booking = DB::table('bookings')->where('status', 'pending')->firstOrFail();
        $guideUser = User::findOrFail(DB::table('guide_data')->where('id', $booking->guide_id)->value('user_id'));

        $this->actingAs($guideUser)
            ->post('/guide/bookings/'.$booking->id.'/accept')
            ->assertSessionHas('status', 'Booking accepted.');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_guide_cannot_accept_another_guides_booking(): void
    {
        $booking = DB::table('bookings')->where('status', 'pending')->firstOrFail();
        $otherGuide = User::findOrFail(
            DB::table('guide_data')->where('id', '!=', $booking->guide_id)->where('is_active', true)->value('user_id')
        );

        $this->actingAs($otherGuide)->post('/guide/bookings/'.$booking->id.'/accept')->assertNotFound();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    public function test_admin_can_approve_a_guide_application(): void
    {
        // a traveler who applied and is still waiting
        $application = DB::table('guide_applications')
            ->join('users', 'users.id', '=', 'guide_applications.user_id')
            ->where('guide_applications.status', 'pending')
            ->where('users.role', User::ROLE_USER)
            ->select('guide_applications.*')
            ->firstOrFail();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/applications/'.$application->id.'/decision', ['decision' => 'approve'])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('guide_applications', ['id' => $application->id, 'status' => 'approved']);
        $this->assertDatabaseHas('users', ['id' => $application->user_id, 'role' => User::ROLE_GUIDE]);
        $this->assertDatabaseHas('guide_data', ['user_id' => $application->user_id, 'is_active' => true]);
    }

    public function test_a_traveler_cannot_use_admin_actions(): void
    {
        $traveler = User::where('email', 'user1@example.com')->firstOrFail();
        $application = DB::table('guide_applications')->where('status', 'pending')->firstOrFail();

        $this->actingAs($traveler)
            ->post('/admin/applications/'.$application->id.'/decision', ['decision' => 'approve'])
            ->assertForbidden();

        $this->assertDatabaseHas('guide_applications', ['id' => $application->id, 'status' => 'pending']);
    }

    /* ------------------------------------------------------------------ */
    /*  Money                                                              */
    /* ------------------------------------------------------------------ */

    public function test_earnings_reach_the_guide_balance_only_24_hours_after_the_tour(): void
    {
        $guide = DB::table('guide_data')->where('is_active', true)->firstOrFail();
        $ledger = app(\App\Services\PayoutReleaser::class);
        $ledger->release();
        $before = $ledger->balance($guide->id)['available'];

        // a 100 EUR tour (15 commission) that ended 2 hours ago
        $start = now()->subHours(3);
        $bookingId = DB::table('bookings')->insertGetId([
            'traveler_id' => User::where('email', 'user1@example.com')->value('id'),
            'guide_id' => $guide->id, 'booking_date' => $start->toDateString(), 'start_time' => $start->format('H:i:s'),
            'duration_minutes' => 60, 'guests' => 1, 'price_total' => 100, 'commission_amount' => 15,
            'currency' => 'EUR', 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $ledger->release();
        $this->assertEqualsWithDelta($before, $ledger->balance($guide->id)['available'], 0.01, 'still on hold');

        // two days later (moved in the data, so other seeded bookings are not affected)
        DB::table('bookings')->where('id', $bookingId)->update(['booking_date' => now()->subDays(2)->toDateString()]);
        $ledger->release();

        $this->assertEqualsWithDelta($before + 85, $ledger->balance($guide->id)['available'], 0.01, 'released after the hold');
        $this->assertDatabaseHas('bookings', ['id' => $bookingId, 'status' => 'completed']);
    }

    /* ------------------------------------------------------------------ */
    /*  Helpers                                                            */
    /* ------------------------------------------------------------------ */

    /** An active tour of an approved guide. */
    private function bookableTour(): object
    {
        return DB::table('tours')
            ->join('guide_data', 'guide_data.id', '=', 'tours.guide_id')
            ->where('tours.status', 'active')
            ->where('guide_data.is_active', true)
            ->select('tours.*')
            ->firstOrFail();
    }

    private function activeGuideName(): string
    {
        return DB::table('guide_data')
            ->join('users', 'users.id', '=', 'guide_data.user_id')
            ->where('guide_data.is_active', true)
            ->value('users.name');
    }

    /** Adds a free time slot two weeks from now for the tour's guide. */
    private function freeSlotFor(object $tour): int
    {
        return DB::table('availability_slots')->insertGetId([
            'guide_id' => $tour->guide_id, 'date' => now()->addDays(14)->toDateString(),
            'start_time' => '07:30:00', 'end_time' => '09:30:00', 'is_booked' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Makes the app talk to a pretend PayPal that approves everything. */
    private function fakePayPal(string $price): void
    {
        config(['services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'test', 'services.paypal.mode' => 'sandbox']);

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token', 'expires_in' => 3600]),
            '*/v2/checkout/orders' => Http::response([
                'id' => 'TEST-ORDER',
                'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=TEST-ORDER']],
            ]),
            '*/v2/checkout/orders/TEST-ORDER/capture' => Http::response([
                'status' => 'COMPLETED',
                'purchase_units' => [['payments' => ['captures' => [[
                    'id' => 'TEST-CAPTURE', 'status' => 'COMPLETED',
                    'amount' => ['currency_code' => 'EUR', 'value' => $price],
                ]]]]],
            ], 201),
        ]);
    }
}

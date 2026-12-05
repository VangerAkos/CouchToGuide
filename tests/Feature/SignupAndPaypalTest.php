<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SignupAndPaypalTest extends TestCase
{
    use RefreshDatabase;

    /** Tests run against the seeded demo data. */
    protected $seed = true;

    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }

    private function appFields(array $o = []): array
    {
        return $o + ['city_id' => DB::table('cities')->value('id'), 'bio' => str_repeat('I have lived here for years. ', 3), 'sample_tour_title' => 'Old town walk', 'sample_tour_description' => str_repeat('We start at the square and walk. ', 3)];
    }

    public function test_guide_signup_for_visitors(): void
    {
        $this->get('/become-a-guide')->assertOk()->assertSee('Become a guide')->assertSee('password_confirmation', false);
        $this->get('/register')->assertOk()->assertSee('Apply as a guide')->assertDontSee('sample_tour_title', false);
        $acct = ['name' => 'Gabi Guide', 'email' => 'Gabi.Guide@gmail.com', 'password' => 'Xq7!vLp2#zRt9', 'password_confirmation' => 'Xq7!vLp2#zRt9'];
        $this->post('/become-a-guide', $acct + $this->appFields(['bio' => 'short']))->assertSessionHasErrors('bio');
        $this->assertNull(User::where('email', 'gabi.guide@gmail.com')->first());
        $this->post('/become-a-guide', ['password' => 'weak', 'password_confirmation' => 'weak'] + $acct + $this->appFields())->assertSessionHasErrors('password');
        $this->post('/become-a-guide', $acct + $this->appFields())->assertSessionHasNoErrors()->assertRedirect('/login');
        $u = User::where('email', 'gabi.guide@gmail.com')->firstOrFail();
        $this->assertSame(0, (int) $u->role);                                   // not a guide until approved
        $this->assertGuest();                                                    // logs in after confirming the email
        $app = DB::table('guide_applications')->where('user_id', $u->id)->first();
        $this->assertSame('pending', $app->status);
        $this->get('/login')->assertOk()->assertSee('Application received');

        // admin approves → becomes a guide
        $u->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs(User::where('email', 'admin@example.com')->first())->post("/admin/applications/{$app->id}/decision", ['decision' => 'approve'])->assertSessionHas('status');
        $this->flushSession(); // a new login, not the admin's session (sessions remember whose password they belong to)
        $this->actingAs($u->fresh())->get('/dashboard')->assertOk()->assertSee('Guide workspace');
        $this->get('/become-a-guide')->assertRedirect('/dashboard');
    }

    public function test_guide_application_for_logged_in_traveler(): void
    {
        $t = User::where('email', 'user5@example.com')->firstOrFail();
        DB::table('guide_applications')->where('user_id', $t->id)->delete();
        $this->actingAs($t);
        $this->get('/become-a-guide')->assertOk()->assertDontSee('password_confirmation', false);
        $this->post('/become-a-guide', $this->appFields())->assertRedirect('/become-a-guide')->assertSessionHas('status');
        $this->assertSame(1, DB::table('guide_applications')->where('user_id', $t->id)->count());
        $this->get('/become-a-guide')->assertOk()->assertSee('In review')->assertDontSee('Submit application');
        $this->post('/become-a-guide', $this->appFields())->assertSessionHasErrors('action');   // no duplicates
        $this->assertSame(1, DB::table('guide_applications')->where('user_id', $t->id)->count());
        DB::table('guide_applications')->where('user_id', $t->id)->update(['status' => 'rejected', 'admin_note' => 'Not enough detail']);
        $this->get('/become-a-guide')->assertOk()->assertSee('Not enough detail')->assertSee('Submit application');
        $this->post('/become-a-guide', $this->appFields())->assertSessionHas('status');
        $this->get('/dashboard')->assertOk()->assertSee('My bookings');
    }

    private function fakePaypal(string $captureStatus = 'COMPLETED', ?string $amount = null): void
    {
        config(['services.paypal.client_id' => 'cid', 'services.paypal.client_secret' => 'sec', 'services.paypal.mode' => 'sandbox']);
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response(['id' => 'ORDER1', 'status' => 'PAYER_ACTION_REQUIRED', 'links' => [['rel' => 'self', 'href' => 'x'], ['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER1']]], 200),
            'api-m.sandbox.paypal.com/v2/checkout/orders/ORDER1/capture' => fn () => Http::response(['id' => 'ORDER1', 'status' => $captureStatus, 'purchase_units' => [['reference_id' => 'r', 'payments' => ['captures' => [['id' => 'CAP1', 'status' => $captureStatus, 'amount' => ['currency_code' => 'EUR', 'value' => $amount ?? $this->price]]]]]]], $captureStatus === 'COMPLETED' ? 201 : 422),
            'api-m.sandbox.paypal.com/v2/payments/captures/*/refund' => Http::response(['id' => 'REF1', 'status' => 'COMPLETED'], 201),
        ]);
    }

    private string $price = '0';

    private function setupTour(): array
    {
        $tour = DB::table('tours')->join('guide_data', 'guide_data.id', '=', 'tours.guide_id')->where('tours.status', 'active')->where('guide_data.is_active', true)->select('tours.*')->first();
        $slot = DB::table('availability_slots')->insertGetId(['guide_id' => $tour->guide_id, 'date' => now()->addDays(12)->toDateString(), 'start_time' => '07:15:00', 'end_time' => '09:15:00', 'is_booked' => false, 'created_at' => now(), 'updated_at' => now()]);
        $this->price = number_format($tour->price_per_hour * $tour->duration_minutes / 60, 2, '.', '');
        return [$tour, $slot, User::where('email', 'user1@example.com')->firstOrFail()];
    }

    public function test_paypal_checkout_happy_path_then_guide_declines_and_refunds(): void
    {
        [$tour, $slot, $t] = $this->setupTour();
        $this->get("/tours/{$tour->id}/book")->assertRedirect('/login');
        $this->actingAs($t);
        $this->get("/tours/{$tour->id}/book")->assertOk()->assertSee($tour->title)->assertSee('Pay with PayPal');
        $this->get('/tours/999999/book')->assertNotFound();

        $this->fakePaypal();
        $this->post("/tours/{$tour->id}/book", ['slot_id' => $slot, 'guests' => 999])->assertSessionHasErrors('guests');
        $this->post("/tours/{$tour->id}/book", ['slot_id' => 999999, 'guests' => 1])->assertSessionHasErrors('slot_id');
        $n = DB::table('bookings')->count();
        $this->post("/tours/{$tour->id}/book", ['slot_id' => $slot, 'guests' => 2, 'meeting_preferences' => 'Slow pace'])->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER1');
        $this->assertSame($n, DB::table('bookings')->count());            // nothing booked before payment
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/v2/checkout/orders') && $r['intent'] === 'CAPTURE' && $r['purchase_units'][0]['amount']['value'] === $this->price && $r['purchase_units'][0]['amount']['currency_code'] === 'EUR' && str_contains($r['payment_source']['paypal']['experience_context']['return_url'], '/bookings/paypal/return'));

        $this->get('/bookings/paypal/return?token=ORDER1&PayerID=P1')->assertRedirect('/dashboard')->assertSessionHas('status');
        $b = DB::table('bookings')->orderByDesc('id')->first();
        $this->assertSame([$t->id, 'pending', 2, (int) $tour->id], [(int) $b->traveler_id, $b->status, (int) $b->guests, (int) $b->tour_id]);
        $this->assertEqualsWithDelta((float) $this->price * 0.15, (float) $b->commission_amount, 0.01);
        $pay = DB::table('payments')->where('booking_id', $b->id)->first();
        $this->assertSame(['paypal', 'CAP1', 'paid'], [$pay->provider, $pay->provider_ref, $pay->status]);
        $this->assertTrue((bool) DB::table('availability_slots')->where('id', $slot)->value('is_booked'));
        // replaying the return URL does nothing
        $this->get('/bookings/paypal/return?token=ORDER1')->assertSessionHasErrors('action');
        $this->assertSame($n + 1, DB::table('bookings')->count());
        $this->get('/dashboard')->assertOk()->assertSee('My bookings')->assertSee($tour->title);

        // guide declines → PayPal refund + slot free again
        $guideUser = User::findOrFail(DB::table('guide_data')->where('id', $tour->guide_id)->value('user_id'));
        $this->actingAs($guideUser)->post("/guide/bookings/{$b->id}/decline")->assertSessionHas('status');
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/v2/payments/captures/CAP1/refund'));
        $this->assertSame('cancelled', DB::table('bookings')->where('id', $b->id)->value('status'));
        $this->assertSame('refunded', DB::table('payments')->where('id', $pay->id)->value('status'));
        $this->assertFalse((bool) DB::table('availability_slots')->where('id', $slot)->value('is_booked'));
    }

    public function test_paypal_failure_paths(): void
    {
        [$tour, $slot, $t] = $this->setupTour();
        $this->actingAs($t);
        $n = DB::table('bookings')->count();

        // not configured
        config(['services.paypal.client_id' => null]);
        $this->post("/tours/{$tour->id}/book", ['slot_id' => $slot, 'guests' => 1])->assertSessionHasErrors('action');

        // capture declined
        $this->fakePaypal('DECLINED');
        $this->post("/tours/{$tour->id}/book", ['slot_id' => $slot, 'guests' => 1]);
        $this->get('/bookings/paypal/return?token=ORDER1')->assertRedirect("/tours/{$tour->id}/book")->assertSessionHasErrors('action');
        $this->assertSame($n, DB::table('bookings')->count());

        // someone else's session / unknown token
        $this->get('/bookings/paypal/return?token=NOPE')->assertSessionHasErrors('action');

        // cancel
        $this->get("/bookings/paypal/cancel/{$tour->id}?token=ORDER1")->assertRedirect("/tours/{$tour->id}/book");
        $this->assertSame($n, DB::table('bookings')->count());
    }

    public function test_slot_taken_while_paying_is_refunded(): void
    {
        [$tour, $slot, $t] = $this->setupTour();
        $this->actingAs($t); $this->fakePaypal();
        $n = DB::table('bookings')->count();
        $this->post("/tours/{$tour->id}/book", ['slot_id' => $slot, 'guests' => 1]);
        DB::table('availability_slots')->where('id', $slot)->update(['is_booked' => true]);
        $this->get('/bookings/paypal/return?token=ORDER1')->assertSessionHasErrors('action');
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/v2/payments/captures/CAP1/refund'));
        $this->assertSame($n, DB::table('bookings')->count());
    }

    public function test_admin_refund_goes_through_paypal_and_blocks_on_failure(): void
    {
        [$tour, $slot, $t] = $this->setupTour();
        $this->actingAs($t); $this->fakePaypal();
        $this->post("/tours/{$tour->id}/book", ['slot_id' => $slot, 'guests' => 1]);
        $this->get('/bookings/paypal/return?token=ORDER1');
        $b = DB::table('bookings')->orderByDesc('id')->first();
        DB::table('bookings')->where('id', $b->id)->update(['status' => 'confirmed']);
        $admin = User::where('email', 'admin@example.com')->first();

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]), '*/refund' => Http::response(['name' => 'UNPROCESSABLE_ENTITY', 'details' => [['issue' => 'CAPTURE_FULLY_REFUNDED']]], 422)]);
        $this->actingAs($admin)->post("/admin/bookings/{$b->id}/refund")->assertSessionHasErrors('action');
        $this->assertSame('confirmed', DB::table('bookings')->where('id', $b->id)->value('status'));

        Http::swap(new \Illuminate\Http\Client\Factory());
        $this->fakePaypal();
        $this->actingAs($admin)->post("/admin/bookings/{$b->id}/refund")->assertSessionHas('status');
        $this->assertSame('refunded', DB::table('bookings')->where('id', $b->id)->value('status'));
        $this->assertSame('refunded', DB::table('payments')->where('booking_id', $b->id)->value('status'));
    }

    public function test_guide_cannot_book_own_tour(): void
    {
        [$tour] = $this->setupTour();
        $g = User::findOrFail(DB::table('guide_data')->where('id', $tour->guide_id)->value('user_id'));
        $this->actingAs($g)->get("/tours/{$tour->id}/book")->assertRedirect('/dashboard');
        $this->post("/tours/{$tour->id}/book", ['slot_id' => 1, 'guests' => 1])->assertForbidden();
    }
}

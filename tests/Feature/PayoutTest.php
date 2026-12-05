<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\PayoutReleaser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PayoutTest extends TestCase
{
    use RefreshDatabase;

    /** Tests run against the seeded demo data. */
    protected $seed = true;

    private object $g; private User $u; private float $base;

    protected function setUp(): void
    {
        parent::setUp(); $this->withoutVite();
        $this->g = DB::table('guide_data')->where('is_active', true)->first();
        $this->u = User::findOrFail($this->g->user_id);
        DB::table('guide_data')->where('id', $this->g->id)->update(['payout_iban' => Crypt::encryptString('HU42117730161111101800000000')]);
        DB::table('settings')->where('key', 'min_payout_amount')->update(['value' => '10']);
        app(PayoutReleaser::class)->release();
        $this->base = app(PayoutReleaser::class)->balance($this->g->id)['available'];
    }

    private function booking(int $hoursSinceEnd, string $status = 'confirmed', float $price = 100): int
    {
        $start = now()->subHours($hoursSinceEnd)->subMinutes(60);
        return DB::table('bookings')->insertGetId(['traveler_id' => DB::table('users')->where('role', 0)->value('id'), 'guide_id' => $this->g->id, 'booking_date' => $start->toDateString(), 'start_time' => $start->format('H:i:s'), 'duration_minutes' => 60, 'guests' => 1, 'price_total' => $price, 'commission_amount' => $price * 0.15, 'currency' => 'EUR', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
    }
    private function avail(): float { return app(PayoutReleaser::class)->balance($this->g->id)['available']; }
    private function payoutCount(): int { return DB::table('payouts')->where('guide_id', $this->g->id)->count(); }

    public function test_money_lands_in_balance_after_24h_without_creating_a_payout(): void
    {
        $fresh = $this->booking(5); $due = $this->booking(25); $n = $this->payoutCount();
        $res = app(PayoutReleaser::class)->release();
        $this->assertSame(1, $res['bookings']);
        $this->assertSame('completed', DB::table('bookings')->where('id', $due)->value('status'));
        $this->assertSame('confirmed', DB::table('bookings')->where('id', $fresh)->value('status'));
        $this->assertSame($n, $this->payoutCount());                       // nothing leaves the platform by itself
        $this->assertEqualsWithDelta($this->base + 85, $this->avail(), 0.01); // but the guide's balance grew
        $this->assertSame(1, DB::table('notifications')->where('user_id', $this->u->id)->where('type', 'earnings_released')->count());
        $this->assertSame(0, app(PayoutReleaser::class)->release()['bookings']);
        $this->assertEqualsWithDelta($this->base + 85, $this->avail(), 0.01);
    }

    public function test_guide_withdraws_from_balance(): void
    {
        $this->booking(30, 'confirmed', 200); app(PayoutReleaser::class)->release();   // +170
        $have = $this->avail(); $n = $this->payoutCount();
        $this->actingAs($this->u);
        $this->get('/dashboard?tab=earnings')->assertOk()->assertSee('Withdraw')->assertSee('Available balance');
        $this->post('/guide/withdraw', ['amount' => $have + 1])->assertSessionHasErrors('action');
        $this->post('/guide/withdraw', ['amount' => 5])->assertSessionHasErrors('action');       // below minimum
        $this->post('/guide/withdraw', ['amount' => -3])->assertSessionHasErrors('amount');
        $this->assertSame($n, $this->payoutCount());
        $this->post('/guide/withdraw', ['amount' => 70])->assertSessionHas('status');
        $this->assertEqualsWithDelta($have - 70, $this->avail(), 0.01);
        $this->post('/guide/withdraw')->assertSessionHas('status');                              // rest
        $this->assertEqualsWithDelta(0, $this->avail(), 0.01);
        $this->post('/guide/withdraw')->assertSessionHasErrors('action');                        // empty
        $this->assertSame($n + 2, $this->payoutCount());
        $this->assertSame('approved', DB::table('payouts')->where('guide_id', $this->g->id)->orderByDesc('id')->value('status')); // no admin approval step
        // rejected withdrawal returns to the balance
        $last = DB::table('payouts')->where('guide_id', $this->g->id)->orderByDesc('id')->first();
        $this->actingAs(User::where('email', 'admin@example.com')->first())->post("/admin/payouts/{$last->id}/status", ['status' => 'rejected']);
        $this->assertEqualsWithDelta((float) $last->amount, $this->avail(), 0.01);
    }

    public function test_needs_bank_account_and_refunds_are_respected(): void
    {
        $id = $this->booking(3);
        $this->actingAs(User::where('email', 'admin@example.com')->first())->post("/admin/bookings/$id/refund")->assertSessionHas('status');
        $this->travel(2)->days(); app(PayoutReleaser::class)->release();
        $this->assertSame('refunded', DB::table('bookings')->where('id', $id)->value('status'));

        $d = $this->booking(30); DB::table('bookings')->where('id', $d)->update(['status' => 'disputed']);
        $before = $this->avail(); app(PayoutReleaser::class)->release();
        $this->assertEqualsWithDelta($before, $this->avail(), 0.01);                             // disputed stays held

        DB::table('guide_data')->where('id', $this->g->id)->update(['payout_iban' => null]);
        $this->booking(900, 'completed', 500);
        $this->actingAs($this->u)->post('/guide/withdraw')->assertSessionHasErrors('action');
        $this->get('/dashboard?tab=earnings')->assertOk()->assertSee('Add a payout bank account');
    }

    public function test_entry_points(): void
    {
        $this->booking(26);
        $this->artisan('payouts:release')->assertSuccessful();
        $this->assertEqualsWithDelta($this->base + 85, $this->avail(), 0.01);
        $this->actingAs($this->u)->post('/admin/payouts/release')->assertForbidden();
        $this->booking(26);
        $this->actingAs(User::where('email', 'support@example.com')->first())->post('/admin/payouts/release')->assertSessionHas('status');
        $this->assertEqualsWithDelta($this->base + 170, $this->avail(), 0.01);
        $this->get('/dashboard?tab=payments')->assertOk()->assertSee('Clear finished tours now');
        $this->assertTrue(collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->contains(fn ($e) => str_contains($e->command, 'payouts:release')));
    }
}

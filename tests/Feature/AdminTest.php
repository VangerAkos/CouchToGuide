<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    /** Tests run against the seeded demo data. */
    protected $seed = true;

    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }

    private function super(): User { return User::where('email', 'admin@example.com')->firstOrFail(); }
    private function mod(): User { return User::where('email', 'moderator@example.com')->firstOrFail(); }

    public function test_all_tabs_render_for_admin(): void
    {
        $this->actingAs($this->super());
        $app = DB::table('guide_applications')->where('status', 'pending')->value('id');
        $ticket = DB::table('support_tickets')->value('id');
        foreach (['', '?tab=applications', '?tab=applications&status=pending', '?tab=applications&inspect='.$app, '?tab=applications&inspect=abc', '?tab=travelers', '?tab=travelers&q=a', '?tab=travelers&page=2', '?tab=bookings', '?tab=bookings&status=disputed', '?tab=bookings&q=a&status=completed', '?tab=bookings&status=nope', '?tab=cities', '?tab=cities&new=1', '?tab=venues', '?tab=venues&new=1', '?tab=venues&type=event', '?tab=payments', '?tab=reviews', '?tab=tickets', '?tab=tickets&ticket='.$ticket, '?tab=tickets&status=closed', '?tab=content', '?tab=settings', '?tab=bogus'] as $q) {
            $r = $this->get('/dashboard'.$q);
            if ($r->status() !== 200) { fwrite(STDERR, "\nFAIL $q: ".substr(strip_tags((string) ($r->exception?->getMessage() ?? '')), 0, 400)."\n"); }
            $r->assertOk()->assertSee('Admin');
        }
        $this->get('/admin')->assertRedirect('/dashboard');
        // moderator sees tabs too, but no super-only forms
        $this->actingAs($this->mod());
        $this->get('/dashboard?tab=settings')->assertOk()->assertDontSee('admin/roles/', false)->assertDontSee('Save settings');
        $this->get('/dashboard?tab=payments')->assertOk()->assertDontSee('admin/commission', false);
    }

    public function test_non_admins_blocked(): void
    {
        $guide = User::where('role', 1)->firstOrFail();
        $this->actingAs($guide);
        foreach (['/admin/content', '/admin/settings', '/admin/commission', '/admin/cities', '/admin/venues', '/admin/travelers/1/status', '/admin/bookings/1/refund', '/admin/payouts/1/status', '/admin/roles/1', '/admin/tickets/1/reply', '/admin/reviews/1/moderate', '/admin/reports/1/status', '/admin/applications/1/decision'] as $url) {
            $this->post($url, [])->assertForbidden();
        }
        $this->get('/dashboard?tab=settings')->assertOk()->assertDontSee('Settings & Roles');
    }

    public function test_application_decisions(): void
    {
        $this->actingAs($this->super());
        // traveler applicant with pending application → approve creates profile + role
        $app = DB::table('guide_applications')->join('users', 'users.id', '=', 'guide_applications.user_id')->where('guide_applications.status', 'pending')->where('users.role', 0)->select('guide_applications.*')->first();
        $this->assertNotNull($app);
        $this->post("/admin/applications/{$app->id}/decision", ['decision' => 'reject'])->assertSessionHasErrors('admin_note');
        $this->post("/admin/applications/{$app->id}/decision", ['decision' => 'approve'])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame('approved', DB::table('guide_applications')->where('id', $app->id)->value('status'));
        $this->assertSame(1, (int) DB::table('users')->where('id', $app->user_id)->value('role'));
        $profile = DB::table('guide_data')->where('user_id', $app->user_id)->first();
        $this->assertTrue((bool) $profile->is_active && (bool) $profile->verified_by_admin);
        $this->assertSame(1, DB::table('notifications')->where('user_id', $app->user_id)->where('type', 'application_approved')->count());
        // the new guide can open their workspace
        $this->actingAs(User::find($app->user_id))->get('/dashboard')->assertOk()->assertSee('Guide workspace');

        $this->actingAs($this->mod());
        $other = DB::table('guide_applications')->whereIn('status', ['pending', 'info_requested'])->where('id', '!=', $app->id)->first();
        $this->post("/admin/applications/{$other->id}/decision", ['decision' => 'request_info', 'admin_note' => 'Please add a photo.'])->assertSessionHasNoErrors();
        $row = DB::table('guide_applications')->find($other->id);
        $this->assertSame('info_requested', $row->status);
        $this->assertSame($this->mod()->id, (int) $row->reviewed_by);
        $this->post('/admin/applications/999999/decision', ['decision' => 'approve'])->assertNotFound();
    }

    public function test_travelers_and_bookings(): void
    {
        $this->actingAs($this->mod());
        $t = User::where('email', 'user1@example.com')->firstOrFail();
        $this->post("/admin/travelers/{$t->id}/status", ['status' => 'suspended'])->assertSessionHas('status');
        $this->assertSame('suspended', DB::table('users')->where('id', $t->id)->value('status'));
        $this->post("/admin/travelers/{$t->id}/status", ['status' => 'active']);
        $this->assertSame('active', DB::table('users')->where('id', $t->id)->value('status'));
        // can't suspend an admin through this route
        $this->post('/admin/travelers/'.$this->super()->id.'/status', ['status' => 'suspended'])->assertNotFound();
        $this->post("/admin/travelers/{$t->id}/status", ['status' => 'deleted'])->assertSessionHasErrors('status');

        $this->post('/admin/bookings/1/refund')->assertForbidden(); // moderators cannot touch money
        $this->actingAs(User::where('email', 'support@example.com')->firstOrFail());
        $d = DB::table('bookings')->where('status', 'disputed')->pluck('id');
        $this->post("/admin/bookings/{$d[0]}/resolve")->assertSessionHas('status');
        $this->assertSame('completed', DB::table('bookings')->where('id', $d[0])->value('status'));
        $this->post("/admin/bookings/{$d[0]}/resolve")->assertSessionHasErrors('action');
        $this->post("/admin/bookings/{$d[1]}/refund")->assertSessionHas('status');
        $this->assertSame('refunded', DB::table('bookings')->where('id', $d[1])->value('status'));
        $this->assertSame(0, DB::table('payments')->where('booking_id', $d[1])->where('status', 'paid')->count());
        $c = DB::table('bookings')->where('status', 'cancelled')->value('id');
        $this->post("/admin/bookings/$c/refund")->assertSessionHasErrors('action');
    }

    public function test_cities_and_venues(): void
    {
        $this->actingAs($this->mod());
        $this->post('/admin/cities', ['name' => 'Lisbon Test', 'country' => 'Portugal', 'is_featured' => '1'])->assertSessionHasNoErrors();
        $city = DB::table('cities')->where('slug', 'lisbon-test')->first();
        $this->assertTrue((bool) $city->is_featured);
        $this->post('/admin/cities', ['name' => 'Lisbon Test', 'country' => 'Portugal'])->assertSessionHasErrors('name');
        $this->post('/admin/cities', ['name' => '', 'country' => ''])->assertSessionHasErrors(['name', 'country']);
        $this->post("/admin/cities/{$city->id}/featured", ['is_featured' => '0']);
        $this->assertFalse((bool) DB::table('cities')->where('id', $city->id)->value('is_featured'));
        $this->get('/dashboard?tab=cities')->assertOk()->assertSee('Lisbon Test');

        $this->post('/admin/venues', ['city_id' => $city->id, 'type' => 'event', 'name' => 'Fado night'])->assertSessionHasErrors('start_date');
        $this->post('/admin/venues', ['city_id' => $city->id, 'type' => 'event', 'name' => 'Fado night', 'start_date' => '2027-01-10', 'end_date' => '2027-01-09'])->assertSessionHasErrors('end_date');
        $this->post('/admin/venues', ['city_id' => $city->id, 'type' => 'event', 'name' => 'Fado night', 'start_date' => '2027-01-10', 'end_date' => '2027-01-12'])->assertSessionHasNoErrors();
        $this->post('/admin/venues', ['city_id' => $city->id, 'type' => 'venue', 'name' => 'A1 Test Tower', 'start_date' => '2027-01-10'])->assertSessionHasNoErrors();
        $v = DB::table('venues_events')->where('name', 'A1 Test Tower')->first();
        $this->assertNull($v->start_date);
        $this->post("/admin/venues/{$v->id}/featured", ['is_featured' => '1']);
        $this->assertTrue((bool) DB::table('venues_events')->where('id', $v->id)->value('is_featured'));
        $this->get('/dashboard?tab=venues&q=test+tower')->assertOk()->assertSee('A1 Test Tower')->assertDontSee('Fado night');
        $this->get('/dashboard?tab=venues&type=event&q=fado')->assertOk()->assertSee('Fado night')->assertDontSee('A1 Test Tower');
    }

    public function test_payments(): void
    {
        $this->actingAs($this->mod());
        $this->post('/admin/commission', ['rate' => 12])->assertForbidden();
        $p = DB::table('payouts')->where('status', 'requested')->first();
        $this->post("/admin/payouts/{$p->id}/status", ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->super());
        $this->post("/admin/payouts/{$p->id}/status", ['status' => 'paid'])->assertSessionHasErrors('action');
        $this->post("/admin/payouts/{$p->id}/status", ['status' => 'approved'])->assertSessionHas('status');
        $this->post("/admin/payouts/{$p->id}/status", ['status' => 'paid'])->assertSessionHas('status');
        $row = DB::table('payouts')->find($p->id);
        $this->assertSame('paid', $row->status);
        $this->assertNotNull($row->paid_at);
        $this->post("/admin/payouts/{$p->id}/status", ['status' => 'rejected'])->assertSessionHasErrors('action');

        $this->actingAs($this->super());
        $this->post('/admin/commission', ['rate' => 12.5])->assertSessionHas('status');
        $this->assertEqualsWithDelta(0.125, (float) DB::table('settings')->where('key', 'commission_rate')->value('value'), 0.00001);
        $this->post('/admin/commission', ['rate' => 80])->assertSessionHasErrors('rate');
        $this->get('/dashboard?tab=payments')->assertOk()->assertSee('12.5');
    }

    public function test_reviews_and_reports(): void
    {
        $this->actingAs($this->mod());
        DB::table('reviews')->where('id', DB::table('reviews')->where('status', 'visible')->value('id'))->update(['is_flagged' => true]);
        $r = DB::table('reviews')->where('is_flagged', true)->where('status', 'visible')->first();
        $this->assertNotNull($r);
        $this->post("/admin/reviews/{$r->id}/moderate", ['action' => 'remove'])->assertSessionHas('status');
        $this->assertSame('removed', DB::table('reviews')->where('id', $r->id)->value('status'));
        $this->assertSame(0, DB::table('reports')->where('target_type', 'review')->where('target_id', $r->id)->where('status', 'open')->count());
        $visible = DB::table('reviews')->where('guide_id', $r->guide_id)->where('status', 'visible')->count();
        $this->assertSame($visible, (int) DB::table('guide_data')->where('id', $r->guide_id)->value('review_count'));

        $rep = DB::table('reports')->where('status', 'open')->where('target_type', '!=', 'review')->first();
        if ($rep) {
            $this->post("/admin/reports/{$rep->id}/status", ['status' => 'dismissed'])->assertSessionHas('status');
            $this->assertSame('dismissed', DB::table('reports')->where('id', $rep->id)->value('status'));
            $this->post("/admin/reports/{$rep->id}/status", ['status' => 'resolved'])->assertSessionHasErrors('action');
        }
        $this->get('/dashboard?tab=reviews')->assertOk();
    }

    public function test_tickets(): void
    {
        $this->actingAs($this->mod());
        $t = DB::table('support_tickets')->where('status', 'open')->first();
        $this->post("/admin/tickets/{$t->id}/reply", ['body' => ''])->assertSessionHasErrors('body');
        $this->post("/admin/tickets/{$t->id}/reply", ['body' => 'We are on it <b>now</b>'])->assertRedirect('/dashboard?tab=tickets&ticket='.$t->id);
        $this->assertSame('pending', DB::table('support_tickets')->where('id', $t->id)->value('status'));
        $this->get('/dashboard?tab=tickets&ticket='.$t->id)->assertOk()->assertSee('We are on it &lt;b&gt;now&lt;/b&gt;', false);
        $this->post("/admin/tickets/{$t->id}/status", ['status' => 'closed'])->assertSessionHas('status');
        $this->assertSame('closed', DB::table('support_tickets')->where('id', $t->id)->value('status'));
    }

    public function test_content(): void
    {
        $this->actingAs($this->mod());
        $hero = DB::table('content_blocks')->where('key', 'home_hero')->first();
        $promo = DB::table('content_blocks')->where('key', 'home_winter_promo')->first();
        $cities = DB::table('cities')->orderBy('id')->limit(2)->pluck('id')->all();
        $this->post('/admin/content', ['blocks' => [
            $hero->id => ['title' => 'Skip the couch. Meet a local.', 'text' => 'New text', 'image_url' => $hero->image_url, 'link' => '/tours', 'is_active' => '1'],
            $promo->id => ['title' => 'Winter', 'text' => 'x', 'image_url' => '', 'link' => ''],
        ], 'featured_cities' => $cities])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame('Skip the couch. Meet a local.', DB::table('content_blocks')->where('id', $hero->id)->value('title'));
        $this->assertFalse((bool) DB::table('content_blocks')->where('id', $promo->id)->value('is_active'));
        $this->assertEqualsCanonicalizing($cities, DB::table('cities')->where('is_featured', true)->pluck('id')->all());
        $this->post('/admin/content', ['blocks' => [$hero->id => ['link' => 'javascript:alert(1)']]])->assertSessionHasErrors("blocks.{$hero->id}.link");
        $this->get('/')->assertOk()->assertSee('Skip the couch. Meet a local.');
    }

    public function test_roles_and_settings(): void
    {
        $mod = $this->mod(); $super = $this->super();
        $this->actingAs($mod);
        $this->post("/admin/roles/{$super->id}", ['admin_role' => 'support'])->assertForbidden();
        $this->post('/admin/settings', [])->assertForbidden();

        $this->actingAs($super);
        $this->post("/admin/roles/{$super->id}", ['admin_role' => 'support'])->assertSessionHasErrors('action');
        $this->post("/admin/roles/{$mod->id}", ['admin_role' => 'support'])->assertSessionHas('status');
        $this->assertSame('support', DB::table('users')->where('id', $mod->id)->value('admin_role'));
        $traveler = User::where('role', 0)->firstOrFail();
        $this->post("/admin/roles/{$traveler->id}", ['admin_role' => 'super_admin'])->assertNotFound();
        $this->assertNull(DB::table('users')->where('id', $traveler->id)->value('admin_role'));

        $this->post('/admin/settings', ['default_currency' => 'eur', 'min_payout_amount' => '75', 'max_guests_per_booking' => 12, 'support_email' => 'help@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('75.00', DB::table('settings')->where('key', 'min_payout_amount')->value('value'));
        $this->assertSame('EUR', DB::table('settings')->where('key', 'default_currency')->value('value'));
        $this->get('/dashboard?tab=settings')->assertOk()->assertSee('help@example.com');
        $this->post('/admin/settings', ['default_currency' => 'EURO', 'min_payout_amount' => '-1', 'max_guests_per_booking' => 0, 'support_email' => 'nope'])->assertSessionHasErrors(['default_currency', 'min_payout_amount', 'max_guests_per_booking', 'support_email']);
    }
}

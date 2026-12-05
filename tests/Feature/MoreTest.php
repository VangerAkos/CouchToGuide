<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\PayoutReleaser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MoreTest extends TestCase
{
    use RefreshDatabase;

    /** Tests run against the seeded demo data. */
    protected $seed = true;

    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }

    private function traveler(): User { return User::where('email', 'user1@example.com')->firstOrFail(); }
    private function activeGuide(): object { return DB::table('guide_data')->where('is_active', true)->first(); }

    private function booking(User $t, object $g, string $status, \Carbon\Carbon $start, bool $paypal = false): int
    {
        $id = DB::table('bookings')->insertGetId(['traveler_id' => $t->id, 'guide_id' => $g->id, 'booking_date' => $start->toDateString(), 'start_time' => $start->format('H:i:s'), 'duration_minutes' => 60, 'guests' => 1, 'price_total' => 100, 'commission_amount' => 15, 'currency' => 'EUR', 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('payments')->insert(['booking_id' => $id, 'provider' => $paypal ? 'paypal' : 'stripe', 'provider_ref' => 'CAPX', 'amount' => 100, 'currency' => 'EUR', 'status' => 'paid', 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        return $id;
    }

    public function test_city_list_and_city_search(): void
    {
        $names = DB::table('cities')->pluck('name');
        $this->assertGreaterThan(8, $names->count());

        // The home search bar offers every city, not only the featured ones.
        $home = $this->get('/')->assertOk();
        $all = $this->get('/cities')->assertOk();
        foreach ($names as $name) {
            $home->assertSee('data-value="'.e($name).'"', false);
            $all->assertSee($name);
        }

        $this->get('/cities?q=kot')->assertOk()->assertSee('Kotor')->assertDontSee('data-search="Zagreb', false);
        $this->get('/cities?q=nis')->assertOk()->assertSee('Niš');
        $this->get('/cities?q=croatia')->assertOk()->assertSee('Split')->assertSee('Dubrovnik')->assertDontSee('data-search="Tirana', false);
        $this->get('/cities?q=zzzz')->assertOk()->assertSee('No city matches');

        // The city box on the search page takes a name, part of a name, or a slug.
        $g = $this->activeGuide();
        $city = DB::table('cities')->where('id', $g->city_id)->first();
        $guideName = DB::table('users')->where('id', $g->user_id)->value('name');
        $bySlug = $this->get('/search?type=guides&city='.$city->slug)->assertOk()->assertSee($guideName);
        $bySlug->assertSee('value="'.e($city->name).'"', false);
        $this->get('/search?type=guides&city='.urlencode($city->name))->assertOk()->assertSee($guideName);
        $this->get('/search?type=guides&city='.urlencode(mb_substr($city->name, 0, 4)))->assertOk()->assertSee($guideName);
        $this->get('/search?type=guides&city=zzzz')->assertOk()->assertSee('0 guides found');
        $this->get('/search?type=tours&city='.$city->slug)->assertOk();
        $this->get('/search?type=events&city='.urlencode($city->name))->assertOk();
    }

    public function test_match_me_with_a_guide(): void
    {
        // The quiz itself.
        $this->get('/match')->assertOk()->assertSee('Where are you going?')->assertSee('data-match-quiz', false);
        $this->get('/')->assertOk()->assertSee('Match me with a guide');

        // Answers taken from a real guide give that city, interest, language and price back as a full match.
        $g = $this->activeGuide();
        $city = DB::table('cities')->where('id', $g->city_id)->first();
        $language = DB::table('guide_languages')->join('languages', 'languages.id', '=', 'guide_languages.language_id')
            ->where('guide_languages.guide_id', $g->id)->value('languages.code');
        $query = http_build_query(['go' => 1, 'city' => $city->name, 'interest' => $g->specialization_id, 'language' => $language]);
        $matcher = app(\App\Services\GuideMatcher::class);
        $answers = ['city' => $city->name, 'interest' => (string) $g->specialization_id, 'language' => $language, 'budget' => '', 'guests' => '', 'date' => '', 'priority' => 'rating'];
        $matches = $matcher->match($answers);
        $this->assertSame(100, $matches->first()['score']);
        $this->assertSame($city->id, $matches->first()['guide']->city_id);
        $this->assertSame($g->specialization_id, $matches->first()['guide']->specialization_id);
        $best = DB::table('users')->where('id', $matches->first()['guide']->user_id)->value('name');
        $this->get('/match?'.$query)->assertOk()->assertSee('We found your guide')->assertSee($best)->assertSee('100%');

        // Scores never go up down the list.
        $scores = $matches->pluck('score')->all();
        $sorted = $scores;
        rsort($sorted);
        $this->assertSame($sorted, $scores);

        // Impossible wishes still return the closest guide, with a lower score and the reasons.
        $hard = ['city' => $city->name, 'interest' => (string) $g->specialization_id, 'language' => $language, 'budget' => '20', 'guests' => '8', 'date' => now()->addYears(3)->toDateString(), 'priority' => 'price'];
        $closest = $matcher->match($hard)->first();
        $this->assertNotNull($closest);
        $this->assertLessThan(100, $closest['score']);
        $this->assertGreaterThan(0, $closest['score']);
        $this->assertContains('no', array_column($closest['reasons'], 'state'));
        $this->get('/match?'.http_build_query(['go' => 1] + $hard))->assertOk()->assertSee('Your closest match')->assertSee('Not a match');

        // A city that does not exist, bad values and no answers at all never break the page.
        $this->get('/match?go=1&city=zzzz')->assertOk()->assertSee('Your closest match');
        $this->get('/match?go=1&interest=abc&language=zz&budget=7&guests=x&date=nope&priority=bogus')->assertOk()->assertSee('best rated guide');
        $this->get('/match?go=1')->assertOk()->assertSee('best rated guide');

        // "Change my answers" shows the quiz again with the answers filled in.
        $this->get('/match?'.$query.'&edit=1')->assertOk()->assertSee('data-match-quiz', false)->assertSee('value="'.e($city->name).'"', false);

        // Guides who are not live are never suggested.
        $live = DB::table('guide_data')->where('is_active', true)->pluck('id')->all();
        foreach ($matcher->match(['city' => '', 'interest' => '', 'language' => '', 'budget' => '', 'guests' => '', 'date' => '', 'priority' => 'experience'], 50) as $m) {
            $this->assertContains($m['guide']->id, $live);
        }
    }

    public function test_public_pages(): void
    {
        $g = $this->activeGuide();
        $city = DB::table('cities')->where('id', $g->city_id)->first();
        $venue = DB::table('venues_events')->first();
        $inactive = DB::table('guide_data')->where('is_active', false)->value('id');
        foreach (['/search', '/search?type=guides&q=a', '/search?type=tours', '/search?type=tours&q=WALK', '/search?type=events&q=a', '/search?city='.$city->slug.'&language=en', '/search?type=bogus&city=nope&language=zz&q='.str_repeat('x', 300), '/search?page=2', "/guide/{$g->id}", "/city/{$city->slug}", "/event/{$venue->id}", '/about', '/safety', '/help', '/contact', '/terms', '/privacy'] as $url) {
            $r = $this->get($url);
            if ($r->status() !== 200) { fwrite(STDERR, "\nFAIL $url: ".substr((string) $r->exception?->getMessage(), 0, 300)."\n"); }
            $r->assertOk();
        }
        $this->get("/guide/{$g->id}")->assertSee(DB::table('users')->where('id', $g->user_id)->value('name'));
        $tour = DB::table('tours')->where('guide_id', $g->id)->where('status', 'active')->first();
        $this->get("/guide/{$g->id}")->assertSee("/tours/{$tour->id}/book", false);
        $this->get("/guide/$inactive")->assertNotFound();
        $this->get('/guide/999999')->assertNotFound();
        $this->get('/city/nope')->assertNotFound();
        $this->get('/event/999999')->assertNotFound();
        $this->get('/terms')->assertSee('What CouchToGuide is');
        $this->get('/contact')->assertSee(DB::table('settings')->where('key', 'support_email')->value('value'));
        $this->get('/imprint')->assertNotFound();
        // every link on the home page that points into the site now resolves
        $html = $this->get('/')->getContent();
        preg_match_all('#href="http://localhost(/[^"\#]*)#', $html, $m);
        foreach (array_unique($m[1]) as $path) {
            $s = $this->get($path)->status();
            $this->assertContains($s, [200, 302], "home links to $path → $s");
        }
    }

    public function test_traveler_cancel(): void
    {
        $t = $this->traveler(); $g = $this->activeGuide();
        config(['services.paypal.client_id' => 'c', 'services.paypal.client_secret' => 's']);
        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 't', 'expires_in' => 3600]), '*/refund' => Http::response(['id' => 'R', 'status' => 'COMPLETED'], 201)]);
        $far = $this->booking($t, $g, 'confirmed', now()->addDays(5), true);
        $soon = $this->booking($t, $g, 'confirmed', now()->addHours(5), true);
        $this->actingAs($t);
        $this->get('/dashboard')->assertOk()->assertSee('Cancel booking');
        $this->post("/bookings/$soon/cancel")->assertSessionHasErrors('action');
        $this->assertSame('confirmed', DB::table('bookings')->where('id', $soon)->value('status'));
        $this->post("/bookings/$far/cancel")->assertSessionHas('status');
        $this->assertSame('cancelled', DB::table('bookings')->where('id', $far)->value('status'));
        $this->assertSame('refunded', DB::table('payments')->where('booking_id', $far)->value('status'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/captures/CAPX/refund'));
        // someone else's booking
        $other = DB::table('bookings')->where('traveler_id', '!=', $t->id)->value('id');
        $this->post("/bookings/$other/cancel")->assertNotFound();
        $this->post("/bookings/$other/review", ['rating' => 5])->assertNotFound();
        $this->post("/bookings/$other/dispute", ['reason' => 'he did not show up at all'])->assertNotFound();
    }

    public function test_dispute_holds_money_and_review_updates_rating(): void
    {
        $t = $this->traveler(); $g = $this->activeGuide();
        $ended = $this->booking($t, $g, 'confirmed', now()->subHours(3));     // ended 2h ago, still in hold
        $future = $this->booking($t, $g, 'confirmed', now()->addDays(3));
        $this->actingAs($t);
        $this->get('/dashboard')->assertSee('Report a problem');
        $this->post("/bookings/$future/dispute", ['reason' => 'he did not show up at all'])->assertSessionHasErrors('action');
        $this->post("/bookings/$ended/dispute", ['reason' => 'x'])->assertSessionHasErrors('reason');
        $tickets = DB::table('support_tickets')->count();
        $this->post("/bookings/$ended/dispute", ['reason' => 'The guide did not show up.'])->assertSessionHas('status');
        $this->assertSame('disputed', DB::table('bookings')->where('id', $ended)->value('status'));
        $this->assertSame($tickets + 1, DB::table('support_tickets')->count());
        $this->travel(3)->days(); app(PayoutReleaser::class)->release();
        $this->assertSame('disputed', DB::table('bookings')->where('id', $ended)->value('status')); // never released
        $this->travelBack();

        $done = $this->booking($t, $g, 'completed', now()->subDays(4));
        $this->post("/bookings/$future/review", ['rating' => 5])->assertSessionHasErrors('action');
        $this->post("/bookings/$done/review", ['rating' => 9])->assertSessionHasErrors('rating');
        $before = (int) DB::table('guide_data')->where('id', $g->id)->value('review_count');
        $this->post("/bookings/$done/review", ['rating' => 4, 'comment' => 'Lovely <b>walk</b>'])->assertSessionHas('status');
        $this->assertSame($before + 1, (int) DB::table('guide_data')->where('id', $g->id)->value('review_count'));
        $this->post("/bookings/$done/review", ['rating' => 1])->assertSessionHasErrors('action');   // once only
        $this->get('/dashboard')->assertOk()->assertSee('Reviewed');
        $this->get("/guide/{$g->id}")->assertOk()->assertSee('Lovely &lt;b&gt;walk&lt;/b&gt;', false);
    }

    public function test_suspended_cannot_login_and_emails_go_out(): void
    {
        $t = $this->traveler();
        DB::table('users')->where('id', $t->id)->update(['status' => 'suspended']);
        $this->post('/login', ['email' => $t->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        DB::table('users')->where('id', $t->id)->update(['status' => 'active']);

        $sent = fn () => count(app('mailer')->getSymfonyTransport()->messages());
        $n = $sent();
        \App\Services\Notifier::send($t->id, 'x', 'Hello there', 'Body text', '/dashboard');
        $this->assertSame($n + 1, $sent());
        $mail = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame('Hello there', $mail->getSubject());
        $this->assertStringContainsString('http://localhost/dashboard', $mail->getTextBody());
        $this->assertSame($t->email, $mail->getTo()[0]->getAddress());
    }

    public function test_withdraw_is_not_waiting_for_admin(): void
    {
        $g = $this->activeGuide(); $u = User::findOrFail($g->user_id);
        DB::table('guide_data')->where('id', $g->id)->update(['payout_iban' => \Illuminate\Support\Facades\Crypt::encryptString('HU42117730161111101800000000')]);
        $this->booking($this->traveler(), $g, 'completed', now()->subDays(9));
        DB::table('bookings')->where('guide_id', $g->id)->orderByDesc('id')->limit(1)->update(['price_total' => 5000, 'commission_amount' => 0]);
        $this->actingAs($u)->post('/guide/withdraw', ['amount' => 60])->assertSessionHas('status');
        $p = DB::table('payouts')->where('guide_id', $g->id)->orderByDesc('id')->first();
        $this->assertSame('approved', $p->status);
        $this->actingAs(User::where('email', 'admin@example.com')->first())->get('/dashboard?tab=payments')->assertOk()->assertSee('Mark paid');
        $this->post("/admin/payouts/{$p->id}/status", ['status' => 'paid'])->assertSessionHas('status');
    }

    public function test_tour_photo_upload_and_location_verify(): void
    {
        Storage::fake('public');
        $g = $this->activeGuide(); $u = User::findOrFail($g->user_id);
        $payload = ['title' => 'Upload walk', 'description' => 'A nice walk.', 'duration_minutes' => 90, 'price_per_hour' => 20, 'max_group_size' => 5, 'meeting_point_name' => 'Square', 'status' => 'draft'];
        $this->actingAs($u);
        $this->post('/guide/tours', $payload + ['cover_image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('cover_image');
        $this->post('/guide/tours', $payload + ['cover_image' => UploadedFile::fake()->image('cover.jpg', 800, 600)])->assertSessionHasNoErrors();
        $tour = DB::table('tours')->where('title', 'Upload walk')->first();
        $url = DB::table('tour_images')->where('tour_id', $tour->id)->value('url');
        $this->assertStringStartsWith('/storage/tours/', $url);
        Storage::disk('public')->assertExists(substr($url, strlen('/storage/')));
        $this->get('/dashboard?tab=tours&edit='.$tour->id)->assertOk()->assertSee('multipart/form-data', false);

        // location verification
        DB::table('guide_data')->where('id', $g->id)->update(['verified' => false]);
        $city = DB::table('cities')->where('id', $g->city_id)->value('name');
        $this->get('/dashboard?tab=profile')->assertSee('Verify my location now');
        $this->post('/guide/verify-location')->assertSessionHasErrors('action');           // 127.0.0.1 cannot be located
        Http::fake(['ipwho.is/*' => Http::sequence()->push(['success' => true, 'city' => 'Reykjavik'])->push(['success' => true, 'city' => $city])]);
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8']);
        $this->post('/guide/verify-location')->assertSessionHasErrors('action');           // wrong city
        $this->assertFalse((bool) DB::table('guide_data')->where('id', $g->id)->value('verified'));
        $this->post('/guide/verify-location')->assertSessionHas('status');
        $this->assertTrue((bool) DB::table('guide_data')->where('id', $g->id)->value('verified'));
    }

    public function test_catalog_edit_delete(): void
    {
        $this->actingAs(User::where('email', 'support@example.com')->first());
        $city = DB::table('cities')->first();
        $this->post("/admin/cities/{$city->id}", ['name' => 'X', 'country' => 'Y'])->assertForbidden();   // support cannot edit the catalog
        $this->actingAs(User::where('email', 'moderator@example.com')->first());
        $this->get('/dashboard?tab=cities&edit='.$city->id)->assertOk()->assertSee('Edit city');
        $this->post("/admin/cities/{$city->id}", ['name' => 'Renamed City', 'country' => $city->country, 'is_featured' => '1'])->assertSessionHasNoErrors();
        $row = DB::table('cities')->find($city->id);
        $this->assertSame(['Renamed City', $city->slug], [$row->name, $row->slug]);
        $this->post("/admin/cities/{$city->id}/delete")->assertSessionHasErrors('action');                    // in use
        $this->assertNotNull(DB::table('cities')->find($city->id));
        $this->post('/admin/cities', ['name' => 'Empty Town', 'country' => 'Nowhere']);
        $empty = DB::table('cities')->where('slug', 'empty-town')->value('id');
        $this->post("/admin/cities/$empty/delete")->assertSessionHas('status');
        $this->assertNull(DB::table('cities')->find($empty));

        $this->post('/admin/venues', ['city_id' => $city->id, 'type' => 'venue', 'name' => 'Clock tower', 'schedule_note' => 'Daily · 09:00'])->assertSessionHasNoErrors();
        $v = DB::table('venues_events')->where('name', 'Clock tower')->first();
        $this->assertSame('Daily · 09:00', $v->schedule_note);
        $this->get('/dashboard?tab=venues&edit='.$v->id)->assertOk();
        $this->post("/admin/venues/{$v->id}", ['city_id' => $city->id, 'type' => 'venue', 'name' => 'Old clock tower', 'schedule_note' => 'Wed – Sun · 10:00'])->assertSessionHasNoErrors();
        $this->get('/dashboard?tab=venues&q=')->assertOk();
        $this->assertSame('Wed – Sun · 10:00', DB::table('venues_events')->where('id', $v->id)->value('schedule_note'));
        $linked = DB::table('tours')->whereNotNull('venue_event_id')->value('venue_event_id');
        if ($linked) { $this->post("/admin/venues/$linked/delete")->assertSessionHasErrors('action'); }
        $this->post("/admin/venues/{$v->id}/delete")->assertSessionHas('status');
        $this->assertNull(DB::table('venues_events')->find($v->id));
    }

    public function test_paypal_webhook(): void
    {
        $this->postJson('/paypal/webhook', ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'O9']])->assertStatus(400); // not configured → rejected

        config(['services.paypal.client_id' => 'c', 'services.paypal.client_secret' => 's', 'services.paypal.webhook_id' => 'WH1']);
        $t = $this->traveler();
        $tour = DB::table('tours')->join('guide_data', 'guide_data.id', '=', 'tours.guide_id')->where('tours.status', 'active')->where('guide_data.is_active', true)->select('tours.*')->first();
        $slot = DB::table('availability_slots')->insertGetId(['guide_id' => $tour->guide_id, 'date' => now()->addDays(15)->toDateString(), 'start_time' => '06:45:00', 'end_time' => '08:45:00', 'is_booked' => false, 'created_at' => now(), 'updated_at' => now()]);
        $total = round($tour->price_per_hour * $tour->duration_minutes / 60, 2);
        DB::table('pending_checkouts')->insert(['order_id' => 'O9', 'user_id' => $t->id, 'tour_id' => $tour->id, 'slot_id' => $slot, 'guests' => 2, 'total' => $total, 'currency' => 'EUR', 'created_at' => now(), 'updated_at' => now()]);

        $status = 'FAILURE';
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 't', 'expires_in' => 3600]),
            '*/v1/notifications/verify-webhook-signature' => function () use (&$status) { return Http::response(['verification_status' => $status]); },
            '*/v2/checkout/orders/O9/capture' => Http::response(['id' => 'O9', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAPW', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'EUR', 'value' => number_format($total, 2, '.', '')]]]]]]], 201),
        ]);
        $n = DB::table('bookings')->count();
        $this->postJson('/paypal/webhook', ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'O9']])->assertStatus(400); // forged
        $this->assertSame($n, DB::table('bookings')->count());

        $status = 'SUCCESS';
        $this->postJson('/paypal/webhook', ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'O9']], ['paypal-transmission-id' => 'abc'])->assertOk();
        $this->assertSame($n + 1, DB::table('bookings')->count());
        $b = DB::table('bookings')->orderByDesc('id')->first();
        $this->assertSame([(int) $t->id, 'pending'], [(int) $b->traveler_id, $b->status]);
        $this->postJson('/paypal/webhook', ['event_type' => 'CHECKOUT.ORDER.APPROVED', 'resource' => ['id' => 'O9']])->assertOk();          // replay: nothing new
        $this->assertSame($n + 1, DB::table('bookings')->count());
        // the browser arriving late finds it already done
        $this->actingAs($t)->get('/bookings/paypal/return?token=O9')->assertRedirect('/dashboard');
        $this->assertSame($n + 1, DB::table('bookings')->count());

        $this->postJson('/paypal/webhook', ['event_type' => 'PAYMENT.CAPTURE.REFUNDED', 'resource' => ['id' => 'RF', 'amount' => ['currency_code' => 'EUR', 'value' => number_format($total, 2, '.', '')], 'links' => [['rel' => 'self', 'href' => 'x'], ['rel' => 'up', 'href' => 'https://api.sandbox.paypal.com/v2/payments/captures/CAPW']]]])->assertOk();
        $this->assertSame('refunded', DB::table('payments')->where('booking_id', $b->id)->value('status'));
        $this->assertSame('refunded', DB::table('bookings')->where('id', $b->id)->value('status'));
    }
}

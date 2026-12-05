<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class VerifiedTest extends TestCase
{
    use RefreshDatabase;

    /** Tests run against the seeded demo data. */
    protected $seed = true;

    protected function setUp(): void { parent::setUp(); $this->withoutVite(); }

    public function test_unverified_user_is_locked_to_the_verify_screen(): void
    {
        $u = User::where('email', 'user10@example.com')->firstOrFail();   // seeded as unverified
        $this->assertNull($u->email_verified_at);
        $tour = DB::table('tours')->where('status', 'active')->value('id');
        $guide = DB::table('guide_data')->where('is_active', true)->value('id');

        // logging in works, but every page sends them to the verify screen
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($u);
        foreach (['/', '/dashboard', '/search', "/guide/$guide", '/about', '/become-a-guide', "/tours/$tour/book", '/admin'] as $url) {
            $this->get($url)->assertRedirect('/email/verify');
        }
        $this->post('/become-a-guide', [])->assertRedirect('/email/verify');
        $this->post('/bookings/1/cancel')->assertRedirect('/email/verify');
        $this->getJson('/search')->assertStatus(403);

        // what they can still do
        $this->get('/email/verify')->assertOk();
        $this->post('/email/verification-notification')->assertSessionHas('status');

        // clicking the emailed link unlocks everything
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]);
        $this->get($link)->assertRedirect('/dashboard');
        $this->assertNotNull($u->fresh()->email_verified_at);
        $this->get('/')->assertOk();
        $this->get('/dashboard')->assertOk();

        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_unverified_can_log_out_and_guests_and_verified_users_are_unaffected(): void
    {
        $u = User::where('email', 'user20@example.com')->firstOrFail();
        $this->actingAs($u)->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        foreach (['/', '/search', '/about', '/login', '/register', '/become-a-guide'] as $url) {
            $this->get($url)->assertOk();
        }

        $verified = User::where('email', 'user1@example.com')->firstOrFail();
        $this->actingAs($verified);
        foreach (['/', '/search', '/dashboard'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_new_signups_start_locked(): void
    {
        $this->post('/register', ['name' => 'Fresh Face', 'email' => 'fresh.face@gmail.com', 'password' => 'Xq7!vLp2#zRt9', 'password_confirmation' => 'Xq7!vLp2#zRt9'])->assertRedirect('/login');
        $this->post('/login', ['email' => 'fresh.face@gmail.com', 'password' => 'Xq7!vLp2#zRt9'])->assertSessionHasNoErrors();
        $this->get('/')->assertRedirect('/email/verify');
        $this->get('/dashboard')->assertRedirect('/email/verify');
    }
}

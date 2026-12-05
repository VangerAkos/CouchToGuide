<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Sessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Continue with Google" (OAuth 2.0 authorization-code flow, no extra package).
 * Needs GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env, and
 * {APP_URL}/auth/google/callback registered as redirect URI in Google Cloud.
 */
class GoogleController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in is not set up yet. Please log in with your email and password.']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => route('google.callback'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        $failed = fn (string $message) => redirect()->route('login')->withErrors(['email' => $message]);

        if (! $this->configured()) {
            return $failed('Google sign-in is not set up yet.');
        }

        // The state must match the one we stored, otherwise the request did not start here.
        $state = (string) $request->session()->pull('google_oauth_state');
        $given = $request->query('state');

        if ($state === '' || ! is_string($given) || ! hash_equals($state, $given) || ! is_string($request->query('code'))) {
            return $failed('Google sign-in was cancelled or expired. Please try again.');
        }

        $token = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'code'          => $request->query('code'),
            'client_id'     => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri'  => route('google.callback'),
            'grant_type'    => 'authorization_code',
        ]);

        if ($token->failed() || ! $token->json('access_token')) {
            return $failed('Google sign-in failed. Please try again.');
        }

        $profile = Http::withToken($token->json('access_token'))
            ->timeout(10)
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        $email = strtolower((string) $profile->json('email'));

        if ($profile->failed() || $email === '' || $profile->json('email_verified') !== true) {
            return $failed('We could not confirm your Google email address.');
        }

        $restricted = DB::table('restricted_users')
            ->where('email', $email)
            ->when($request->ip(), fn ($query, $ip) => $query->orWhere('ip_address', $ip))
            ->exists();

        if ($restricted) {
            return $failed('This account has been restricted.');
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            // role is not fillable, so new accounts always start as travelers.
            $user = User::create([
                'name'       => (string) ($profile->json('name') ?: Str::before($email, '@')),
                'email'      => $email,
                'password'   => Hash::make(Str::random(40)),
                'ip_address' => $request->ip(),
            ]);
        }

        if ($user->status === 'suspended') {
            return $failed('This account has been suspended. Please contact support.');
        }

        // Google has already verified this address.
        if (! $user->hasVerifiedEmail()) {
            // The account was never confirmed, so its password may have been chosen by someone else
            // who signed up with this address first. Throw that password and its sessions away:
            // from now on only the real owner (via Google, or a password reset email) gets in.
            $user->forceFill(['password' => Hash::make(Str::random(40))])->save();
            Sessions::endAllFor($user);

            $user->markEmailAsVerified();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->update(['ip_address' => $request->ip()]);

        return redirect()->intended(route('home'));
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}

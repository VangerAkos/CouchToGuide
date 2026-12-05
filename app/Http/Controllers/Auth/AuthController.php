<?php
 
namespace App\Http\Controllers\Auth;
 
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
 
class AuthController extends Controller
{
    /* ---------- Registration ---------- */
 
    public function showRegister(): View
    {
        return view('pages.auth.register');
    }
 
    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
 
        if ($this->isRestricted($data['email'], $request->ip())) {
            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['email' => 'Registration is not allowed for this account.']);
        }
 
        // role is NOT fillable, so it always gets the DB default (0 = user).
        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'ip_address' => $request->ip(),
        ]);
 
        event(new Registered($user)); // sends the verification email
 
        Auth::login($user);
        $request->session()->regenerate();
 
        return redirect()->route('verification.notice');
    }
 
    /* ---------- Login / logout ---------- */
 
    public function showLogin(): View
    {
        return view('pages.auth.login');
    }
 
    public function login(LoginRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $key   = 'login:' . $email . '|' . $request->ip();
 
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ]);
        }
 
        $user = User::where('email', $email)->first();
 
        // Always run a hash check so response time doesn't reveal whether the email exists.
        $hash  = $user?->password ?? Hash::make(Str::random(32));
        $valid = Hash::check($request->validated('password'), $hash);
 
        if (! $user || ! $valid) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }
 
        if ($this->isRestricted($user->email, $request->ip())) {
            throw ValidationException::withMessages([
                'email' => 'This account has been restricted.',
            ]);
        }
 
        if ($user->status === 'suspended') {
            throw ValidationException::withMessages([
                'email' => 'This account has been suspended. Please contact support.',
            ]);
        }

        RateLimiter::clear($key);
 
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate(); // prevents session fixation
 
        $user->update(['ip_address' => $request->ip()]);
 
        return redirect()->intended(route('home'));
    }
 
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
 
        $request->session()->invalidate();
        $request->session()->regenerateToken();
 
        return redirect()->route('home');
    }
 
    /* ---------- Email verification ---------- */
 
    public function verifyNotice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('pages.auth.verify-email');
    }
 
    /**
     * Link from the email. EmailVerificationRequest checks that the link belongs
     * to the logged-in user, and the `signed` middleware rejects tampered links.
     */
    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();
 
        return redirect()->route('dashboard')->with('status', 'Your email has been verified.');
    }
 
    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
 
        $request->user()->sendEmailVerificationNotification();
 
        return back()->with('status', 'A new verification link has been sent to your email.');
    }
 
    /* ---------- Password reset ---------- */
 
    public function showForgotPassword(): View
    {
        return view('pages.auth.forgot-password');
    }
 
    public function forgotPassword(ForgotPasswordRequest $request): RedirectResponse
    {
        Password::sendResetLink(['email' => $request->validated('email')]);
 
        // Same message whether or not the email exists (prevents account enumeration).
        return back()->with('status', 'If that email is registered, a reset link has been sent.');
    }
 
    public function showResetPassword(Request $request, string $token): View
    {
        return view('pages.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }
 
    public function resetPassword(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60), // kills "remember me" on other browsers
                ])->save();
 
                event(new PasswordReset($user));
            }
        );
 
        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
        }
 
        return redirect()->route('login')->with('status', 'Your password has been reset. Please log in.');
    }
 
    /* ---------- Helpers ---------- */
 
    private function isRestricted(string $email, ?string $ip): bool
    {
        // Query builder uses bound parameters, so this is safe from SQL injection.
        return DB::table('restricted_users')
            ->where('email', $email)
            ->when($ip, fn ($q) => $q->orWhere('ip_address', $ip))
            ->exists();
    }
}
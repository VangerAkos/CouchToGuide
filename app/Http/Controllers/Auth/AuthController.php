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
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($this->isRestricted($data['email'], $request->ip())) {
            return response()->json(['message' => 'Registration is not allowed for this account.'], 403);
        }

        // role is NOT fillable, so it always gets the DB default (0 = user).
        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'ip_address' => $request->ip(),
        ]);

        event(new Registered($user)); // sends the verification email

        return response()->json([
            'message' => 'Registered. Check your email to verify your account.',
            'user'    => $user,
            'token'   => $user->createToken('auth')->plainTextToken,
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $key   = 'login:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ])->status(429);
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
            $user->tokens()->delete();
            return response()->json(['message' => 'This account has been restricted.'], 403);
        }

        RateLimiter::clear($key);
        $user->update(['ip_address' => $request->ip()]);

        return response()->json([
            'user'           => $user,
            'email_verified' => $user->hasVerifiedEmail(),
            'token'          => $user->createToken('auth')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    /**
     * Link from the verification email. The route uses the `signed` middleware,
     * so id and hash can't be tampered with.
     */
    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->json(['message' => 'Email verified.']);
    }

    public function resendVerification(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent.']);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink(['email' => $request->validated('email')]);

        // Same response whether or not the email exists (prevents account enumeration).
        return response()->json([
            'message' => 'If that email is registered, a reset link has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete(); // log out every device

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => 'Password has been reset. Please log in.']);
    }

    private function isRestricted(string $email, ?string $ip): bool
    {
        // Query builder uses bound parameters, so this is safe from SQL injection.
        return DB::table('restricted_users')
            ->where('email', $email)
            ->when($ip, fn ($q) => $q->orWhere('ip_address', $ip))
            ->exists();
    }
}
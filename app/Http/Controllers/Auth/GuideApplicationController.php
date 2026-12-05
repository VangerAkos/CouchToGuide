<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * "Become a guide": separate from the normal traveler sign-up.
 *
 * Visitors create an account and submit their guide application in one step;
 * logged-in travelers only fill in the application. Nobody becomes a guide
 * here: the account stays a traveler until an admin approves the application.
 */
class GuideApplicationController extends Controller
{
    /** Shown after a visitor's application, whether the address was new or not (both get an email). */
    public const GUEST_STATUS = 'Application received! We sent you an email. Confirm your email address from it, then log in while our team reviews your application.';

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user && (int) $user->role !== User::ROLE_USER) {
            return redirect()->route('dashboard'); // guides and admins have nothing to apply for
        }

        return view('pages.auth.become-guide', [
            'cities'      => DB::table('cities')->orderBy('name')->get(['id', 'name', 'country']),
            'application' => $user ? $this->latestApplication($user->id) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user && (int) $user->role !== User::ROLE_USER) {
            return redirect()->route('dashboard');
        }

        if ($user && in_array($this->latestApplication($user->id)?->status, ['pending', 'info_requested', 'approved'], true)) {
            return redirect()->route('guide.apply')->withErrors(['action' => 'You already have an application in review.']);
        }

        $applicationRules = [
            'city_id'                 => ['required', 'integer', 'exists:cities,id'],
            'bio'                     => ['required', 'string', 'min:50', 'max:3000'],
            'sample_tour_title'       => ['required', 'string', 'max:255'],
            'sample_tour_description' => ['required', 'string', 'min:50', 'max:3000'],
        ];

        if ($user) {
            $data = $request->validate($applicationRules);
        } else {
            // Same normalisation and account rules as the normal sign-up form.
            $request->merge([
                'email' => strtolower(trim((string) $request->input('email'))),
                'name'  => trim((string) $request->input('name')),
            ]);
            $data = $request->validate((new RegisterRequest)->rules() + $applicationRules);

            $restricted = DB::table('restricted_users')
                ->where('email', $data['email'])
                ->when($request->ip(), fn ($query, $ip) => $query->orWhere('ip_address', $ip))
                ->exists();

            if ($restricted) {
                return back()->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['email' => 'Registration is not allowed for this account.']);
            }

            // An existing address gets the same answer as a new one (so the form does not reveal who
            // has an account); its owner is emailed and can log in and apply from there.
            $existing = User::where('email', $data['email'])->first();

            if ($existing) {
                AuthController::tellOwnerAboutSignupAttempt($existing);

                return redirect()->route('login')->with('status', self::GUEST_STATUS);
            }
        }

        $created = DB::transaction(function () use ($request, $user, $data) {
            $account = $user ?? User::create([
                'name'       => $data['name'],
                'email'      => $data['email'],
                'password'   => Hash::make($data['password']),
                'ip_address' => $request->ip(),
            ]);

            DB::table('guide_applications')->insert([
                'user_id'                 => $account->id,
                'city_id'                 => $data['city_id'],
                'bio'                     => trim($data['bio']),
                'sample_tour_title'       => trim($data['sample_tour_title']),
                'sample_tour_description' => trim($data['sample_tour_description']),
                'status'                  => 'pending',
                'created_at'              => now(),
                'updated_at'              => now(),
            ]);

            return $account;
        });

        if (! $user) {
            event(new Registered($created)); // sends the verification email

            return redirect()->route('login')->with('status', self::GUEST_STATUS);
        }

        return redirect()->route('guide.apply')->with('status', 'Application received. We will notify you once it has been reviewed.');
    }

    private function latestApplication(int $userId): ?object
    {
        return DB::table('guide_applications')
            ->leftJoin('cities', 'cities.id', '=', 'guide_applications.city_id')
            ->where('guide_applications.user_id', $userId)
            ->orderByDesc('guide_applications.created_at')
            ->orderByDesc('guide_applications.id')
            ->select('guide_applications.*', 'cities.name as city_name')
            ->first();
    }
}

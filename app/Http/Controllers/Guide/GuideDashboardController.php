<?php

namespace App\Http\Controllers\Guide;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\IpLocator;
use App\Services\Notifier;
use App\Services\PayoutReleaser;
use App\Services\PayPal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Write actions of the guide workspace (/dashboard).
 * Every action first resolves the logged-in user's guide profile and only ever
 * touches rows that belong to that guide.
 */
class GuideDashboardController extends Controller
{
    /* ---------- Bookings ---------- */

    public function acceptBooking(Request $request, int $booking): RedirectResponse
    {
        $guide = $this->guide($request);
        $row = $this->ownedBooking($guide, $booking);

        if ($row->status !== 'pending') {
            return $this->fail('bookings', 'Only pending bookings can be accepted.');
        }

        DB::transaction(function () use ($row, $guide) {
            DB::table('bookings')->where('id', $row->id)->update(['status' => 'confirmed', 'updated_at' => now()]);
            $this->markSlot($guide->id, $row, true);
        });

        Notifier::send((int) $row->traveler_id, 'booking_confirmed', 'Your booking was confirmed', 'The guide accepted your request for '.substr((string) $row->booking_date, 0, 10).'.', '/dashboard');

        return $this->done('bookings', 'Booking accepted.');
    }

    public function declineBooking(Request $request, PayPal $paypal, int $booking): RedirectResponse
    {
        $guide = $this->guide($request);
        $row = $this->ownedBooking($guide, $booking);

        if ($row->status !== 'pending') {
            return $this->fail('bookings', 'Only pending bookings can be declined.');
        }

        // The traveler already paid: give the money back before cancelling.
        $payment = DB::table('payments')->where('booking_id', $row->id)->where('status', 'paid')->first();

        if ($payment && $payment->provider === 'paypal' && $payment->provider_ref) {
            try {
                $paypal->refundCapture($payment->provider_ref);
            } catch (\Throwable $e) {
                Log::error('PayPal refund on decline failed', ['booking' => $row->id, 'error' => $e->getMessage()]);

                return $this->fail('bookings', 'The refund to the traveler failed, so the booking was not declined. Please try again or contact support.');
            }
        }

        DB::transaction(function () use ($row, $guide, $request, $payment) {
            DB::table('bookings')->where('id', $row->id)->update([
                'status'        => 'cancelled',
                'cancelled_by'  => $request->user()->id,
                'cancel_reason' => 'Declined by the guide.',
                'updated_at'    => now(),
            ]);

            if ($payment) {
                DB::table('payments')->where('id', $payment->id)->update(['status' => 'refunded', 'updated_at' => now()]);
            }

            $this->markSlot($guide->id, $row, false); // the time becomes bookable again

            Notifier::send((int) $row->traveler_id, 'booking_cancelled', 'Your booking request was declined',
                $payment ? 'Your payment was refunded in full.' : null, '/dashboard');
        });

        return $this->done('bookings', $payment ? 'Booking declined and the traveler was refunded.' : 'Booking declined.');
    }

    /* ---------- Availability ---------- */

    public function saveAvailability(Request $request): RedirectResponse
    {
        $guide = $this->guide($request);

        $data = $request->validate([
            'date'     => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'times'    => ['nullable', 'array', 'max:24'],
            'times.*'  => ['date_format:H:i'],
            'new_time' => ['nullable', 'date_format:H:i'],
        ]);

        $wanted = collect($data['times'] ?? [])
            ->when($data['new_time'] ?? null, fn ($times, $extra) => $times->push($extra))
            ->unique()
            ->values();

        $existing = DB::table('availability_slots')
            ->where('guide_id', $guide->id)
            ->whereDate('date', $data['date'])
            ->get()
            ->keyBy(fn ($slot) => substr($slot->start_time, 0, 5));

        DB::transaction(function () use ($guide, $data, $wanted, $existing) {
            // Remove unticked slots, but never one a traveler has already booked.
            $remove = $existing->reject(fn ($slot, $time) => $slot->is_booked || $wanted->contains($time))->pluck('id');
            DB::table('availability_slots')->whereIn('id', $remove)->delete();

            foreach ($wanted->reject(fn ($time) => $existing->has($time)) as $time) {
                DB::table('availability_slots')->insert([
                    'guide_id'   => $guide->id,
                    'date'       => $data['date'],
                    'start_time' => $time.':00',
                    'end_time'   => $this->endTimeFor($guide->id, $time),
                    'is_booked'  => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return $this->done('calendar', 'Availability saved.', [
            'month' => substr($data['date'], 0, 7),
            'date'  => $data['date'],
        ]);
    }

    /* ---------- Tours ---------- */

    public function storeTour(Request $request): RedirectResponse
    {
        $guide = $this->guide($request);
        $data = $this->validateTour($request, $guide);

        DB::transaction(function () use ($guide, $data) {
            $tourId = DB::table('tours')->insertGetId($this->tourColumns($data) + [
                'guide_id'   => $guide->id,
                'city_id'    => $guide->city_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->saveCover($tourId, $data['cover_image_url'] ?? null);
        });

        return $this->done('tours', 'Tour created.');
    }

    public function updateTour(Request $request, int $tour): RedirectResponse
    {
        $guide = $this->guide($request);
        $row = $this->ownedTour($guide, $tour);
        $data = $this->validateTour($request, $guide);

        DB::transaction(function () use ($row, $data) {
            DB::table('tours')->where('id', $row->id)->update($this->tourColumns($data) + ['updated_at' => now()]);
            $this->saveCover($row->id, $data['cover_image_url'] ?? null);
        });

        return $this->done('tours', 'Tour updated.');
    }

    public function setTourStatus(Request $request, int $tour): RedirectResponse
    {
        $guide = $this->guide($request);
        $row = $this->ownedTour($guide, $tour);

        $data = $request->validate(['status' => ['required', Rule::in(['active', 'paused'])]]);

        if ($data['status'] === 'active' && ! $guide->is_active) {
            return $this->fail('tours', 'Your guide profile has to be approved before you can publish tours.');
        }

        DB::table('tours')->where('id', $row->id)->update(['status' => $data['status'], 'updated_at' => now()]);

        return $this->done('tours', $data['status'] === 'active' ? 'Tour is live.' : 'Tour paused.');
    }

    /* ---------- Balance & withdrawals ---------- */

    /**
     * Earnings arrive in the guide's balance automatically (see PayoutReleaser).
     * This takes money OUT of that balance to the guide's bank account.
     */
    public function withdraw(Request $request, PayoutReleaser $ledger): RedirectResponse
    {
        $guide = $this->guide($request);

        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000']]);

        if (empty($guide->payout_iban)) {
            return $this->fail('earnings', 'Add a payout bank account in Settings before withdrawing.');
        }

        $error = DB::transaction(function () use ($guide, $data, $ledger) {
            // Lock the profile row so two quick clicks cannot withdraw the same money twice.
            DB::table('guide_data')->where('id', $guide->id)->lockForUpdate()->first();

            $available = $ledger->balance((int) $guide->id)['available'];
            $amount = round((float) ($data['amount'] ?? $available), 2);
            $minimum = (float) (DB::table('settings')->where('key', 'min_payout_amount')->value('value') ?? 0);

            if ($amount <= 0 || $amount > $available) {
                return 'You can withdraw at most your available balance.';
            }

            if ($amount < $minimum) {
                return 'The minimum withdrawal is '.number_format($minimum, 2).'.';
            }

            DB::table('payouts')->insert([
                'guide_id'     => $guide->id,
                'amount'       => $amount,
                'currency'     => DB::table('settings')->where('key', 'default_currency')->value('value') ?: 'EUR',
                'status'       => 'approved', // the guide's own cleared money: no approval step
                'requested_at' => now(),
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            return null;
        });

        return $error === null
            ? $this->done('earnings', 'Withdrawal started. The money is on its way to your bank account.')
            : $this->fail('earnings', $error);
    }

    /* ---------- Reviews ---------- */

    public function replyToReview(Request $request, int $review): RedirectResponse
    {
        $guide = $this->guide($request);

        $row = DB::table('reviews')
            ->where('id', $review)
            ->where('guide_id', $guide->id)
            ->where('status', 'visible')
            ->first();
        abort_if($row === null, 404);

        $data = $request->validate(['guide_reply' => ['required', 'string', 'max:2000']]);

        DB::table('reviews')->where('id', $row->id)->update([
            'guide_reply' => trim($data['guide_reply']),
            'updated_at'  => now(),
        ]);

        return $this->done('reviews', 'Reply posted.');
    }

    /* ---------- Profile & settings ---------- */

    public function saveProfile(Request $request): RedirectResponse
    {
        $guide = $this->guide($request);

        $data = $request->validate([
            'bio'                   => ['nullable', 'string', 'max:3000'],
            'default_meeting_point' => ['nullable', 'string', 'max:255'],
            'languages'             => ['nullable', 'array'],
            'languages.*'           => ['integer', 'exists:languages,id'],
        ]);

        $wanted = collect($data['languages'] ?? [])->map(fn ($id) => (int) $id)->unique();

        DB::transaction(function () use ($guide, $data, $wanted) {
            DB::table('guide_data')->where('id', $guide->id)->update([
                'bio'                   => $data['bio'] ?? null,
                'default_meeting_point' => $data['default_meeting_point'] ?? null,
                'updated_at'            => now(),
            ]);

            $current = DB::table('guide_languages')->where('guide_id', $guide->id)->pluck('language_id')->map(fn ($id) => (int) $id);

            DB::table('guide_languages')
                ->where('guide_id', $guide->id)
                ->whereIn('language_id', $current->diff($wanted))
                ->delete();

            DB::table('guide_languages')->insert(
                $wanted->diff($current)->map(fn ($id) => [
                    'guide_id'    => $guide->id,
                    'language_id' => $id,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ])->values()->all()
            );
        });

        return $this->done('profile', 'Profile saved.');
    }

    /** "City & IP match": verified when the guide's current IP address is located in their listed city. */
    public function verifyLocation(Request $request, IpLocator $locator): RedirectResponse
    {
        $guide = $this->guide($request);

        if ($guide->verified) {
            return $this->done('profile', 'Your location is already verified.');
        }

        $listed = DB::table('cities')->where('id', $guide->city_id)->value('name');
        if (! $listed) {
            return $this->fail('profile', 'Your profile has no city yet, so there is nothing to match against.');
        }

        $found = $locator->city($request->ip());
        if ($found === null) {
            return $this->fail('profile', 'We could not determine where your connection is. Try again from a normal home or mobile connection in '.$listed.'.');
        }

        $same = Str::lower(Str::ascii($found)) === Str::lower(Str::ascii($listed));
        if (! $same) {
            return $this->fail('profile', 'Your connection appears to be in '.$found.', not '.$listed.'. Try again when you are in '.$listed.' (VPNs can cause this).');
        }

        DB::table('guide_data')->where('id', $guide->id)->update(['verified' => true, 'updated_at' => now()]);

        return $this->done('profile', 'Location verified: your connection matches '.$listed.'.');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $guide = $this->guide($request);

        // "hu42 1177 …" → "HU421177…" before validating.
        $request->merge(['iban' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('iban'))) ?: null]);

        $data = $request->validate([
            'phone'              => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{5,30}$/'],
            'preferred_language' => ['nullable', 'string', 'exists:languages,code'],
            'iban'               => ['nullable', 'string', 'regex:/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/'],
        ], [
            'iban.regex'  => 'That does not look like a valid IBAN.',
            'phone.regex' => 'Use digits, spaces and + ( ) - only.',
        ]);

        DB::transaction(function () use ($request, $guide, $data) {
            DB::table('users')->where('id', $request->user()->id)->update([
                'phone'              => $data['phone'] ?? null,
                'preferred_language' => $data['preferred_language'] ?? null,
                'updated_at'         => now(),
            ]);

            $update = [
                'notify_booking_requests' => $request->boolean('booking_alerts'),
                'notify_meetup_reminders' => $request->boolean('meetup_reminders'),
                'updated_at'              => now(),
            ];

            // An empty IBAN field means "keep the saved one".
            if (! empty($data['iban'])) {
                $update['payout_iban'] = Crypt::encryptString($data['iban']);
            }

            DB::table('guide_data')->where('id', $guide->id)->update($update);
        });

        return $this->done('settings', 'Settings saved.');
    }

    /* ---------- Helpers ---------- */

    private function guide(Request $request): object
    {
        $user = $request->user();
        abort_unless((int) $user->role === User::ROLE_GUIDE, 403);

        $guide = DB::table('guide_data')->where('user_id', $user->id)->first();
        abort_if($guide === null, 403, 'You do not have a guide profile yet.');

        return $guide;
    }

    private function ownedBooking(object $guide, int $id): object
    {
        $row = DB::table('bookings')->where('id', $id)->where('guide_id', $guide->id)->first();
        abort_if($row === null, 404);

        return $row;
    }

    private function ownedTour(object $guide, int $id): object
    {
        $row = DB::table('tours')->where('id', $id)->where('guide_id', $guide->id)->first();
        abort_if($row === null, 404);

        return $row;
    }

    private function markSlot(int $guideId, object $booking, bool $booked): void
    {
        DB::table('availability_slots')
            ->where('guide_id', $guideId)
            ->whereDate('date', substr((string) $booking->booking_date, 0, 10))
            ->where('start_time', $booking->start_time)
            ->update(['is_booked' => $booked, 'updated_at' => now()]);
    }

    /** Reuse the length the guide normally gives a slot starting at this time; otherwise 2 hours. */
    private function endTimeFor(int $guideId, string $time): string
    {
        $known = DB::table('availability_slots')
            ->where('guide_id', $guideId)
            ->where('start_time', $time.':00')
            ->value('end_time');

        if ($known) {
            return $known;
        }

        $start = Carbon::createFromFormat('H:i', $time);
        $end = $start->copy()->addHours(2);

        return $end->isSameDay($start) ? $end->format('H:i:s') : '23:59:00';
    }

    private function validateTour(Request $request, object $guide): array
    {
        abort_if($guide->city_id === null, 403, 'Set your city before creating tours.');

        $maxGuests = (int) (DB::table('settings')->where('key', 'max_guests_per_booking')->value('value') ?? 20);

        $data = $request->validate([
            'title'              => ['required', 'string', 'max:255'],
            'description'        => ['required', 'string', 'max:5000'],
            'duration_minutes'   => ['required', 'integer', 'min:30', 'max:720'],
            'price_per_hour'     => ['required', 'numeric', 'min:0', 'max:9999'],
            'max_group_size'     => ['required', 'integer', 'min:1', 'max:'.$maxGuests],
            'meeting_point_name' => ['required', 'string', 'max:255'],
            'venue_event_id'     => ['nullable', 'integer', Rule::exists('venues_events', 'id')->where('city_id', $guide->city_id)],
            'status'             => ['required', Rule::in(['active', 'paused', 'draft'])],
            'cover_image_url'    => ['nullable', 'url:http,https', 'max:255'],
            'cover_image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'], // KB
        ]);

        // An uploaded photo wins over a pasted URL. Stored on the public disk
        // (needs `php artisan storage:link` once so /storage/... is reachable).
        if ($request->hasFile('cover_image')) {
            $data['cover_image_url'] = '/storage/'.$request->file('cover_image')->store('tours', 'public');
        }
        unset($data['cover_image']);

        // Guides that are not approved yet can prepare tours but not publish them.
        if ($data['status'] === 'active' && ! $guide->is_active) {
            $data['status'] = 'draft';
        }

        return $data;
    }

    private function tourColumns(array $data): array
    {
        return [
            'title'              => trim($data['title']),
            'description'        => trim($data['description']),
            'duration_minutes'   => (int) $data['duration_minutes'],
            'price_per_hour'     => $data['price_per_hour'],
            'max_group_size'     => (int) $data['max_group_size'],
            'meeting_point_name' => trim($data['meeting_point_name']),
            'venue_event_id'     => $data['venue_event_id'] ?? null,
            'status'             => $data['status'],
        ];
    }

    /** The cover is the tour image with the lowest sort_order. */
    private function saveCover(int $tourId, ?string $url): void
    {
        if (! $url) {
            return;
        }

        $cover = DB::table('tour_images')->where('tour_id', $tourId)->orderBy('sort_order')->first();

        if ($cover) {
            DB::table('tour_images')->where('id', $cover->id)->update(['url' => $url, 'updated_at' => now()]);

            return;
        }

        DB::table('tour_images')->insert([
            'tour_id'    => $tourId,
            'url'        => $url,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function done(string $tab, string $message, array $params = []): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => $tab] + $params)->with('status', $message);
    }

    private function fail(string $tab, string $message): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => $tab])->withErrors(['action' => $message]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Notifier;
use App\Services\PayoutReleaser;
use App\Services\PayPal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * What a traveler can do with their own bookings: cancel, report a problem, review.
 */
class TravelerController extends Controller
{
    /** Travelers can cancel for free until this many hours before the tour starts. */
    public const FREE_CANCEL_HOURS = 24;

    /** Rules shared with the traveler dashboard view, so buttons match what the server allows. */
    public static function canCancel(object $booking): bool
    {
        $start = self::startsAt($booking);

        return ($booking->status === 'pending' && $start->isFuture())
            || ($booking->status === 'confirmed' && now()->lte($start->copy()->subHours(self::FREE_CANCEL_HOURS)));
    }

    /** From the start of the tour until the money is released to the guide. */
    public static function canDispute(object $booking): bool
    {
        return $booking->status === 'confirmed'
            && self::startsAt($booking)->isPast()
            && PayoutReleaser::clearsAt($booking)->isFuture();
    }

    public function cancel(Request $request, PayPal $paypal, int $booking): RedirectResponse
    {
        // Locked until the update is written, so the guide accepting at the same moment cannot
        // turn a refunded booking back into a confirmed (and later paid-out) one.
        [$error, $row, $payment] = DB::transaction(function () use ($request, $paypal, $booking) {
            $row = $this->ownBooking($request, $booking, lock: true);

            if (! self::canCancel($row)) {
                return ['This booking can no longer be cancelled online. Free cancellation ends '.self::FREE_CANCEL_HOURS.' hours before the tour.', $row, null];
            }

            $payment = DB::table('payments')->where('booking_id', $row->id)->where('status', 'paid')->first();

            if ($payment && $payment->provider === 'paypal' && $payment->provider_ref) {
                try {
                    $paypal->refundCapture($payment->provider_ref);
                } catch (Throwable $e) {
                    Log::error('PayPal refund on traveler cancel failed', ['booking' => $row->id, 'error' => $e->getMessage()]);

                    return ['We could not refund your payment right now, so the booking was not cancelled. Please try again or contact support.', $row, null];
                }
            }

            DB::table('bookings')->where('id', $row->id)->update([
                'status'        => 'cancelled',
                'cancelled_by'  => $request->user()->id,
                'cancel_reason' => 'Cancelled by the traveler.',
                'updated_at'    => now(),
            ]);

            if ($payment) {
                DB::table('payments')->where('id', $payment->id)->update(['status' => 'refunded', 'updated_at' => now()]);
            }

            DB::table('availability_slots')
                ->where('guide_id', $row->guide_id)
                ->whereDate('date', substr((string) $row->booking_date, 0, 10))
                ->where('start_time', $row->start_time)
                ->update(['is_booked' => false, 'updated_at' => now()]);

            return [null, $row, $payment];
        });

        if ($error !== null) {
            return $this->fail($error);
        }

        $this->notifyGuide($row, 'booking_cancelled', 'A traveler cancelled their booking', 'The time on '.substr((string) $row->booking_date, 0, 10).' is free again.');

        return $this->done($payment ? 'Booking cancelled. Your payment was refunded.' : 'Booking cancelled.');
    }

    /** "The guide did not show up" and similar: freezes the money until an admin decides. */
    public function dispute(Request $request, int $booking): RedirectResponse
    {
        $this->ownBooking($request, $booking); // 404 for someone else's booking before validating

        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);
        $user = $request->user();

        // Locked so the hourly payout release cannot complete the booking between the check and the update.
        [$error, $row] = DB::transaction(function () use ($request, $booking, $data, $user) {
            $row = $this->ownBooking($request, $booking, lock: true);

            if (! self::canDispute($row)) {
                return ['A problem can be reported from the start of the tour until '.PayoutReleaser::HOLD_HOURS.' hours after it ends. Please contact support instead.', $row];
            }

            DB::table('bookings')->where('id', $row->id)->update(['status' => 'disputed', 'updated_at' => now()]);

            // Lands in the admin helpdesk with the traveler's words.
            $ticketId = DB::table('support_tickets')->insertGetId([
                'user_id'    => $user->id,
                'subject'    => 'Problem reported with booking #'.$row->id,
                'priority'   => 'high',
                'status'     => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('ticket_messages')->insert([
                'ticket_id'  => $ticketId,
                'sender_id'  => $user->id,
                'body'       => trim($data['reason']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [null, $row];
        });

        if ($error !== null) {
            return $this->fail($error);
        }

        $this->notifyGuide($row, 'booking_disputed', 'A traveler reported a problem with a booking', 'The payment is on hold while our team looks into it.');

        return $this->done('Thanks, we received your report. The payment is on hold while our team reviews it.');
    }

    public function review(Request $request, int $booking): RedirectResponse
    {
        $row = $this->ownBooking($request, $booking);

        $data = $request->validate([
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($row->status !== 'completed') {
            return $this->fail('You can review a tour once it is completed.');
        }

        if (DB::table('reviews')->where('booking_id', $row->id)->exists()) {
            return $this->fail('You already reviewed this tour.');
        }

        DB::transaction(function () use ($row, $data, $request) {
            DB::table('reviews')->insert([
                'booking_id'  => $row->id,
                'traveler_id' => $request->user()->id,
                'guide_id'    => $row->guide_id,
                'rating'      => (int) $data['rating'],
                'comment'     => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
                'status'      => 'visible',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            // Keep the guide's public rating in sync (visible reviews only).
            $stats = DB::table('reviews')->where('guide_id', $row->guide_id)->where('status', 'visible')
                ->selectRaw('COUNT(*) as cnt, AVG(rating) as avg')->first();

            DB::table('guide_data')->where('id', $row->guide_id)->update([
                'review_count' => (int) $stats->cnt,
                'rating_avg'   => round((float) ($stats->avg ?? 0), 2),
                'updated_at'   => now(),
            ]);
        });

        $this->notifyGuide($row, 'review_received', 'You received a '.(int) $data['rating'].'-star review', null, '/dashboard?tab=reviews');

        return $this->done('Thank you for your review.');
    }

    /* ---------- Helpers ---------- */

    private static function startsAt(object $booking): Carbon
    {
        return Carbon::parse(substr((string) $booking->booking_date, 0, 10).' '.$booking->start_time);
    }

    private function ownBooking(Request $request, int $id, bool $lock = false): object
    {
        $row = DB::table('bookings')->where('id', $id)->where('traveler_id', $request->user()->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
        abort_if($row === null, 404);

        return $row;
    }

    private function notifyGuide(object $booking, string $type, string $title, ?string $body, string $link = '/dashboard?tab=bookings'): void
    {
        $guideUserId = DB::table('guide_data')->where('id', $booking->guide_id)->value('user_id');

        if ($guideUserId) {
            Notifier::send((int) $guideUserId, $type, $title, $body, $link);
        }
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('dashboard')->with('status', $message);
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('dashboard')->withErrors(['action' => $message]);
    }
}

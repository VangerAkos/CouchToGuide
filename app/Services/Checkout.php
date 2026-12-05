<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Turns an approved PayPal order into a paid booking.
 *
 * Called from two places that can race each other: the traveler's browser
 * coming back from PayPal, and PayPal's webhook (which also covers travelers
 * who close the tab after paying). Whoever claims the pending_checkouts row
 * first does the work; the other one finds nothing to do.
 */
class Checkout
{
    public const BOOKED = 'booked';
    public const EXPIRED = 'expired';             // unknown order or already handled
    public const PAYMENT_FAILED = 'payment_failed';
    public const SLOT_TAKEN_REFUNDED = 'slot_taken_refunded';
    public const SLOT_TAKEN_REFUND_FAILED = 'slot_taken_refund_failed';

    public function __construct(private PayPal $paypal) {}

    /**
     * @return array{result: string, tour_id: ?int, capture_id: ?string}
     */
    public function finalize(string $orderId, ?int $onlyForUserId = null): array
    {
        // Claim the checkout: delete-and-return, so it can only ever be processed once.
        $pending = DB::transaction(function () use ($orderId, $onlyForUserId) {
            $row = DB::table('pending_checkouts')->where('order_id', $orderId)->lockForUpdate()->first();

            if (! $row || ($onlyForUserId !== null && (int) $row->user_id !== $onlyForUserId)) {
                return null;
            }

            DB::table('pending_checkouts')->where('id', $row->id)->delete();

            return $row;
        });

        if (! $pending) {
            return ['result' => self::EXPIRED, 'tour_id' => null, 'capture_id' => null];
        }

        try {
            $capture = $this->paypal->captureOrder($orderId);
        } catch (Throwable $e) {
            Log::warning('PayPal capture failed', ['order' => $orderId, 'error' => $e->getMessage()]);

            return ['result' => self::PAYMENT_FAILED, 'tour_id' => (int) $pending->tour_id, 'capture_id' => null];
        }

        $paidEnough = abs($capture['amount'] - (float) $pending->total) < 0.01
            && strtoupper($capture['currency']) === strtoupper($pending->currency);

        if ($paidEnough && $this->storeBooking($pending, $capture['capture_id']) !== null) {
            return ['result' => self::BOOKED, 'tour_id' => (int) $pending->tour_id, 'capture_id' => $capture['capture_id']];
        }

        // The time was taken while the traveler was paying (or the amount was wrong): give the money back.
        try {
            $this->paypal->refundCapture($capture['capture_id']);

            return ['result' => self::SLOT_TAKEN_REFUNDED, 'tour_id' => (int) $pending->tour_id, 'capture_id' => $capture['capture_id']];
        } catch (Throwable $e) {
            Log::error('PayPal refund after failed booking did not go through', ['capture' => $capture['capture_id'], 'error' => $e->getMessage()]);

            return ['result' => self::SLOT_TAKEN_REFUND_FAILED, 'tour_id' => (int) $pending->tour_id, 'capture_id' => $capture['capture_id']];
        }
    }

    /** Creates booking + payment and takes the slot. Returns null when the slot is gone. */
    private function storeBooking(object $pending, string $captureId): ?int
    {
        return DB::transaction(function () use ($pending, $captureId) {
            $tour = DB::table('tours')->where('id', $pending->tour_id)->first();
            $slot = DB::table('availability_slots')->where('id', $pending->slot_id)->lockForUpdate()->first();

            if (! $tour || ! $slot || $slot->is_booked || (int) $slot->guide_id !== (int) $tour->guide_id) {
                return null;
            }

            $rate = (float) (DB::table('settings')->where('key', 'commission_rate')->value('value') ?? 0);

            $bookingId = DB::table('bookings')->insertGetId([
                'traveler_id'         => $pending->user_id,
                'guide_id'            => $tour->guide_id,
                'tour_id'             => $tour->id,
                'venue_event_id'      => $tour->venue_event_id,
                'booking_date'        => substr((string) $slot->date, 0, 10),
                'start_time'          => $slot->start_time,
                'duration_minutes'    => $tour->duration_minutes,
                'guests'              => $pending->guests,
                'price_total'         => $pending->total,
                'commission_amount'   => round((float) $pending->total * $rate, 2),
                'currency'            => $pending->currency,
                'meeting_preferences' => $pending->meeting_preferences,
                'status'              => 'pending', // waits for the guide to accept
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            DB::table('payments')->insert([
                'booking_id'   => $bookingId,
                'provider'     => 'paypal',
                'provider_ref' => $captureId,
                'amount'       => $pending->total,
                'currency'     => $pending->currency,
                'status'       => 'paid',
                'paid_at'      => now(),
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            DB::table('availability_slots')->where('id', $slot->id)->update(['is_booked' => true, 'updated_at' => now()]);

            $guideUserId = DB::table('guide_data')->where('id', $tour->guide_id)->value('user_id');
            Notifier::send((int) $guideUserId, 'new_booking', 'You have a new booking request', $tour->title, '/dashboard?tab=bookings&status=pending');
            Notifier::send((int) $pending->user_id, 'booking_paid', 'Payment received for your booking', $tour->title.'. The guide will confirm shortly.', '/dashboard');

            return $bookingId;
        });
    }
}

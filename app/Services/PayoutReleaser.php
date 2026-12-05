<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Guide earnings ledger.
 *
 * A traveler's payment stays on hold until HOLD_HOURS after the tour has ended,
 * so the platform can still refund a no-show out of the traveler's own money.
 * Once that window passes and the booking was not cancelled, refunded or
 * disputed, the guide's share (price minus commission) is released into the
 * guide's in-app balance automatically. The guide withdraws from that balance
 * whenever they want; nothing has to be requested for money to arrive there.
 *
 * Balance = cleared earnings minus withdrawals already made or in progress.
 * A refund made after the money was withdrawn shows as a negative balance and
 * is covered by the guide's next earnings.
 */
class PayoutReleaser
{
    public const HOLD_HOURS = 24;

    /** Bookings whose money is (or can become) the guide's. */
    private const EARNING_STATUSES = ['confirmed', 'completed'];

    /** Payouts that already use up balance. */
    private const COMMITTED_STATUSES = ['requested', 'approved', 'paid'];

    /** When the hold on a booking ends. */
    public static function clearsAt(object $booking): Carbon
    {
        return Carbon::parse(substr((string) $booking->booking_date, 0, 10).' '.$booking->start_time)
            ->addMinutes((int) $booking->duration_minutes)
            ->addHours(self::HOLD_HOURS);
    }

    /**
     * @return array{cleared: float, pending: float, committed: float, available: float}
     */
    public function balance(int $guideId, ?Carbon $now = null): array
    {
        $now ??= now();
        $cleared = 0.0;
        $pending = 0.0;

        $bookings = DB::table('bookings')
            ->where('guide_id', $guideId)
            ->whereIn('status', self::EARNING_STATUSES)
            ->get(['booking_date', 'start_time', 'duration_minutes', 'price_total', 'commission_amount']);

        foreach ($bookings as $booking) {
            $net = (float) $booking->price_total - (float) $booking->commission_amount;

            if (self::clearsAt($booking)->lte($now)) {
                $cleared += $net;
            } else {
                $pending += $net;
            }
        }

        $committed = (float) DB::table('payouts')
            ->where('guide_id', $guideId)
            ->whereIn('status', self::COMMITTED_STATUSES)
            ->sum('amount');

        return [
            'cleared'   => round($cleared, 2),
            'pending'   => round($pending, 2),
            'committed' => round($committed, 2),
            'available' => round($cleared - $committed, 2), // negative after a late refund
        ];
    }

    /**
     * Move every booking whose hold has ended into its guide's balance.
     *
     * @return array{bookings: int, guides: int, amount: float}
     */
    public function release(?Carbon $now = null): array
    {
        $now ??= now();

        $due = DB::table('bookings')
            ->where('status', 'confirmed')
            ->where('booking_date', '<=', $now->toDateString())
            ->get(['id', 'guide_id', 'booking_date', 'start_time', 'duration_minutes', 'price_total', 'commission_amount'])
            ->filter(fn ($booking) => self::clearsAt($booking)->lte($now));

        $result = ['bookings' => 0, 'guides' => 0, 'amount' => 0.0];

        foreach ($due->groupBy('guide_id') as $guideId => $bookings) {
            DB::transaction(function () use ($guideId, $bookings, $now, &$result) {
                // Only bookings that are still confirmed: not refunded or disputed in the meantime.
                $cleared = $bookings->filter(fn ($booking) => DB::table('bookings')
                    ->where('id', $booking->id)
                    ->where('status', 'confirmed')
                    ->update(['status' => 'completed', 'updated_at' => $now]) === 1);

                if ($cleared->isEmpty()) {
                    return;
                }

                $amount = round($cleared->sum(fn ($booking) => (float) $booking->price_total - (float) $booking->commission_amount), 2);
                $userId = DB::table('guide_data')->where('id', $guideId)->value('user_id');

                if ($userId) {
                    Notifier::send((int) $userId, 'earnings_released', 'New earnings in your balance',
                        number_format($amount, 2).' was added to your balance and can be withdrawn.', '/dashboard?tab=earnings');
                }

                $result['bookings'] += $cleared->count();
                $result['guides']++;
                $result['amount'] += $amount;
            });
        }

        $result['amount'] = round($result['amount'], 2);

        return $result;
    }
}

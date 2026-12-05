<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Checkout;
use App\Services\PayPal;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Booking a tour and paying for it with PayPal.
 *
 *   form → POST checkout → PayPal approval page → GET return → booking created
 *
 * The booking row is only written after PayPal confirms the payment, so there
 * are never unpaid bookings blocking a guide's calendar. The guide then accepts
 * or declines; declining refunds the traveler through PayPal.
 */
class BookingController extends Controller
{
    public function create(Request $request, int $tour): View|RedirectResponse
    {
        $row = $this->bookableTour($tour);

        if ((int) $row->guide_user_id === (int) $request->user()->id) {
            return redirect()->route('dashboard')->withErrors(['action' => 'You cannot book your own tour.']);
        }

        return view('pages.booking.create', [
            'tour'          => $row,
            'slots'         => $this->freeSlots($row->guide_id),
            'total'         => $this->total($row),
            'maxGuests'     => $this->maxGuests($row),
            'paypalEnabled' => app(PayPal::class)->configured(),
        ]);
    }

    public function checkout(Request $request, PayPal $paypal, int $tour): RedirectResponse
    {
        $row = $this->bookableTour($tour);
        $user = $request->user();

        abort_if((int) $row->guide_user_id === (int) $user->id, 403);
        abort_if($user->status !== 'active', 403, 'Your account is suspended.');

        $data = $request->validate([
            'slot_id'             => ['required', 'integer'],
            'guests'              => ['required', 'integer', 'min:1', 'max:'.$this->maxGuests($row)],
            'meeting_preferences' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->freeSlots($row->guide_id)->contains('id', (int) $data['slot_id'])) {
            return back()->withInput()->withErrors(['slot_id' => 'That time is no longer available. Please pick another one.']);
        }

        if (! $paypal->configured()) {
            return back()->withInput()->withErrors(['action' => 'Online payment is not set up yet. Please try again later.']);
        }

        $total = $this->total($row);
        $currency = DB::table('settings')->where('key', 'default_currency')->value('value') ?: 'EUR';

        try {
            $order = $paypal->createOrder(
                $total,
                $currency,
                $row->title,
                'tour-'.$row->id.'-user-'.$user->id,
                route('bookings.paypal.return'),
                route('bookings.paypal.cancel', ['tour' => $row->id]),
            );
        } catch (Throwable $e) {
            Log::warning('PayPal createOrder failed', ['error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['action' => 'We could not reach PayPal. Nothing was charged; please try again.']);
        }

        // Remember what is being paid for until PayPal confirms the payment.
        DB::table('pending_checkouts')->where('created_at', '<', now()->subDay())->delete(); // abandoned ones
        DB::table('pending_checkouts')->insert([
            'order_id'            => $order['id'],
            'user_id'             => $user->id,
            'tour_id'             => $row->id,
            'slot_id'             => (int) $data['slot_id'],
            'guests'              => (int) $data['guests'],
            'meeting_preferences' => $data['meeting_preferences'] ?? null,
            'total'               => $total,
            'currency'            => $currency,
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        return redirect()->away($order['approve_url']);
    }

    /** PayPal sends the traveler here after they approved the payment (?token=<order id>). */
    public function paypalReturn(Request $request, Checkout $checkout): RedirectResponse
    {
        $orderId = $request->query('token');

        $outcome = is_string($orderId)
            ? $checkout->finalize($orderId, (int) $request->user()->id)
            : ['result' => Checkout::EXPIRED, 'tour_id' => null, 'capture_id' => null];

        $backToTour = fn (string $message) => redirect()->route('bookings.create', $outcome['tour_id'])->withErrors(['action' => $message]);

        return match ($outcome['result']) {
            Checkout::BOOKED => redirect()->route('dashboard')->with('status', 'Payment received. Your booking request was sent to the guide.'),
            Checkout::PAYMENT_FAILED => $backToTour('PayPal did not complete the payment. Nothing was charged.'),
            Checkout::SLOT_TAKEN_REFUNDED => $backToTour('That time was just booked by someone else. Your payment was refunded; please pick another time.'),
            Checkout::SLOT_TAKEN_REFUND_FAILED => $backToTour('That time was just booked by someone else and the automatic refund failed. Please contact support with reference '.$outcome['capture_id'].'.'),
            // Already handled (for example by the webhook) or never existed.
            default => redirect()->route('dashboard')->withErrors(['action' => 'This checkout was already processed or has expired. Check your bookings below.']),
        };
    }

    public function paypalCancel(Request $request, int $tour): RedirectResponse
    {
        if (is_string($request->query('token'))) {
            DB::table('pending_checkouts')
                ->where('order_id', $request->query('token'))
                ->where('user_id', $request->user()->id)
                ->delete();
        }

        return redirect()->route('bookings.create', $tour)->withErrors(['action' => 'Payment cancelled. Nothing was charged.']);
    }

    /**
     * PayPal calls this server-to-server. It finishes bookings of travelers who paid
     * but never came back to the site, and records refunds made in the PayPal dashboard.
     */
    public function paypalWebhook(Request $request, PayPal $paypal, Checkout $checkout): Response
    {
        $event = $request->json()->all();

        $verified = $paypal->verifyWebhook([
            'paypal-auth-algo'         => $request->header('paypal-auth-algo'),
            'paypal-cert-url'          => $request->header('paypal-cert-url'),
            'paypal-transmission-id'   => $request->header('paypal-transmission-id'),
            'paypal-transmission-sig'  => $request->header('paypal-transmission-sig'),
            'paypal-transmission-time' => $request->header('paypal-transmission-time'),
        ], $event);

        if (! $verified) {
            return response('Invalid signature.', 400);
        }

        $type = $event['event_type'] ?? null;
        $resource = $event['resource'] ?? [];

        if ($type === 'CHECKOUT.ORDER.APPROVED' && is_string($resource['id'] ?? null)) {
            $checkout->finalize($resource['id']);
        }

        if ($type === 'PAYMENT.CAPTURE.REFUNDED') {
            // The refund points back at its capture through a link with rel "up".
            $up = collect($resource['links'] ?? [])->firstWhere('rel', 'up')['href'] ?? '';
            $captureId = preg_match('#/captures/([A-Za-z0-9]+)#', (string) $up, $m) ? $m[1] : null;

            $payment = $captureId
                ? DB::table('payments')->where('provider', 'paypal')->where('provider_ref', $captureId)->first()
                : null;

            // "Refunded so far" for this capture, as PayPal reports it on the refund event.
            $refunded = (float) ($resource['seller_payable_breakdown']['total_refunded_amount']['value']
                ?? $resource['amount']['value'] ?? 0);

            if ($payment && $payment->status !== 'refunded' && $refunded >= (float) $payment->amount - 0.01) {
                DB::transaction(function () use ($payment) {
                    DB::table('payments')->where('id', $payment->id)->update(['status' => 'refunded', 'updated_at' => now()]);
                    DB::table('bookings')->where('id', $payment->booking_id)
                        ->whereNotIn('status', ['cancelled', 'refunded'])
                        ->update(['status' => 'refunded', 'updated_at' => now()]);
                });
            } elseif ($payment && $payment->status !== 'refunded') {
                // A partial refund (e.g. a PayPal dispute settled in part) must not wipe out the whole
                // booking. Hold the guide's money if it is not released yet, and leave it to an admin.
                DB::table('bookings')->where('id', $payment->booking_id)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->update(['status' => 'disputed', 'updated_at' => now()]);

                Log::warning('Partial PayPal refund needs an admin decision', [
                    'booking'  => $payment->booking_id,
                    'refunded' => $refunded,
                    'paid'     => (float) $payment->amount,
                ]);
            }
        }

        return response('OK');
    }

    /* ---------- Helpers ---------- */

    private function bookableTour(int $id): object
    {
        $tour = DB::table('tours')
            ->join('guide_data', 'guide_data.id', '=', 'tours.guide_id')
            ->join('users', 'users.id', '=', 'guide_data.user_id')
            ->leftJoin('cities', 'cities.id', '=', 'tours.city_id')
            ->where('tours.id', $id)
            ->where('tours.status', 'active')
            ->where('guide_data.is_active', true)
            ->where('users.status', 'active')
            ->select('tours.*', 'users.id as guide_user_id', 'users.name as guide_name', 'users.avatar_url as guide_avatar', 'cities.name as city_name')
            ->first();

        abort_if($tour === null, 404);

        return $tour;
    }

    private function freeSlots(int $guideId)
    {
        return DB::table('availability_slots')
            ->where('guide_id', $guideId)
            ->where('is_booked', false)
            ->where('date', '>', now()->toDateString()) // at least one day ahead
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(60)
            ->get();
    }

    /** Tours are priced per booking: hourly rate × duration. */
    private function total(object $tour): float
    {
        return round((float) $tour->price_per_hour * (int) $tour->duration_minutes / 60, 2);
    }

    private function maxGuests(object $tour): int
    {
        $platformMax = (int) (DB::table('settings')->where('key', 'max_guests_per_booking')->value('value') ?? 20);

        return max(1, min((int) $tour->max_group_size, $platformMax));
    }
}

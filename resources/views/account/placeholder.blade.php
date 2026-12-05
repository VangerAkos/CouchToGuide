@extends('layouts.app', ['title' => 'My account'])

@section('content')
    @php
        $db = app('db');
        $bookings = $db->table('bookings')
            ->join('guide_data', 'guide_data.id', '=', 'bookings.guide_id')
            ->join('users as guides', 'guides.id', '=', 'guide_data.user_id')
            ->leftJoin('tours', 'tours.id', '=', 'bookings.tour_id')
            ->leftJoin('venues_events', 'venues_events.id', '=', 'bookings.venue_event_id')
            ->leftJoin('payments', 'payments.booking_id', '=', 'bookings.id')
            ->where('bookings.traveler_id', auth()->id())
            ->select(
                'bookings.*',
                'guides.name as guide_name',
                'tours.title as tour_title',
                'venues_events.name as venue_event_name',
                'payments.status as payment_status'
            )
            ->selectSub(
                $db->table('reviews')->selectRaw('COUNT(*)')->whereColumn('reviews.booking_id', 'bookings.id'),
                'review_count'
            )
            ->orderByDesc('bookings.booking_date')
            ->orderByDesc('bookings.id')
            ->paginate(10);
        $paymentLabels = ['paid' => 'Paid', 'refunded' => 'Refunded', 'failed' => 'Failed'];
    @endphp

    <section class="container-page py-14">
        <p class="eyebrow">My account</p>
        <h1 class="section-title">Welcome, {{ auth()->user()->name }}</h1>

        @if (session('status'))
            <x-ui.alert variant="success" class="mt-6">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="error" class="mt-6">{{ $errors->first() }}</x-ui.alert>
        @endif

        <h2 class="mt-10 text-2xl font-light">My bookings</h2>

        @if ($bookings->isEmpty())
            <div class="mt-6 border border-ink-border bg-cream-1 px-4 py-12 text-center">
                <p class="text-sm text-ink/60">You have no bookings yet.</p>
                <x-ui.button :href="route('search')" class="mt-5">Explore guides</x-ui.button>
            </div>
        @else
            <div class="mt-6 overflow-x-auto border border-ink-border bg-cream-1">
                <table class="w-full min-w-[720px] text-left text-sm lg:min-w-0">
                    <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-medium">Tour</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Guide</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Date</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Guests</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Total</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3.5 font-medium">Payment</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            <tr class="border-b border-ink-border last:border-b-0">
                                <td class="max-w-[220px] px-4 py-3.5 align-middle text-[13px] leading-snug">{{ $booking->tour_title ?? $booking->venue_event_name ?? 'Custom booking' }}</td>
                                <td class="px-4 py-3.5 align-middle text-[13px]">{{ $booking->guide_name }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ substr((string) $booking->booking_date, 0, 10) }} · {{ substr((string) $booking->start_time, 0, 5) }}</td>
                                <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $booking->guests }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ number_format((float) $booking->price_total, 2) }} {{ $booking->currency }}</td>
                                <td class="px-4 py-3.5 align-middle">
                                    @if ($booking->status === 'pending')
                                        <x-guide.status-badge :status="$booking->status">Waiting for guide</x-guide.status-badge>
                                    @else
                                        <x-guide.status-badge :status="$booking->status" />
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-middle text-[13px]">
                                    @if (isset($paymentLabels[$booking->payment_status ?? '']))
                                        {{ $paymentLabels[$booking->payment_status] }}
                                    @else
                                        <span class="text-ink/40" aria-label="No payment">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right align-middle">
                                    @php
                                        $canCancel = \App\Http\Controllers\TravelerController::canCancel($booking);
                                        $canDispute = \App\Http\Controllers\TravelerController::canDispute($booking);
                                        $canReview = $booking->status === 'completed' && (int) $booking->review_count === 0;
                                        $field = 'w-full border border-ink-border-strong bg-cream-canvas px-3 py-2 text-[13px] focus:border-ink focus:outline-none';
                                    @endphp

                                    @if ($canCancel)
                                        <form method="POST" action="{{ route('traveler.bookings.cancel', $booking->id) }}">
                                            @csrf
                                            <x-ui.button type="submit" size="sm" variant="outline">Cancel booking</x-ui.button>
                                        </form>
                                    @elseif ($canDispute)
                                        <details class="flex flex-col text-left">
                                            <summary class="ml-auto inline-flex min-h-9 w-fit cursor-pointer list-none items-center justify-center whitespace-nowrap rounded-full border border-ink-border-strong px-4 py-2 text-sm font-medium transition-colors hover:bg-cream-4">Report a problem</summary>
                                            <form method="POST" action="{{ route('traveler.bookings.dispute', $booking->id) }}" class="mt-2 w-56 space-y-2">
                                                @csrf
                                                <label for="dispute-{{ $booking->id }}" class="sr-only">What went wrong?</label>
                                                <textarea id="dispute-{{ $booking->id }}" name="reason" rows="3" required minlength="10" maxlength="1000" placeholder="What went wrong? For example: the guide did not show up." class="{{ $field }}"></textarea>
                                                <x-ui.button type="submit" size="sm">Send report</x-ui.button>
                                            </form>
                                        </details>
                                    @elseif ($canReview)
                                        <details class="flex flex-col text-left">
                                            <summary class="ml-auto inline-flex min-h-9 w-fit cursor-pointer list-none items-center justify-center whitespace-nowrap rounded-full border border-ink-border-strong px-4 py-2 text-sm font-medium transition-colors hover:bg-cream-4">Leave a review</summary>
                                            <form method="POST" action="{{ route('traveler.bookings.review', $booking->id) }}" class="mt-2 w-56 space-y-2">
                                                @csrf
                                                <label for="rating-{{ $booking->id }}" class="sr-only">Rating</label>
                                                <select id="rating-{{ $booking->id }}" name="rating" required class="{{ $field }}">
                                                    @foreach ([5, 4, 3, 2, 1] as $stars)
                                                        <option value="{{ $stars }}">{{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}</option>
                                                    @endforeach
                                                </select>
                                                <label for="comment-{{ $booking->id }}" class="sr-only">Comment</label>
                                                <textarea id="comment-{{ $booking->id }}" name="comment" rows="3" maxlength="2000" placeholder="How was the tour? (optional)" class="{{ $field }}"></textarea>
                                                <x-ui.button type="submit" size="sm">Post review</x-ui.button>
                                            </form>
                                        </details>
                                    @elseif ($booking->status === 'completed')
                                        <span class="text-[12px] text-ink/55">Reviewed</span>
                                    @else
                                        <span class="text-ink/40" aria-label="No actions">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('guide.partials.pager', ['paginator' => $bookings])
        @endif

        <x-ui.card tone="tone1" :padded="false" class="mt-10 p-6">
            <h2 class="text-lg font-light">Want to host tours?</h2>
            <p class="mt-1.5 text-sm text-ink/75">Share your city with travelers: apply to become a verified guide and our team will review your application.</p>
            <x-ui.button :href="route('guide.apply')" variant="outline" class="mt-4">Become a guide</x-ui.button>
        </x-ui.card>
    </section>
@endsection

@php
    // Money is held until 24 hours after a tour ends, then lands in the guide's balance automatically.
    $holdHours = \App\Services\PayoutReleaser::HOLD_HOURS;
    $balance = app(\App\Services\PayoutReleaser::class)->balance((int) $guide->id);

    $pendingNet = $balance['pending'];
    $available = $balance['available'];

    $onItsWay = (float) $db->table('payouts')
        ->where('guide_id', $guide->id)
        ->whereIn('status', ['requested', 'approved'])
        ->sum('amount');

    $paidTotal = (float) $db->table('payouts')->where('guide_id', $guide->id)->where('status', 'paid')->sum('amount');
    $minPayout = (float) ($db->table('settings')->where('key', 'min_payout_amount')->value('value') ?? 0);

    $payouts = $db->table('payouts')
        ->where('guide_id', $guide->id)
        ->orderByDesc('requested_at')
        ->orderByDesc('id')
        ->paginate(10)
        ->withQueryString();

    $ibanMasked = null;
    if (! empty($guide->payout_iban)) {
        try {
            $iban = \Illuminate\Support\Facades\Crypt::decryptString($guide->payout_iban);
            $ibanMasked = substr($iban, 0, 4).' •••• '.substr($iban, -4);
        } catch (\Throwable) {
            $ibanMasked = null;
        }
    }

    $canWithdraw = $ibanMasked !== null && $available > 0 && $available >= $minPayout;
@endphp

<x-guide.page-heading eyebrow="Finances" heading="Earnings & Payouts" />

<x-ui.card :padded="false" class="mt-6 p-6">
    <div class="flex flex-wrap items-start justify-between gap-6">
        <div class="flex flex-wrap gap-x-12 gap-y-5">
            <div>
                <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Available balance</p>
                <p class="mt-1 text-3xl font-light tabular-nums">{{ $money($available) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Pending clearance</p>
                <p class="mt-1 text-3xl font-light tabular-nums text-ink/55">{{ $money($pendingNet) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Being withdrawn</p>
                <p class="mt-1 text-3xl font-light tabular-nums text-ink/55">{{ $money($onItsWay) }}</p>
            </div>
        </div>

        @if ($canWithdraw)
            <form method="POST" action="{{ route('guide.withdraw') }}" class="flex items-end gap-2">
                @csrf
                <div>
                    <label for="withdraw-amount" class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Amount ({{ $currency }})</label>
                    <input id="withdraw-amount" type="number" name="amount" value="{{ old('amount', number_format($available, 2, '.', '')) }}" min="{{ number_format(max(0.01, $minPayout), 2, '.', '') }}" max="{{ number_format($available, 2, '.', '') }}" step="0.01" required class="mt-2 w-32 border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] tabular-nums focus:border-ink focus:outline-none">
                </div>
                <x-ui.button type="submit">Withdraw</x-ui.button>
            </form>
        @else
            <x-ui.button disabled>Withdraw</x-ui.button>
        @endif
    </div>

    <div class="mt-5 border-t border-ink-border pt-4 text-[11px] leading-relaxed text-ink/65">
        <p>Each payment is held for {{ $holdHours }} hours after the tour ends and then lands in your available balance automatically. Withdraw it to your bank account whenever you like.</p>
        @if ($available < 0)
            <p class="mt-1">A booking was refunded after you had withdrawn it, so {{ $money(abs($available)) }} will be covered by your next earnings.</p>
        @elseif (! $ibanMasked)
            <p class="mt-1"><a href="{{ $tabUrl('settings') }}" class="link-underline font-medium text-ink">Add a payout bank account</a> to be able to withdraw.</p>
        @elseif ($available < $minPayout)
            <p class="mt-1">The minimum withdrawal is {{ $money($minPayout) }}.</p>
        @endif
        @if ($ibanMasked)
            <p class="mt-1">Withdrawals go to {{ $ibanMasked }}. Paid out so far: {{ $money($paidTotal) }}.</p>
        @endif
    </div>
</x-ui.card>

<h2 class="mt-10 text-base font-normal">Withdrawal history</h2>

<div class="mt-4 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Requested</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Reference</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Paid on</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Amount</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payouts as $payout)
                @php $requestedAt = \Illuminate\Support\Carbon::parse($payout->requested_at); @endphp
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 text-[13px] tabular-nums">{{ $requestedAt->toDateString() }}</td>
                    <td class="px-4 py-3.5 text-[13px] tabular-nums">PO-{{ $requestedAt->format('Y') }}-{{ str_pad((string) $payout->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-4 py-3.5 text-[13px] tabular-nums">{{ $payout->paid_at ? \Illuminate\Support\Carbon::parse($payout->paid_at)->toDateString() : '—' }}</td>
                    <td class="px-4 py-3.5 text-right text-[13px] tabular-nums">{{ $money($payout->amount, $payout->currency) }}</td>
                    <td class="px-4 py-3.5"><x-guide.status-badge :status="$payout->status" /></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-12 text-center text-sm text-ink/60">No withdrawals yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('guide.partials.pager', ['paginator' => $payouts])

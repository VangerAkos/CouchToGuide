@php
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\Crypt;

    $yearStart = $now->copy()->startOfYear()->toDateString();
    $yearEnd = $now->copy()->endOfYear()->toDateString();

    $ytd = $db->table('bookings')
        ->whereIn('status', ['confirmed', 'completed'])
        ->where('booking_date', '>=', $yearStart)
        ->where('booking_date', '<=', $yearEnd)
        ->selectRaw('COALESCE(SUM(price_total), 0) as gross, COALESCE(SUM(commission_amount), 0) as commission')
        ->first();

    $ratePercent = rtrim(rtrim(number_format($commissionRate * 100, 2, '.', ''), '0'), '.');
    if ($ratePercent === '') {
        $ratePercent = '0';
    }

    $payouts = $db->table('payouts')
        ->join('guide_data', 'guide_data.id', '=', 'payouts.guide_id')
        ->join('users', 'users.id', '=', 'guide_data.user_id')
        ->leftJoin('cities', 'cities.id', '=', 'guide_data.city_id')
        ->orderByRaw("CASE payouts.status WHEN 'requested' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
        ->orderByDesc('payouts.requested_at')
        ->orderByDesc('payouts.id')
        ->select([
            'payouts.id',
            'payouts.amount',
            'payouts.currency',
            'payouts.status',
            'payouts.requested_at',
            'guide_data.payout_iban',
            'users.name as guide_name',
            'cities.name as city_name',
        ])
        ->paginate(15)
        ->withQueryString();

    $maskIban = function (?string $encrypted): ?string {
        if (empty($encrypted)) {
            return null;
        }
        try {
            $iban = Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }

        return $iban === '' ? null : substr($iban, 0, 4).' •••• '.substr($iban, -4);
    };

    $statLabel = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
@endphp

<x-guide.page-heading eyebrow="Treasury" heading="Payments & Payouts" />

<div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
    <x-ui.card :padded="false" class="p-5">
        <p class="{{ $statLabel }}">Gross volume</p>
        <p class="mt-2 text-3xl font-light tabular-nums">{{ $money($ytd->gross) }}</p>
        <p class="mt-1 text-[11px] text-ink/60">Year to date</p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <p class="{{ $statLabel }}">Commission earned</p>
        <p class="mt-2 text-3xl font-light tabular-nums">{{ $money($ytd->commission) }}</p>
        <p class="mt-1 text-[11px] text-ink/60">Current rate: {{ $ratePercent }}%</p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <p class="{{ $statLabel }}">Commission rate (%)</p>
        @if ($isSuper)
            <form method="POST" action="{{ route('admin.commission.update') }}" class="mt-2 flex items-center gap-2">
                @csrf
                <label for="commission-rate" class="sr-only">Commission rate in percent</label>
                <input id="commission-rate" type="number" name="rate" min="0" max="50" step="0.1" value="{{ old('rate', $ratePercent) }}" required class="w-24 border border-ink-border-strong bg-cream-canvas px-3 py-2 text-[13px] tabular-nums focus:border-ink focus:outline-none">
                <x-ui.button type="submit" size="sm">Update</x-ui.button>
            </form>
            @error('rate')
                <p class="mt-1.5 text-[12px] font-medium text-ink">{{ $message }}</p>
            @enderror
        @else
            <p class="mt-2 text-3xl font-light tabular-nums">{{ $ratePercent }}%</p>
            <p class="mt-1 text-[11px] text-ink/60">Only super admins can change this.</p>
        @endif
    </x-ui.card>
</div>

<div class="mt-10 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="text-base font-normal">Payout queue</h2>
        <p class="mt-1 max-w-xl text-[11px] leading-relaxed text-ink/60">Payments stay on hold until {{ \App\Services\PayoutReleaser::HOLD_HOURS }} hours after a tour ends, then move into the guide's balance automatically (checked every hour). Guides withdraw from their balance without needing approval; each withdrawal appears here so you can send the bank transfer and mark it paid.</p>
    </div>
    <form method="POST" action="{{ route('admin.payouts.release') }}">
        @csrf
        <x-ui.button type="submit" size="sm" variant="outline">Clear finished tours now</x-ui.button>
    </form>
</div>

<div class="mt-4 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[820px] lg:min-w-0 text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Guide</th>
                <th scope="col" class="px-4 py-3.5 font-medium">City</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Requested</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Bank</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Amount</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payouts as $payout)
                @php $masked = $maskIban($payout->payout_iban); @endphp
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 align-middle text-[13px]">{{ $payout->guide_name }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px]">{{ $payout->city_name ?? '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ Carbon::parse($payout->requested_at)->toDateString() }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">
                        @if ($masked)
                            {{ $masked }}
                        @else
                            <span class="text-ink/55">No bank account</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right align-middle text-[13px] tabular-nums">{{ $money($payout->amount, $payout->currency) }}</td>
                    <td class="px-4 py-3.5 align-middle"><x-guide.status-badge :status="$payout->status" /></td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        @if ($payout->status === 'requested' || $payout->status === 'approved')
                            <div class="flex justify-end gap-2">
                                <form method="POST" action="{{ route('admin.payouts.status', $payout->id) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $payout->status === 'requested' ? 'approved' : 'paid' }}">
                                    <x-ui.button type="submit" size="sm">{{ $payout->status === 'requested' ? 'Approve' : 'Mark paid' }}</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('admin.payouts.status', $payout->id) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="rejected">
                                    <x-ui.button type="submit" size="sm" variant="outline">Reject</x-ui.button>
                                </form>
                            </div>
                        @elseif ($payout->status === 'paid')
                            <span class="text-[12px] text-ink/55">Settled</span>
                        @else
                            <span class="text-ink/40" aria-label="No actions">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center text-sm text-ink/60">No payout requests yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('guide.partials.pager', ['paginator' => $payouts])

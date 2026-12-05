@php
    $counted = ['confirmed', 'completed']; // bookings that count as revenue

    $totalBookings = $db->table('bookings')->count();

    $last30 = $db->table('bookings')->where('created_at', '>=', $now->copy()->subDays(30))->count();
    $prev30 = $db->table('bookings')
        ->where('created_at', '>=', $now->copy()->subDays(60))
        ->where('created_at', '<', $now->copy()->subDays(30))
        ->count();
    $bookingChange = $prev30 > 0 ? round(($last30 - $prev30) / $prev30 * 100) : null;

    $totals = $db->table('bookings')
        ->whereIn('status', $counted)
        ->selectRaw('COALESCE(SUM(price_total), 0) as revenue, COALESCE(SUM(commission_amount), 0) as commission')
        ->first();

    $activeGuides = $db->table('guide_data')->where('is_active', true)->count();
    $guideCities = $db->table('guide_data')->where('is_active', true)->whereNotNull('city_id')->distinct()->count('city_id');

    $newTravelers = $db->table('users')
        ->where('role', \App\Models\User::ROLE_USER)
        ->where('created_at', '>=', $now->copy()->startOfMonth())
        ->count();

    $openReports = $db->table('reports')->where('status', 'open')->count();
    $openTickets = $db->table('support_tickets')->where('status', 'open')->count();

    // Bookings per month (by tour date), last 6 months.
    $months = collect(range(5, 0))->map(fn (int $back) => $now->copy()->startOfMonth()->subMonthsNoOverflow($back));

    $perMonth = $db->table('bookings')
        ->whereBetween('booking_date', [$months->first()->toDateString(), $now->copy()->endOfMonth()->toDateString()])
        ->whereNotIn('status', ['cancelled'])
        ->pluck('booking_date')
        ->countBy(fn ($date) => substr((string) $date, 0, 7));

    $series = $months->map(fn ($month) => [
        'label' => $month->format('M'),
        'value' => (int) ($perMonth[$month->format('Y-m')] ?? 0),
    ])->values();

    // Line chart geometry (SVG user units).
    $chartW = 600;
    $chartH = 180;
    $padX = 30;
    $padTop = 28;
    $padBottom = 12;
    $seriesMax = max(1, $series->max('value'));
    $stepX = ($chartW - 2 * $padX) / max(1, $series->count() - 1);

    $points = $series->map(fn ($point, $i) => [
        'x' => round($padX + $i * $stepX, 1),
        'y' => round($padTop + ($chartH - $padTop - $padBottom) * (1 - $point['value'] / $seriesMax), 1),
    ] + $point);

    // Bookings per city (the city the guide works in).
    $topCities = $db->table('bookings')
        ->join('guide_data', 'guide_data.id', '=', 'bookings.guide_id')
        ->join('cities', 'cities.id', '=', 'guide_data.city_id')
        ->whereNotIn('bookings.status', ['cancelled'])
        ->groupBy('cities.id', 'cities.name')
        ->selectRaw('cities.name, COUNT(*) as total')
        ->orderByDesc('total')
        ->orderBy('cities.name')
        ->limit(6)
        ->get();
    $cityMax = max(1, (int) $topCities->max('total'));

    $pendingApplications = $db->table('guide_applications')->whereIn('status', ['pending', 'info_requested'])->count();
    $queuedPayouts = $db->table('payouts')->whereIn('status', ['requested', 'approved']);
    $queuedPayoutCount = (clone $queuedPayouts)->count();
    $queuedPayoutSum = (float) (clone $queuedPayouts)->sum('amount');
    $flaggedReviews = $db->table('reviews')->where('is_flagged', true)->where('status', 'visible')->count();
    $disputed = $db->table('bookings')->where('status', 'disputed')->count();

    $plural = fn (int $n, string $word) => $n.' '.\Illuminate\Support\Str::plural($word, $n);
    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/70';
@endphp

<x-guide.page-heading eyebrow="Marketplace overview" heading="Operations summary" />

<div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="{{ $label }}">Total bookings</p>
            <x-icon name="calendar" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ number_format($totalBookings) }}</p>
        <p class="mt-1 text-xs text-ink/65">
            @if ($bookingChange !== null)
                {{ $bookingChange >= 0 ? '+' : '' }}{{ $bookingChange }}% over last 30 days
            @else
                {{ $plural($last30, 'booking') }} in the last 30 days
            @endif
        </p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="{{ $label }}">Revenue</p>
            <x-icon name="euro" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ $money($totals->revenue) }}</p>
        <p class="mt-1 text-xs text-ink/65">Gross marketplace volume</p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="{{ $label }}">Commission earned</p>
            <x-icon name="trending-up" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ $money($totals->commission) }}</p>
        <p class="mt-1 text-xs text-ink/65">Current platform rate {{ rtrim(rtrim(number_format($commissionRate * 100, 2), '0'), '.') }}%</p>
    </x-ui.card>

    <x-ui.card tone="tone4" :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="{{ $label }}">Active guides</p>
            <x-icon name="user-check" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ number_format($activeGuides) }}</p>
        <p class="mt-1 text-xs text-ink/65">Across {{ $plural($guideCities, 'city') }}</p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="{{ $label }}">New travelers</p>
            <x-icon name="users" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ number_format($newTravelers) }}</p>
        <p class="mt-1 text-xs text-ink/65">Joined in {{ $now->format('F Y') }}</p>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between">
            <p class="{{ $label }}">Open reports</p>
            <x-icon name="flag" class="h-3.5 w-3.5 text-ink/60" />
        </div>
        <p class="mt-4 text-2xl font-light tabular-nums">{{ number_format($openReports) }}</p>
        <p class="mt-1 text-xs text-ink/65">{{ $plural($openTickets, 'open support ticket') }}</p>
    </x-ui.card>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.45fr_1fr]">
    <x-ui.card :padded="false" class="p-5">
        <div class="flex items-start justify-between gap-4 border-b border-ink-border pb-4">
            <div>
                <p class="{{ $label }}">6-month trend</p>
                <h2 class="mt-1 text-base font-normal">Bookings over time</h2>
            </div>
            <p class="whitespace-nowrap pt-4 text-xs font-medium tabular-nums">{{ $series->last()['value'] }} in {{ $series->last()['label'] }}</p>
        </div>

        <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="mt-4 w-full text-ink" role="img" aria-label="Bookings per month: {{ $series->map(fn ($p) => $p['label'].' '.$p['value'])->implode(', ') }}">
            <line x1="{{ $padX }}" x2="{{ $chartW - $padX }}" y1="{{ $chartH - $padBottom }}" y2="{{ $chartH - $padBottom }}" stroke="currentColor" stroke-opacity="0.12" />
            <polyline fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="{{ $points->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ') }}" />
            @foreach ($points as $point)
                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" class="fill-cream-1" stroke="currentColor" stroke-width="2" />
                <text x="{{ $point['x'] }}" y="{{ $point['y'] - 11 }}" text-anchor="middle" class="fill-ink text-[11px] tabular-nums">{{ $point['value'] }}</text>
            @endforeach
        </svg>
        <div class="grid grid-cols-6 border-t border-ink-border pt-2">
            @foreach ($series as $point)
                <span class="text-center text-[10px] text-ink/65">{{ $point['label'] }}</span>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card :padded="false" class="p-5">
        <div class="border-b border-ink-border pb-4">
            <p class="{{ $label }}">City volume</p>
            <h2 class="mt-1 text-base font-normal">Top cities</h2>
        </div>

        @forelse ($topCities as $city)
            <div class="mt-4">
                <div class="flex items-baseline justify-between gap-3 text-[11px]">
                    <span>{{ $city->name }}</span>
                    <span class="tabular-nums text-ink/65">{{ $plural((int) $city->total, 'booking') }}</span>
                </div>
                <div class="mt-1.5 h-1.5 w-full bg-cream-4">
                    <div class="h-full bg-ink" style="width: {{ round($city->total / $cityMax * 100, 1) }}%"></div>
                </div>
            </div>
        @empty
            <p class="py-10 text-center text-sm text-ink/60">No bookings yet.</p>
        @endforelse
    </x-ui.card>
</div>

<x-ui.card :padded="false" class="mt-6 p-5">
    <h2 class="flex items-center gap-2 border-b border-ink-border pb-4 text-base font-normal">
        <x-icon name="alert-circle" class="h-4 w-4" /> Needs attention
    </h2>

    @php
        $attention = collect([
            [
                'show' => $pendingApplications > 0,
                'title' => $plural($pendingApplications, 'guide application').' waiting for a decision',
                'note' => 'Pending and info-requested applications',
                'action' => 'Review applications',
                'url' => $tabUrl('applications'),
            ],
            [
                'show' => $queuedPayoutCount > 0,
                'title' => $plural($queuedPayoutCount, 'guide payout').' queued',
                'note' => 'Total '.$money($queuedPayoutSum).' awaiting settlement',
                'action' => 'Open payout queue',
                'url' => $tabUrl('payments'),
            ],
            [
                'show' => $flaggedReviews + $openReports > 0,
                'title' => $plural($flaggedReviews, 'flagged review').' & '.$plural($openReports, 'open report'),
                'note' => 'Comment moderation pending',
                'action' => 'Moderate queue',
                'url' => $tabUrl('reviews'),
            ],
            [
                'show' => $openTickets > 0,
                'title' => $plural($openTickets, 'open support ticket'),
                'note' => 'Waiting for a reply from the team',
                'action' => 'Open helpdesk',
                'url' => $tabUrl('tickets'),
            ],
            [
                'show' => $disputed > 0,
                'title' => $plural($disputed, 'disputed booking'),
                'note' => 'Resolve or refund',
                'action' => 'View disputes',
                'url' => $tabUrl('bookings', ['status' => 'disputed']),
            ],
        ])->where('show', true);
    @endphp

    @forelse ($attention as $item)
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-border py-4 last:border-b-0 last:pb-0">
            <div>
                <p class="text-[13px]">{{ $item['title'] }}</p>
                <p class="text-[11px] text-ink/60">{{ $item['note'] }}</p>
            </div>
            <x-ui.button size="sm" variant="outline" :href="$item['url']">{{ $item['action'] }}</x-ui.button>
        </div>
    @empty
        <p class="py-8 text-center text-sm text-ink/60">Nothing needs your attention right now.</p>
    @endforelse
</x-ui.card>

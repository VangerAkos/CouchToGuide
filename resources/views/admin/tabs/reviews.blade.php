@php
    use Illuminate\Support\Carbon;

    $flagged = $db->table('reviews')
        ->join('users as travelers', 'travelers.id', '=', 'reviews.traveler_id')
        ->join('guide_data', 'guide_data.id', '=', 'reviews.guide_id')
        ->join('users as guide_users', 'guide_users.id', '=', 'guide_data.user_id')
        ->leftJoin('cities', 'cities.id', '=', 'guide_data.city_id')
        ->where('reviews.is_flagged', true)
        ->where('reviews.status', 'visible')
        ->orderByDesc('reviews.created_at')
        ->orderByDesc('reviews.id')
        ->get([
            'reviews.id',
            'reviews.rating',
            'reviews.comment',
            'reviews.created_at',
            'travelers.name as traveler_name',
            'guide_users.name as guide_name',
            'cities.name as city_name',
        ]);

    // Reasons of open reports pointing at each flagged review.
    $reasonsByReview = [];
    if ($flagged->isNotEmpty()) {
        $db->table('reports')
            ->where('target_type', 'review')
            ->where('status', 'open')
            ->whereIn('target_id', $flagged->pluck('id')->all())
            ->orderBy('id')
            ->get(['target_id', 'reason'])
            ->each(function ($row) use (&$reasonsByReview) {
                $reasonsByReview[$row->target_id][] = $row->reason;
            });
    }

    $reports = $db->table('reports')
        ->join('users as reporters', 'reporters.id', '=', 'reports.reporter_id')
        ->where('reports.status', 'open')
        ->where('reports.target_type', '!=', 'review')
        ->orderByDesc('reports.created_at')
        ->orderByDesc('reports.id')
        ->select([
            'reports.id',
            'reports.target_type',
            'reports.target_id',
            'reports.reason',
            'reports.created_at',
            'reporters.name as reporter_name',
        ])
        ->paginate(15)
        ->withQueryString();

    // Cheap human labels for the targets on this page.
    $guideIds = $reports->where('target_type', 'guide')->pluck('target_id')->unique()->all();
    $tourIds = $reports->where('target_type', 'tour')->pluck('target_id')->unique()->all();

    $guideNames = $guideIds === [] ? collect() : $db->table('guide_data')
        ->join('users', 'users.id', '=', 'guide_data.user_id')
        ->whereIn('guide_data.id', $guideIds)
        ->pluck('users.name', 'guide_data.id');
    $tourTitles = $tourIds === [] ? collect() : $db->table('tours')->whereIn('id', $tourIds)->pluck('title', 'id');
@endphp

<x-guide.page-heading eyebrow="Moderation" heading="Reviews & Reports" />

<h2 class="mt-8 text-base font-normal">Flagged reviews</h2>

<div class="mt-4 space-y-4">
    @forelse ($flagged as $review)
        @php $reasons = $reasonsByReview[$review->id] ?? []; @endphp
        <x-ui.card :padded="false" class="p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center rounded-full border border-ink-border-strong bg-cream-2 px-2.5 py-0.5 text-[11px] font-medium">Flagged</span>
                        <x-guide.stars :rating="(int) $review->rating" />
                    </div>
                    <p class="mt-2 text-[12px] text-ink/65">{{ $reasons !== [] ? implode(' · ', $reasons) : 'Flagged automatically' }}</p>

                    @if (filled($review->comment))
                        <p class="mt-3 whitespace-pre-line text-[14px] leading-relaxed">“{{ $review->comment }}”</p>
                    @else
                        <p class="mt-3 text-[13px] italic text-ink/55">No written comment</p>
                    @endif

                    <p class="mt-3 text-[11px] text-ink/60">
                        By {{ $review->traveler_name }} · Guide: {{ $review->guide_name }} ({{ $review->city_name ?? '—' }}) · {{ Carbon::parse($review->created_at)->toDateString() }}
                    </p>
                </div>

                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.reviews.moderate', $review->id) }}">
                        @csrf
                        <input type="hidden" name="action" value="keep">
                        <x-ui.button type="submit" size="sm" variant="outline">Keep</x-ui.button>
                    </form>
                    <form method="POST" action="{{ route('admin.reviews.moderate', $review->id) }}">
                        @csrf
                        <input type="hidden" name="action" value="remove">
                        <x-ui.button type="submit" size="sm" variant="outline">Remove</x-ui.button>
                    </form>
                </div>
            </div>
        </x-ui.card>
    @empty
        <x-ui.card :padded="false" class="p-8 text-center text-sm text-ink/60">No flagged reviews. Nothing to moderate right now.</x-ui.card>
    @endforelse
</div>

<h2 class="mt-10 text-base font-normal">Open reports</h2>

<div class="mt-4 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[820px] lg:min-w-0 text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Reporter</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Target</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Reason</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Reported</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reports as $report)
                @php
                    $targetLabel = match ($report->target_type) {
                        'guide' => $guideNames[$report->target_id] ?? null,
                        'tour' => $tourTitles[$report->target_id] ?? null,
                        default => null,
                    };
                @endphp
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 align-middle text-[13px]">{{ $report->reporter_name }}</td>
                    <td class="px-4 py-3.5 align-middle">
                        <p class="text-[13px] tabular-nums">{{ ucfirst($report->target_type) }} #{{ $report->target_id }}</p>
                        <p class="text-[11px] text-ink/55">{{ $targetLabel ?? '—' }}</p>
                    </td>
                    <td class="max-w-[280px] px-4 py-3.5 align-middle text-[13px] leading-snug">{{ $report->reason }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ Carbon::parse($report->created_at)->toDateString() }}</td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        <div class="flex justify-end gap-2">
                            <form method="POST" action="{{ route('admin.reports.status', $report->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="resolved">
                                <x-ui.button type="submit" size="sm">Resolve</x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('admin.reports.status', $report->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="dismissed">
                                <x-ui.button type="submit" size="sm" variant="outline">Dismiss</x-ui.button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-12 text-center text-sm text-ink/60">No open reports.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('guide.partials.pager', ['paginator' => $reports])

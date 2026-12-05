@php
    use Illuminate\Support\Carbon;

    $filters = [
        'all' => 'All',
        'pending' => 'Pending',
        'info_requested' => 'Info requested',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    $statusParam = request()->query('status');
    $status = is_string($statusParam) && array_key_exists($statusParam, $filters) ? $statusParam : 'all';

    $applications = $db->table('guide_applications')
        ->join('users', 'users.id', '=', 'guide_applications.user_id')
        ->join('cities', 'cities.id', '=', 'guide_applications.city_id')
        ->when($status !== 'all', fn ($query) => $query->where('guide_applications.status', $status))
        ->orderByRaw("CASE guide_applications.status WHEN 'pending' THEN 0 WHEN 'info_requested' THEN 1 ELSE 2 END")
        ->orderByDesc('guide_applications.created_at')
        ->orderByDesc('guide_applications.id')
        ->select([
            'guide_applications.id',
            'guide_applications.user_id',
            'guide_applications.status',
            'guide_applications.created_at',
            'users.name as user_name',
            'users.email as user_email',
            'cities.name as city_name',
        ])
        ->paginate(15)
        ->withQueryString();

    // Languages come from the applicant's guide profile, if one exists.
    $languagesByUser = [];
    $userIds = $applications->pluck('user_id')->unique()->all();
    if ($userIds !== []) {
        $db->table('guide_data')
            ->join('guide_languages', 'guide_languages.guide_id', '=', 'guide_data.id')
            ->join('languages', 'languages.id', '=', 'guide_languages.language_id')
            ->whereIn('guide_data.user_id', $userIds)
            ->orderBy('languages.name')
            ->get(['guide_data.user_id', 'languages.name'])
            ->each(function ($row) use (&$languagesByUser) {
                $languagesByUser[$row->user_id][] = $row->name;
            });
    }

    $inspectParam = request()->query('inspect');
    $inspected = null;
    if (is_string($inspectParam) && ctype_digit($inspectParam)) {
        $inspected = $db->table('guide_applications')
            ->join('users', 'users.id', '=', 'guide_applications.user_id')
            ->join('cities', 'cities.id', '=', 'guide_applications.city_id')
            ->leftJoin('users as reviewers', 'reviewers.id', '=', 'guide_applications.reviewed_by')
            ->where('guide_applications.id', (int) $inspectParam)
            ->first([
                'guide_applications.*',
                'users.name as user_name',
                'users.email as user_email',
                'cities.name as city_name',
                'reviewers.name as reviewer_name',
            ]);
    }

    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
    $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
@endphp

<x-guide.page-heading eyebrow="Onboarding queue" heading="Guide Applications">
    @foreach ($filters as $key => $filterLabel)
        <a
            href="{{ $tabUrl('applications', array_filter(['status' => $key === 'all' ? null : $key])) }}"
            @class([
                'rounded-full border px-3 py-1 text-[11px] font-medium transition-colors',
                'border-ink bg-ink text-cream-canvas' => $status === $key,
                'border-ink-border-strong bg-cream-1 hover:bg-cream-4' => $status !== $key,
            ])
            @if ($status === $key) aria-current="true" @endif
        >{{ $filterLabel }}</a>
    @endforeach
</x-guide.page-heading>

<p class="mt-3 text-sm text-ink/70">Open an application to inspect the bio and sample tour.</p>

@if ($inspected)
    <x-ui.card :padded="false" class="mt-6 p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="{{ $label }}">Application #{{ $inspected->id }}</p>
                <h2 class="mt-1 text-xl font-light">{{ $inspected->user_name }}</h2>
                <p class="text-[12px] text-ink/60">{{ $inspected->user_email }}</p>
            </div>
            <div class="flex items-center gap-3">
                <x-guide.status-badge :status="$inspected->status">{{ $filters[$inspected->status] ?? ucfirst(str_replace('_', ' ', $inspected->status)) }}</x-guide.status-badge>
                <x-ui.button size="sm" variant="outline" :href="$tabUrl('applications')">Close</x-ui.button>
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="{{ $label }}">City</dt>
                <dd class="mt-1 text-[13px]">{{ $inspected->city_name }}</dd>
            </div>
            <div>
                <dt class="{{ $label }}">Submitted</dt>
                <dd class="mt-1 text-[13px] tabular-nums">{{ Carbon::parse($inspected->created_at)->toDateString() }}</dd>
            </div>
        </dl>

        <div class="mt-5">
            <p class="{{ $label }}">Bio</p>
            <p class="mt-1 whitespace-pre-line text-[13px] leading-relaxed">{{ $inspected->bio }}</p>
        </div>

        <div class="mt-5">
            <p class="{{ $label }}">Sample tour</p>
            <p class="mt-1 text-[14px]">{{ $inspected->sample_tour_title }}</p>
            <p class="mt-1 whitespace-pre-line text-[13px] leading-relaxed text-ink/80">{{ $inspected->sample_tour_description }}</p>
        </div>

        @if (filled($inspected->admin_note))
            <div class="mt-5">
                <p class="{{ $label }}">Admin note</p>
                <p class="mt-1 whitespace-pre-line text-[13px] leading-relaxed">{{ $inspected->admin_note }}</p>
            </div>
        @endif

        @if ($inspected->reviewed_at)
            <p class="mt-4 text-[12px] text-ink/60">
                Reviewed by {{ $inspected->reviewer_name ?? 'a former team member' }} on {{ Carbon::parse($inspected->reviewed_at)->toDateString() }}
            </p>
        @endif

        @if (in_array($inspected->status, ['pending', 'info_requested'], true))
            <form method="POST" action="{{ route('admin.applications.decide', $inspected->id) }}" class="mt-6 max-w-[640px] border-t border-ink-border pt-5">
                @csrf
                <label for="admin-note" class="{{ $label }}">Note to applicant</label>
                <textarea id="admin-note" name="admin_note" rows="4" maxlength="2000" class="{{ $input }} resize-y leading-relaxed">{{ old('admin_note') }}</textarea>
                <p class="mt-1.5 text-[11px] text-ink/60">Required when rejecting or asking for more info</p>
                @error('admin_note')
                    <p class="mt-1.5 text-[12px] font-medium text-ink">{{ $message }}</p>
                @enderror

                <div class="mt-4 flex flex-wrap gap-2">
                    <x-ui.button type="submit" name="decision" value="approve">Approve</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="request_info" variant="outline">Request info</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="reject" variant="outline">Reject</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
@endif

<div class="mt-6 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[820px] lg:min-w-0 text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Applicant</th>
                <th scope="col" class="px-4 py-3.5 font-medium">City</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Languages</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Submitted</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Details</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($applications as $application)
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 align-middle">
                        <p class="text-[13px]">{{ $application->user_name }}</p>
                        <p class="text-[11px] text-ink/55">{{ $application->user_email }}</p>
                    </td>
                    <td class="px-4 py-3.5 align-middle text-[13px]">{{ $application->city_name }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px]">
                        @if (! empty($languagesByUser[$application->user_id]))
                            {{ implode(', ', $languagesByUser[$application->user_id]) }}
                        @else
                            <span class="text-ink/40" aria-label="None listed">—</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ Carbon::parse($application->created_at)->toDateString() }}</td>
                    <td class="px-4 py-3.5 align-middle"><x-guide.status-badge :status="$application->status">{{ $filters[$application->status] ?? ucfirst($application->status) }}</x-guide.status-badge></td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        <x-ui.button size="sm" variant="outline" :href="$tabUrl('applications', array_filter(['status' => $status === 'all' ? null : $status, 'inspect' => $application->id]))">Inspect</x-ui.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center text-sm text-ink/60">No applications here yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('guide.partials.pager', ['paginator' => $applications])

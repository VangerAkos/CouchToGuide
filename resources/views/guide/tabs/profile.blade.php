@php
    $languages = $db->table('languages')->orderBy('name')->get();
    $spokenIds = $db->table('guide_languages')->where('guide_id', $guide->id)->pluck('language_id')->map(fn ($id) => (int) $id)->all();
    $checkedIds = array_map('intval', (array) old('languages', $spokenIds));

    // Spoken languages first, then the rest.
    $languages = $languages->sortBy(fn ($language) => in_array($language->id, $spokenIds) ? 0 : 1)->values();

    // Saved default; until one is saved, suggest the meeting point used most across their tours.
    $meetingPoint = ($guide->default_meeting_point ?? null) ?: $db->table('tours')
        ->where('guide_id', $guide->id)
        ->select('meeting_point_name')
        ->selectRaw('COUNT(*) as uses')
        ->groupBy('meeting_point_name')
        ->orderByDesc('uses')
        ->value('meeting_point_name');

    $application = $db->table('guide_applications')
        ->where('user_id', $user->id)
        ->orderByDesc('created_at')
        ->first();

    $applicationLabels = [
        'approved' => 'Approved',
        'pending' => 'Waiting for review',
        'info_requested' => 'More info requested',
        'rejected' => 'Rejected',
    ];

    $memberSince = \Illuminate\Support\Carbon::parse($guide->created_at);
    $location = collect([$guide->city_name, $guide->city_country])->filter()->implode(', ');
@endphp

<x-guide.page-heading eyebrow="Host identity" heading="Profile & Verification">
    @if ($guide->verified)
        <span class="inline-flex items-center gap-1.5 rounded-full bg-ink px-3 py-1 text-[11px] font-medium text-cream-canvas">
            <x-icon name="check-circle" class="h-3.5 w-3.5" /> Verified · IP & City Match
        </span>
    @endif
    @if ($guide->verified_by_admin)
        <span class="inline-flex items-center gap-1.5 rounded-full bg-ink px-3 py-1 text-[11px] font-medium text-cream-canvas">
            <x-icon name="shield-check" class="h-3.5 w-3.5" /> Verified by Admin
        </span>
    @endif
</x-guide.page-heading>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1.35fr_1fr]">
    {{-- Public profile --}}
    <x-ui.card :padded="false" class="p-6">
        <form method="POST" action="{{ route('guide.profile.save') }}">
        @csrf
        <div class="flex items-center gap-4 border-b border-ink-border pb-5">
            <x-ui.avatar :src="$user->avatar_url" :name="$user->name" size="xl" />
            <div>
                <p class="text-lg">{{ $user->name }}</p>
                <p class="text-xs text-ink/65">
                    {{ $location ?: 'No city set' }}
                    @if ($guide->specialization_name) · {{ $guide->specialization_name }} @endif
                </p>
                <p class="mt-0.5 text-[11px] text-ink/55">Guide since {{ $memberSince->format('F Y') }}</p>
            </div>
        </div>

        <div class="mt-5">
            <label for="guide-bio" class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Public guide bio</label>
            <textarea
                id="guide-bio"
                name="bio"
                rows="4"
                maxlength="3000"
                placeholder="Tell travelers who you are and what your walks feel like."
                class="mt-2 w-full resize-y border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] leading-relaxed focus:border-ink focus:outline-none"
            >{{ old('bio', $guide->bio) }}</textarea>
        </div>

        <div class="mt-4">
            <label for="guide-meeting-point" class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Default meeting point</label>
            <input
                id="guide-meeting-point"
                type="text"
                name="default_meeting_point"
                value="{{ old('default_meeting_point', $meetingPoint) }}"
                maxlength="255"
                placeholder="Where do you usually meet travelers?"
                class="mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none"
            >
        </div>

        <fieldset class="mt-4">
            <legend class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Spoken languages</legend>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($languages as $language)
                    <label class="cursor-pointer rounded-full border border-ink-border-strong bg-cream-canvas px-3 py-1 text-[11px] font-medium transition-colors hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-cream-canvas has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ink">
                        <input type="checkbox" name="languages[]" value="{{ $language->id }}" class="sr-only" @checked(in_array((int) $language->id, $checkedIds, true))>
                        {{ $language->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <x-ui.button type="submit" class="mt-6">Save profile</x-ui.button>
        </form>
    </x-ui.card>

    {{-- Verification --}}
    <x-ui.card :padded="false" class="self-start p-6">
        <h2 class="flex items-center gap-2 text-base font-normal">
            <x-icon name="shield-check" class="h-4 w-4" /> Verification status
        </h2>

        <div class="mt-4 border border-ink-border bg-cream-canvas/60 p-4">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm">City & IP Match</p>
                <x-guide.status-badge :status="$guide->verified ? 'verified' : 'pending'">{{ $guide->verified ? 'Verified' : 'Pending' }}</x-guide.status-badge>
            </div>
            <p class="mt-1.5 text-[11px] leading-relaxed text-ink/65">
                Verified automatically when your IP address location matches your listed city{{ $guide->city_name ? ' ('.$guide->city_name.')' : '' }}.
            </p>
            @unless ($guide->verified)
                <form method="POST" action="{{ route('guide.verify-location') }}" class="mt-3">
                    @csrf
                    <x-ui.button type="submit" size="sm" variant="outline">Verify my location now</x-ui.button>
                </form>
            @endunless
        </div>

        <div class="mt-3 border border-ink-border bg-cream-canvas/60 p-4">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm">Verified by Admin</p>
                <x-guide.status-badge :status="$guide->verified_by_admin ? 'verified' : 'pending'">{{ $guide->verified_by_admin ? 'Verified by Admin' : 'Pending' }}</x-guide.status-badge>
            </div>
            <p class="mt-1.5 text-[11px] leading-relaxed text-ink/65">Earned once the admin team has reviewed your guide application and your profile is live.</p>

            <dl class="mt-3 space-y-1.5 border-t border-ink-border pt-3 text-[11px]">
                <div class="flex justify-between gap-3">
                    <dt>1. Application submitted</dt>
                    <dd class="font-medium tabular-nums">{{ $application ? \Illuminate\Support\Carbon::parse($application->created_at)->toDateString() : 'Not yet' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt>2. Admin review</dt>
                    <dd class="font-medium">{{ $application ? ($applicationLabels[$application->status] ?? ucfirst($application->status)) : '—' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt>3. Profile live</dt>
                    <dd class="font-medium">{{ $guide->is_active ? 'Done' : 'Not yet' }}</dd>
                </div>
            </dl>

            @if ($application?->admin_note)
                <p class="mt-3 border-t border-ink-border pt-3 text-[11px] leading-relaxed text-ink/75">
                    <span class="font-medium">Note from admin:</span> {{ $application->admin_note }}
                </p>
            @endif
        </div>
    </x-ui.card>
</div>

@php
    $travelers = $db->table('users')
        // Guides are listed too, so an admin can suspend a guide account as well.
        ->whereIn('users.role', [\App\Models\User::ROLE_USER, \App\Models\User::ROLE_GUIDE])
        ->when($search !== '', function ($query) use ($search, $likeOp) {
            $like = '%'.$search.'%';

            $query->where(function ($inner) use ($like, $likeOp) {
                $inner->where('users.name', $likeOp, $like)
                    ->orWhere('users.email', $likeOp, $like);
            });
        })
        ->select('users.id', 'users.name', 'users.email', 'users.role', 'users.status', 'users.created_at')
        ->selectSub(
            $db->table('bookings')->selectRaw('COUNT(*)')->whereColumn('bookings.traveler_id', 'users.id'),
            'bookings_count'
        )
        ->selectSub(
            $db->table('bookings')
                ->selectRaw('COALESCE(SUM(bookings.price_total), 0)')
                ->whereColumn('bookings.traveler_id', 'users.id')
                ->whereIn('bookings.status', ['confirmed', 'completed']),
            'total_spent'
        )
        ->orderBy('users.name')
        ->paginate(15)
        ->withQueryString();
@endphp

<x-guide.page-heading eyebrow="Directory" heading="Travelers" />

@if ($search !== '')
    <p class="mt-4 text-sm text-ink/70">
        Results for “{{ $search }}” ·
        <a href="{{ $tabUrl('travelers') }}" class="link-underline font-medium">Clear search</a>
    </p>
@endif

<div class="mt-6 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[820px] lg:min-w-0 text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Traveler</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Joined</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Bookings</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Total spent</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Status</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($travelers as $traveler)
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 align-middle">
                        <p class="text-[13px]">
                            {{ $traveler->name }}
                            @if ((int) $traveler->role === \App\Models\User::ROLE_GUIDE)
                                <span class="ml-1 rounded-full border border-ink-border-strong px-2 py-0.5 text-[10px] uppercase tracking-[0.08em] text-ink/70">Guide</span>
                            @endif
                        </p>
                        <p class="text-[11px] text-ink/55">{{ $traveler->email }}</p>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ \Illuminate\Support\Carbon::parse($traveler->created_at)->format('Y-m-d') }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $traveler->bookings_count }}</td>
                    <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $money($traveler->total_spent) }}</td>
                    <td class="px-4 py-3.5 align-middle">
                        <x-guide.status-badge :status="$traveler->status">{{ $traveler->status === 'suspended' ? 'Flagged' : ucfirst($traveler->status) }}</x-guide.status-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        <form method="POST" action="{{ route('admin.travelers.status', $traveler->id) }}" class="flex justify-end">
                            @csrf
                            <input type="hidden" name="status" value="{{ $traveler->status === 'suspended' ? 'active' : 'suspended' }}">
                            <x-ui.button type="submit" size="sm" variant="outline">{{ $traveler->status === 'suspended' ? 'Restore' : 'Flag account' }}</x-ui.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-12 text-center text-sm text-ink/60">
                        {{ $search !== '' ? 'No travelers match your search.' : 'No travelers yet.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('guide.partials.pager', ['paginator' => $travelers])

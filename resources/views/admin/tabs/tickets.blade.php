@php
    $filters = ['all' => 'All', 'open' => 'Open', 'pending' => 'Pending', 'closed' => 'Resolved'];
    $statusParam = request()->query('status');
    $status = is_string($statusParam) && array_key_exists($statusParam, $filters) ? $statusParam : 'all';

    $roleNames = [
        \App\Models\User::ROLE_USER => 'Traveler',
        \App\Models\User::ROLE_GUIDE => 'Guide',
        \App\Models\User::ROLE_ADMIN => 'Admin',
    ];

    // Open first, then waiting, then closed; inside each: high priority and most recent first.
    $tickets = $db->table('support_tickets')
        ->join('users', 'users.id', '=', 'support_tickets.user_id')
        ->when($status !== 'all', fn ($query) => $query->where('support_tickets.status', $status))
        ->select('support_tickets.*', 'users.name as user_name', 'users.role as user_role')
        ->orderByRaw("CASE support_tickets.status WHEN 'open' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
        ->orderByRaw("CASE support_tickets.priority WHEN 'high' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")
        ->orderByDesc('support_tickets.updated_at')
        ->paginate(10)
        ->withQueryString();

    $ticketParam = request()->query('ticket');
    $selected = is_numeric($ticketParam)
        ? $db->table('support_tickets')
            ->join('users', 'users.id', '=', 'support_tickets.user_id')
            ->leftJoin('users as assignees', 'assignees.id', '=', 'support_tickets.assigned_to')
            ->where('support_tickets.id', (int) $ticketParam)
            ->select('support_tickets.*', 'users.name as user_name', 'users.role as user_role', 'assignees.name as assignee_name')
            ->first()
        : null;

    // Nothing picked: open the first ticket in the list.
    if (! $selected && $tickets->isNotEmpty()) {
        $first = $tickets->first();
        $selected = (object) (array) $first;
        $selected->assignee_name = $first->assigned_to ? $db->table('users')->where('id', $first->assigned_to)->value('name') : null;
    }

    $thread = $selected
        ? $db->table('ticket_messages')
            ->join('users', 'users.id', '=', 'ticket_messages.sender_id')
            ->where('ticket_messages.ticket_id', $selected->id)
            ->select('ticket_messages.*', 'users.name as sender_name', 'users.role as sender_role')
            ->orderBy('ticket_messages.created_at')
            ->orderBy('ticket_messages.id')
            ->get()
        : collect();

    $statusLabel = fn (string $value) => $value === 'closed' ? 'Resolved' : ucfirst($value);
@endphp

<x-guide.page-heading eyebrow="Helpdesk" heading="Support Tickets">
    @foreach ($filters as $key => $text)
        <a
            href="{{ $tabUrl('tickets', array_filter(['status' => $key === 'all' ? null : $key])) }}"
            @class([
                'rounded-full border px-3 py-1 text-[11px] font-medium transition-colors',
                'border-ink bg-ink text-cream-canvas' => $status === $key,
                'border-ink-border-strong bg-cream-1 hover:bg-cream-4' => $status !== $key,
            ])
            @if ($status === $key) aria-current="true" @endif
        >{{ $text }}</a>
    @endforeach
</x-guide.page-heading>

@if ($tickets->isEmpty())
    <x-ui.card class="mt-6 text-center">
        <x-icon name="life-buoy" class="mx-auto h-5 w-5" />
        <p class="mt-3 text-sm text-ink/70">No tickets here.</p>
    </x-ui.card>
@else
    <div class="mt-6 grid grid-cols-1 border border-ink-border bg-cream-1 lg:grid-cols-[1fr_1.4fr]">
        {{-- Ticket list --}}
        <div class="border-b border-ink-border lg:border-b-0 lg:border-r">
            @foreach ($tickets as $ticket)
                <a
                    href="{{ $tabUrl('tickets', array_filter(['status' => $status === 'all' ? null : $status, 'ticket' => $ticket->id, 'page' => $tickets->currentPage() > 1 ? $tickets->currentPage() : null])) }}"
                    @class([
                        'block border-b border-ink-border px-4 py-3.5 transition-colors last:border-b-0 hover:bg-cream-4',
                        'bg-cream-4' => $selected && (int) $selected->id === (int) $ticket->id,
                    ])
                    @if ($selected && (int) $selected->id === (int) $ticket->id) aria-current="true" @endif
                >
                    <div class="flex items-center justify-between gap-3">
                        <x-guide.status-badge :status="$ticket->priority === 'high' ? 'active' : 'neutral'">{{ ucfirst($ticket->priority) }}</x-guide.status-badge>
                        <span class="text-[10px] text-ink/60">{{ $statusLabel($ticket->status) }} · {{ \Illuminate\Support\Carbon::parse($ticket->updated_at)->diffForHumans() }}</span>
                    </div>
                    <p class="mt-2 text-[13px] leading-snug">{{ $ticket->subject }}</p>
                    <p class="mt-0.5 text-[11px] text-ink/60">{{ $ticket->user_name }} ({{ $roleNames[(int) $ticket->user_role] ?? 'User' }})</p>
                </a>
            @endforeach
        </div>

        {{-- Selected thread --}}
        <div class="flex min-w-0 flex-col">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-ink-border px-4 py-3.5">
                <div class="min-w-0">
                    <h2 class="text-[13px] font-normal leading-snug">{{ $selected->subject }}</h2>
                    <p class="mt-0.5 text-[11px] text-ink/60">
                        {{ $selected->user_name }} · {{ $roleNames[(int) $selected->user_role] ?? 'User' }}
                        · {{ $selected->assignee_name ? 'Assigned to '.$selected->assignee_name : 'Unassigned' }}
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.tickets.status', $selected->id) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $selected->status === 'closed' ? 'open' : 'closed' }}">
                    <x-ui.button type="submit" size="sm" variant="outline">{{ $selected->status === 'closed' ? 'Reopen ticket' : 'Resolve ticket' }}</x-ui.button>
                </form>
            </div>

            <div class="flex-1 space-y-4 px-4 py-4">
                @forelse ($thread as $message)
                    @php $fromTeam = (int) $message->sender_role === \App\Models\User::ROLE_ADMIN; @endphp
                    <div @class(['flex flex-col', 'items-end' => $fromTeam, 'items-start' => ! $fromTeam])>
                        <div @class([
                            'max-w-[85%] border px-3.5 py-2.5 text-[13px] leading-relaxed',
                            'border-ink bg-ink text-cream-canvas' => $fromTeam,
                            'border-ink-border bg-cream-canvas/60' => ! $fromTeam,
                        ])>{{ $message->body }}</div>
                        <span class="mt-1 text-[10px] tabular-nums text-ink/55">{{ $message->sender_name }} · {{ \Illuminate\Support\Carbon::parse($message->created_at)->format('Y-m-d H:i') }}</span>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-ink/60">No messages in this ticket yet.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('admin.tickets.reply', $selected->id) }}" class="flex items-start gap-2 border-t border-ink-border px-4 py-3.5">
                @csrf
                <label for="ticket-reply" class="sr-only">Reply to {{ $selected->user_name }}</label>
                <textarea id="ticket-reply" name="body" rows="1" required maxlength="5000" placeholder="Write support reply…" class="min-h-[38px] flex-1 resize-y border border-ink-border-strong bg-cream-canvas px-3 py-2 text-[13px] focus:border-ink focus:outline-none">{{ old('body') }}</textarea>
                <x-ui.button type="submit" size="sm">
                    <x-icon name="send" class="h-3.5 w-3.5" />
                    Reply
                </x-ui.button>
            </form>
        </div>
    </div>

    @include('guide.partials.pager', ['paginator' => $tickets])
@endif

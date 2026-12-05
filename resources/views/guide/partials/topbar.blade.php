<header class="sticky top-0 z-30 border-b border-ink-border bg-cream-canvas/95 backdrop-blur-sm">
    <div class="flex h-[66px] items-center gap-4 px-5 sm:px-8">
        <a href="{{ $tabUrl('overview') }}" class="shrink-0 text-base font-medium tracking-tight lg:hidden">CouchToGuide</a>

        <form method="GET" action="{{ route('dashboard') }}" role="search" class="hidden w-full max-w-[360px] sm:block">
            <input type="hidden" name="tab" value="bookings">
            <label for="guide-search" class="sr-only">Search bookings</label>
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ink/55" />
                <input
                    id="guide-search"
                    type="search"
                    name="q"
                    value="{{ $tab === 'bookings' ? request()->query('q') : '' }}"
                    placeholder="Search guests, tours, or dates…"
                    class="h-[30px] w-full rounded-full border border-ink-border-strong bg-cream-1 pl-10 pr-4 text-xs placeholder:text-ink/50 focus:border-ink focus:outline-none"
                >
            </div>
        </form>

        <div class="ml-auto flex items-center gap-2.5">
            {{-- Notifications --}}
            <div class="relative" data-dropdown>
                <button
                    type="button"
                    data-dropdown-toggle
                    aria-expanded="false"
                    aria-controls="guide-notifications"
                    aria-label="Notifications{{ $unreadCount ? ' ('.$unreadCount.' unread)' : '' }}"
                    class="relative inline-flex h-8 w-8 items-center justify-center rounded-full border border-ink-border-strong bg-cream-1 transition-colors hover:bg-cream-4"
                >
                    <x-icon name="bell" class="h-3.5 w-3.5" />
                    @if ($unreadCount)
                        <span class="absolute -right-1 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-ink px-1 text-[9px] font-semibold text-cream-canvas tabular-nums">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                    @endif
                </button>

                <div id="guide-notifications" data-dropdown-menu hidden class="absolute right-0 z-50 mt-2 w-80 border border-ink-border-strong bg-cream-canvas">
                    <p class="border-b border-ink-border px-4 py-3 text-sm font-medium">Notifications</p>
                    @forelse ($notifications as $notification)
                        <div class="flex gap-3 border-b border-ink-border px-4 py-3 last:border-b-0">
                            <span @class(['mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full', 'bg-ink' => ! $notification->read_at, 'bg-transparent' => $notification->read_at])></span>
                            <div class="min-w-0">
                                <p class="text-sm leading-snug">{{ $notification->title }}</p>
                                @if ($notification->body)
                                    <p class="mt-0.5 line-clamp-2 text-xs text-ink/65">{{ $notification->body }}</p>
                                @endif
                                <p class="mt-1 text-[11px] text-ink/50">{{ \Illuminate\Support\Carbon::parse($notification->created_at)->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="px-4 py-6 text-center text-sm text-ink/60">You're all caught up.</p>
                    @endforelse
                </div>
            </div>

            {{-- Account --}}
            <div class="relative" data-dropdown>
                <button
                    type="button"
                    data-dropdown-toggle
                    aria-expanded="false"
                    aria-controls="guide-user-menu"
                    class="inline-flex items-center gap-2 rounded-full border border-ink-border-strong bg-cream-1 py-1 pl-1 pr-3.5 text-xs font-medium transition-colors hover:bg-cream-4"
                >
                    <x-ui.avatar :src="$user->avatar_url" :name="$user->name" size="sm" />
                    <span class="max-w-[140px] truncate">{{ $user->name }}</span>
                </button>

                <div id="guide-user-menu" data-dropdown-menu hidden class="absolute right-0 z-50 mt-2 w-56 border border-ink-border-strong bg-cream-canvas py-2">
                    <div class="border-b border-ink-border px-4 py-2.5">
                        <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                        <p class="truncate text-xs text-ink/65">{{ $user->email }}</p>
                    </div>
                    <a href="{{ $tabUrl('profile') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-cream-1">
                        <x-icon name="user-check" class="h-4 w-4" />
                        <span>Profile & Verification</span>
                    </a>
                    <a href="{{ $tabUrl('settings') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-cream-1">
                        <x-icon name="settings" class="h-4 w-4" />
                        <span>Settings</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm hover:bg-cream-1">
                            <x-icon name="log-out" class="h-4 w-4" />
                            <span>Log out</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Section nav for small screens (the sidebar is hidden below lg) --}}
    <nav class="flex gap-1.5 overflow-x-auto border-t border-ink-border px-5 py-2.5 lg:hidden" aria-label="Dashboard sections">
        @foreach ($tabs as $key => $item)
            <a
                href="{{ $tabUrl($key) }}"
                @class([
                    'shrink-0 rounded-full border px-3 py-1 text-xs',
                    'border-ink bg-ink text-cream-canvas' => $tab === $key,
                    'border-ink-border-strong bg-cream-1' => $tab !== $key,
                ])
                @if ($tab === $key) aria-current="page" @endif
            >{{ $item['label'] }}</a>
        @endforeach
    </nav>
</header>

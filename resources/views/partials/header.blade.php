@php
    $navLinks = [
        ['label' => 'Destinations', 'hash' => 'destinations'],
        ['label' => 'Events & Venues', 'hash' => 'events'],
        ['label' => 'Guides', 'hash' => 'guides'],
        ['label' => 'How it works', 'hash' => 'how-it-works'],
    ];

    $user = auth()->user();
    $roleLabels = [
        \App\Models\User::ROLE_USER => 'Traveler',
        \App\Models\User::ROLE_GUIDE => 'Guide',
        \App\Models\User::ROLE_ADMIN => 'Admin',
    ];
    $role = (int) ($user?->role ?? \App\Models\User::ROLE_USER);
    $dashboardUrl = match ($role) {
        \App\Models\User::ROLE_GUIDE => url('/guide-dashboard'),
        \App\Models\User::ROLE_ADMIN => url('/admin'),
        default => url('/account'),
    };
    $dashboardLabel = match ($role) {
        \App\Models\User::ROLE_GUIDE => 'Guide dashboard',
        \App\Models\User::ROLE_ADMIN => 'Admin console',
        default => 'My account',
    };
@endphp

<header class="sticky top-0 z-40 border-b border-ink-border bg-cream-canvas/95 backdrop-blur-sm" data-site-header>
    <div class="container-page flex h-[72px] items-center justify-between gap-6 lg:gap-8">
        <a href="{{ route('home') }}" class="shrink-0 whitespace-nowrap text-xl font-medium tracking-tight">CouchToGuide</a>

        <nav aria-label="Primary navigation" class="hidden items-center gap-5 text-sm text-ink/80 md:flex lg:gap-7">
            @foreach ($navLinks as $link)
                <a href="{{ route('home') }}#{{ $link['hash'] }}" class="link-underline shrink-0 whitespace-nowrap py-1 transition-colors hover:text-ink">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="hidden shrink-0 items-center gap-4 md:flex">
            @auth
                <div class="relative" data-dropdown>
                    <button
                        type="button"
                        data-dropdown-toggle
                        aria-expanded="false"
                        aria-controls="user-menu"
                        class="inline-flex items-center gap-2.5 rounded-full border border-ink-border-strong bg-cream-1 py-1 pl-1.5 pr-3 text-sm font-medium transition-colors hover:bg-cream-4"
                    >
                        <x-ui.avatar :src="$user->avatar_url ?? null" :name="$user->name" size="sm" />
                        <span class="max-w-[130px] truncate">{{ $user->name }}</span>
                        <x-icon name="chevron-down" class="h-3.5 w-3.5" />
                    </button>

                    <div id="user-menu" data-dropdown-menu hidden class="absolute right-0 z-50 mt-2 w-56 border border-ink-border-strong bg-cream-canvas py-2">
                        <div class="border-b border-ink-border px-4 py-2.5">
                            <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                            <p class="text-xs uppercase tracking-[0.06em] text-ink/65">{{ $roleLabels[$role] ?? 'Traveler' }}</p>
                        </div>
                        <a href="{{ $dashboardUrl }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-cream-1">
                            <x-icon name="user" class="h-4 w-4" />
                            <span>{{ $dashboardLabel }}</span>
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
            @else
                <a href="{{ route('login') }}" class="link-underline shrink-0 whitespace-nowrap text-sm font-medium">Log in</a>
                <x-ui.button :href="route('register')" size="sm">Sign up</x-ui.button>
            @endauth
        </div>

        <button
            type="button"
            data-mobile-nav-toggle
            aria-expanded="false"
            aria-controls="mobile-nav"
            aria-label="Open navigation menu"
            data-label-open="Open navigation menu"
            data-label-close="Close navigation menu"
            class="group inline-flex h-10 w-10 items-center justify-center rounded-full border border-ink-border md:hidden"
        >
            <x-icon name="menu" class="h-4 w-4 group-aria-expanded:hidden" />
            <x-icon name="x" class="hidden h-4 w-4 group-aria-expanded:block" />
        </button>
    </div>

    <div id="mobile-nav" data-mobile-nav hidden class="max-h-[calc(100dvh-72px)] overflow-y-auto border-t border-ink-border bg-cream-1 md:hidden">
        <div class="container-page py-6">
            <nav aria-label="Mobile navigation" class="flex flex-col">
                @foreach ($navLinks as $link)
                    <a href="{{ route('home') }}#{{ $link['hash'] }}" data-mobile-nav-link class="py-2.5 text-base font-medium">{{ $link['label'] }}</a>
                @endforeach
            </nav>

            @auth
                <div class="mt-5 flex flex-col gap-3 border-t border-ink-border pt-5">
                    <x-ui.button :href="$dashboardUrl" variant="outline">{{ $dashboardLabel }}</x-ui.button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" class="w-full">Log out</x-ui.button>
                    </form>
                </div>
            @else
                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-ink-border pt-5">
                    <x-ui.button :href="route('login')" variant="outline">Log in</x-ui.button>
                    <x-ui.button :href="route('register')">Sign up</x-ui.button>
                </div>
            @endauth
        </div>
    </div>
</header>

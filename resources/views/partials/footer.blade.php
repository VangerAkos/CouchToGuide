@php
    $footerCities = \App\Data\DemoData::cities();

    $footerColumns = [
        'Platform' => [
            ['label' => 'Browse All Guides', 'url' => url('/search')],
            ['label' => 'Become a Guide', 'url' => url('/become-a-guide')],
            ['label' => 'Traveler Account', 'url' => url('/account')],
            ['label' => 'Guide Dashboard', 'url' => url('/guide-dashboard')],
            ['label' => 'Admin Console', 'url' => url('/admin')],
        ],
        'Company' => [
            ['label' => 'About', 'url' => url('/about')],
            ['label' => 'Safety & Verification', 'url' => url('/safety')],
            ['label' => 'Help Center', 'url' => url('/help')],
            ['label' => 'Contact', 'url' => url('/contact')],
            ['label' => 'Terms & Privacy', 'url' => url('/terms')],
        ],
    ];
@endphp

<footer class="border-t border-ink-border bg-cream-2">
    <div class="container-page py-12 md:py-16">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-12 md:gap-12">
            <div class="md:col-span-4">
                <a href="{{ route('home') }}" class="text-xl font-medium tracking-tight">CouchToGuide</a>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink/75">
                    An in-person marketplace connecting travelers with verified local guides across European cities, cultural events, and historic venues. Real places, face to face.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 md:col-span-8">
                <div>
                    <h3 class="eyebrow tracking-[0.08em] text-ink/60">Destinations</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        @foreach ($footerCities as $city)
                            <li>
                                <a href="{{ url('/city/'.$city['id']) }}" class="link-underline text-ink/80 transition-colors hover:text-ink">{{ $city['name'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @foreach ($footerColumns as $heading => $links)
                    <div>
                        <h3 class="eyebrow tracking-[0.08em] text-ink/60">{{ $heading }}</h3>
                        <ul class="mt-4 space-y-2.5 text-sm">
                            @foreach ($links as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" class="link-underline text-ink/80 transition-colors hover:text-ink">{{ $link['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-12 flex flex-col items-start justify-between gap-4 border-t border-ink-border pt-6 text-xs text-ink/60 sm:flex-row sm:items-center md:mt-14">
            <p>© {{ now()->year }} CouchToGuide. In-person local experiences only.</p>
            <div class="flex items-center gap-6">
                <a href="{{ url('/terms') }}" class="link-underline hover:text-ink">Terms</a>
                <a href="{{ url('/privacy') }}" class="link-underline hover:text-ink">Privacy</a>
            </div>
        </div>
    </div>
</footer>

<div class="hidden w-[215px] shrink-0 border-r border-ink-border bg-cream-2 lg:block">
<aside class="sticky top-0 flex h-screen flex-col" aria-label="Guide workspace">
    <div class="border-b border-ink-border px-5 pb-5 pt-6">
        <a href="{{ $tabUrl('overview') }}" class="block text-lg font-medium tracking-tight">CouchToGuide</a>
        <p class="mt-1 text-[10px] font-medium uppercase tracking-[0.12em] text-ink/60">Guide workspace</p>
    </div>

    <nav class="flex-1 overflow-y-auto py-3" aria-label="Dashboard sections">
        @foreach ($tabs as $key => $item)
            <a
                href="{{ $tabUrl($key) }}"
                @class([
                    'flex items-center gap-3 px-5 py-2.5 text-[13px] transition-colors',
                    'bg-ink font-medium text-cream-canvas' => $tab === $key,
                    'text-ink/85 hover:bg-cream-4' => $tab !== $key,
                ])
                @if ($tab === $key) aria-current="page" @endif
            >
                <x-icon :name="$item['icon']" class="h-4 w-4" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="border-t border-ink-border px-5 py-4 text-xs">
        @if ($guide)
            <a href="{{ url('/guide/'.$guide->id) }}" class="flex items-center justify-between gap-2 text-ink/85 hover:text-ink">
                <span>View public profile</span>
                <x-icon name="external-link" class="h-3.5 w-3.5" />
            </a>
        @endif
        <a href="{{ route('home') }}" class="mt-2 block text-ink/65 hover:text-ink">Back to marketplace</a>
    </div>
</aside>
</div>

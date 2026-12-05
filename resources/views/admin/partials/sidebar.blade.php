<div class="hidden w-[215px] shrink-0 border-r border-ink-border bg-cream-2 lg:block">
<aside class="sticky top-0 flex h-screen flex-col" aria-label="Admin workspace">
    <div class="flex items-center justify-between gap-2 border-b border-ink-border px-5 pb-5 pt-6">
        <a href="{{ $tabUrl('overview') }}" class="text-lg font-medium tracking-tight">CouchToGuide</a>
        <span class="rounded-full bg-ink px-2.5 py-0.5 text-[10px] font-medium text-cream-canvas">Admin</span>
    </div>

    <nav class="flex-1 overflow-y-auto py-3" aria-label="Admin sections">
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
        <a href="{{ route('home') }}" class="block text-ink/65 hover:text-ink">Back to public site</a>
    </div>
</aside>
</div>

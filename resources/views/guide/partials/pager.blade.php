@if ($paginator->hasPages())
    <nav class="mt-5 flex items-center justify-between text-xs text-ink/70" aria-label="Pagination">
        <span class="tabular-nums">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1 rounded-full border border-ink-border px-3 py-1.5 text-ink/40"><x-icon name="chevron-left" class="h-3 w-3" /> Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center gap-1 rounded-full border border-ink-border-strong bg-cream-1 px-3 py-1.5 hover:bg-cream-4"><x-icon name="chevron-left" class="h-3 w-3" /> Previous</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center gap-1 rounded-full border border-ink-border-strong bg-cream-1 px-3 py-1.5 hover:bg-cream-4">Next <x-icon name="chevron-right" class="h-3 w-3" /></a>
            @else
                <span class="inline-flex items-center gap-1 rounded-full border border-ink-border px-3 py-1.5 text-ink/40">Next <x-icon name="chevron-right" class="h-3 w-3" /></span>
            @endif
        </div>
    </nav>
@endif

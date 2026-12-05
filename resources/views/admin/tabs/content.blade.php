@php
    $blocks = $db->table('content_blocks')->orderBy('id')->get();
    $cities = $db->table('cities')->orderBy('name')->get(['id', 'name', 'is_featured']);

    // After a failed save, show what was typed instead of what is stored.
    $posted = old('_token') !== null;
    $featuredIds = $posted
        ? array_map('intval', (array) old('featured_cities', []))
        : $cities->where('is_featured', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

    $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
    $chip = 'cursor-pointer rounded-full border border-ink-border-strong bg-cream-canvas px-3 py-1 text-[11px] font-medium transition-colors hover:border-ink/40 has-[:checked]:border-ink has-[:checked]:bg-ink has-[:checked]:text-cream-canvas has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ink';
@endphp

<x-guide.page-heading eyebrow="Editorial control" heading="Homepage & Featured Content" />

<form method="POST" action="{{ route('admin.content.save') }}" class="mt-6 max-w-[640px] space-y-6">
    @csrf

    @forelse ($blocks as $block)
        @php
            $field = fn (string $name) => old("blocks.{$block->id}.{$name}", $block->{$name});
            $active = $posted ? (bool) old("blocks.{$block->id}.is_active") : (bool) $block->is_active;
        @endphp

        <x-ui.card as="fieldset" :padded="false" class="p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-border pb-4">
                <legend class="float-left text-base font-normal">{{ \Illuminate\Support\Str::of($block->key)->replace('_', ' ')->ucfirst() }}</legend>
                <label class="{{ $chip }}">
                    <input type="checkbox" name="blocks[{{ $block->id }}][is_active]" value="1" class="sr-only" @checked($active)>
                    Shown on the site
                </label>
            </div>

            <div class="mt-4">
                <label for="block-{{ $block->id }}-title" class="{{ $label }}">Headline</label>
                <input id="block-{{ $block->id }}-title" type="text" name="blocks[{{ $block->id }}][title]" value="{{ $field('title') }}" maxlength="255" class="{{ $input }}">
            </div>

            <div class="mt-4">
                <label for="block-{{ $block->id }}-text" class="{{ $label }}">Text</label>
                <textarea id="block-{{ $block->id }}-text" name="blocks[{{ $block->id }}][text]" rows="3" maxlength="5000" class="{{ $input }} resize-y leading-relaxed">{{ $field('text') }}</textarea>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="block-{{ $block->id }}-image" class="{{ $label }}">Image URL</label>
                    <input id="block-{{ $block->id }}-image" type="url" name="blocks[{{ $block->id }}][image_url]" value="{{ $field('image_url') }}" maxlength="255" placeholder="https://…" class="{{ $input }}">
                </div>
                <div>
                    <label for="block-{{ $block->id }}-link" class="{{ $label }}">Link</label>
                    <input id="block-{{ $block->id }}-link" type="text" name="blocks[{{ $block->id }}][link]" value="{{ $field('link') }}" maxlength="255" placeholder="/cities" class="{{ $input }}">
                </div>
            </div>
        </x-ui.card>
    @empty
        <x-ui.card class="text-center">
            <p class="text-sm text-ink/70">There are no content blocks yet.</p>
        </x-ui.card>
    @endforelse

    <x-ui.card as="fieldset" :padded="false" class="p-6">
        <legend class="float-left w-full border-b border-ink-border pb-4 text-base font-normal">Featured cities on homepage</legend>
        <div class="clear-both flex flex-wrap gap-1.5 pt-4">
            @forelse ($cities as $city)
                <label class="{{ $chip }}">
                    <input type="checkbox" name="featured_cities[]" value="{{ $city->id }}" class="sr-only" @checked(in_array((int) $city->id, $featuredIds, true))>
                    {{ $city->name }}
                </label>
            @empty
                <p class="text-sm text-ink/60">Add a city first.</p>
            @endforelse
        </div>
    </x-ui.card>

    <x-ui.button type="submit">Save content changes</x-ui.button>
</form>

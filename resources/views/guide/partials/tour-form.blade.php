@php
    $venues = $db->table('venues_events')->where('city_id', $guide->city_id)->orderBy('name')->get(['id', 'name', 'type']);
    $value = fn (string $field, $default = null) => old($field, $tour->{$field} ?? $default);
    $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
    $statuses = ['draft' => 'Draft (hidden)', 'active' => 'Active (bookable)', 'paused' => 'Paused'];
@endphp

<x-guide.page-heading eyebrow="Listings" :heading="$tour ? 'Edit tour' : 'Add new tour'">
    <x-ui.button size="sm" variant="outline" :href="$tabUrl('tours')">Cancel</x-ui.button>
</x-guide.page-heading>

<x-ui.card :padded="false" class="mt-6 max-w-[640px] p-6">
    <form method="POST" action="{{ $tour ? route('guide.tours.update', $tour->id) : route('guide.tours.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if ($tour) @method('PUT') @endif

        <div>
            <label for="tour-title" class="{{ $label }}">Title</label>
            <input id="tour-title" type="text" name="title" value="{{ $value('title') }}" required maxlength="255" class="{{ $input }}">
        </div>

        <div>
            <label for="tour-description" class="{{ $label }}">Description</label>
            <textarea id="tour-description" name="description" rows="5" required maxlength="5000" class="{{ $input }} resize-y leading-relaxed">{{ $value('description') }}</textarea>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="tour-duration" class="{{ $label }}">Duration (minutes)</label>
                <input id="tour-duration" type="number" name="duration_minutes" value="{{ $value('duration_minutes', 120) }}" required min="30" max="720" step="15" class="{{ $input }} tabular-nums">
            </div>
            <div>
                <label for="tour-price" class="{{ $label }}">Price per hour ({{ $currency }})</label>
                <input id="tour-price" type="number" name="price_per_hour" value="{{ $value('price_per_hour', $guide->price_per_hour) }}" required min="0" step="0.01" class="{{ $input }} tabular-nums">
            </div>
            <div>
                <label for="tour-group" class="{{ $label }}">Max group size</label>
                <input id="tour-group" type="number" name="max_group_size" value="{{ $value('max_group_size', 6) }}" required min="1" class="{{ $input }} tabular-nums">
            </div>
        </div>

        <div>
            <label for="tour-meeting" class="{{ $label }}">Meeting point</label>
            <input id="tour-meeting" type="text" name="meeting_point_name" value="{{ $value('meeting_point_name', $guide->default_meeting_point ?? null) }}" required maxlength="255" class="{{ $input }}">
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tour-venue" class="{{ $label }}">Linked venue or event ({{ $guide->city_name }})</label>
                <select id="tour-venue" name="venue_event_id" class="{{ $input }}">
                    <option value="">None</option>
                    @foreach ($venues as $venue)
                        <option value="{{ $venue->id }}" @selected((string) $value('venue_event_id') === (string) $venue->id)>{{ $venue->name }} ({{ $venue->type }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tour-status" class="{{ $label }}">Status</label>
                <select id="tour-status" name="status" class="{{ $input }}">
                    @foreach ($statuses as $key => $text)
                        <option value="{{ $key }}" @selected($value('status', 'draft') === $key)>{{ $text }}</option>
                    @endforeach
                </select>
                @unless ($guide->is_active)
                    <p class="mt-1.5 text-[11px] text-ink/60">Tours stay drafts until your profile is approved.</p>
                @endunless
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tour-cover-file" class="{{ $label }}">Cover photo</label>
                <input id="tour-cover-file" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2 text-[12px] file:mr-3 file:rounded-full file:border file:border-ink-border-strong file:bg-cream-1 file:px-3 file:py-1 file:text-[11px] file:font-medium">
                <p class="mt-1.5 text-[11px] text-ink/60">JPG, PNG or WebP, up to 4 MB.{{ ($tour->cover_url ?? null) ? ' Leave empty to keep the current photo.' : '' }}</p>
            </div>
            <div>
                <label for="tour-cover" class="{{ $label }}">Or an image URL</label>
                <input id="tour-cover" type="url" name="cover_image_url" value="{{ $value('cover_image_url', \Illuminate\Support\Str::startsWith((string) ($tour->cover_url ?? ''), 'http') ? $tour->cover_url : null) }}" maxlength="255" placeholder="https://…" class="{{ $input }}">
            </div>
        </div>

        <x-ui.button type="submit" class="mt-2">{{ $tour ? 'Save changes' : 'Create tour' }}</x-ui.button>
    </form>
</x-ui.card>

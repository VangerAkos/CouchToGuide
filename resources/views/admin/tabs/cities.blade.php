@php
    $editParam = request()->query('edit');
    $editing = is_string($editParam) && ctype_digit($editParam)
        ? $db->table('cities')->where('id', (int) $editParam)->first()
        : null;
    $showForm = $editing !== null || request()->query('new') !== null || old('name') !== null;
    $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';

    if (! $showForm) {
        $cities = $db->table('cities')
            ->select('cities.id', 'cities.name', 'cities.country', 'cities.is_featured')
            ->selectSub(
                $db->table('guide_data')->selectRaw('COUNT(*)')
                    ->whereColumn('guide_data.city_id', 'cities.id')
                    ->where('guide_data.is_active', true),
                'guides_count'
            )
            ->selectSub(
                $db->table('guide_data')->selectRaw('MIN(guide_data.price_per_hour)')
                    ->whereColumn('guide_data.city_id', 'cities.id')
                    ->where('guide_data.is_active', true),
                'min_rate'
            )
            ->selectSub(
                $db->table('tours')->selectRaw('COUNT(*)')
                    ->whereColumn('tours.city_id', 'cities.id')
                    ->where('tours.status', 'active'),
                'tours_count'
            )
            ->orderBy('cities.name')
            ->get();
    }
@endphp

@if ($showForm)
    <x-guide.page-heading eyebrow="Destinations" heading="{{ $editing ? 'Edit city' : 'Add city' }}">
        <x-ui.button size="sm" variant="outline" :href="$tabUrl('cities')">Cancel</x-ui.button>
    </x-guide.page-heading>

    <x-ui.card :padded="false" class="mt-6 max-w-[640px] p-6">
        <form method="POST" action="{{ $editing ? route('admin.cities.update', $editing->id) : route('admin.cities.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="city-name" class="{{ $label }}">Name</label>
                    <input id="city-name" type="text" name="name" value="{{ old('name', $editing->name ?? null) }}" required maxlength="255" class="{{ $input }}">
                </div>
                <div>
                    <label for="city-country" class="{{ $label }}">Country</label>
                    <input id="city-country" type="text" name="country" value="{{ old('country', $editing->country ?? null) }}" required maxlength="255" class="{{ $input }}">
                </div>
            </div>

            <div>
                <label for="city-description" class="{{ $label }}">Description</label>
                <textarea id="city-description" name="description" rows="5" maxlength="5000" class="{{ $input }} resize-y leading-relaxed">{{ old('description', $editing->description ?? null) }}</textarea>
            </div>

            <div>
                <label for="city-hero" class="{{ $label }}">Hero image URL</label>
                <input id="city-hero" type="url" name="hero_image_url" value="{{ old('hero_image_url', $editing->hero_image_url ?? null) }}" maxlength="255" placeholder="https://…" class="{{ $input }}">
            </div>

            <label class="flex items-center gap-2 text-[13px]">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $editing ? (bool) $editing->is_featured : false))>
                Feature this city on the homepage
            </label>

            <x-ui.button type="submit" class="mt-2">{{ $editing ? 'Save changes' : 'Add city' }}</x-ui.button>
        </form>
    </x-ui.card>

    @if ($editing)
        <x-ui.card :padded="false" class="mt-4 max-w-[640px] p-6">
            <form method="POST" action="{{ route('admin.cities.destroy', $editing->id) }}" class="flex flex-wrap items-center gap-4">
                @csrf
                <x-ui.button type="submit" size="sm" variant="outline">Delete city</x-ui.button>
                <p class="text-[11px] text-ink/60">Only cities without guides, tours, venues or applications can be deleted.</p>
            </form>
        </x-ui.card>
    @endif
@else
    <x-guide.page-heading eyebrow="Destinations" heading="Cities">
        <x-ui.button size="sm" :href="$tabUrl('cities', ['new' => 1])">
            <x-icon name="plus" class="h-3.5 w-3.5" />
            Add city
        </x-ui.button>
    </x-guide.page-heading>

    <div class="mt-6 overflow-x-auto border border-ink-border bg-cream-1">
        <table class="w-full min-w-[720px] lg:min-w-0 text-left text-sm">
            <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-medium">City</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">Active guides</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">Starting rate</th>
                    <th scope="col" class="px-4 py-3.5 font-medium">Tours</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-medium">Featured</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-medium">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cities as $city)
                    <tr class="border-b border-ink-border last:border-b-0">
                        <td class="px-4 py-3.5 align-middle text-[13px]">{{ $city->name }}, {{ $city->country }}</td>
                        <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $city->guides_count }}</td>
                        <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">
                            @if ($city->min_rate !== null)
                                {{ $money($city->min_rate) }}/hr
                            @else
                                <span class="text-ink/40">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 align-middle text-[13px] tabular-nums">{{ $city->tours_count }}</td>
                        <td class="px-4 py-3.5 text-right align-middle">
                            <form method="POST" action="{{ route('admin.cities.featured', $city->id) }}" class="flex justify-end">
                                @csrf
                                <input type="hidden" name="is_featured" value="{{ $city->is_featured ? 0 : 1 }}">
                                <x-ui.button
                                    type="submit"
                                    size="sm"
                                    :variant="$city->is_featured ? 'primary' : 'outline'"
                                    title="{{ $city->is_featured ? 'Featured on the homepage. Click to make this city standard.' : 'Standard listing. Click to feature this city on the homepage.' }}"
                                >{{ $city->is_featured ? 'Featured' : 'Standard' }}</x-ui.button>
                            </form>
                        </td>
                        <td class="px-4 py-3.5 text-right align-middle">
                            <x-ui.button size="sm" variant="outline" :href="$tabUrl('cities', ['edit' => $city->id])">Edit</x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-sm text-ink/60">No cities yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

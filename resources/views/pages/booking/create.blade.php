@extends('layouts.app', ['title' => 'Book '.$tour->title])

@section('content')
    @php
        $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
        $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
        $currency = app('db')->table('settings')->where('key', 'default_currency')->value('value') ?: 'EUR';
        $minutes = (int) $tour->duration_minutes;
        $duration = $minutes >= 60
            ? intdiv($minutes, 60).'h'.($minutes % 60 ? ' '.($minutes % 60).'m' : '')
            : $minutes.'m';
    @endphp

    <section class="container-page py-12">
        <div class="grid gap-8 lg:grid-cols-[1.4fr_1fr]">
            <x-ui.card tone="tone1" :padded="false" class="p-6 sm:p-8">
                @if ($tour->city_name)
                    <p class="eyebrow">{{ $tour->city_name }}</p>
                @endif
                <h1 class="mt-2 text-3xl font-light">{{ $tour->title }}</h1>

                <div class="mt-4 flex items-center gap-3">
                    <x-ui.avatar :src="$tour->guide_avatar" :name="$tour->guide_name" />
                    <p class="text-sm text-ink/75">with {{ $tour->guide_name }}</p>
                </div>

                @if ($tour->description)
                    <p class="mt-6 whitespace-pre-line text-sm leading-relaxed text-ink/80">{{ $tour->description }}</p>
                @endif

                <dl class="mt-6 space-y-3 border-t border-ink-border pt-5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink/65">Duration</dt>
                        <dd class="text-right">{{ $duration }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink/65">Meeting point</dt>
                        <dd class="text-right">{{ $tour->meeting_point_name ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink/65">Group size</dt>
                        <dd class="text-right">Up to {{ $maxGuests }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card tone="tone1" :padded="false" class="self-start p-6 sm:p-8">
                @if ($errors->first('action'))
                    <x-ui.alert variant="error" class="mb-5">{{ $errors->first('action') }}</x-ui.alert>
                @endif

                @if ($slots->isEmpty())
                    <p class="text-sm text-ink/75">This guide has no free dates right now.</p>
                @else
                    @unless ($paypalEnabled)
                        <x-ui.alert variant="info" class="mb-5">Online payment is not configured yet.</x-ui.alert>
                    @endunless

                    <form method="POST" action="{{ route('bookings.checkout', $tour->id) }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="field-slot_id" class="{{ $label }}">Date and time</label>
                            <select id="field-slot_id" name="slot_id" required class="{{ $input }}">
                                <option value="">Choose a date and time</option>
                                @foreach ($slots as $slot)
                                    <option value="{{ $slot->id }}" @selected((string) old('slot_id') === (string) $slot->id)>{{ \Carbon\Carbon::parse(substr((string) $slot->date, 0, 10))->format('D, M j Y') }} · {{ substr((string) $slot->start_time, 0, 5) }}</option>
                                @endforeach
                            </select>
                            @error('slot_id')
                                <p class="mt-1.5 text-xs text-red-900">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="field-guests" class="{{ $label }}">Guests</label>
                            <input id="field-guests" name="guests" type="number" min="1" max="{{ $maxGuests }}" value="{{ old('guests', 1) }}" required class="{{ $input }}">
                            @error('guests')
                                <p class="mt-1.5 text-xs text-red-900">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="field-meeting_preferences" class="{{ $label }}">Anything the guide should know?</label>
                            <textarea id="field-meeting_preferences" name="meeting_preferences" rows="4" class="{{ $input }}">{{ old('meeting_preferences') }}</textarea>
                            @error('meeting_preferences')
                                <p class="mt-1.5 text-xs text-red-900">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-baseline justify-between border-t border-ink-border pt-5">
                            <span class="{{ $label }}">Total</span>
                            <span class="text-2xl font-light tabular-nums">{{ number_format($total, 2) }} {{ $currency }}</span>
                        </div>

                        <p class="text-xs text-ink/60">Price is for the whole group. Your payment is held securely and only released to the guide 24 hours after the tour. If the guide declines, you are refunded in full.</p>

                        <x-ui.button type="submit" size="lg" class="w-full" :disabled="! $paypalEnabled">Pay with PayPal</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        </div>
    </section>
@endsection

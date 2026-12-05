@extends('layouts.app', ['title' => 'Become a guide'])

@section('content')
    @php
        $input = 'mt-1.5 w-full border bg-cream-canvas px-3.5 py-2.5 text-base text-ink placeholder:text-ink/45 transition-colors focus:border-ink focus:outline-none sm:text-sm';
        $label = 'block text-[11px] font-medium uppercase tracking-[0.08em] text-ink/65';
        $inReview = auth()->check() && $application && in_array($application->status, ['pending', 'info_requested', 'approved'], true);
        $statusLabels = ['pending' => 'In review', 'info_requested' => 'More info needed', 'approved' => 'Approved'];
        $border = fn (string $field) => $errors->has($field) ? 'border-red-800/70' : 'border-ink-border-strong';
    @endphp

    <section class="bg-cream-canvas py-12 sm:py-16">
        <div class="mx-auto w-full max-w-[640px] px-4 sm:px-6">
            <x-ui.card tone="tone1" :padded="false" class="p-6 sm:p-8 md:p-10">
                <p class="eyebrow">Host in your city</p>
                <h1 class="mt-2 text-3xl font-light">Become a guide</h1>
                <p class="mt-2 text-sm text-ink/75">Travelers book verified in-person guides for real meetups in your city. Every application is reviewed by our team before you can host.</p>

                @if (session('status'))
                    <x-ui.alert variant="success" class="mt-6">{{ session('status') }}</x-ui.alert>
                @endif

                @if ($errors->first('action'))
                    <x-ui.alert variant="error" class="mt-6">{{ $errors->first('action') }}</x-ui.alert>
                @endif

                @if ($inReview)
                    <div class="mt-6 border border-ink-border bg-cream-canvas p-5">
                        <div class="flex items-center justify-between gap-3">
                            <p class="{{ $label }}">Your application</p>
                            <x-guide.status-badge :status="$application->status">{{ $statusLabels[$application->status] }}</x-guide.status-badge>
                        </div>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-ink/65">City</dt>
                                <dd class="text-right">{{ $application->city_name ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-ink/65">Sample tour</dt>
                                <dd class="text-right">{{ $application->sample_tour_title }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-ink/65">Submitted</dt>
                                <dd class="text-right tabular-nums">{{ substr((string) $application->created_at, 0, 10) }}</dd>
                            </div>
                        </dl>

                        @if ($application->admin_note)
                            <div class="mt-4 border-t border-ink-border pt-4">
                                <p class="{{ $label }}">Note from the team</p>
                                <p class="mt-1.5 whitespace-pre-line text-sm text-ink/80">{{ $application->admin_note }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="mt-6">
                        <x-ui.button :href="route('dashboard')" size="lg" class="w-full">Back to dashboard</x-ui.button>
                    </div>
                @else
                    @if ($application && $application->status === 'rejected')
                        <x-ui.alert variant="info" class="mt-6">
                            <p class="font-medium">Your previous application was not approved.</p>
                            @if ($application->admin_note)
                                <p class="mt-1 whitespace-pre-line text-ink/80">{{ $application->admin_note }}</p>
                            @endif
                            <p class="mt-1">You can apply again.</p>
                        </x-ui.alert>
                    @endif

                    <form method="POST" action="{{ route('guide.apply') }}" class="mt-6 space-y-8">
                        @csrf

                        @guest
                            <fieldset class="space-y-4">
                                <legend class="mb-4 text-lg font-light">Your account</legend>

                                <x-form.field
                                    name="name"
                                    type="text"
                                    label="Name"
                                    placeholder="Your name"
                                    autocomplete="name"
                                    required
                                />

                                <x-form.field
                                    name="email"
                                    type="email"
                                    label="Email"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    inputmode="email"
                                    required
                                />

                                <x-form.field
                                    name="password"
                                    type="password"
                                    label="Password"
                                    placeholder="••••••••"
                                    autocomplete="new-password"
                                    hint="At least 8 characters, with upper and lower case letters, a number and a symbol. Passwords found in known data breaches are not allowed."
                                    required
                                />

                                <x-form.field
                                    name="password_confirmation"
                                    type="password"
                                    label="Confirm password"
                                    placeholder="••••••••"
                                    autocomplete="new-password"
                                    required
                                />
                            </fieldset>
                        @endguest

                        <fieldset class="space-y-4">
                            <legend class="mb-4 text-lg font-light">Your guide application</legend>

                            @auth
                                <p class="text-sm text-ink/70">Applying as {{ auth()->user()->name }} ({{ auth()->user()->email }})</p>
                            @endauth

                            <div>
                                <label for="field-city_id" class="{{ $label }}">City</label>
                                <select id="field-city_id" name="city_id" required class="{{ $input }} {{ $border('city_id') }}">
                                    <option value="">Choose your city</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city->id }}" @selected((string) old('city_id') === (string) $city->id)>{{ $city->name }}, {{ $city->country }}</option>
                                    @endforeach
                                </select>
                                @error('city_id')
                                    <p class="mt-1.5 text-xs text-red-900">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="field-bio" class="{{ $label }}">About you</label>
                                <textarea id="field-bio" name="bio" rows="5" required class="{{ $input }} {{ $border('bio') }}">{{ old('bio') }}</textarea>
                                @error('bio')
                                    <p class="mt-1.5 text-xs text-red-900">{{ $message }}</p>
                                @else
                                    <p class="mt-1.5 text-xs text-ink/60">At least 50 characters. Tell travelers who you are and why you know the city.</p>
                                @enderror
                            </div>

                            <x-form.field
                                name="sample_tour_title"
                                type="text"
                                label="Sample tour title"
                                required
                            />

                            <div>
                                <label for="field-sample_tour_description" class="{{ $label }}">Sample tour description</label>
                                <textarea id="field-sample_tour_description" name="sample_tour_description" rows="5" required class="{{ $input }} {{ $border('sample_tour_description') }}">{{ old('sample_tour_description') }}</textarea>
                                @error('sample_tour_description')
                                    <p class="mt-1.5 text-xs text-red-900">{{ $message }}</p>
                                @else
                                    <p class="mt-1.5 text-xs text-ink/60">At least 50 characters. Describe a walk you would lead.</p>
                                @enderror
                            </div>
                        </fieldset>

                        <div>
                            <x-ui.button type="submit" size="lg" class="w-full">Submit application</x-ui.button>
                        </div>
                    </form>

                    @guest
                        <div class="mt-6 space-y-2 border-t border-ink-border pt-5 text-center text-sm text-ink/75">
                            <p>
                                Only want to book tours?
                                <a href="{{ route('register') }}" class="font-medium text-ink hover:underline">Create a traveler account</a>
                            </p>
                            <p>
                                Already have an account?
                                <a href="{{ route('login') }}" class="font-medium text-ink hover:underline">Log in</a>
                            </p>
                        </div>
                    @endguest
                @endif
            </x-ui.card>
        </div>
    </section>
@endsection

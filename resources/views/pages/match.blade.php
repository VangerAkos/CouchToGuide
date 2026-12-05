@extends('layouts.app', ['title' => 'Match me with a guide', 'description' => 'Answer six quick questions and get matched with a local guide in the Balkans.'])

@section('content')
    @php
        $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
        $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
        $legendClass = 'text-2xl font-light leading-snug outline-none sm:text-3xl';
        $cardClass = 'block h-full border border-ink-border-strong bg-cream-1 p-4 text-sm transition-colors duration-150 hover:bg-cream-2 peer-checked:border-ink peer-checked:bg-cream-2 peer-checked:ring-1 peer-checked:ring-ink peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ink';

        $duration = function ($minutes) {
            $minutes = (int) $minutes;
            $hours = intdiv($minutes, 60);
            $rest = $minutes % 60;

            if ($hours === 0) {
                return $rest.' min';
            }

            return $hours.' h'.($rest > 0 ? ' '.$rest.' min' : '');
        };

        $stateText = ['yes' => 'Matches', 'partly' => 'Partly', 'no' => 'Not a match'];
    @endphp

    <section class="container-page py-12">
        @if (! $showResults)
            @php
                $interestOptions = [['value' => '', 'title' => 'Surprise me', 'desc' => null]];
                foreach ($specializations as $item) {
                    $interestOptions[] = ['value' => (string) $item->id, 'title' => $item->name, 'desc' => $item->description];
                }

                $languageOptions = [['value' => '', 'title' => 'Any language', 'desc' => null]];
                foreach ($languages as $item) {
                    $languageOptions[] = ['value' => (string) $item->code, 'title' => $item->name, 'desc' => null];
                }

                $radioSteps = [
                    [
                        'name' => 'interest',
                        'legend' => 'What are you most into?',
                        'hint' => 'Pick the kind of tour you would enjoy most.',
                        'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                        'options' => $interestOptions,
                    ],
                    [
                        'name' => 'language',
                        'legend' => 'Which language should your guide speak?',
                        'hint' => 'Your guide will explain everything in this language.',
                        'grid' => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5',
                        'options' => $languageOptions,
                    ],
                    [
                        'name' => 'budget',
                        'legend' => 'What is your budget per hour?',
                        'hint' => 'The most you would like to pay for the guide each hour.',
                        'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                        'options' => [
                            ['value' => '', 'title' => 'No limit', 'desc' => null],
                            ['value' => '20', 'title' => 'Up to €20', 'desc' => null],
                            ['value' => '35', 'title' => 'Up to €35', 'desc' => null],
                            ['value' => '50', 'title' => 'Up to €50', 'desc' => null],
                        ],
                    ],
                    [
                        'name' => 'guests',
                        'legend' => 'How many of you are coming?',
                        'hint' => 'We will look for tours that fit your group.',
                        'grid' => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
                        'options' => [
                            ['value' => '', 'title' => 'Not sure yet', 'desc' => null],
                            ['value' => '2', 'title' => 'Just me or two of us', 'desc' => null],
                            ['value' => '5', 'title' => '3 to 5 people', 'desc' => null],
                            ['value' => '8', 'title' => '6 or more', 'desc' => null],
                        ],
                    ],
                ];

                $priorityOptions = [
                    ['value' => 'rating', 'title' => 'Best rated', 'desc' => 'Guides travellers love most.'],
                    ['value' => 'price', 'title' => 'Best price', 'desc' => 'The lowest price per hour.'],
                    ['value' => 'experience', 'title' => 'Most experienced', 'desc' => 'Guides with the most reviews.'],
                ];
                $priority = (string) ($answers['priority'] ?: 'rating');
            @endphp

            <x-ui.section-heading eyebrow="Match me" title="Find the right guide for your trip" />
            <p class="mt-4 max-w-xl text-sm leading-relaxed text-ink/75">Answer six quick questions and we will suggest the local guide who fits you best. Every question can be left open.</p>

            <x-ui.card tone="tone1" class="mt-8">
                <form method="GET" action="{{ route('match') }}" data-match-quiz>
                    <input type="hidden" name="go" value="1">

                    <div data-match-progress hidden class="mb-8">
                        <p data-match-progress-text aria-live="polite" class="{{ $label }}">Question 1 of 6</p>
                        <div class="mt-3 flex gap-1.5" aria-hidden="true">
                            @for ($i = 0; $i < 6; $i++)
                                <div data-match-segment class="h-1 flex-1 {{ $i === 0 ? 'bg-ink' : 'bg-ink/15' }}"></div>
                            @endfor
                        </div>
                    </div>

                    <div class="space-y-12">
                        <fieldset data-match-step class="min-w-0">
                            <legend tabindex="-1" class="{{ $legendClass }}">Where are you going?</legend>
                            <p class="mt-2 text-sm text-ink/70">Leave it empty for anywhere in the Balkans.</p>
                            <div class="mt-6 max-w-md">
                                <label for="match-city" class="{{ $label }}">City</label>
                                <x-city-picker :cities="$cities" :value="$answers['city']" id="match-city" placeholder="Anywhere in the Balkans — type to search" :input-class="$input" />
                            </div>
                        </fieldset>

                        @foreach ($radioSteps as $step)
                            <fieldset data-match-step class="min-w-0">
                                <legend tabindex="-1" class="{{ $legendClass }}">{{ $step['legend'] }}</legend>
                                <p class="mt-2 text-sm text-ink/70">{{ $step['hint'] }}</p>
                                <div class="mt-6 grid gap-3 {{ $step['grid'] }}">
                                    @foreach ($step['options'] as $option)
                                        <label class="block min-w-0 cursor-pointer">
                                            <input type="radio" class="peer sr-only" name="{{ $step['name'] }}" value="{{ $option['value'] }}" @checked((string) $answers[$step['name']] === (string) $option['value'])>
                                            <span class="{{ $cardClass }}">
                                                <span class="block break-words font-medium">{{ $option['title'] }}</span>
                                                @if ($option['desc'])
                                                    <span class="mt-1 block text-xs leading-relaxed text-ink/70">{{ $option['desc'] }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach

                        <fieldset data-match-step class="min-w-0">
                            <legend tabindex="-1" class="{{ $legendClass }}">When, and what matters most?</legend>
                            <p class="mt-2 text-sm text-ink/70">The date is optional. Then tell us what to put first.</p>

                            <div class="mt-6 max-w-xs">
                                <label for="match-date" class="{{ $label }}">Date (optional)</label>
                                <input id="match-date" type="date" name="date" value="{{ $answers['date'] }}" min="{{ now()->toDateString() }}" class="{{ $input }}">
                            </div>

                            <p class="{{ $label }} mt-8">What matters most</p>
                            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                @foreach ($priorityOptions as $option)
                                    <label class="block min-w-0 cursor-pointer">
                                        <input type="radio" class="peer sr-only" name="priority" value="{{ $option['value'] }}" @checked($priority === $option['value'])>
                                        <span class="{{ $cardClass }}">
                                            <span class="block font-medium">{{ $option['title'] }}</span>
                                            <span class="mt-1 block text-xs leading-relaxed text-ink/70">{{ $option['desc'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    <div class="mt-10 flex items-center justify-end gap-3 border-t border-ink-border pt-6">
                        <div data-match-nav hidden class="flex flex-1 items-center justify-between gap-3">
                            <x-ui.button variant="outline" data-match-back>
                                <x-icon name="chevron-left" class="h-4 w-4" />
                                <span>Back</span>
                            </x-ui.button>
                            <x-ui.button data-match-next>
                                <span>Next</span>
                                <x-icon name="chevron-right" class="h-4 w-4" />
                            </x-ui.button>
                        </div>
                        <x-ui.button type="submit" data-match-submit>
                            <x-icon name="search" class="h-4 w-4" />
                            <span>Find my guide</span>
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @else
            @php
                $guide = $best['guide'] ?? null;
                $score = $best['score'] ?? 0;

                if ($best === null) {
                    $resultTitle = 'No guides are available yet';
                    $resultText = 'Please check back soon, or browse everything we have.';
                } else {
                    $resultTitle = $score === 100 ? 'We found your guide' : 'Your closest match';
                    $resultText = $answered === 0
                        ? 'You did not narrow anything down, so here is our best rated guide.'
                        : ($score === 100
                            ? 'This guide fits everything you asked for.'
                            : 'Nobody fits every answer, so this is the guide who fits most of them.');
                }
            @endphp

            <x-ui.section-heading eyebrow="Your match" :title="$resultTitle" />
            <p class="mt-4 max-w-xl text-sm leading-relaxed text-ink/75">{{ $resultText }}</p>

            @if ($best === null)
                <x-ui.card tone="tone3" class="mt-8 text-center">
                    <p class="text-lg font-light">We could not find a guide to suggest right now.</p>
                    <p class="mt-2 text-sm text-ink/75">New guides join all the time. Have a look at everyone who is available.</p>
                    <div class="mt-5">
                        <x-ui.button :href="route('search')" variant="secondary">Browse all guides</x-ui.button>
                    </div>
                </x-ui.card>
            @else
                @php
                    $name = $guide->user?->name ?? '';
                    $profileUrl = url('/guide/'.$guide->id);
                    $languageNames = $guide->languages?->pluck('name')->implode(' · ');
                    $tour = $best['tour'] ?? null;
                @endphp

                <x-ui.card tone="tone1" :padded="false" class="mt-8 grid lg:grid-cols-2">
                    <div class="min-w-0 border-b border-ink-border p-5 sm:p-8 lg:border-b-0 lg:border-r">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-4">
                                <x-ui.avatar :src="$guide->user?->avatar_url" :name="$name" size="lg" />
                                <div class="min-w-0">
                                    <h3 class="break-words text-2xl font-light leading-snug">
                                        <a href="{{ $profileUrl }}" class="hover:underline">{{ $name }}</a>
                                    </h3>
                                    @if ($guide->city)
                                        <p class="text-xs uppercase tracking-[0.06em] text-ink/65">{{ $guide->city->name }}, {{ $guide->city->country }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-5xl font-light leading-none tabular-nums">{{ $score }}%</p>
                                <p class="{{ $label }} mt-2">match</p>
                            </div>
                        </div>

                        @if ($guide->verified || $guide->verified_by_admin)
                            <div class="mt-5 flex flex-wrap gap-1.5">
                                @if ($guide->verified)
                                    <x-ui.chip variant="ink">
                                        <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                        Verified
                                    </x-ui.chip>
                                @endif
                                @if ($guide->verified_by_admin)
                                    <x-ui.chip variant="ink">
                                        <x-icon name="shield-check" class="h-3.5 w-3.5" />
                                        Verified by Admin
                                    </x-ui.chip>
                                @endif
                            </div>
                        @endif

                        <dl class="mt-5 space-y-2 text-sm text-ink/80">
                            @if ($guide->specialization_name)
                                <div>
                                    <dt class="sr-only">Specialization</dt>
                                    <dd class="font-medium text-ink">{{ $guide->specialization_name }}</dd>
                                </div>
                            @endif
                            @if ($guide->review_count)
                                <div class="flex items-center gap-1 font-medium tabular-nums">
                                    <dt class="sr-only">Rating</dt>
                                    <x-icon name="star" class="h-3.5 w-3.5 fill-ink" />
                                    <dd>
                                        <span>{{ number_format((float) $guide->rating_avg, 2) }}</span>
                                        <span class="text-ink/55">({{ $guide->review_count }})</span>
                                    </dd>
                                </div>
                            @endif
                            @if ($languageNames)
                                <div class="flex items-center gap-1.5 text-xs text-ink/75">
                                    <dt class="sr-only">Languages</dt>
                                    <x-icon name="globe" class="h-3.5 w-3.5" />
                                    <dd class="min-w-0 break-words">{{ $languageNames }}</dd>
                                </div>
                            @endif
                            <div class="font-medium tabular-nums">
                                <dt class="sr-only">Price per hour</dt>
                                <dd>€{{ (float) $guide->price_per_hour + 0 }}<span class="text-xs font-normal text-ink/65"> / hr</span></dd>
                            </div>
                        </dl>

                        @if ($guide->bio)
                            <p class="mt-5 line-clamp-4 text-sm leading-relaxed text-ink/80">{{ $guide->bio }}</p>
                        @endif
                    </div>

                    <div class="min-w-0 p-5 sm:p-8">
                        <p class="eyebrow">Why this guide</p>
                        <ul class="mt-4 space-y-3">
                            @foreach ($best['reasons'] as $reason)
                                <li class="flex items-start gap-3 text-sm">
                                    @if ($reason['state'] === 'yes')
                                        <x-icon name="check-circle" class="mt-0.5 h-4 w-4" />
                                    @elseif ($reason['state'] === 'partly')
                                        <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                                    @else
                                        <x-icon name="x" class="mt-0.5 h-4 w-4" />
                                    @endif
                                    <p class="min-w-0 break-words">
                                        @if ($reason['state'] === 'yes')
                                            <span class="sr-only">{{ $stateText['yes'] }}: </span>
                                        @else
                                            <x-ui.chip variant="subtle" class="mr-1.5 px-2 py-0.5 text-[10px]">{{ $stateText[$reason['state']] ?? 'Not a match' }}</x-ui.chip>
                                        @endif
                                        <span class="font-medium">{{ $reason['label'] }}.</span>
                                        <span class="text-ink/80">{{ $reason['text'] }}</span>
                                    </p>
                                </li>
                            @endforeach
                        </ul>

                        @if ($tour)
                            <div class="mt-8 border border-ink-border bg-cream-2 p-5">
                                <p class="eyebrow">Suggested tour</p>
                                <h4 class="mt-1 break-words text-lg font-normal leading-snug">{{ $tour->title }}</h4>
                                <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs text-ink/75">
                                    <div class="flex items-center gap-1.5">
                                        <dt class="sr-only">Duration</dt>
                                        <x-icon name="clock" class="h-3.5 w-3.5" />
                                        <dd>{{ $duration($tour->duration_minutes) }}</dd>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <dt class="sr-only">Group size</dt>
                                        <x-icon name="users" class="h-3.5 w-3.5" />
                                        <dd>Up to {{ $tour->max_group_size }} guests</dd>
                                    </div>
                                </dl>
                                <div class="mt-5 flex flex-wrap gap-3">
                                    <x-ui.button :href="url('/tours/'.$tour->id.'/book')">Book this tour</x-ui.button>
                                    <x-ui.button :href="$profileUrl" variant="secondary">View profile</x-ui.button>
                                </div>
                            </div>
                        @else
                            <div class="mt-8">
                                <x-ui.button :href="$profileUrl">View profile</x-ui.button>
                            </div>
                        @endif
                    </div>
                </x-ui.card>

                @if ($others->isNotEmpty())
                    <div class="mt-12">
                        <x-ui.section-heading eyebrow="Alternatives" title="Other close matches" />
                        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                            @foreach ($others as $other)
                                @php
                                    $otherGuide = $other['guide'];
                                    $otherName = $otherGuide->user?->name ?? '';
                                    $differs = collect($other['reasons'])->where('state', '!=', 'yes')->take(2);
                                @endphp
                                <x-ui.card as="article" tone="tone1" class="flex h-full flex-col justify-between gap-4 p-5">
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <h3 class="break-words text-lg font-medium leading-snug">
                                                    <a href="{{ url('/guide/'.$otherGuide->id) }}" class="hover:underline">{{ $otherName }}</a>
                                                </h3>
                                                @if ($otherGuide->city)
                                                    <p class="text-xs uppercase tracking-[0.06em] text-ink/65">{{ $otherGuide->city->name }}</p>
                                                @endif
                                            </div>
                                            <x-ui.chip variant="default" class="tabular-nums">{{ $other['score'] }}% match</x-ui.chip>
                                        </div>

                                        <div class="mt-4 text-sm text-ink/80">
                                            @if ($differs->isEmpty())
                                                <p>Fits everything you asked for</p>
                                            @else
                                                <ul class="space-y-1">
                                                    @foreach ($differs as $reason)
                                                        <li class="break-words">Differs: {{ $reason['label'] }}, {{ $reason['text'] }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="border-t border-ink-border pt-4 text-sm font-medium tabular-nums">
                                        €{{ (float) $otherGuide->price_per_hour + 0 }}<span class="text-xs font-normal text-ink/65"> / hr</span>
                                    </div>
                                </x-ui.card>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

            <div class="mt-12 flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-ink-border pt-6">
                <a href="{{ route('match', array_filter($answers) + ['edit' => 1]) }}" class="link-underline text-sm">Change my answers</a>
                <a href="{{ route('match') }}" class="link-underline text-sm">Start over</a>
                <a href="{{ route('search') }}" class="link-underline text-sm">Browse all guides</a>
            </div>
        @endif
    </section>
@endsection

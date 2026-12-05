@extends('layouts.app', ['title' => $guide->user->name, 'description' => \Illuminate\Support\Str::limit((string) $guide->bio, 155)])

@section('content')
    <section class="container-page py-12">
        <x-ui.card tone="tone1" :padded="false" class="p-6 sm:p-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                <x-ui.avatar :src="$guide->user->avatar_url" :name="$guide->user->name" size="xl" />

                <div class="min-w-0 flex-1">
                    @if ($specialization)
                        <p class="eyebrow">{{ $specialization }}</p>
                    @endif
                    <h1 class="mt-2 text-3xl font-light">{{ $guide->user->name }}</h1>

                    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink/75">
                        @if ($guide->city)
                            <a href="{{ route('cities.show', $guide->city->slug) }}" class="inline-flex items-center gap-1.5 hover:underline">
                                <x-icon name="map-pin" class="h-4 w-4" />
                                <span>{{ $guide->city->name }}, {{ $guide->city->country }}</span>
                            </a>
                        @endif
                        @if ($guide->review_count)
                            <span class="inline-flex items-center gap-1 font-medium tabular-nums text-ink">
                                <x-icon name="star" class="h-4 w-4 fill-ink" />
                                {{ number_format((float) $guide->rating_avg, 2) }}
                                <span class="font-normal text-ink/55">({{ $guide->review_count }} {{ $guide->review_count === 1 ? 'review' : 'reviews' }})</span>
                            </span>
                        @endif
                        @if ($guide->languages->isNotEmpty())
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="globe" class="h-4 w-4" />
                                <span>{{ $guide->languages->pluck('name')->implode(' · ') }}</span>
                            </span>
                        @endif
                    </div>

                    @if ($guide->verified || $guide->verified_by_admin)
                        <div class="mt-4 flex flex-wrap gap-1.5">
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

                    @if ($guide->bio)
                        <p class="mt-6 max-w-3xl whitespace-pre-line text-sm leading-relaxed text-ink/80">{{ $guide->bio }}</p>
                    @endif
                </div>

                @if ($hourlyRate)
                    <div class="shrink-0 border-t border-ink-border pt-4 sm:border-l sm:border-t-0 sm:pl-6 sm:pt-0">
                        <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Hourly rate</p>
                        <p class="mt-1 text-2xl font-light tabular-nums">{{ $hourlyRate }}<span class="text-xs font-normal text-ink/65"> / hr</span></p>
                    </div>
                @endif
            </div>
        </x-ui.card>
    </section>

    <section id="tours" class="border-t border-ink-border bg-cream-3 py-12">
        <div class="container-page">
            <x-ui.section-heading eyebrow="Experiences" title="Tours" />

            @if ($tours->isEmpty())
                <x-ui.card tone="tone1" class="mt-8 text-center">
                    <p class="text-sm text-ink/75">{{ $guide->user->name }} has no tours available to book right now.</p>
                </x-ui.card>
            @else
                <div class="mt-8 space-y-6">
                    @foreach ($tours as $tour)
                        @include('pages.browse.partials.tour-card', ['tour' => $tour])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section id="reviews" class="border-t border-ink-border py-12">
        <div class="container-page">
            <x-ui.section-heading eyebrow="Feedback" title="Reviews" />

            @if ($reviews->isEmpty())
                <x-ui.card tone="tone3" class="mt-8 text-center">
                    <p class="text-sm text-ink/75">No reviews yet. Reviews appear here after travelers complete a tour.</p>
                </x-ui.card>
            @else
                <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2">
                    @foreach ($reviews as $review)
                        <x-ui.card as="article" tone="tone3" class="flex flex-col gap-4">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                <x-ui.rating-stars :rating="(int) $review->rating" />
                                <time datetime="{{ $review->created_at?->toDateString() }}" class="text-xs text-ink/65">{{ $review->created_at?->format('M j, Y') }}</time>
                            </div>
                            @if ($review->comment)
                                <blockquote class="text-sm leading-relaxed text-ink/80">“{{ $review->comment }}”</blockquote>
                            @endif
                            <p class="text-xs font-medium">{{ $review->traveler?->name }}</p>

                            @if ($review->guide_reply)
                                <div class="border-t border-ink-border pt-4">
                                    <p class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Reply from {{ $guide->user->name }}</p>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink/80">{{ $review->guide_reply }}</p>
                                </div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>

                @include('guide.partials.pager', ['paginator' => $reviews])
            @endif
        </div>
    </section>
@endsection

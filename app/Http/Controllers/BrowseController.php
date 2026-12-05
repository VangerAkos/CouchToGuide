<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\GuideData;
use App\Models\Language;
use App\Models\Review;
use App\Models\Tour;
use App\Models\VenueEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrowseController extends Controller
{
    private const PER_PAGE = 12;

    public function search(Request $request): View
    {
        // The home search bar submits city, q and date (and no type); the text box is
        // labelled "Event or Venue", so such a submission defaults to the events tab.
        $fromHomeBar = $request->query('type') === null
            && ($request->query->has('q') || $request->query->has('date'));

        $raw = $request->query();
        if (isset($raw['q']) && is_string($raw['q'])) {
            $raw['q'] = mb_substr(trim($raw['q']), 0, 100);
        }

        // valid() keeps only the inputs that passed, so a bad value is ignored instead of failing the page.
        $input = Validator::make($raw, [
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:guides,tours,events'],
            'language' => ['nullable', 'string', 'max:10'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ])->valid();

        $q = trim((string) ($input['q'] ?? ''));
        // The city box is free text: it may hold a slug (old links), a city name or part of one.
        $cityText = trim((string) ($input['city'] ?? ''));
        $cityIds = $cityText === '' ? null : $this->matchCities($cityText)->pluck('id')->all();
        $exactCity = $cityText === '' ? null : City::where('slug', $cityText)->value('name');
        $languageCode = (string) ($input['language'] ?? '');
        $date = (string) ($input['date'] ?? '');
        $type = $input['type'] ?? ($fromHomeBar ? 'events' : 'guides');

        $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $like = '%'.$q.'%';
        $currency = $this->currency();

        if ($type === 'tours') {
            $query = Tour::query()
                ->where('tours.status', 'active')
                ->whereHas('guide', fn (Builder $g) => $this->constrainActiveGuide($g))
                ->with(['guide.user', 'city'])
                ->orderBy('tours.title')
                ->orderBy('tours.id');

            if ($q !== '') {
                $query->where(function (Builder $w) use ($op, $like) {
                    $w->where('tours.title', $op, $like)
                        ->orWhere('tours.description', $op, $like)
                        ->orWhere('tours.meeting_point_name', $op, $like)
                        ->orWhereHas('city', fn (Builder $c) => $c->where('cities.name', $op, $like))
                        ->orWhereHas('guide.user', fn (Builder $u) => $u->where('users.name', $op, $like));
                });
            }
            if ($cityIds !== null) {
                $query->whereIn('tours.city_id', $cityIds);
            }
            if ($languageCode !== '') {
                $query->whereHas('guide.languages', fn (Builder $l) => $l->where('languages.code', $languageCode));
            }

            $results = $query->paginate(self::PER_PAGE)->withQueryString();
            $this->decorateTours($results->getCollection(), $currency);
        } elseif ($type === 'events') {
            $query = VenueEvent::query()
                ->with('city')
                ->withCount(['tours' => fn (Builder $t) => $t->where('tours.status', 'active')])
                ->withMin(['tours' => fn (Builder $t) => $t->where('tours.status', 'active')], 'price_per_hour')
                ->orderByRaw('venues_events.start_date IS NULL, venues_events.start_date')
                ->orderBy('venues_events.name')
                ->orderBy('venues_events.id');

            if ($q !== '') {
                $query->where(function (Builder $w) use ($op, $like) {
                    $w->where('venues_events.name', $op, $like)
                        ->orWhere('venues_events.description', $op, $like)
                        ->orWhere('venues_events.address', $op, $like);
                });
            }
            if ($cityIds !== null) {
                $query->whereIn('venues_events.city_id', $cityIds);
            }
            if ($date !== '') {
                // Venues without dates are open year-round; events must cover the chosen day.
                $query->where(function (Builder $w) use ($date) {
                    $w->whereNull('venues_events.start_date')
                        ->orWhere(function (Builder $d) use ($date) {
                            $d->where('venues_events.start_date', '<=', $date)
                                ->where(function (Builder $e) use ($date) {
                                    $e->where('venues_events.end_date', '>=', $date)
                                        ->orWhere(function (Builder $s) use ($date) {
                                            $s->whereNull('venues_events.end_date')
                                                ->where('venues_events.start_date', '=', $date);
                                        });
                                });
                        });
                });
            }

            $results = $query->paginate(self::PER_PAGE)->withQueryString();
        } else {
            $type = 'guides';
            $query = $this->activeGuides()
                ->with(['user', 'city', 'languages'])
                ->orderByDesc('guide_data.rating_avg')
                ->orderBy('guide_data.id');

            if ($q !== '') {
                $query->where(function (Builder $w) use ($op, $like) {
                    $w->where('guide_data.bio', $op, $like)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('users.name', $op, $like))
                        ->orWhereHas('city', fn (Builder $c) => $c->where('cities.name', $op, $like));
                });
            }
            if ($cityIds !== null) {
                $query->whereIn('guide_data.city_id', $cityIds);
            }
            if ($languageCode !== '') {
                $query->whereHas('languages', fn (Builder $l) => $l->where('languages.code', $languageCode));
            }

            $results = $query->paginate(self::PER_PAGE)->withQueryString();
        }

        return view('pages.browse.search', [
            'results' => $results,
            'type' => $type,
            'q' => $q,
            'cityText' => $exactCity ?? $cityText,
            'languageCode' => $languageCode,
            'date' => $date,
            'cities' => City::orderBy('name')->get(['id', 'name', 'country', 'slug']),
            'languages' => Language::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    /** Every city, with an optional name or country search. */
    public function cities(Request $request): View
    {
        $q = $request->query('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';

        $query = $q === '' ? City::query() : $this->matchCities($q);

        return view('pages.browse.cities', [
            'q' => $q,
            'total' => City::count(),
            'cities' => $query
                ->withCount(['guides' => fn (Builder $g) => $this->constrainActiveGuide($g)])
                ->withMin(['guides' => fn (Builder $g) => $this->constrainActiveGuide($g)], 'price_per_hour')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Cities whose slug, name or country matches the text. The slug comparison makes
     * "nis" find "Niš" and "cacak" find "Čačak" on every database.
     */
    private function matchCities(string $text): Builder
    {
        $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $like = '%'.$text.'%';
        $slug = Str::slug($text);

        return City::query()->where(function (Builder $w) use ($text, $op, $like, $slug) {
            $w->where('cities.slug', $text)
                ->orWhere('cities.name', $op, $like)
                ->orWhere('cities.country', $op, $like);

            if ($slug !== '') {
                $w->orWhere('cities.slug', 'like', '%'.$slug.'%');
            }
        });
    }

    public function guide(int $guide): View
    {
        $profile = $this->activeGuides()
            ->with(['user', 'city', 'languages'])
            ->where('guide_data.id', $guide)
            ->firstOrFail();

        $currency = $this->currency();

        $tours = Tour::query()
            ->where('guide_id', $profile->id)
            ->where('status', 'active')
            ->orderBy('title')
            ->orderBy('id')
            ->get();
        $this->decorateTours($tours, $currency);

        $reviews = Review::query()
            ->where('guide_id', $profile->id)
            ->where('status', 'visible')
            ->with('traveler')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(6)
            ->fragment('reviews');

        return view('pages.browse.guide', [
            'guide' => $profile,
            'specialization' => DB::table('specializations')->where('id', $profile->specialization_id)->value('name'),
            'hourlyRate' => $profile->price_per_hour !== null ? $this->money((float) $profile->price_per_hour, $currency) : null,
            'tours' => $tours,
            'reviews' => $reviews,
        ]);
    }

    public function city(string $slug): View
    {
        $city = City::where('slug', $slug)->firstOrFail();

        return view('pages.browse.city', [
            'city' => $city,
            'guides' => $this->activeGuides()
                ->where('guide_data.city_id', $city->id)
                ->with(['user', 'city', 'languages'])
                ->orderByDesc('guide_data.rating_avg')
                ->orderBy('guide_data.id')
                ->take(12)
                ->get(),
            'events' => VenueEvent::query()
                ->where('venues_events.city_id', $city->id)
                ->with('city')
                ->withCount(['tours' => fn (Builder $t) => $t->where('tours.status', 'active')])
                ->withMin(['tours' => fn (Builder $t) => $t->where('tours.status', 'active')], 'price_per_hour')
                ->orderByRaw('venues_events.start_date IS NULL, venues_events.start_date')
                ->orderBy('venues_events.name')
                ->orderBy('venues_events.id')
                ->get(),
        ]);
    }

    public function event(int $venue): View
    {
        $event = VenueEvent::with('city')->findOrFail($venue);
        $currency = $this->currency();

        $tours = Tour::query()
            ->where('venue_event_id', $event->id)
            ->where('tours.status', 'active')
            ->whereHas('guide', fn (Builder $g) => $this->constrainActiveGuide($g))
            ->with(['guide.user'])
            ->orderBy('title')
            ->orderBy('id')
            ->get();
        $this->decorateTours($tours, $currency);

        return view('pages.browse.event', [
            'event' => $event,
            'tours' => $tours,
            'guides' => $this->activeGuides()
                ->where('guide_data.city_id', $event->city_id)
                ->with(['user', 'city', 'languages'])
                ->orderByDesc('guide_data.rating_avg')
                ->orderBy('guide_data.id')
                ->take(6)
                ->get(),
        ]);
    }

    /** Guides that are publicly bookable: profile active and account active. */
    private function activeGuides(): Builder
    {
        return $this->constrainActiveGuide(GuideData::query());
    }

    private function constrainActiveGuide(Builder $query): Builder
    {
        return $query
            ->where('guide_data.is_active', true)
            ->whereHas('user', fn (Builder $u) => $u->where('users.status', 'active'));
    }

    private function currency(): string
    {
        $code = strtoupper(trim((string) DB::table('settings')->where('key', 'default_currency')->value('value')));

        return $code !== '' ? $code : 'EUR';
    }

    private function money(float $amount, string $currency): string
    {
        $formatted = number_format($amount, 2, '.', ',');
        if (str_ends_with($formatted, '.00')) {
            $formatted = substr($formatted, 0, -3);
        }

        return $currency === 'EUR' ? '€'.$formatted : $formatted.' '.$currency;
    }

    /**
     * Adds cover_url, duration_label and total_label to each tour (one extra query for all covers).
     *
     * @param  iterable<Tour>  $tours
     */
    private function decorateTours(iterable $tours, string $currency): void
    {
        $ids = collect($tours)->pluck('id')->all();

        $covers = $ids === []
            ? collect()
            : DB::table('tour_images')
                ->whereIn('tour_id', $ids)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['tour_id', 'url'])
                ->unique('tour_id')
                ->pluck('url', 'tour_id');

        foreach ($tours as $tour) {
            $minutes = (int) $tour->duration_minutes;
            $duration = $minutes >= 60
                ? intdiv($minutes, 60).'h'.($minutes % 60 ? ' '.($minutes % 60).'m' : '')
                : $minutes.'m';

            $tour->setAttribute('cover_url', $covers->get($tour->id));
            $tour->setAttribute('duration_label', $duration);
            $tour->setAttribute('total_label', $this->money(round((float) $tour->price_per_hour * $minutes / 60, 2), $currency));
        }
    }
}

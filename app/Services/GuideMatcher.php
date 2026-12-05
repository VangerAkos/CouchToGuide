<?php

namespace App\Services;

use App\Models\City;
use App\Models\GuideData;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Scores every live guide against the answers of the "Match me with a guide" quiz.
 *
 * Each answered question is worth a number of points (WEIGHTS). A guide earns all,
 * half or none of them. The score is the share of points earned out of the points
 * that were asked for, so a guide who fits everything gets 100 and the closest
 * guide still comes out on top when nobody fits everything.
 */
class GuideMatcher
{
    public const WEIGHTS = [
        'city' => 30,
        'interest' => 25,
        'language' => 15,
        'budget' => 15,
        'guests' => 10,
        'date' => 5,
    ];

    public const BUDGETS = ['20', '35', '50'];

    public const GROUPS = ['2', '5', '8'];

    public const PRIORITIES = ['rating', 'price', 'experience'];

    /** A price up to this much over the budget still counts as a partial fit. */
    private const BUDGET_STRETCH = 1.25;

    /**
     * @param  array{city:string,interest:string,language:string,budget:string,guests:string,date:string,priority:string}  $answers
     * @return Collection<int, array{guide:GuideData,score:int,reasons:array<int,array{label:string,state:string,text:string}>,tour:?Tour}>
     */
    public function match(array $answers, int $limit = 4): Collection
    {
        $cities = $answers['city'] !== '' ? $this->matchCities($answers['city']) : collect();
        $countries = $cities->pluck('country')->unique()->all();
        $cityIds = $cities->pluck('id')->all();

        $specialization = $answers['interest'] !== ''
            ? DB::table('specializations')->where('id', (int) $answers['interest'])->first()
            : null;
        $language = $answers['language'] !== ''
            ? DB::table('languages')->where('code', $answers['language'])->first()
            : null;
        $specializationNames = DB::table('specializations')->pluck('name', 'id');

        $guides = GuideData::query()
            ->where('guide_data.is_active', true)
            ->whereHas('user', fn (Builder $u) => $u->where('users.status', 'active'))
            ->whereHas('tours', fn (Builder $t) => $t->where('tours.status', 'active'))
            ->with(['user', 'city', 'languages', 'tours' => fn ($t) => $t->where('tours.status', 'active')->orderBy('tours.id')])
            ->get();

        $freeOnDate = $answers['date'] !== ''
            ? DB::table('availability_slots')
                ->whereDate('date', $answers['date'])
                ->where('is_booked', false)
                ->pluck('guide_id')
                ->unique()
                ->flip()
            : collect();

        $ranked = $guides->map(function (GuideData $guide) use ($answers, $cities, $cityIds, $countries, $specialization, $language, $specializationNames, $freeOnDate) {
            $guide->setAttribute('specialization_name', $specializationNames[$guide->specialization_id] ?? null);

            $reasons = [];
            $earned = 0.0;
            $asked = 0;

            $add = function (string $key, string $label, string $state, string $text) use (&$reasons, &$earned, &$asked) {
                $asked += self::WEIGHTS[$key];
                $earned += self::WEIGHTS[$key] * ['yes' => 1, 'partly' => 0.5, 'no' => 0][$state];
                $reasons[] = ['label' => $label, 'state' => $state, 'text' => $text];
            };

            $cityName = $guide->city?->name ?? 'another city';

            if ($answers['city'] !== '') {
                if (in_array($guide->city_id, $cityIds, true)) {
                    $add('city', 'City', 'yes', "Based in {$cityName}");
                } elseif ($cities->isNotEmpty() && in_array($guide->city?->country, $countries, true)) {
                    $add('city', 'City', 'partly', "Based in {$cityName}, in the same country");
                } else {
                    $add('city', 'City', 'no', "Based in {$cityName}");
                }
            }

            if ($specialization) {
                $name = $guide->specialization_name ?? 'something else';
                $guide->specialization_id === (int) $specialization->id
                    ? $add('interest', 'Interest', 'yes', "Specializes in {$name}")
                    : $add('interest', 'Interest', 'no', "Specializes in {$name}, not {$specialization->name}");
            }

            if ($language) {
                $guide->languages->contains('code', $language->code)
                    ? $add('language', 'Language', 'yes', "Speaks {$language->name}")
                    : $add('language', 'Language', 'no', 'Speaks '.($guide->languages->pluck('name')->implode(', ') ?: 'other languages')." but not {$language->name}");
            }

            $price = (float) $guide->price_per_hour;
            $priceText = '€'.($price + 0).' per hour';

            if ($answers['budget'] !== '') {
                $budget = (float) $answers['budget'];
                if ($price <= $budget) {
                    $add('budget', 'Budget', 'yes', "{$priceText}, within your budget");
                } elseif ($price <= $budget * self::BUDGET_STRETCH) {
                    $add('budget', 'Budget', 'partly', "{$priceText}, slightly over your budget");
                } else {
                    $add('budget', 'Budget', 'no', "{$priceText}, over your budget");
                }
            }

            $tours = $guide->tours;
            $largest = (int) $tours->max('max_group_size');

            if ($answers['guests'] !== '') {
                $guests = (int) $answers['guests'];
                $largest >= $guests
                    ? $add('guests', 'Group size', 'yes', "Takes groups of up to {$largest}")
                    : $add('guests', 'Group size', 'no', "Takes groups of up to {$largest} only");
            }

            if ($answers['date'] !== '') {
                $day = \Illuminate\Support\Carbon::parse($answers['date'])->format('j M Y');
                $freeOnDate->has($guide->id)
                    ? $add('date', 'Date', 'yes', "Has free time on {$day}")
                    : $add('date', 'Date', 'no', "No free time listed on {$day}");
            }

            // The suggested tour is the first one that fits the group, otherwise the roomiest.
            $guests = (int) ($answers['guests'] ?: 0);
            $tour = $tours->first(fn (Tour $t) => $t->max_group_size >= $guests)
                ?? $tours->sortByDesc('max_group_size')->first();

            return [
                'guide' => $guide,
                'score' => $asked === 0 ? 100 : (int) round($earned / $asked * 100),
                'reasons' => $reasons,
                'tour' => $tour,
            ];
        });

        // Best score first; equal scores are settled by what the visitor said matters most.
        $priority = in_array($answers['priority'], self::PRIORITIES, true) ? $answers['priority'] : 'rating';
        $tieBreak = fn (array $m) => match ($priority) {
            'price' => -(float) $m['guide']->price_per_hour,
            'experience' => (int) $m['guide']->review_count,
            default => (float) $m['guide']->rating_avg,
        };

        return $ranked
            ->sort(fn (array $a, array $b) => [$b['score'], $tieBreak($b), (float) $b['guide']->rating_avg, $a['guide']->id]
                <=> [$a['score'], $tieBreak($a), (float) $a['guide']->rating_avg, $b['guide']->id])
            ->take($limit)
            ->values();
    }

    /** Cities whose slug, name or country matches the typed text. */
    private function matchCities(string $text): Collection
    {
        $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $slug = Str::slug($text);

        return City::query()
            ->where(function (Builder $w) use ($text, $op, $slug) {
                $w->where('slug', $text)
                    ->orWhere('name', $op, '%'.$text.'%')
                    ->orWhere('country', $op, '%'.$text.'%');

                if ($slug !== '') {
                    $w->orWhere('slug', 'like', '%'.$slug.'%');
                }
            })
            ->get(['id', 'name', 'country', 'slug']);
    }
}

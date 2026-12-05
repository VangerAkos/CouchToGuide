<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TourSeeder extends Seeder
{
    private const TITLES = [
        'History & Culture' => [
            'Old Town history walk in :city',
            'Fortress walls and their legends',
            'Empires and eras of :city',
            'Walking through :city\'s 20th century',
            'Hidden courtyards and old stories',
        ],
        'Food & Drink' => [
            'Burek, ćevapi and coffee in :city',
            'Rakija tasting with a local',
            'Green market breakfast tour',
            'Traditional dinner with a local family',
            'Street food tour of :city',
        ],
        'Nature & Hiking' => [
            'Hills and viewpoints above :city',
            'Sunrise hike near :city',
            'Parks and riverside paths of :city',
            'Half-day nature escape from :city',
            'Lakes, forests and fresh air near :city',
        ],
        'Art & Architecture' => [
            'Street art of :city',
            'Ottoman, Habsburg and modern buildings',
            'Galleries and studios of :city',
            'Socialist-era architecture walk',
            'Facades and hidden details of :city',
        ],
        'Nightlife' => [
            'Bar hopping in :city',
            'Live music evening in :city',
            'Rakija and meze night out',
            'Old town after dark',
            'Local clubs and late-night snacks',
        ],
        'Adventure Sports' => [
            'City bike tour of :city',
            'Kayak and swim day trip from :city',
            'Climbing and canyon day out near :city',
            'Active morning around :city',
            'E-bike ride to the best viewpoints',
        ],
        'Religious Heritage' => [
            'Churches and monasteries of :city',
            'Mosques, churches and synagogues of :city',
            'Sacred sites walk in :city',
            'Icons, frescoes and old chapels',
            'Faiths and traditions of :city',
        ],
        'Family Friendly' => [
            'Kids\' treasure hunt in :city',
            'Parks and playgrounds walk in :city',
            'Ice cream and fortress tour for families',
            'Legends and fairy tales of :city',
            'Easy family stroll through :city',
        ],
        'Photography' => [
            'Golden hour photo walk in :city',
            'Best photo spots in :city',
            'Old town portraits and details',
            'Sunrise photography in :city',
            'Rooftops, bridges and viewpoints',
        ],
        'Wine & Rakija' => [
            'Wine and rakija tasting in :city',
            'Local winery visit near :city',
            'Rakija stories and homemade spirits',
            'Wine bars and cellars of :city',
            'Cheese, cured meat and wine pairing',
        ],
        'default' => [
            'Highlights of :city',
            'Hidden gems of :city',
            'A local\'s :city',
            'First day in :city',
            ':city off the beaten path',
        ],
    ];

    private const DESCRIPTION_OPENERS = [
        'Meet your local guide at :venue and explore :city at a relaxed pace, with plenty of time for questions and photos.',
        'This private tour starts at :venue and shows you the side of :city that residents know best.',
        'Starting from :venue, your guide takes you through the streets of :city and shares stories you will not find in a guidebook.',
        'Spend a few hours in :city with someone who lives there, beginning at :venue.',
    ];

    private const DESCRIPTION_CLOSERS = [
        'The route can be adjusted to your interests, your pace and the weather on the day.',
        'Expect short stops for coffee, local snacks or a quiet view along the way.',
        'Comfortable shoes are recommended, and your guide is happy to suggest places to eat afterwards.',
        'Your guide will tailor the tour to your group and recommend more to see in :city.',
    ];

    public function run(): void
    {
        $guides = DB::table('guide_data')
            ->join('specializations', 'specializations.id', '=', 'guide_data.specialization_id')
            ->join('cities', 'cities.id', '=', 'guide_data.city_id')
            ->select('guide_data.*', 'specializations.name as specialization', 'cities.name as city_name')
            ->orderBy('guide_data.id')
            ->get();

        $venuesByCity = DB::table('venues_events')->get()->groupBy('city_id');
        $linkCounts   = []; // venue or event id => number of live tours linked to it

        foreach ($guides as $guide) {
            $venues      = $venuesByCity[$guide->city_id] ?? collect();
            $placeVenues = $venues->where('type', 'venue');

            if ($placeVenues->isEmpty()) {
                continue; // no venue to meet at, run VenueEventSeeder first
            }

            $titles    = self::TITLES[$guide->specialization] ?? self::TITLES['default'];
            $tourCount = $guide->is_active ? fake()->numberBetween(4, 6) : 1;

            for ($i = 0; $i < $tourCount; $i++) {
                // Active guides: first four tours active, the rest active, paused or draft.
                // Inactive guides: one draft tour they're still working on.
                $status = ! $guide->is_active ? 'draft'
                    : ($i < 4 ? 'active' : fake()->randomElement(['active', 'paused', 'draft']));

                // Food, drink and nightlife tours do not meet at (or link to) a place of worship.
                $rawTitle  = $titles[$i % count($titles)];
                $isSocial  = in_array($guide->specialization, ['Food & Drink', 'Wine & Rakija', 'Nightlife'], true)
                    || preg_match('/rakija|wine|beer|bar|night|ćevapi|burek/iu', $rawTitle) === 1;
                $secular   = fn ($v) => preg_match('/mosque|church|cathedral|rotunda/i', $v->name) !== 1;
                $meetPool  = $isSocial && $placeVenues->filter($secular)->isNotEmpty() ? $placeVenues->filter($secular) : $placeVenues;
                $linkPool  = $isSocial && $venues->filter($secular)->isNotEmpty() ? $venues->filter($secular) : $venues;

                $meetingVenue = $meetPool->random();

                // Live tours are spread over the city's events and venues in turn, least
                // used first, so every event and venue page has tours to book.
                // Paused and draft tours are linked only now and then.
                if ($status === 'active' && $linkPool->isNotEmpty()) {
                    $linkedVenue = $linkPool->sortBy(fn ($v) => $linkCounts[$v->id] ?? 0)->first();
                    $linkCounts[$linkedVenue->id] = ($linkCounts[$linkedVenue->id] ?? 0) + 1;
                } else {
                    $linkedVenue = fake()->boolean(40) && $linkPool->isNotEmpty() ? $linkPool->random() : null;
                }

                DB::table('tours')->insert([
                    'guide_id'           => $guide->id,
                    'city_id'            => $guide->city_id,
                    'venue_event_id'     => $linkedVenue?->id,
                    'title'              => str_replace(':city', $guide->city_name, $titles[$i % count($titles)]),
                    'description'        => str_replace(
                        [':city', ':venue'],
                        [$guide->city_name, $meetingVenue->name],
                        fake()->randomElement(self::DESCRIPTION_OPENERS) . ' ' . fake()->randomElement(self::DESCRIPTION_CLOSERS)
                    ),
                    'duration_minutes'   => fake()->randomElement([60, 90, 120, 180, 240]),
                    'price_per_hour'     => $guide->price_per_hour,
                    'max_group_size'     => fake()->randomElement([4, 6, 8, 10, 15]),
                    'meeting_point_name' => "In front of {$meetingVenue->name}",
                    'meeting_point_lat'  => $meetingVenue->latitude,
                    'meeting_point_lng'  => $meetingVenue->longitude,
                    'status'             => $status,
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]);
            }
        }

        $this->coverEmptyVenues();
    }

    /**
     * Food and nightlife tours never link to a place of worship, so in a city where
     * most guides run such tours a church or mosque could end up with no tours at all.
     * Give every event or venue that is still empty one live walking tour.
     */
    private function coverEmptyVenues(): void
    {
        $empty = DB::table('venues_events')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('tours')
                ->whereColumn('tours.venue_event_id', 'venues_events.id')
                ->where('tours.status', 'active'))
            ->get();

        foreach ($empty as $venue) {
            $guide = DB::table('guide_data')
                ->join('cities', 'cities.id', '=', 'guide_data.city_id')
                ->where('guide_data.city_id', $venue->city_id)
                ->where('guide_data.is_active', true)
                ->orderBy('guide_data.id')
                ->select('guide_data.id', 'guide_data.price_per_hour', 'cities.name as city_name')
                ->first();

            if (! $guide) {
                continue;
            }

            DB::table('tours')->insert([
                'guide_id'           => $guide->id,
                'city_id'            => $venue->city_id,
                'venue_event_id'     => $venue->id,
                'title'              => "{$venue->name} with a local",
                'description'        => "A relaxed visit to {$venue->name} with a guide who lives in {$guide->city_name}. You get the background, the best spots for photos and time for your questions.",
                'duration_minutes'   => 90,
                'price_per_hour'     => $guide->price_per_hour,
                'max_group_size'     => 8,
                'meeting_point_name' => "In front of {$venue->name}",
                'meeting_point_lat'  => $venue->latitude,
                'meeting_point_lng'  => $venue->longitude,
                'status'             => 'active',
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        }
    }
}

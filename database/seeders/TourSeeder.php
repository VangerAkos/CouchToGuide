<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TourSeeder extends Seeder
{
    private const TITLES = [
        'History & Culture'  => ['Old Town history walk', 'Fortress and its legends', 'Royal past of :city'],
        'Food & Drink'       => ['Street food tour of :city', 'Market breakfast tasting', 'Traditional dinner with locals'],
        'Nature & Hiking'    => ['Hills above :city', 'River island nature walk', 'Sunrise viewpoint hike'],
        'Art & Architecture' => ['Street art of :city', 'Art Nouveau facades walk', 'Brutalist buildings tour'],
        'Nightlife'          => ['Bar hopping in :city', 'River club night', 'Live music evening'],
        'Adventure Sports'   => ['Kayaking on the river', 'City bike tour', 'Climbing day trip'],
        'Religious Heritage' => ['Churches and monasteries of :city', 'Sacred sites walk'],
        'Family Friendly'    => ['Kids\' treasure hunt in :city', 'Parks and playgrounds walk'],
        'Photography'        => ['Golden hour photo walk', 'Best photo spots in :city'],
        'default'            => ['Highlights of :city', 'Hidden gems of :city', 'Local\'s :city'],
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

        foreach ($guides as $guide) {
            $venues    = $venuesByCity[$guide->city_id] ?? collect();
            $titles    = self::TITLES[$guide->specialization] ?? self::TITLES['default'];
            $tourCount = $guide->is_active ? fake()->numberBetween(2, 3) : 1;

            for ($i = 0; $i < $tourCount; $i++) {
                // Active guides: first two tours active, third paused or draft.
                // Inactive guides: one draft tour they're still working on.
                $status = ! $guide->is_active ? 'draft'
                    : ($i < 2 ? 'active' : fake()->randomElement(['paused', 'draft']));

                $meetingVenue = $venues->where('type', 'venue')->random();
                $linkedVenue  = fake()->boolean(40) && $venues->isNotEmpty() ? $venues->random() : null;

                DB::table('tours')->insert([
                    'guide_id'           => $guide->id,
                    'city_id'            => $guide->city_id,
                    'venue_event_id'     => $linkedVenue?->id,
                    'title'              => str_replace(':city', $guide->city_name, $titles[$i % count($titles)]),
                    'description'        => fake()->paragraphs(2, true),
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
    }
}

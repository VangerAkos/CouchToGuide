<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VenueEventSeeder extends Seeder
{
    private const VENUES = [
        ['City Museum', 'A museum covering the city\'s history from Roman times to today.'],
        ['Old Fortress', 'Hilltop fortress with walls, towers and a view over the rivers.'],
        ['Central Market', 'Busy covered market with fresh produce, cheese and street food.'],
        ['Riverside Promenade', 'Long walking path along the river, lined with cafés.'],
        ['National Theatre', 'Historic theatre hosting opera, ballet and drama.'],
        ['Botanical Garden', 'Quiet garden with greenhouses and rare plants.'],
    ];

    private const EVENTS = [
        ['Summer Jazz Festival', 'Open-air jazz concerts on stages across the city.'],
        ['Street Food Weekend', 'Food trucks and local chefs take over the main square.'],
        ['Christmas Market', 'Wooden stalls, mulled wine and handmade gifts.'],
        ['Wine Fair', 'Regional wineries pour tastings in the old town.'],
        ['Open Air Cinema', 'Classic films screened outdoors on summer nights.'],
    ];

    public function run(): void
    {
        $coords = collect(CitySeeder::CITIES)->keyBy('slug');

        foreach (DB::table('cities')->orderBy('id')->get() as $index => $city) {
            $center = $coords[$city->slug] ?? ['lat' => 45.0, 'lng' => 20.0];

            // 3 venues per city, the first one featured in featured cities
            foreach (fake()->randomElements(self::VENUES, 3) as $i => [$name, $description]) {
                $this->insert($city, $center, 'venue', $name, $description, null, null, $city->is_featured && $i === 0);
            }

            // 2 events per city: one upcoming, one past (odd cities) or upcoming (even cities)
            foreach (fake()->randomElements(self::EVENTS, 2) as $i => [$name, $description]) {
                $start = $i === 1 && $index % 2 === 1
                    ? now()->subDays(fake()->numberBetween(30, 60))  // already over
                    : now()->addDays(fake()->numberBetween(5, 90));
                $end = $start->copy()->addDays(fake()->numberBetween(0, 3));

                $this->insert($city, $center, 'event', $name, $description, $start->toDateString(), $end->toDateString(), $i === 0);
            }
        }
    }

    private function insert(object $city, array $center, string $type, string $name, string $description, ?string $start, ?string $end, bool $featured): void
    {
        DB::table('venues_events')->insert([
            'city_id'     => $city->id,
            'type'        => $type,
            'name'        => "{$city->name} {$name}",
            'description' => $description,
            'address'     => fake()->streetAddress() . ', ' . $city->name,
            'latitude'    => round($center['lat'] + fake()->randomFloat(4, -0.02, 0.02), 7),
            'longitude'   => round($center['lng'] + fake()->randomFloat(4, -0.02, 0.02), 7),
            'start_date'  => $start,
            'end_date'    => $end,
            'image_url'   => 'https://picsum.photos/seed/' . md5($city->slug . $name) . '/1200/800',
            'is_featured' => $featured,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }
}

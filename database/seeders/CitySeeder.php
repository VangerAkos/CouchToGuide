<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    /** City centre coordinates, also used by VenueEventSeeder. */
    public const CITIES = [
        ['name' => 'Belgrade', 'country' => 'Serbia',  'slug' => 'belgrade', 'lat' => 44.8176, 'lng' => 20.4569, 'featured' => true],
        ['name' => 'Novi Sad', 'country' => 'Serbia',  'slug' => 'novi-sad', 'lat' => 45.2671, 'lng' => 19.8335, 'featured' => true],
        ['name' => 'Niš',      'country' => 'Serbia',  'slug' => 'nis',      'lat' => 43.3209, 'lng' => 21.8958, 'featured' => false],
        ['name' => 'Zagreb',   'country' => 'Croatia', 'slug' => 'zagreb',   'lat' => 45.8150, 'lng' => 15.9819, 'featured' => true],
        ['name' => 'Budapest', 'country' => 'Hungary', 'slug' => 'budapest', 'lat' => 47.4979, 'lng' => 19.0402, 'featured' => true],
        ['name' => 'Sarajevo', 'country' => 'Bosnia and Herzegovina', 'slug' => 'sarajevo', 'lat' => 43.8563, 'lng' => 18.4131, 'featured' => false],
    ];

    public function run(): void
    {
        foreach (self::CITIES as $city) {
            DB::table('cities')->updateOrInsert(
                ['slug' => $city['slug']],
                [
                    'name'           => $city['name'],
                    'country'        => $city['country'],
                    'description'    => fake()->paragraph(3),
                    'hero_image_url' => "https://picsum.photos/seed/{$city['slug']}/1600/600",
                    'is_featured'    => $city['featured'],
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]
            );
        }
    }
}

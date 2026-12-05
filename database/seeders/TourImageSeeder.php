<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TourImageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('tours')->pluck('id') as $tourId) {
            // Every tour gets 1–4 images.
            $count = fake()->numberBetween(1, 4);

            for ($n = 0; $n < $count; $n++) {
                DB::table('tour_images')->insert([
                    'tour_id'    => $tourId,
                    'url'        => "https://picsum.photos/seed/tour{$tourId}-{$n}/1200/800",
                    'sort_order' => $n,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}

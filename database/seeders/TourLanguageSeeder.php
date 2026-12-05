<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TourLanguageSeeder extends Seeder
{
    public function run(): void
    {
        $guideLanguages = DB::table('guide_languages')->get()->groupBy('guide_id');

        foreach (DB::table('tours')->get() as $tour) {
            $available = ($guideLanguages[$tour->guide_id] ?? collect())->pluck('language_id')->all();

            if (empty($available)) {
                continue;
            }

            // A tour is offered in some or all of the guide's languages.
            $chosen = fake()->randomElements($available, fake()->numberBetween(1, count($available)));

            DB::table('tour_languages')->insertOrIgnore(array_map(fn ($languageId) => [
                'tour_id'     => $tour->id,
                'language_id' => $languageId,
                'created_at'  => now(),
                'updated_at'  => now(),
            ], $chosen));
        }
    }
}

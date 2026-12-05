<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GuideLanguageSeeder extends Seeder
{
    public function run(): void
    {
        $languages = DB::table('languages')->pluck('id', 'code');
        $english   = $languages['en'];
        $others    = $languages->except('en')->values()->all();

        foreach (DB::table('guide_data')->pluck('id') as $guideId) {
            // Everyone speaks English plus 0–2 other languages.
            $chosen = array_merge([$english], fake()->randomElements($others, fake()->numberBetween(0, 2)));

            $rows = array_map(fn ($languageId) => [
                'guide_id'    => $guideId,
                'language_id' => $languageId,
                'created_at'  => now(),
                'updated_at'  => now(),
            ], $chosen);

            DB::table('guide_languages')->insertOrIgnore($rows);
        }
    }
}

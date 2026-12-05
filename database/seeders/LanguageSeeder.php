<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            'en' => 'English',
            'sr' => 'Serbian',
            'de' => 'German',
            'fr' => 'French',
            'es' => 'Spanish',
            'it' => 'Italian',
            'hu' => 'Hungarian',
            'ru' => 'Russian',
        ];

        foreach ($languages as $code => $name) {
            DB::table('languages')->updateOrInsert(
                ['code' => $code],
                ['name' => $name, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}

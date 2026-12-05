<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SavedItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'guide' => DB::table('guide_data')->where('is_active', true)->pluck('id')->all(),
            'tour'  => DB::table('tours')->where('status', 'active')->pluck('id')->all(),
            'event' => DB::table('venues_events')->where('type', 'event')->pluck('id')->all(),
        ];

        $users = DB::table('users')->where('role', 0)->orderBy('id')->limit(20)->pluck('id');

        foreach ($users as $userId) {
            $count = fake()->numberBetween(1, 5);

            for ($n = 0; $n < $count; $n++) {
                $type = fake()->randomElement(array_keys($items));
                if (empty($items[$type])) {
                    continue;
                }

                DB::table('saved_items')->insertOrIgnore([
                    'user_id'    => $userId,
                    'item_type'  => $type,
                    'item_id'    => fake()->randomElement($items[$type]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}

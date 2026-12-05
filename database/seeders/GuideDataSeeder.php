<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GuideDataSeeder extends Seeder
{
    private const ROLE_GUIDE = 1;

    public function run(): void
    {
        $guideIds          = DB::table('users')->where('role', self::ROLE_GUIDE)->orderBy('id')->pluck('id')->all();
        $specializationIds = DB::table('specializations')->orderBy('id')->pluck('id')->all();
        $cityIds           = DB::table('cities')->orderBy('id')->pluck('id')->all();

        if (empty($guideIds) || empty($specializationIds) || empty($cityIds)) {
            $this->command?->warn('Missing guides, specializations or cities. Run their seeders first.');
            return;
        }

        // The last guide is intentionally left WITHOUT a guide_data row,
        // to test a user with the guide role who has not finished their profile.
        $withProfile = array_slice($guideIds, 0, -1);

        foreach ($withProfile as $index => $userId) {
            // Cycle through four states so each one gets tested:
            //   0 = verified + approved by admin  (live, is_active)
            //   1 = verified, waiting for admin   (pending review)
            //   2 = not verified                  (just signed up)
            //   3 = not verified, no bio          (incomplete profile)
            $state = $index % 4;

            DB::table('guide_data')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'specialization_id' => $specializationIds[$index % count($specializationIds)],
                    'city_id'           => $cityIds[$index % count($cityIds)],
                    'bio'               => $state === 3 ? null : fake()->paragraph(3),
                    'price_per_hour'    => fake()->numberBetween(3, 12) * 5, // 15–60
                    'rating_avg'        => 0, // recalculated in ReviewSeeder
                    'review_count'      => 0,
                    'response_rate'     => $state === 0 ? fake()->randomFloat(2, 70, 100) : null,
                    'is_active'         => $state === 0,
                    'verified'          => $state <= 1,
                    'verified_by_admin' => $state === 0,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]
            );
        }
    }
}

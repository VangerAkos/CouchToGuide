<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GuideDataSeeder extends Seeder
{
    private const ROLE_GUIDE = 1;

    private const BIO_OPENERS = [
        'I was born and raised in :city and have been showing visitors around for years.',
        'I live in :city and love introducing travellers to the places I grew up with.',
        'After years of working in tourism in :city, I now guide small groups full time.',
        'I am a local of :city who enjoys telling the stories behind its streets and buildings.',
    ];

    private const BIO_CLOSERS = [
        'My tours are relaxed and personal, and I adapt them to what you want to see.',
        'Ask me anything about daily life, food or history, and I will happily share what I know.',
        'I speak with visitors as I would with friends, and I always know a good place for coffee.',
        'I like to mix the famous sights of :city with quiet corners most visitors miss.',
    ];

    private const STATE_CYCLE = [0, 0, 1, 0, 0, 2, 0, 3];

    public function run(): void
    {
        $guideIds          = DB::table('users')->where('role', self::ROLE_GUIDE)->orderBy('id')->pluck('id')->all();
        $specializationIds = DB::table('specializations')->orderBy('id')->pluck('id')->all();
        $cityNames         = DB::table('cities')->orderBy('id')->pluck('name', 'id')->all();
        $cityIds           = array_keys($cityNames);

        if (empty($guideIds) || empty($specializationIds) || empty($cityIds)) {
            $this->command?->warn('Missing guides, specializations or cities. Run their seeders first.');
            return;
        }

        // The last guide is intentionally left WITHOUT a guide_data row,
        // to test a user with the guide role who has not finished their profile.
        $withProfile = array_slice($guideIds, 0, -1);

        foreach ($withProfile as $index => $userId) {
            // Four states, so each one gets tested:
            //   0 = verified + approved by admin  (live, is_active)
            //   1 = verified, waiting for admin   (pending review)
            //   2 = not verified                  (just signed up)
            //   3 = not verified, no bio          (incomplete profile)
            // Five guides out of every eight are live, so every city has several
            // bookable guides and the site does not look empty.
            $state = self::STATE_CYCLE[$index % count(self::STATE_CYCLE)];

            $cityId = $cityIds[$index % count($cityIds)];
            $bio    = str_replace(
                ':city',
                $cityNames[$cityId],
                fake()->randomElement(self::BIO_OPENERS) . ' ' . fake()->randomElement(self::BIO_CLOSERS)
            );

            DB::table('guide_data')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'specialization_id' => $specializationIds[$index % count($specializationIds)],
                    'city_id'           => $cityId,
                    'bio'               => $state === 3 ? null : $bio,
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

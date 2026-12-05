<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GuideApplicationSeeder extends Seeder
{
    private const SAMPLE_TITLES = [
        'Hidden courtyards of the old town',
        'Burek, ćevapi and coffee crawl',
        'Sunset walk along the river',
        'Socialist-era architecture tour',
        'Green markets and coffee culture',
        'Rakija tasting with a local',
        'Fortress walls and viewpoints',
    ];

    public function run(): void
    {
        $adminId = DB::table('users')->where('role', 2)->orderBy('id')->value('id');
        $cityIds = DB::table('cities')->pluck('id')->all();

        // One application per existing guide profile, matching its state.
        foreach (DB::table('guide_data')->orderBy('id')->get() as $profile) {
            if ($profile->verified_by_admin) {
                $status = 'approved';
                $note   = 'Looks good, welcome aboard.';
            } elseif ($profile->bio === null) {
                $status = 'info_requested';
                $note   = 'Please add a bio and a photo of your guide licence.';
            } else {
                $status = 'pending';
                $note   = null;
            }

            $this->insertApplication($profile->user_id, $profile->city_id ?? $cityIds[0], $status, $note, $status !== 'pending' ? $adminId : null);
        }

        // Guide without a profile yet: pending application.
        $guideWithoutProfile = DB::table('users')
            ->where('role', 1)
            ->whereNotIn('id', DB::table('guide_data')->select('user_id'))
            ->value('id');

        if ($guideWithoutProfile) {
            $this->insertApplication($guideWithoutProfile, fake()->randomElement($cityIds), 'pending', null, null);
        }

        // Travelers who applied: two rejected, one pending.
        $applicants = DB::table('users')
            ->whereIn('email', ['user2@example.com', 'user3@example.com', 'user4@example.com'])
            ->orderBy('id')
            ->pluck('id')
            ->all();

        foreach ($applicants as $i => $userId) {
            $status = $i === 2 ? 'pending' : 'rejected';
            $note   = $status === 'rejected' ? 'We could not confirm your guiding experience.' : null;
            $this->insertApplication($userId, fake()->randomElement($cityIds), $status, $note, $status === 'rejected' ? $adminId : null);
        }
    }

    private function insertApplication(int $userId, int $cityId, string $status, ?string $note, ?int $reviewedBy): void
    {
        $created = now()->subDays(fake()->numberBetween(31, 90));

        DB::table('guide_applications')->insert([
            'user_id'                 => $userId,
            'city_id'                 => $cityId,
            'bio'                     => fake()->paragraph(3),
            'sample_tour_title'       => fake()->randomElement(self::SAMPLE_TITLES),
            'sample_tour_description' => fake()->paragraph(2),
            'status'                  => $status,
            'admin_note'              => $note,
            'reviewed_by'             => $reviewedBy,
            'reviewed_at'             => $reviewedBy ? $created->copy()->addDays(fake()->numberBetween(1, 7)) : null,
            'created_at'              => $created,
            'updated_at'              => $created,
        ]);
    }
}

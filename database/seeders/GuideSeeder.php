<?php
 
namespace Database\Seeders;
 
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
 
class GuideSeeder extends Seeder
{
    private const ROLE_GUIDE = 1;
 
    public function run(): void
    {
        $guideIds = DB::table('users')
            ->where('role', self::ROLE_GUIDE)
            ->orderBy('id')
            ->pluck('id')
            ->all();
 
        $specializationIds = DB::table('specializations')->orderBy('id')->pluck('id')->all();
 
        if (empty($guideIds) || empty($specializationIds)) {
            $this->command?->warn('No guides or specializations found. Run UserSeeder and SpecializationSeeder first.');
            return;
        }
 
        // The last guide is intentionally left WITHOUT a guide_data row,
        // to test a user with the guide role who has not finished their profile.
        $withProfile = array_slice($guideIds, 0, -1);
 
        foreach ($withProfile as $index => $userId) {
            // Cycle through four states so each one gets tested:
            //   0 = verified + approved by admin  (fully live)
            //   1 = verified, waiting for admin   (pending review)
            //   2 = not verified                  (just signed up)
            //   3 = not verified, no bio          (incomplete profile)
            $state = $index % 4;
 
            DB::table('guide_data')->updateOrInsert(
                ['user_id' => $userId],
                [
                    'specialization_id' => $specializationIds[$index % count($specializationIds)],
                    'bio'               => $state === 3 ? null : fake()->paragraph(3),
                    'verified'          => $state <= 1,
                    'verified_by_admin' => $state === 0,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]
            );
        }
    }
}
 
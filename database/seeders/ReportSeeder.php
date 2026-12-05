<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReportSeeder extends Seeder
{
    private const REASONS = [
        'review'  => ['Review contains false claims.', 'Offensive language in review.'],
        'guide'   => ['Guide asked to be paid in cash outside the app.', 'Guide did not show up.'],
        'tour'    => ['Tour photos are not of this city.', 'Misleading tour description.'],
        'message' => ['Spam message with external links.', 'Rude and threatening message.'],
    ];

    public function run(): void
    {
        $moderatorId = DB::table('users')->where('admin_role', 'moderator')->value('id')
            ?? DB::table('users')->where('role', 2)->value('id');
        $travelers = DB::table('users')->where('role', 0)->pluck('id')->all();
        $statuses  = ['open', 'resolved', 'dismissed'];
        $n = 0;

        $targets = [
            'review'  => DB::table('reviews')->where('is_flagged', true)->pluck('id')->all(),
            'guide'   => DB::table('guide_data')->inRandomOrder()->limit(2)->pluck('id')->all(),
            'tour'    => DB::table('tours')->inRandomOrder()->limit(2)->pluck('id')->all(),
            'message' => DB::table('messages')->inRandomOrder()->limit(2)->pluck('id')->all(),
        ];

        foreach ($targets as $type => $ids) {
            foreach ($ids as $targetId) {
                $status = $statuses[$n++ % 3];

                DB::table('reports')->insert([
                    'reporter_id' => fake()->randomElement($travelers),
                    'target_type' => $type,
                    'target_id'   => $targetId,
                    'reason'      => fake()->randomElement(self::REASONS[$type]),
                    'status'      => $status,
                    'handled_by'  => $status === 'open' ? null : $moderatorId,
                    'created_at'  => now()->subDays(fake()->numberBetween(1, 30)),
                    'updated_at'  => now(),
                ]);
            }
        }
    }
}

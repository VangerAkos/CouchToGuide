<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReviewSeeder extends Seeder
{
    private const GOOD = [
        'Fantastic tour, our guide knew every corner of the city.',
        'Great stories and great food. Highly recommended!',
        'Very friendly and flexible, adapted the route for our kids.',
        'Best thing we did on our trip.',
        'Learned so much, and the pace was just right.',
    ];

    private const BAD = [
        'Guide was 30 minutes late and seemed unprepared.',
        'Much shorter than advertised.',
        'Not what was described, we mostly walked in silence.',
    ];

    private const REPLIES = [
        'Thank you so much, it was a pleasure showing you around!',
        'Thanks for the kind words, hope to see you again.',
        'Sorry to hear that. I\'ve messaged you to make it right.',
    ];

    public function run(): void
    {
        $completed = DB::table('bookings')->where('status', 'completed')->orderBy('id')->get();
        $removedOne = false;

        foreach ($completed as $i => $booking) {
            // About 1 in 5 completed bookings has no review yet.
            if ($i % 5 === 4) {
                continue;
            }

            $rating  = fake()->randomElement([5, 5, 5, 5, 4, 4, 4, 3, 2, 1]);
            $flagged = $rating <= 2 && $i % 2 === 0;

            // The first flagged review gets removed by a moderator.
            $status = 'visible';
            if ($flagged && ! $removedOne) {
                $status     = 'removed';
                $removedOne = true;
            }

            DB::table('reviews')->insert([
                'booking_id'  => $booking->id,
                'traveler_id' => $booking->traveler_id,
                'guide_id'    => $booking->guide_id,
                'rating'      => $rating,
                'comment'     => fake()->boolean(90) ? fake()->randomElement($rating >= 4 ? self::GOOD : self::BAD) : null,
                'guide_reply' => fake()->boolean(30) ? fake()->randomElement(self::REPLIES) : null,
                'is_flagged'  => $flagged,
                'status'      => $status,
                'created_at'  => now()->subDays(fake()->numberBetween(1, 10)),
                'updated_at'  => now(),
            ]);
        }

        // Keep guide_data.rating_avg and review_count in sync (visible reviews only).
        foreach (DB::table('guide_data')->pluck('id') as $guideId) {
            $stats = DB::table('reviews')
                ->where('guide_id', $guideId)
                ->where('status', 'visible')
                ->selectRaw('COUNT(*) as cnt, AVG(rating) as avg')
                ->first();

            DB::table('guide_data')->where('id', $guideId)->update([
                'review_count' => (int) $stats->cnt,
                'rating_avg'   => round((float) ($stats->avg ?? 0), 2),
            ]);
        }
    }
}

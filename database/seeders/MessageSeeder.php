<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MessageSeeder extends Seeder
{
    private const TRAVELER_LINES = [
        'Hi! Is the tour suitable for kids?',
        'Can we start an hour later?',
        'Where exactly do we meet?',
        'Do you speak German as well?',
        'We\'re a group of 4, is that OK?',
        'Thanks, see you tomorrow!',
    ];

    private const GUIDE_LINES = [
        'Hi, thanks for reaching out!',
        'Yes, absolutely, no problem.',
        'We meet in front of the main entrance, I\'ll wear a red cap.',
        'Bring comfortable shoes, we\'ll walk a lot.',
        'Sure, I can adjust the start time.',
        'Looking forward to it!',
    ];

    public function run(): void
    {
        $guideUserIds = DB::table('guide_data')->pluck('user_id', 'id');

        foreach (DB::table('conversations')->get() as $conversation) {
            $guideUserId = $guideUserIds[$conversation->guide_id];
            $count       = fake()->numberBetween(2, 6);
            $time        = Carbon::parse($conversation->created_at);

            for ($k = 0; $k < $count; $k++) {
                $fromTraveler = $k % 2 === 0;
                $time         = $time->copy()->addMinutes(fake()->numberBetween(5, 600));
                $isLast       = $k === $count - 1;

                DB::table('messages')->insert([
                    'conversation_id' => $conversation->id,
                    'sender_id'       => $fromTraveler ? $conversation->traveler_id : $guideUserId,
                    'body'            => fake()->randomElement($fromTraveler ? self::TRAVELER_LINES : self::GUIDE_LINES),
                    // The last message in about half the conversations is unread.
                    'read_at'         => $isLast && fake()->boolean() ? null : $time->copy()->addMinutes(fake()->numberBetween(1, 120)),
                    'created_at'      => $time,
                    'updated_at'      => $time,
                ]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConversationSeeder extends Seeder
{
    public function run(): void
    {
        // Conversations about a booking
        $bookings = DB::table('bookings')->inRandomOrder()->limit(25)->get();

        foreach ($bookings as $booking) {
            DB::table('conversations')->insert([
                'traveler_id' => $booking->traveler_id,
                'guide_id'    => $booking->guide_id,
                'booking_id'  => $booking->id,
                'created_at'  => $booking->created_at,
                'updated_at'  => now(),
            ]);
        }

        // Questions before booking anything
        $travelers = DB::table('users')->where('role', 0)->pluck('id')->all();
        $guides    = DB::table('guide_data')->where('is_active', true)->pluck('id')->all();

        for ($i = 0; $i < 6; $i++) {
            DB::table('conversations')->insert([
                'traveler_id' => fake()->randomElement($travelers),
                'guide_id'    => fake()->randomElement($guides),
                'booking_id'  => null,
                'created_at'  => now()->subDays(fake()->numberBetween(1, 15)),
                'updated_at'  => now(),
            ]);
        }
    }
}

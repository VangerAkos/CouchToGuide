<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AvailabilitySlotSeeder extends Seeder
{
    private const SLOTS = [
        ['09:00:00', '12:00:00'],
        ['14:00:00', '17:00:00'],
        ['18:00:00', '21:00:00'],
    ];

    public function run(): void
    {
        $activeGuides = DB::table('guide_data')->where('is_active', true)->pluck('id');

        foreach ($activeGuides as $guideId) {
            // Next 21 days; guides are free on roughly 2 out of 3 days.
            for ($day = 1; $day <= 21; $day++) {
                if (fake()->boolean(33)) {
                    continue;
                }

                $date = now()->addDays($day)->toDateString();

                foreach (fake()->randomElements(self::SLOTS, fake()->numberBetween(1, 3)) as [$start, $end]) {
                    DB::table('availability_slots')->insert([
                        'guide_id'   => $guideId,
                        'date'       => $date,
                        'start_time' => $start,
                        'end_time'   => $end,
                        'is_booked'  => false, // BookingSeeder marks the ones it books
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}

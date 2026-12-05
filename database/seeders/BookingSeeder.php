<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingSeeder extends Seeder
{
    private float $rate;
    private array $travelers;

    private const CANCEL_REASONS = [
        'Change of travel plans.',
        'Flight was cancelled.',
        'Guide is sick.',
        'Bad weather forecast.',
        'Booked another tour by mistake.',
    ];

    public function run(): void
    {
        $this->rate = (float) (DB::table('settings')->where('key', 'commission_rate')->value('value') ?? 0.15);

        $this->travelers = DB::table('users')
            ->where('role', 0)
            ->where('status', 'active')
            ->whereNotNull('email_verified_at')
            ->pluck('id')
            ->all();

        $tours = DB::table('tours')->where('status', 'active')->get();

        if ($tours->isEmpty() || empty($this->travelers)) {
            $this->command?->warn('No active tours or travelers. Run TourSeeder and UserSeeder first.');
            return;
        }

        $toursByGuide = $tours->groupBy('guide_id');
        $guideUserIds = DB::table('guide_data')->pluck('user_id', 'id');

        // ---- Past bookings ----
        foreach (['completed' => 30, 'refunded' => 3, 'disputed' => 3] as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $date = now()->subDays(fake()->numberBetween(3, 120));
                $this->insert($tours->random(), $date, fake()->randomElement(['09:00:00', '10:00:00', '14:00:00', '18:00:00']), $status);
            }
        }

        // ---- Upcoming bookings, placed into real free availability slots ----
        $freeSlots = DB::table('availability_slots')
            ->where('is_booked', false)
            ->whereIn('guide_id', $toursByGuide->keys())
            ->inRandomOrder()
            ->get();

        $plan = array_merge(array_fill(0, 15, 'confirmed'), array_fill(0, 8, 'pending'));

        foreach ($plan as $index => $status) {
            $slot = $freeSlots->get($index);
            if (! $slot) {
                break;
            }

            $tour = $toursByGuide[$slot->guide_id]->random();
            $this->insert($tour, Carbon::parse($slot->date), $slot->start_time, $status);

            DB::table('availability_slots')->where('id', $slot->id)->update(['is_booked' => true, 'updated_at' => now()]);
        }

        // ---- Cancelled bookings (half by traveler, half by guide) ----
        for ($i = 0; $i < 6; $i++) {
            $tour       = $tours->random();
            $travelerId = fake()->randomElement($this->travelers);

            $this->insert($tour, now()->addDays(fake()->numberBetween(-30, 30)), '10:00:00', 'cancelled', [
                'traveler_id'   => $travelerId,
                'cancelled_by'  => $i % 2 === 0 ? $travelerId : $guideUserIds[$tour->guide_id],
                'cancel_reason' => fake()->randomElement(self::CANCEL_REASONS),
            ]);
        }

        // ---- Event bookings: a guide booked for an event, no tour ----
        $events = DB::table('venues_events')->where('type', 'event')->get()->groupBy('city_id');
        $activeGuides = DB::table('guide_data')->where('is_active', true)->get();

        foreach ($activeGuides->take(5) as $i => $guide) {
            $event = ($events[$guide->city_id] ?? collect())->first();
            if (! $event) {
                continue;
            }

            $past     = $i % 2 === 0;
            $duration = 120;
            $total    = round($guide->price_per_hour * $duration / 60, 2);

            $this->rawInsert([
                'guide_id'         => $guide->id,
                'tour_id'          => null,
                'venue_event_id'   => $event->id,
                'booking_date'     => ($past ? now()->subDays(fake()->numberBetween(5, 40)) : now()->addDays(fake()->numberBetween(5, 40)))->toDateString(),
                'start_time'       => '19:00:00',
                'duration_minutes' => $duration,
                'guests'           => fake()->numberBetween(1, 4),
                'price_total'      => $total,
                'commission_amount'=> round($total * $this->rate, 2),
                'status'           => $past ? 'completed' : 'confirmed',
            ]);
        }
    }

    private function insert(object $tour, Carbon $date, string $startTime, string $status, array $overrides = []): void
    {
        $total = round($tour->price_per_hour * $tour->duration_minutes / 60, 2);

        $this->rawInsert(array_merge([
            'guide_id'         => $tour->guide_id,
            'tour_id'          => $tour->id,
            'venue_event_id'   => $tour->venue_event_id,
            'booking_date'     => $date->toDateString(),
            'start_time'       => $startTime,
            'duration_minutes' => $tour->duration_minutes,
            'guests'           => fake()->numberBetween(1, min(6, $tour->max_group_size)),
            'price_total'      => $total,
            'commission_amount'=> round($total * $this->rate, 2),
            'status'           => $status,
        ], $overrides));
    }

    private function rawInsert(array $data): void
    {
        $bookingDate = Carbon::parse($data['booking_date']);
        // Booked 1–20 days before the tour, but never in the future.
        $createdAt = $bookingDate->copy()->subDays(fake()->numberBetween(1, 20))->min(now());

        DB::table('bookings')->insert(array_merge([
            'traveler_id'         => fake()->randomElement($this->travelers),
            'currency'            => 'EUR',
            'meeting_preferences' => fake()->boolean(30) ? fake()->sentence() : null,
            'cancelled_by'        => null,
            'cancel_reason'       => null,
            'created_at'          => $createdAt,
            'updated_at'          => $createdAt,
        ], $data));
    }
}

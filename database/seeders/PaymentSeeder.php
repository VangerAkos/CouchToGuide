<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('bookings')->orderBy('id')->get() as $booking) {
            $status = match ($booking->status) {
                'confirmed', 'completed', 'disputed' => 'paid',
                'refunded'  => 'refunded',
                'pending'   => $booking->id % 3 === 0 ? 'failed' : null, // some card declines
                'cancelled' => $booking->id % 2 === 0 ? 'refunded' : null,
                default     => null,
            };

            if ($status === null) {
                continue;
            }

            DB::table('payments')->insert([
                'booking_id'   => $booking->id,
                'provider'     => 'stripe',
                'provider_ref' => 'pi_test_' . Str::random(24),
                'amount'       => $booking->price_total,
                'currency'     => $booking->currency,
                'status'       => $status,
                'paid_at'      => $status === 'failed' ? null : $booking->created_at,
                'created_at'   => $booking->created_at,
                'updated_at'   => now(),
            ]);
        }
    }
}

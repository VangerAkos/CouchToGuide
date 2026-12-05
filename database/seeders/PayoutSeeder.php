<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PayoutSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = DB::table('users')->where('role', 2)->orderBy('id')->value('id');

        // What each guide earned from completed bookings, after commission.
        $earnings = DB::table('bookings')
            ->where('status', 'completed')
            ->selectRaw('guide_id, SUM(price_total - commission_amount) as total')
            ->groupBy('guide_id')
            ->orderBy('guide_id')
            ->get();

        foreach ($earnings as $i => $row) {
            $total = (float) $row->total;
            $paid  = round($total * 0.6, 2);
            $rest  = round($total - $paid, 2);

            // Older payout that was already paid
            DB::table('payouts')->insert([
                'guide_id'     => $row->guide_id,
                'amount'       => $paid,
                'currency'     => 'EUR',
                'status'       => 'paid',
                'requested_at' => now()->subDays(30),
                'approved_by'  => $adminId,
                'paid_at'      => now()->subDays(27),
                'created_at'   => now()->subDays(30),
                'updated_at'   => now()->subDays(27),
            ]);

            // Newer payout in one of the other states
            $status = ['requested', 'approved', 'rejected'][$i % 3];

            DB::table('payouts')->insert([
                'guide_id'     => $row->guide_id,
                'amount'       => $rest,
                'currency'     => 'EUR',
                'status'       => $status,
                'requested_at' => now()->subDays(3),
                'approved_by'  => $status === 'requested' ? null : $adminId,
                'paid_at'      => null,
                'created_at'   => now()->subDays(3),
                'updated_at'   => now()->subDays(1),
            ]);
        }
    }
}

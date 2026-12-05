<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'commission_rate'        => '0.15',
            'default_currency'       => 'EUR',
            'min_payout_amount'      => '50.00',
            'max_guests_per_booking' => '20',
            'support_email'          => 'support@example.com',
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}

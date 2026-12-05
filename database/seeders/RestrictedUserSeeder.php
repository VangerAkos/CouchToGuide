<?php
 
namespace Database\Seeders;
 
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
 
class RestrictedUserSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            'Fake identity documents',
            'Repeated no-shows on bookings',
            'Abusive behavior toward a guide',
            'Spam and advertising in messages',
            'Chargeback fraud',
        ];
 
        // Emails that are NOT in the users table, so you can test
        // blocked registration and login attempts.
        for ($i = 1; $i <= 8; $i++) {
            DB::table('restricted_users')->updateOrInsert(
                ['email' => "banned{$i}@example.com"],
                [
                    'reason'     => $reasons[($i - 1) % count($reasons)],
                    // Every third entry has no IP recorded (the column is nullable).
                    'ip_address' => $i % 3 === 0 ? null : fake()->ipv4(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
 
        // One restricted email that also exists as a real user, to test
        // what happens when an existing account gets banned afterwards.
        DB::table('restricted_users')->updateOrInsert(
            ['email' => 'user7@example.com'],
            [
                'reason'     => 'Chargeback fraud',
                'ip_address' => fake()->ipv4(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
 
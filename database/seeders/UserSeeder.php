<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    private const ROLE_USER  = 0;
    private const ROLE_GUIDE = 1;
    private const ROLE_ADMIN = 2;

    public function run(): void
    {
        // Hash once: bcrypt is slow and every test account shares this password.
        $password = Hash::make('password');

        // 3 admins, one per admin_role
        $this->upsertUser('Admin User', 'admin@example.com', self::ROLE_ADMIN, $password, true, ['admin_role' => 'super_admin']);
        $this->upsertUser('Mia Moderator', 'moderator@example.com', self::ROLE_ADMIN, $password, true, ['admin_role' => 'moderator']);
        $this->upsertUser('Sam Support', 'support@example.com', self::ROLE_ADMIN, $password, true, ['admin_role' => 'support']);

        // 50 travelers. Every 10th has an unverified email, the last two are suspended.
        for ($i = 1; $i <= 50; $i++) {
            $this->upsertUser(
                fake()->name(),
                "user{$i}@example.com",
                self::ROLE_USER,
                $password,
                $i % 10 !== 0,
                [
                    'phone'              => $i % 3 === 0 ? fake()->e164PhoneNumber() : null,
                    'avatar_url'         => $i % 2 === 0 ? "https://i.pravatar.cc/300?u=user{$i}" : null,
                    'status'             => $i >= 49 ? 'suspended' : 'active',
                    'preferred_language' => fake()->randomElement(['en', 'sr', 'de', 'fr', 'hr', 'bs', null]),
                    'preferred_currency' => fake()->randomElement(['EUR', 'RSD', 'USD', null]),
                ]
            );
        }

        // 60 guides. Their guide_data rows are created in GuideDataSeeder.
        for ($i = 1; $i <= 60; $i++) {
            $this->upsertUser(
                fake()->name(),
                "guide{$i}@example.com",
                self::ROLE_GUIDE,
                $password,
                true,
                [
                    'phone'              => fake()->e164PhoneNumber(),
                    'avatar_url'         => "https://i.pravatar.cc/300?u=guide{$i}",
                    'preferred_language' => fake()->randomElement(['en', 'sr', 'hr', 'bs', 'sl', 'mk', 'sq', 'bg']),
                    'preferred_currency' => 'EUR',
                ]
            );
        }
    }

    private function upsertUser(
        string $name,
        string $email,
        int $role,
        string $password,
        bool $emailVerified,
        array $extra = []
    ): void {
        DB::table('users')->updateOrInsert(
            ['email' => $email],
            array_merge([
                'name'               => $name,
                'email_verified_at'  => $emailVerified ? now() : null,
                'password'           => $password,
                'remember_token'     => null,
                'ip_address'         => fake()->ipv4(),
                'role'               => $role,
                'phone'              => null,
                'avatar_url'         => null,
                'admin_role'         => null,
                'status'             => 'active',
                'preferred_language' => null,
                'preferred_currency' => null,
                'created_at'         => now(),
                'updated_at'         => now(),
            ], $extra)
        );
    }
}

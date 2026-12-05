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
 
        // 1 admin
        $this->upsertUser('Admin User', 'admin@example.com', self::ROLE_ADMIN, $password, true);
 
        // 50 regular users (tourists). Every 10th has not verified their email.
        for ($i = 1; $i <= 50; $i++) {
            $this->upsertUser(
                fake()->name(),
                "user{$i}@example.com",
                self::ROLE_USER,
                $password,
                $i % 10 !== 0
            );
        }
 
        // 20 guides. The guide_data rows are created in GuideDataSeeder.
        for ($i = 1; $i <= 20; $i++) {
            $this->upsertUser(
                fake()->name(),
                "guide{$i}@example.com",
                self::ROLE_GUIDE,
                $password,
                true
            );
        }
    }
 
    private function upsertUser(
        string $name,
        string $email,
        int $role,
        string $password,
        bool $emailVerified
    ): void {
        DB::table('users')->updateOrInsert(
            ['email' => $email],
            [
                'name'              => $name,
                'email_verified_at' => $emailVerified ? now() : null,
                'password'          => $password,
                'remember_token'    => null,
                'ip_address'        => fake()->ipv4(),
                'role'              => $role,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]
        );
    }
}
 
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The demo data includes admin@example.com (super admin) and many other accounts, all
        // with the password "password". It must never end up on a real server.
        if (app()->isProduction()) {
            throw new RuntimeException('Refusing to seed demo data in production: it creates accounts whose password is "password".');
        }

        $this->call([
            // Lookup data
            SettingSeeder::class,
            LanguageSeeder::class,
            CitySeeder::class,
            SpecializationSeeder::class,
            ContentBlockSeeder::class,

            // People
            UserSeeder::class,
            GuideDataSeeder::class,
            GuideApplicationSeeder::class,
            GuideLanguageSeeder::class,
            RestrictedUserSeeder::class,

            // Places and tours
            VenueEventSeeder::class,
            TourSeeder::class,
            TourImageSeeder::class,
            TourLanguageSeeder::class,
            AvailabilitySlotSeeder::class,

            // Bookings and money
            BookingSeeder::class,
            PaymentSeeder::class,
            PayoutSeeder::class,
            ReviewSeeder::class,

            // Social and admin
            SavedItemSeeder::class,
            ConversationSeeder::class,
            MessageSeeder::class,
            NotificationSeeder::class,
            ReportSeeder::class,
            SupportTicketSeeder::class,
            TicketMessageSeeder::class,
        ]);
    }
}

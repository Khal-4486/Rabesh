<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Master seeder for Rabesh. Runs child seeders in strict dependency order so a
 * fresh `php artisan migrate --seed` yields a rich, demoable dataset that
 * satisfies every FK constraint and enum value.
 *
 * Order:
 *   Settings  → platform knobs (buyer-protection, expiry, delivery fee, currency)
 *   Category  → parts taxonomy (needed by Parts)
 *   Vehicle   → makes/models/vehicles + VIN matrix (needed by Parts + Requests)
 *   User      → admin/merchants/drivers/customers/specialist + pending accounts
 *   Part      → catalog listings, images, compatibility (needs users + vehicles)
 *   Marketplace → orders, requests/bids, conversations, returns, reviews
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Seeding Rabesh demo dataset...');

        $this->call([
            SettingsSeeder::class,
            CategorySeeder::class,
            VehicleSeeder::class,
            UserSeeder::class,
            PartSeeder::class,
            MarketplaceSeeder::class,
        ]);

        $this->printDemoLogins();
    }

    /**
     * Emit the well-known demo credentials so testers can log straight in.
     * Every seeded account shares the password 'password'.
     */
    private function printDemoLogins(): void
    {
        $command = $this->command;

        if ($command === null) {
            return;
        }

        $command->newLine();
        $command->info('==================================================================');
        $command->info('  Rabesh demo dataset ready. All passwords: password');
        $command->info('==================================================================');

        $rows = [
            ['Administrator', 'admin@rabesh.ly', 'active', 'Web portal (admin)'],
            ['Merchant (Tripoli)', 'merchant@rabesh.ly', 'active', 'Web portal (merchant)'],
            ['Merchant (Benghazi)', 'merchant2@rabesh.ly', 'active', 'Web portal (merchant)'],
            ['Merchant (Misrata)', 'merchant3@rabesh.ly', 'active', 'Web portal (merchant)'],
            ['Merchant (Zawiya)', 'merchant4@rabesh.ly', 'active', 'Web portal (merchant)'],
            ['Merchant (German cars)', 'merchant5@rabesh.ly', 'active', 'Web portal (merchant)'],
            ['Merchant (Filters)', 'merchant6@rabesh.ly', 'active', 'Web portal (merchant)'],
            ['Specialist (consult)', 'specialist@rabesh.ly', 'active', 'Consultation chat'],
            ['Driver (Tripoli)', 'driver@rabesh.ly', 'active', 'Mobile app (driver)'],
            ['Driver (Benghazi)', 'driver2@rabesh.ly', 'active', 'Mobile app (driver)'],
            ['Driver (Misrata)', 'driver3@rabesh.ly', 'active', 'Mobile app (driver)'],
            ['Driver (Zawiya)', 'driver4@rabesh.ly', 'active', 'Mobile app (driver)'],
            ['Customer', 'customer@rabesh.ly', 'active', 'Mobile app (customer)'],
            ['Customer 2', 'customer2@rabesh.ly', 'active', 'Mobile app (customer)'],
            ['Pending merchant', 'pending.merchant@rabesh.ly', 'pending', 'Awaiting approval (UC-16)'],
            ['Pending driver', 'pending.driver@rabesh.ly', 'pending', 'Awaiting approval (UC-16)'],
        ];

        $command->table(['Role', 'Email', 'Status', 'Used in'], $rows);

        $command->newLine();
        $command->info('  Sample VINs for VIN search (GET /api/v1/vin/{vin}):');
        foreach ([
            'JTDBR32E160123456 → Toyota Corolla 2015 1.6L',
            'KMHD84LF5JU778899 → Hyundai Elantra 2019 2.0L',
            'KNDPM3AC5K7112233 → Kia Sportage 2019 1.6L Turbo',
            'WBA8E3C50GK778811 → BMW 3 Series 2016 2.0L Turbo',
            '2HGFC2F53KH883322 → Honda Civic 2019 2.0L',
        ] as $line) {
            $command->line('    ' . $line);
        }
        $command->info('  (See VehicleSeeder::VIN_MATRIX for the full list of 15.)');
        $command->newLine();
    }
}

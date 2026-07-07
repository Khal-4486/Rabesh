<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\MerchantProfile;
use App\Models\User;
use Database\Factories\PartFactory;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * People of the marketplace (SRS §2.13 RBAC roles).
 *
 * Creates a demoable cast: 1 admin, 6 active merchants (each with a
 * MerchantProfile + shop), 4 active drivers, 8 customers, 1 mechanical
 * specialist, plus 1 pending merchant and 1 pending driver so administrator
 * approval (UC-16 / FR-16) can be demonstrated end-to-end.
 *
 * Every account shares the password 'password'. Named demo logins are printed
 * in the seed summary via {@see DatabaseSeeder}.
 *
 * NOTE ON "SPECIALIST": the `users.role` enum is {customer, merchant, driver,
 * admin} — there is no dedicated specialist role. The consultation feature
 * (UC-08/UC-18) references a specialist via `conversations.specialist_id`, so
 * the mechanical specialist is modelled as an active merchant-role expert and
 * tagged with the shared property below for MarketplaceSeeder to pick up.
 */
class UserSeeder extends Seeder
{
    /**
     * Named merchant shops (deterministic demo logins).
     *
     * @var array<int, array{name: string, email: string, shop: string, city: string, desc: string}>
     */
    private const MERCHANTS = [
        ['name' => 'Ali Al-Trabelsi', 'email' => 'merchant@rabesh.ly', 'shop' => 'Trabelsi Auto Parts', 'city' => 'Tripoli', 'desc' => 'Genuine and used OEM parts for Japanese and Korean cars.'],
        ['name' => 'Khaled Benghazi Motors', 'email' => 'merchant2@rabesh.ly', 'shop' => 'Benghazi Motors Spares', 'city' => 'Benghazi', 'desc' => 'Engine and transmission specialists serving eastern Libya.'],
        ['name' => 'Mohamed Al-Misrati', 'email' => 'merchant3@rabesh.ly', 'shop' => 'Misrata Parts House', 'city' => 'Misrata', 'desc' => 'Suspension, brakes and electrical components.'],
        ['name' => 'Yusuf Auto Zawiya', 'email' => 'merchant4@rabesh.ly', 'shop' => 'Zawiya Car Spares', 'city' => 'Zawiya', 'desc' => 'Body panels, lights and interior parts at fair prices.'],
        ['name' => 'Salah German Cars', 'email' => 'merchant5@rabesh.ly', 'shop' => 'German Cars Center', 'city' => 'Tripoli', 'desc' => 'Mercedes-Benz and BMW parts imported and used.'],
        ['name' => 'Omar Filters & More', 'email' => 'merchant6@rabesh.ly', 'shop' => 'Omar Filters & More', 'city' => 'Benghazi', 'desc' => 'Filters, cooling and consumables for all makes.'],
    ];

    /**
     * @var array<int, array{name: string, email: string, city: string}>
     */
    private const DRIVERS = [
        ['name' => 'Hassan Al-Sail', 'email' => 'driver@rabesh.ly', 'city' => 'Tripoli'],
        ['name' => 'Tariq Delivery', 'email' => 'driver2@rabesh.ly', 'city' => 'Benghazi'],
        ['name' => 'Nabil Express', 'email' => 'driver3@rabesh.ly', 'city' => 'Misrata'],
        ['name' => 'Faraj Al-Zawi', 'email' => 'driver4@rabesh.ly', 'city' => 'Zawiya'],
    ];

    /**
     * @var array<int, array{name: string, email: string}>
     */
    private const CUSTOMERS = [
        ['name' => 'Ahmed Customer', 'email' => 'customer@rabesh.ly'],
        ['name' => 'Fatima Al-Sharif', 'email' => 'customer2@rabesh.ly'],
        ['name' => 'Ibrahim Naji', 'email' => 'customer3@rabesh.ly'],
        ['name' => 'Layla Mansour', 'email' => 'customer4@rabesh.ly'],
        ['name' => 'Osama Bakr', 'email' => 'customer5@rabesh.ly'],
        ['name' => 'Rania Al-Fitouri', 'email' => 'customer6@rabesh.ly'],
        ['name' => 'Walid Saleh', 'email' => 'customer7@rabesh.ly'],
        ['name' => 'Huda Zarti', 'email' => 'customer8@rabesh.ly'],
    ];

    public function run(): void
    {
        $password = Hash::make('password');
        UserFactory::$sharedHash = $password;

        $phoneSeq = 100000;

        // --- Administrator ---------------------------------------------------
        User::updateOrCreate(
            ['email' => 'admin@rabesh.ly'],
            [
                'name' => 'Rabesh Administrator',
                'phone' => '+21891' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                'password' => $password,
                'role' => Role::Admin,
                'status' => UserStatus::Active,
                'locale' => 'ar',
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ],
        );

        // --- Active merchants (+ profile/shop each) --------------------------
        foreach (self::MERCHANTS as $i => $m) {
            $coords = PartFactory::CITY_COORDS[$m['city']];

            $merchant = User::updateOrCreate(
                ['email' => $m['email']],
                [
                    'name' => $m['name'],
                    'phone' => '+21892' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                    'password' => $password,
                    'role' => Role::Merchant,
                    'status' => UserStatus::Active,
                    'locale' => 'ar',
                    'email_verified_at' => now(),
                    'last_login_at' => now()->subDays($i),
                ],
            );

            MerchantProfile::updateOrCreate(
                ['user_id' => $merchant->id],
                [
                    'shop_name' => $m['shop'],
                    'description' => $m['desc'],
                    'address' => $m['shop'] . ', ' . $m['city'],
                    'city' => $m['city'],
                    'latitude' => $coords['lat'] + 0.01 * $i,
                    'longitude' => $coords['lng'] - 0.01 * $i,
                    // avg_rating / ratings_count recomputed by MarketplaceSeeder reviews.
                    'avg_rating' => 0,
                    'ratings_count' => 0,
                ],
            );
        }

        // --- Active drivers --------------------------------------------------
        foreach (self::DRIVERS as $i => $d) {
            User::updateOrCreate(
                ['email' => $d['email']],
                [
                    'name' => $d['name'],
                    'phone' => '+21894' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                    'password' => $password,
                    'role' => Role::Driver,
                    'status' => UserStatus::Active,
                    'locale' => 'ar',
                    'email_verified_at' => now(),
                    'last_login_at' => now()->subHours($i + 1),
                ],
            );
        }

        // --- Customers -------------------------------------------------------
        foreach (self::CUSTOMERS as $i => $c) {
            User::updateOrCreate(
                ['email' => $c['email']],
                [
                    'name' => $c['name'],
                    'phone' => '+21895' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                    'password' => $password,
                    'role' => Role::Customer,
                    'status' => UserStatus::Active,
                    'locale' => $i % 4 === 0 ? 'en' : 'ar',
                    'email_verified_at' => now(),
                    'last_login_at' => now()->subDays($i),
                ],
            );
        }

        // --- Mechanical specialist (consultation expert, UC-08/UC-18) --------
        // Modelled as an active merchant-role expert; referenced as a
        // conversation.specialist_id by MarketplaceSeeder.
        User::updateOrCreate(
            ['email' => 'specialist@rabesh.ly'],
            [
                'name' => 'Eng. Sami Al-Mekaniki (Specialist)',
                'phone' => '+21893' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                'password' => $password,
                'role' => Role::Merchant,
                'status' => UserStatus::Active,
                'locale' => 'ar',
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ],
        );

        // --- Pending approvals (demo UC-16) ----------------------------------
        User::updateOrCreate(
            ['email' => 'pending.merchant@rabesh.ly'],
            [
                'name' => 'Jamal Pending Shop',
                'phone' => '+21892' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                'password' => $password,
                'role' => Role::Merchant,
                'status' => UserStatus::Pending,
                'locale' => 'ar',
                'email_verified_at' => now(),
                'last_login_at' => null,
            ],
        );

        User::updateOrCreate(
            ['email' => 'pending.driver@rabesh.ly'],
            [
                'name' => 'Riyad Pending Driver',
                'phone' => '+21894' . str_pad((string) $phoneSeq++, 7, '0', STR_PAD_LEFT),
                'password' => $password,
                'role' => Role::Driver,
                'status' => UserStatus::Pending,
                'locale' => 'ar',
                'email_verified_at' => now(),
                'last_login_at' => null,
            ],
        );

        $this->command?->info(sprintf(
            '  Users seeded: 1 admin, %d merchants (+profiles), %d drivers, %d customers, 1 specialist, 2 pending.',
            count(self::MERCHANTS),
            count(self::DRIVERS),
            count(self::CUSTOMERS),
        ));
    }
}

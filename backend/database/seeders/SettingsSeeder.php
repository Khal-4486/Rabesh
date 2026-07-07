<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Platform-wide configuration knobs (SRS §2.14 — configurable business rules).
 *
 * Values are stored as strings with a `type` discriminator so
 * {@see Setting::get()} can cast them back (int|bool|json|string).
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<int, array{key: string, value: string, type: string}> $settings */
        $settings = [
            // UC-10 / FR-10 — window during which a delivered order may be returned.
            ['key' => 'buyer_protection_hours', 'value' => '72', 'type' => 'int'],
            // UC-07 / FR-7 — how long a reverse-auction part request accepts bids.
            ['key' => 'part_request_expiry_hours', 'value' => '48', 'type' => 'int'],
            // FR-6 — flat COD delivery fee applied at checkout (LYD).
            ['key' => 'delivery_fee', 'value' => '10', 'type' => 'int'],
            // Money display currency across the platform.
            ['key' => 'default_currency', 'value' => 'LYD', 'type' => 'string'],
            // Supporting knobs used by services / notifications.
            ['key' => 'max_part_images', 'value' => '6', 'type' => 'int'],
            ['key' => 'cod_only', 'value' => 'true', 'type' => 'bool'],
            ['key' => 'supported_cities', 'value' => json_encode(['Tripoli', 'Benghazi', 'Misrata', 'Zawiya']), 'type' => 'json'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'type' => $setting['type']],
            );
        }

        $this->command?->info(sprintf('  Settings seeded: %d platform keys.', count($settings)));
    }
}

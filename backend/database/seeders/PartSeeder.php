<?php

namespace Database\Seeders;

use App\Enums\PartCondition;
use App\Enums\PartStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\MerchantProfile;
use App\Models\Part;
use App\Models\PartImage;
use App\Models\User;
use App\Models\Vehicle;
use Database\Factories\PartFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catalog listings (UC-04/UC-05, UC-12).
 *
 * ~40 active listings spread across the 6 active merchants and the full
 * category taxonomy, each with a realistic OEM number, brand, price (LYD),
 * condition and stock, at least one PartImage, and 1–3 vehicle compatibilities.
 * A handful of `pending` listings are added to demo admin moderation (FR-16.3).
 *
 * Image paths reference storage/app/public/parts/*.jpg (placeholder JPEGs are
 * written to disk by the seed tooling; the DB stores the relative disk path).
 */
class PartSeeder extends Seeder
{
    private const ACTIVE_COUNT = 40;

    private const PENDING_COUNT = 5;

    /**
     * Curated part title templates keyed by top-level category name, so a
     * listing's title, category and typical brand line up realistically.
     *
     * @var array<string, list<array{0: string, 1: list<string>}>>
     */
    private const TEMPLATES = [
        'Engine' => [
            ['Complete Cylinder Head', ['Genuine OEM', 'Mahle']],
            ['Timing Belt Kit', ['Gates', 'Aisin', 'Bosch']],
            ['Full Gasket Set', ['Mahle', 'Febi']],
            ['Turbocharger Assembly', ['Garrett', 'Genuine OEM']],
        ],
        'Transmission' => [
            ['Clutch Kit 3-Piece', ['Sachs', 'Aisin', 'Valeo']],
            ['Automatic Gearbox (used)', ['Genuine OEM']],
            ['CV Axle Shaft', ['GKN', 'Febi']],
        ],
        'Suspension & Steering' => [
            ['Front Shock Absorber', ['KYB', 'Sachs']],
            ['Lower Control Arm', ['Febi', 'Moog']],
            ['Steering Rack Assembly', ['Genuine OEM', 'Bosch']],
        ],
        'Brakes' => [
            ['Front Brake Pad Set', ['Bosch', 'Brembo', 'Textar']],
            ['Rear Brake Disc Pair', ['Brembo', 'ATE']],
            ['Brake Caliper', ['Genuine OEM', 'ATE']],
        ],
        'Electrical' => [
            ['Alternator 120A', ['Denso', 'Bosch', 'Hitachi']],
            ['Starter Motor', ['Denso', 'Valeo']],
            ['Battery 70Ah', ['Bosch', 'Varta']],
            ['Crankshaft Position Sensor', ['Bosch', 'Denso']],
        ],
        'Body & Exterior' => [
            ['Front Bumper', ['Genuine OEM']],
            ['Side Mirror (Right)', ['Genuine OEM']],
            ['Headlight Assembly', ['Depo', 'Genuine OEM']],
        ],
        'Interior' => [
            ['Front Seat (used)', ['Genuine OEM']],
            ['AC Blower Motor', ['Denso', 'Valeo']],
        ],
        'Cooling' => [
            ['Aluminium Radiator', ['Denso', 'Nissens']],
            ['Water Pump', ['Aisin', 'Gates']],
            ['Radiator Cooling Fan', ['Genuine OEM', 'Valeo']],
        ],
        'Exhaust' => [
            ['Rear Muffler', ['Genuine OEM', 'Bosal']],
            ['Oxygen Sensor', ['Bosch', 'Denso', 'NGK']],
        ],
        'Filters' => [
            ['Oil Filter', ['Mann-Filter', 'Bosch']],
            ['Air Filter Element', ['Mann-Filter', 'Denso']],
            ['Fuel Filter', ['Bosch', 'Mann-Filter']],
            ['Cabin Pollen Filter', ['Mann-Filter', 'Bosch']],
        ],
        'Wheels & Tires' => [
            ['Alloy Rim 16"', ['Genuine OEM']],
            ['Wheel Hub Bearing', ['SKF', 'Febi']],
        ],
        'Fuel System' => [
            ['Electric Fuel Pump', ['Bosch', 'Denso']],
            ['Fuel Injector', ['Bosch', 'Denso']],
        ],
    ];

    public function run(): void
    {
        /** @var list<User> $merchants */
        $merchants = User::query()
            ->where('role', Role::Merchant->value)
            ->where('email', 'like', 'merchant%@rabesh.ly')
            ->orderBy('id')
            ->get()
            ->all();

        if (count($merchants) === 0) {
            $this->command?->warn('  PartSeeder skipped: no merchants found. Run UserSeeder first.');

            return;
        }

        // Sub-categories (children) map back to their parent template bucket.
        /** @var array<int, Category> $categories  child categories keyed by id */
        $categories = Category::query()->whereNotNull('parent_id')->with('parent')->get()->keyBy('id');

        /** @var list<Vehicle> $vehicles */
        $vehicles = Vehicle::query()->pluck('id')->all();

        // Merchant id => shop city, so a listing's city matches its shop.
        $merchantCity = MerchantProfile::query()->pluck('city', 'user_id');

        // Flatten templates into a pool of [parentName, title, brands].
        /** @var list<array{parent: string, title: string, brands: list<string>}> $pool */
        $pool = [];
        foreach (self::TEMPLATES as $parentName => $items) {
            foreach ($items as [$title, $brands]) {
                $pool[] = ['parent' => $parentName, 'title' => $title, 'brands' => $brands];
            }
        }

        // Group child categories by their parent name for lookup.
        /** @var array<string, list<int>> $childrenByParent */
        $childrenByParent = [];
        foreach ($categories as $child) {
            $childrenByParent[$child->parent->name][] = $child->id;
        }

        $imageIndex = 1;
        $created = 0;

        // --- Active listings -------------------------------------------------
        for ($i = 0; $i < self::ACTIVE_COUNT; $i++) {
            $tpl = $pool[$i % count($pool)];
            $merchant = $merchants[$i % count($merchants)];
            $city = $merchantCity[$merchant->id] ?? 'Tripoli';
            $coords = PartFactory::CITY_COORDS[$city] ?? PartFactory::CITY_COORDS['Tripoli'];

            $categoryId = $this->pickCategory($childrenByParent, $tpl['parent']);
            if ($categoryId === null) {
                continue;
            }

            $condition = $this->pickCondition($i);
            $title = $tpl['title'] . ' — ' . $this->modelHint($i);

            $part = Part::create([
                'merchant_id' => $merchant->id,
                'category_id' => $categoryId,
                'title' => $title,
                'slug' => Str::slug($tpl['title']) . '-' . ($imageIndex + 1000) . '-' . $i,
                'description' => $this->description($tpl['title'], $condition),
                'condition' => $condition,
                'oem_number' => strtoupper(fake()->bothify('??####-#####')),
                'brand' => $tpl['brands'][$i % count($tpl['brands'])],
                'price' => $this->price($tpl['parent']),
                'currency' => 'LYD',
                'stock' => random_int(1, 8),
                'status' => PartStatus::Active,
                'city' => $city,
                'latitude' => $coords['lat'] + fake()->randomFloat(4, -0.03, 0.03),
                'longitude' => $coords['lng'] + fake()->randomFloat(4, -0.03, 0.03),
                'views_count' => random_int(0, 900),
                'rejected_reason' => null,
                'approved_at' => now()->subDays(random_int(1, 60)),
            ]);

            $this->attachImages($part, $imageIndex);
            $imageIndex++;

            $this->attachCompatibility($part, $vehicles);
            $created++;
        }

        // --- Pending listings (moderation demo) ------------------------------
        $pending = 0;
        for ($i = 0; $i < self::PENDING_COUNT; $i++) {
            $tpl = $pool[($i + 3) % count($pool)];
            $merchant = $merchants[$i % count($merchants)];
            $city = $merchantCity[$merchant->id] ?? 'Tripoli';
            $coords = PartFactory::CITY_COORDS[$city] ?? PartFactory::CITY_COORDS['Tripoli'];

            $categoryId = $this->pickCategory($childrenByParent, $tpl['parent']);
            if ($categoryId === null) {
                continue;
            }

            $title = '[NEW] ' . $tpl['title'] . ' — ' . $this->modelHint($i + 100);

            $part = Part::create([
                'merchant_id' => $merchant->id,
                'category_id' => $categoryId,
                'title' => $title,
                'slug' => Str::slug($tpl['title']) . '-pending-' . ($imageIndex + 5000) . '-' . $i,
                'description' => $this->description($tpl['title'], PartCondition::Used),
                'condition' => PartCondition::Used,
                'oem_number' => strtoupper(fake()->bothify('??####-#####')),
                'brand' => $tpl['brands'][0],
                'price' => $this->price($tpl['parent']),
                'currency' => 'LYD',
                'stock' => random_int(1, 4),
                'status' => PartStatus::Pending,
                'city' => $city,
                'latitude' => $coords['lat'] + fake()->randomFloat(4, -0.03, 0.03),
                'longitude' => $coords['lng'] + fake()->randomFloat(4, -0.03, 0.03),
                'views_count' => 0,
                'rejected_reason' => null,
                'approved_at' => null,
            ]);

            $this->attachImages($part, $imageIndex);
            $imageIndex++;

            $this->attachCompatibility($part, $vehicles);
            $pending++;
        }

        $this->command?->info(sprintf(
            '  Parts seeded: %d active + %d pending listings (with images + compatibility).',
            $created,
            $pending,
        ));
    }

    /** @param array<string, list<int>> $childrenByParent */
    private function pickCategory(array $childrenByParent, string $parentName): ?int
    {
        $children = $childrenByParent[$parentName] ?? [];

        return $children === [] ? null : $children[array_rand($children)];
    }

    private function pickCondition(int $i): PartCondition
    {
        // Bias toward used (this is a used-parts marketplace) with some
        // refurbished and new to keep filters interesting.
        return match ($i % 5) {
            0 => PartCondition::New,
            1 => PartCondition::Refurbished,
            default => PartCondition::Used,
        };
    }

    private function modelHint(int $i): string
    {
        $hints = [
            'fits Toyota Corolla 2015-2018', 'fits Hyundai Elantra 2016-2019',
            'fits Kia Sportage 2016-2019', 'fits Nissan Altima 2016-2019',
            'fits Honda Civic 2016-2019', 'fits Mercedes C-Class 2016-2019',
            'fits BMW 3 Series 2016-2019', 'fits Mitsubishi Lancer 2015-2017',
            'fits Toyota Camry 2016-2020', 'fits Hyundai Tucson 2017-2020',
        ];

        return $hints[$i % count($hints)];
    }

    private function description(string $title, PartCondition $condition): string
    {
        $state = match ($condition) {
            PartCondition::New => 'Brand new, still in original packaging.',
            PartCondition::Refurbished => 'Professionally refurbished and tested, works like new.',
            PartCondition::Used => 'Good used condition, removed from a low-mileage vehicle and inspected.',
        };

        return "$title. $state Genuine fitment, priced in LYD. "
            . 'Local pickup or COD delivery available within the city. '
            . 'Contact the shop for compatibility questions.';
    }

    private function price(string $parentName): float
    {
        // Rough LYD price bands per system so listings feel realistic.
        [$min, $max] = match ($parentName) {
            'Engine', 'Transmission' => [600, 4500],
            'Suspension & Steering', 'Cooling', 'Body & Exterior' => [150, 1400],
            'Electrical', 'Fuel System', 'Exhaust', 'Wheels & Tires' => [120, 1200],
            'Interior' => [80, 900],
            'Brakes' => [90, 700],
            'Filters' => [25, 160],
            default => [50, 800],
        };

        return (float) random_int($min, $max);
    }

    private function attachImages(Part $part, int $index): void
    {
        $n = str_pad((string) (($index - 1) % 60 + 1), 2, '0', STR_PAD_LEFT);

        PartImage::create([
            'part_id' => $part->id,
            'path' => "parts/part-$n.jpg",
            'is_primary' => true,
        ]);

        // Roughly half the listings get a second gallery image.
        if ($index % 2 === 0) {
            PartImage::create([
                'part_id' => $part->id,
                'path' => "parts/part-$n-b.jpg",
                'is_primary' => false,
            ]);
        }
    }

    /** @param list<int> $vehicleIds */
    private function attachCompatibility(Part $part, array $vehicleIds): void
    {
        if ($vehicleIds === []) {
            return;
        }

        $count = min(random_int(1, 3), count($vehicleIds));
        $keys = (array) array_rand($vehicleIds, $count);

        $ids = array_unique(array_map(static fn ($k) => $vehicleIds[$k], $keys));
        $part->compatibleVehicles()->syncWithoutDetaching($ids);
    }
}

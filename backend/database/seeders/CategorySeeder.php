<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Parts taxonomy (SRS §2.5 catalog browsing, UC-04).
 *
 * A two-level tree: top-level systems with a few sub-categories where a
 * shopper would naturally drill down. Slugs are unique and stable so the
 * catalog filters and API `/categories` tree stay deterministic.
 */
class CategorySeeder extends Seeder
{
    /**
     * name => [icon, [children...]]
     *
     * @var array<string, array{0: string, 1: list<string>}>
     */
    private const TAXONOMY = [
        'Engine' => ['engine', ['Pistons & Rings', 'Timing Belts & Chains', 'Gaskets & Seals', 'Turbochargers']],
        'Transmission' => ['gearbox', ['Clutch Kits', 'Gearboxes', 'CV Joints & Axles']],
        'Suspension & Steering' => ['suspension', ['Shock Absorbers', 'Control Arms', 'Ball Joints', 'Steering Racks']],
        'Brakes' => ['brake', ['Brake Pads', 'Brake Discs', 'Calipers', 'ABS Sensors']],
        'Electrical' => ['bolt', ['Alternators', 'Starters', 'Batteries', 'Sensors & Switches']],
        'Body & Exterior' => ['car', ['Bumpers', 'Mirrors', 'Headlights', 'Doors & Panels']],
        'Interior' => ['seat', ['Seats', 'Dashboard Parts', 'AC & Heater']],
        'Cooling' => ['coolant', ['Radiators', 'Water Pumps', 'Cooling Fans']],
        'Exhaust' => ['exhaust', ['Mufflers', 'Catalytic Converters', 'Oxygen Sensors']],
        'Filters' => ['filter', ['Oil Filters', 'Air Filters', 'Fuel Filters', 'Cabin Filters']],
        'Wheels & Tires' => ['wheel', ['Rims', 'Tires', 'Wheel Hubs']],
        'Fuel System' => ['fuel', ['Fuel Pumps', 'Injectors', 'Fuel Tanks']],
    ];

    public function run(): void
    {
        $parents = 0;
        $children = 0;

        foreach (self::TAXONOMY as $name => [$icon, $subNames]) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'parent_id' => null, 'icon' => $icon],
            );
            $parents++;

            foreach ($subNames as $childName) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($name . '-' . $childName)],
                    ['name' => $childName, 'parent_id' => $parent->id, 'icon' => $icon],
                );
                $children++;
            }
        }

        $this->command?->info(sprintf('  Categories seeded: %d top-level, %d sub-categories.', $parents, $children));
    }
}

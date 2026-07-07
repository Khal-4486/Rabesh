<?php

namespace Database\Factories;

use App\Enums\PartCondition;
use App\Enums\PartStatus;
use App\Models\Category;
use App\Models\Part;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Part>
 */
class PartFactory extends Factory
{
    protected $model = Part::class;

    /**
     * City → approximate centre coordinate, so seeded listings scatter around
     * real Libyan cities for map/geosearch demos.
     *
     * @var array<string, array{lat: float, lng: float}>
     */
    public const CITY_COORDS = [
        'Tripoli' => ['lat' => 32.8872, 'lng' => 13.1913],
        'Benghazi' => ['lat' => 32.1167, 'lng' => 20.0686],
        'Misrata' => ['lat' => 32.3775, 'lng' => 15.0925],
        'Zawiya' => ['lat' => 32.7522, 'lng' => 12.7278],
    ];

    /** @var list<string> */
    public const BRANDS = [
        'Denso', 'Bosch', 'Aisin', 'NGK', 'Valeo', 'Sachs', 'Mahle',
        'Hitachi', 'KYB', 'Febi', 'Mann-Filter', 'Genuine OEM',
    ];

    public function definition(): array
    {
        $city = fake()->randomElement(array_keys(self::CITY_COORDS));
        $coords = self::CITY_COORDS[$city];
        $title = fake()->words(3, true);

        return [
            'merchant_id' => User::factory()->merchant(),
            'category_id' => Category::factory(),
            'title' => Str::title($title),
            'slug' => Str::slug($title) . '-' . fake()->unique()->numberBetween(1000, 999999),
            'description' => fake()->paragraph(),
            'condition' => fake()->randomElement(PartCondition::cases()),
            'oem_number' => fake()->optional(0.8)->bothify('??####-#####'),
            'brand' => fake()->randomElement(self::BRANDS),
            'price' => fake()->numberBetween(25, 4500),
            'currency' => 'LYD',
            'stock' => fake()->numberBetween(1, 8),
            'status' => PartStatus::Active,
            'city' => $city,
            'latitude' => $coords['lat'] + fake()->randomFloat(4, -0.05, 0.05),
            'longitude' => $coords['lng'] + fake()->randomFloat(4, -0.05, 0.05),
            'views_count' => fake()->numberBetween(0, 850),
            'rejected_reason' => null,
            'approved_at' => now()->subDays(fake()->numberBetween(1, 60)),
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => PartStatus::Active,
            'approved_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'rejected_reason' => null,
        ]);
    }

    /** Awaiting admin moderation (FR-16.3) — no approved_at. */
    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => PartStatus::Pending,
            'approved_at' => null,
            'rejected_reason' => null,
        ]);
    }
}

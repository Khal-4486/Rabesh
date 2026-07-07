<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 *
 * Primarily a fallback for tests / PartFactory; real taxonomy is authored
 * explicitly in CategorySeeder.
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name) . '-' . fake()->unique()->numberBetween(1, 99999),
            'parent_id' => null,
            'icon' => fake()->randomElement(['engine', 'gear', 'wrench', 'bolt', 'car']),
        ];
    }
}

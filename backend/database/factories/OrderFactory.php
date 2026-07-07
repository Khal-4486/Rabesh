<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 *
 * MarketplaceSeeder builds fully-consistent orders by hand (items + history +
 * totals). This factory covers ad-hoc test needs and keeps codes unique.
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * City → address line for realistic Libyan delivery destinations.
     *
     * @var array<string, list<string>>
     */
    public const ADDRESSES = [
        'Tripoli' => ['Gargaresh Road, near Souq', 'Ben Ashour, Street 7', 'Hay Alandalus, Block 12'],
        'Benghazi' => ['Dubai Street, Al Berka', 'Venezia District, Villa 4', 'Al Salmani, Main Road'],
        'Misrata' => ['Tripoli Street, Central', 'Al Ghiran neighbourhood', 'Qasr Ahmad, near port'],
        'Zawiya' => ['Harsha district', 'Downtown, Martyrs Square', 'Al Maya coastal road'],
    ];

    public function definition(): array
    {
        $city = fake()->randomElement(array_keys(self::ADDRESSES));
        $coords = PartFactory::CITY_COORDS[$city];
        $subtotal = fake()->numberBetween(50, 3000);
        $deliveryFee = 10;

        return [
            'code' => $this->uniqueCode(),
            'customer_id' => User::factory()->customer(),
            'merchant_id' => User::factory()->merchant(),
            'driver_id' => null,
            'status' => OrderStatus::Pending,
            'payment_method' => 'cod',
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
            'delivery_address' => fake()->randomElement(self::ADDRESSES[$city]),
            'delivery_city' => $city,
            'delivery_latitude' => $coords['lat'] + fake()->randomFloat(4, -0.04, 0.04),
            'delivery_longitude' => $coords['lng'] + fake()->randomFloat(4, -0.04, 0.04),
            'buyer_protection_until' => null,
            'cod_collected' => false,
            'placed_at' => now()->subDays(fake()->numberBetween(0, 20)),
        ];
    }

    public function uniqueCode(): string
    {
        return sprintf('RB-2026-%06d', fake()->unique()->numberBetween(1, 999999));
    }
}

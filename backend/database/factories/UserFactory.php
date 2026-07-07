<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * The shared password used by every seeded account so testers can log in
     * with a single, well-known credential ('password').
     */
    public static ?string $sharedHash = null;

    /**
     * Libyan cities the platform serves (SRS §2 — target market).
     *
     * @var list<string>
     */
    public const CITIES = ['Tripoli', 'Benghazi', 'Misrata', 'Zawiya'];

    public function definition(): array
    {
        self::$sharedHash ??= Hash::make('password');

        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'name' => "$first $last",
            'phone' => $this->uniqueLibyanPhone(),
            'email' => Str::lower($first . '.' . $last . fake()->unique()->numberBetween(1, 99999)) . '@example.ly',
            'email_verified_at' => now(),
            'password' => self::$sharedHash,
            'role' => Role::Customer,
            'status' => UserStatus::Active,
            'avatar_path' => null,
            'locale' => fake()->randomElement(['ar', 'ar', 'ar', 'en']),
            'fcm_token' => null,
            'last_login_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Generate a unique, realistic Libyan mobile number (+218 9x prefixes). */
    private function uniqueLibyanPhone(): string
    {
        $prefix = fake()->randomElement(['91', '92', '94', '95']);

        return '+218' . $prefix . fake()->unique()->numerify('#######');
    }

    public function customer(): static
    {
        return $this->state(fn () => [
            'role' => Role::Customer,
            'status' => UserStatus::Active,
        ]);
    }

    public function merchant(): static
    {
        return $this->state(fn () => [
            'role' => Role::Merchant,
            'status' => UserStatus::Active,
        ]);
    }

    public function driver(): static
    {
        return $this->state(fn () => [
            'role' => Role::Driver,
            'status' => UserStatus::Active,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => Role::Admin,
            'status' => UserStatus::Active,
        ]);
    }

    /** Merchant/driver awaiting administrator approval (FR-1.4 / UC-16). */
    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => UserStatus::Pending,
            'last_login_at' => null,
        ]);
    }
}

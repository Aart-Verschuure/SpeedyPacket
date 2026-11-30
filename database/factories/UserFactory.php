<?php

namespace Database\Factories;

use App\Models\role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * Tweestapsverificatie is verplicht in de applicatie, dus een
     * standaardgebruiker heeft die al ingesteld. Gebruik withoutTwoFactor()
     * om een gebruiker te maken die dat nog moet doen.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->bothify('gebruiker-####??')),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'street' => fake()->streetName(),
            'house_number' => (string) fake()->numberBetween(1, 200),
            'postalcode' => '3511 CE',
            'city' => 'Utrecht',
            'phone_number' => '06'.fake()->numerify('########'),
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Een gebruiker die tweestapsverificatie nog niet heeft ingesteld.
     */
    public function withoutTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    /**
     * Geeft de gebruiker een rol, bijvoorbeeld ->withRole(role::COURIER).
     */
    public function withRole(string $name): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => role::named($name)->id,
        ]);
    }

    public function receiver(): static
    {
        return $this->withRole(role::RECEIVER);
    }

    public function sender(): static
    {
        return $this->withRole(role::SENDER);
    }

    public function coordinator(): static
    {
        return $this->withRole(role::COORDINATOR);
    }

    public function warehouse(): static
    {
        return $this->withRole(role::WAREHOUSE);
    }

    public function courier(): static
    {
        return $this->withRole(role::COURIER);
    }

    public function admin(): static
    {
        return $this->withRole(role::ADMIN);
    }
}

<?php

namespace Database\Factories;

use App\Models\Role;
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
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => Role::getIdByName(Role::CUSTOMER) ?? Role::firstOrCreate(['name' => Role::CUSTOMER])->id,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Admin role state.
     */
    public function admin(?string $username = null): static
    {
        return $this->state(fn (array $attributes) => [
            'username' => $username ?? fake()->unique()->userName(),
            'role_id' => Role::getIdByName(Role::ADMIN) ?? Role::firstOrCreate(['name' => Role::ADMIN])->id,
            'bus_company_id' => null,
            'employee_type' => null,
        ]);
    }

    /**
     * Manager role state.
     */
    public function companyManager(?int $companyId = null, ?string $username = null): static
    {
        return $this->state(fn (array $attributes) => [
            'username' => $username ?? fake()->unique()->userName(),
            'role_id' => Role::getIdByName(Role::BUS_COMPANY) ?? Role::firstOrCreate(['name' => Role::BUS_COMPANY])->id,
            'bus_company_id' => $companyId,
            'employee_type' => 'manager',
        ]);
    }

    /**
     * Ticket staff role state.
     */
    public function ticketStaff(?int $companyId = null, ?string $username = null): static
    {
        return $this->state(fn (array $attributes) => [
            'username' => $username ?? fake()->unique()->userName(),
            'role_id' => Role::getIdByName(Role::BUS_COMPANY) ?? Role::firstOrCreate(['name' => Role::BUS_COMPANY])->id,
            'bus_company_id' => $companyId,
            'employee_type' => 'ticket_staff',
        ]);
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
}

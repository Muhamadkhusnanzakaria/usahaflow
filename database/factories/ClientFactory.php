<?php

namespace Database\Factories;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Models\Client;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'client_type' => ClientType::Individual,
            'name' => fake()->name(),
            'company_name' => null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'address' => null,
            'city' => fake()->optional()->city(),
            'country' => null,
            'notes' => fake()->optional()->sentence(),
            'status' => ClientStatus::Active,
        ];
    }

    /**
     * Indicate the client is a company.
     */
    public function company(): static
    {
        return $this->state(fn (): array => [
            'client_type' => ClientType::Company,
            'name' => fake()->name(),
            'company_name' => fake()->company(),
        ]);
    }

    /**
     * Indicate the client is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => ClientStatus::Archived,
        ]);
    }
}

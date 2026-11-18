<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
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
            'client_id' => null,
            'name' => fake()->unique()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'status' => ProjectStatus::Planning,
            'start_date' => fake()->optional()->date(),
            'deadline' => null,
            'created_by' => null,
        ];
    }

    /**
     * Indicate the project is active with a client and a deadline.
     */
    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::Active,
            'start_date' => now()->toDateString(),
            'deadline' => now()->addMonth()->toDateString(),
        ]);
    }

    /**
     * Indicate the project belongs to a client in the same workspace.
     */
    public function forClient(?Client $client = null): static
    {
        return $this->state(fn (array $attributes) => [
            'client_id' => $client?->getKey()
                ?? Client::withoutGlobalScopes()
                    ->where('workspace_id', $attributes['workspace_id'])
                    ->first()
                    ?->getKey(),
        ]);
    }

    /**
     * Indicate the project is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::Completed,
        ]);
    }

    /**
     * Indicate the project is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::Cancelled,
        ]);
    }

    /**
     * Indicate the project is on hold.
     */
    public function onHold(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::OnHold,
        ]);
    }
}

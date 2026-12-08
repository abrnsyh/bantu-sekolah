<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'application_id' => Application::factory(),
            'action' => fake()->randomElement(['created', 'updated']),
            'old_values' => [],
            'new_values' => [],
        ];
    }
}

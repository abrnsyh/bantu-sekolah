<?php

namespace Database\Factories;

use App\Enums\Eligibility;
use App\Models\Application;
use App\Models\FinalDecision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinalDecision>
 */
class FinalDecisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'decided_by' => User::factory()->admin(),
            'decision' => Eligibility::Layak,
            'notes' => fake()->sentence(),
            'decided_at' => now(),
        ];
    }

    public function decision(Eligibility $decision): static
    {
        return $this->state(fn (array $attributes) => [
            'decision' => $decision,
        ]);
    }

    public function layak(): static
    {
        return $this->decision(Eligibility::Layak);
    }

    public function tidakLayak(): static
    {
        return $this->decision(Eligibility::TidakLayak);
    }
}

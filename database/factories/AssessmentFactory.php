<?php

namespace Database\Factories;

use App\Enums\AssessmentDecision;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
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
            'assessor_id' => User::factory()->asesor(),
            'decision' => AssessmentDecision::LanjutSurvei,
            'notes' => fake()->sentence(),
            'is_override' => false,
        ];
    }

    public function decision(AssessmentDecision $decision): static
    {
        return $this->state(fn (array $attributes) => [
            'decision' => $decision,
        ]);
    }

    public function lanjutSurvei(): static
    {
        return $this->decision(AssessmentDecision::LanjutSurvei);
    }

    public function tolak(): static
    {
        return $this->decision(AssessmentDecision::Tolak);
    }
}

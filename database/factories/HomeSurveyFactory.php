<?php

namespace Database\Factories;

use App\Enums\SurveyResult;
use App\Models\Application;
use App\Models\HomeSurvey;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeSurvey>
 */
class HomeSurveyFactory extends Factory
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
            'surveyor_id' => User::factory()->asesor(),
            'checklist' => [
                'housing_matches' => fake()->boolean(),
                'household_items' => fake()->boolean(),
                'vehicles' => fake()->boolean(),
                'economic_condition_matches' => fake()->boolean(),
                'interview_result' => fake()->boolean(),
            ],
            'result' => SurveyResult::Sesuai,
            'notes' => fake()->sentence(),
            'surveyed_at' => now(),
        ];
    }

    public function result(SurveyResult $result): static
    {
        return $this->state(fn (array $attributes) => [
            'result' => $result,
        ]);
    }

    public function sesuai(): static
    {
        return $this->result(SurveyResult::Sesuai);
    }

    public function tidakSesuai(): static
    {
        return $this->result(SurveyResult::TidakSesuai);
    }
}

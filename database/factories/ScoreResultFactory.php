<?php

namespace Database\Factories;

use App\Enums\ScoreCategory;
use App\Models\Application;
use App\Models\ScoreResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScoreResult>
 */
class ScoreResultFactory extends Factory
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
            'total_score' => fake()->randomFloat(1, 0, 100),
            'category' => fake()->randomElement(ScoreCategory::cases()),
            'breakdown' => [],
            'flags' => [],
            'scored_at' => now(),
        ];
    }

    public function category(ScoreCategory $category): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => $category,
        ]);
    }

    public function direkomendasikan(): static
    {
        return $this->category(ScoreCategory::Direkomendasikan);
    }

    public function dipertimbangkan(): static
    {
        return $this->category(ScoreCategory::Dipertimbangkan);
    }

    public function tidak(): static
    {
        return $this->category(ScoreCategory::Tidak);
    }
}

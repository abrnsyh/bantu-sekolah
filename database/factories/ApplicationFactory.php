<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\BuildingType;
use App\Enums\Electricity;
use App\Enums\FatherJob;
use App\Enums\HouseStatus;
use App\Enums\ParentStatus;
use App\Models\Application;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $familyMembers = fake()->numberBetween(2, 8);

        return [
            'student_id' => Student::factory(),
            'created_by' => User::factory()->operator(),
            'academic_year' => fake()->randomElement(['2023/2024', '2024/2025', '2025/2026', '2026/2027']),
            'status' => ApplicationStatus::Draft,
            'total_income' => fake()->numberBetween(500_000, 5_000_000),
            'family_members' => $familyMembers,
            'school_children' => fake()->numberBetween(1, min(4, $familyMembers)),
            'parent_status' => fake()->randomElement(ParentStatus::cases()),
            'father_job' => fake()->randomElement(FatherJob::cases()),
            'house_status' => fake()->randomElement(HouseStatus::cases()),
            'building_type' => fake()->randomElement(BuildingType::cases()),
            'electricity' => fake()->randomElement(Electricity::cases()),
            'submitted_at' => now(),
        ];
    }

    public function status(ApplicationStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }

    public function draft(): static
    {
        return $this->status(ApplicationStatus::Draft);
    }

    public function scored(): static
    {
        return $this->status(ApplicationStatus::Scored);
    }

    public function assessed(): static
    {
        return $this->status(ApplicationStatus::Assessed);
    }

    public function surveyPending(): static
    {
        return $this->status(ApplicationStatus::SurveyPending);
    }

    public function surveyed(): static
    {
        return $this->status(ApplicationStatus::Surveyed);
    }

    public function decided(): static
    {
        return $this->status(ApplicationStatus::Decided);
    }
}

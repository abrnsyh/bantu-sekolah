<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('completing student data scores a draft application', function () {
    $student = Student::factory()->create(['address' => '']);

    $application = Application::factory()->create([
        'student_id' => $student->getKey(),
    ]);

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->scoreResult)->toBeNull();

    $student->update(['address' => 'Jl. Merdeka No. 1']);

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Scored)
        ->and($application->scoreResult)->not->toBeNull()
        ->and($application->submitted_at)->not->toBeNull();
});

<?php

use App\Enums\ApplicationStatus;
use App\Filament\Resources\Applications\Pages\EditApplication;
use App\Models\Application;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('an operator can complete the student address from the application form', function () {
    $operator = User::factory()->operator()->create();
    $student = Student::factory()->create(['address' => '']);
    $application = Application::factory()->create([
        'student_id' => $student->getKey(),
    ]);

    expect($application->status)->toBe(ApplicationStatus::Draft);

    $this->actingAs($operator);

    Livewire::test(EditApplication::class, ['record' => $application->getRouteKey()])
        ->fillForm(['student_address' => 'Jl. Merdeka No. 1'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->refresh()->address)->toBe('Jl. Merdeka No. 1')
        ->and($application->refresh()->status)->toBe(ApplicationStatus::Scored)
        ->and($application->scoreResult)->not->toBeNull();
});

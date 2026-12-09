<?php

use App\Enums\ApplicationStatus;
use App\Enums\Eligibility;
use App\Models\Application;
use App\Models\FinalDecision;
use App\Services\ApplicationProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('progress narrative follows the application status', function (
    ApplicationStatus $status,
    string $label,
    array $states,
) {
    $application = Application::factory()->status($status)->create();

    $progress = ApplicationProgress::for($application);

    expect($progress['label'])->toBe($label)
        ->and(array_column($progress['steps'], 'state'))->toBe($states);
})->with([
    'scored' => [
        ApplicationStatus::Scored,
        'Menunggu penilaian asesor',
        ['complete', 'complete', 'current', 'pending', 'pending'],
    ],
    'rejected by assessor' => [
        ApplicationStatus::Assessed,
        'Ditolak asesor',
        ['complete', 'complete', 'complete', 'skipped', 'skipped'],
    ],
    'waiting for survey' => [
        ApplicationStatus::SurveyPending,
        'Menunggu survei rumah',
        ['complete', 'complete', 'complete', 'current', 'pending'],
    ],
    'surveyed' => [
        ApplicationStatus::Surveyed,
        'Telah disurvei — menunggu keputusan',
        ['complete', 'complete', 'complete', 'complete', 'current'],
    ],
    'decided' => [
        ApplicationStatus::Decided,
        'Diputuskan',
        ['complete', 'complete', 'complete', 'complete', 'complete'],
    ],
]);

test('an incomplete application shows the draft step', function () {
    $application = Application::factory()->create(['family_members' => null]);

    $progress = ApplicationProgress::for($application);

    expect($progress['label'])->toBe('Draf — data belum lengkap')
        ->and($progress['stamp'])->toBeNull()
        ->and(array_column($progress['steps'], 'state'))
        ->toBe(['current', 'pending', 'pending', 'pending', 'pending']);
});

test('a rejected application carries the assessor stamp', function () {
    $application = Application::factory()->assessed()->create();

    expect(ApplicationProgress::for($application)['stamp'])
        ->toBe(['label' => 'DITOLAK ASESOR', 'tone' => 'danger']);
});

test('a final decision renders a bold eligibility stamp', function (
    Eligibility $decision,
    string $label,
    string $tone,
) {
    $application = Application::factory()->decided()->create();

    FinalDecision::factory()->create([
        'application_id' => $application->getKey(),
        'decision' => $decision,
    ]);

    expect(ApplicationProgress::for($application->refresh())['stamp'])
        ->toBe(['label' => $label, 'tone' => $tone]);
})->with([
    'eligible' => [Eligibility::Layak, 'LAYAK', 'success'],
    'not eligible' => [Eligibility::TidakLayak, 'TIDAK LAYAK', 'danger'],
]);

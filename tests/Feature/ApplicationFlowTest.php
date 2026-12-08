<?php

use App\Enums\ApplicationStatus;
use App\Enums\AssessmentDecision;
use App\Enums\Eligibility;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Filament\Pages\AssessorQueue;
use App\Filament\Pages\FinalDecisionQueue;
use App\Filament\Pages\SurveyQueue;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\HomeSurvey;
use App\Models\ScoreResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function flowApplication(ScoreCategory $category = ScoreCategory::Dipertimbangkan): Application
{
    $application = Application::factory()->create();

    ScoreResult::query()
        ->where('application_id', $application->getKey())
        ->update(['category' => $category->value]);

    return $application->refresh()->load('scoreResult');
}

function surveyedFlowApplication(): Application
{
    $application = flowApplication();

    $application->update(['status' => ApplicationStatus::Surveyed]);

    HomeSurvey::factory()->create(['application_id' => $application->getKey()]);

    return $application->refresh()->load(['scoreResult', 'homeSurvey']);
}

function callRecordAction(Testable $component, string $name, Application $record, array $data = []): Testable
{
    return $component->callAction([
        [
            'name' => $name,
            'context' => [
                'table' => true,
                'recordKey' => $record,
            ],
        ],
    ], $data);
}

test('the full workflow moves from scored to decided', function () {
    $assessor = User::factory()->asesor()->create();
    $admin = User::factory()->admin()->create();
    $application = flowApplication();

    $this->actingAs($assessor);

    callRecordAction(Livewire::test(AssessorQueue::class), 'proceed', $application, [
        'notes' => 'Lanjut survei rumah.',
    ]);

    $application->refresh()->load('assessment');

    expect($application->status)->toBe(ApplicationStatus::SurveyPending)
        ->and($application->assessment->decision)->toBe(AssessmentDecision::LanjutSurvei);

    callRecordAction(Livewire::test(SurveyQueue::class), 'survey', $application, [
        'checklist' => [
            'rumah_sesuai_data' => true,
            'barang_rumah_tangga' => false,
            'kendaraan' => true,
            'kondisi_ekonomi_sesuai_sktm' => false,
            'hasil_wawancara' => true,
        ],
        'result' => SurveyResult::Sesuai->value,
        'notes' => 'Kondisi rumah sesuai data.',
    ]);

    $application->refresh()->load('homeSurvey');

    expect($application->status)->toBe(ApplicationStatus::Surveyed)
        ->and($application->homeSurvey->checklist)->toMatchArray([
            'rumah_sesuai_data' => true,
            'barang_rumah_tangga' => false,
            'kendaraan' => true,
            'kondisi_ekonomi_sesuai_sktm' => false,
            'hasil_wawancara' => true,
        ])
        ->and($application->homeSurvey->result)->toBe(SurveyResult::Sesuai);

    $this->actingAs($admin);

    callRecordAction(Livewire::test(FinalDecisionQueue::class), 'decide', $application, [
        'decision' => Eligibility::Layak->value,
        'notes' => 'Layak menerima bantuan.',
    ]);

    $application->refresh()->load('finalDecision');

    expect($application->status)->toBe(ApplicationStatus::Decided)
        ->and($application->finalDecision->decision)->toBe(Eligibility::Layak)
        ->and($application->finalDecision->decided_by)->toBe($admin->id);
});

test('a reject decision ends at assessed without a survey path', function () {
    $assessor = User::factory()->asesor()->create();
    $application = flowApplication();

    $this->actingAs($assessor);

    callRecordAction(Livewire::test(AssessorQueue::class), 'reject', $application, [
        'notes' => 'Data tidak sesuai.',
    ]);

    $application->refresh()->load('assessment');

    expect($application->status)->toBe(ApplicationStatus::Assessed)
        ->and($application->assessment->decision)->toBe(AssessmentDecision::Tolak)
        ->and(HomeSurvey::query()->where('application_id', $application->id)->exists())->toBeFalse()
        ->and($application->finalDecision()->exists())->toBeFalse();
});

test('override follows the automatic category rule', function (
    ScoreCategory $category,
    string $action,
    bool $expectedOverride,
) {
    $assessor = User::factory()->asesor()->create();
    $application = flowApplication($category);

    $this->actingAs($assessor);

    callRecordAction(Livewire::test(AssessorQueue::class), $action, $application, [
        'notes' => 'Catatan keputusan.',
    ]);

    expect($application->refresh()->load('assessment')->assessment->is_override)
        ->toBe($expectedOverride);
})->with([
    'proceed on tidak' => [ScoreCategory::Tidak, 'proceed', true],
    'reject on direkomendasikan' => [ScoreCategory::Direkomendasikan, 'reject', true],
    'proceed on dipertimbangkan' => [ScoreCategory::Dipertimbangkan, 'proceed', false],
    'reject on dipertimbangkan' => [ScoreCategory::Dipertimbangkan, 'reject', false],
]);

test('assessor decisions require notes', function () {
    $assessor = User::factory()->asesor()->create();
    $application = flowApplication();

    $this->actingAs($assessor);

    callRecordAction(Livewire::test(AssessorQueue::class), 'proceed', $application, [
        'notes' => '',
    ])->assertHasFormErrors(['notes']);

    expect($application->refresh()->status)->toBe(ApplicationStatus::Scored);
});

test('final decisions require a decision and notes', function () {
    $admin = User::factory()->admin()->create();
    $application = surveyedFlowApplication();

    $this->actingAs($admin);

    callRecordAction(Livewire::test(FinalDecisionQueue::class), 'decide', $application)
        ->assertHasFormErrors(['decision', 'notes']);

    expect($application->refresh()->status)->toBe(ApplicationStatus::Surveyed);
});

test('an assessor override is written to the audit log', function () {
    $assessor = User::factory()->asesor()->create();
    $application = flowApplication(ScoreCategory::Tidak);

    $this->actingAs($assessor);

    callRecordAction(Livewire::test(AssessorQueue::class), 'proceed', $application, [
        'notes' => 'Override untuk kategori tidak.',
    ]);

    $logs = AuditLog::query()
        ->where('application_id', $application->id)
        ->orderBy('id')
        ->get();

    $applicationLog = $logs->firstWhere('action', 'updated');
    $applicationCreatedLog = $logs->where('action', 'created')->first();
    $assessmentLog = $logs->where('action', 'created')->last();

    expect($logs)->toHaveCount(3)
        ->and($applicationCreatedLog)->not->toBeNull()
        ->and($applicationCreatedLog->user_id)->toBeNull()
        ->and($applicationLog)->not->toBeNull()
        ->and($applicationLog->user_id)->toBe($assessor->id)
        ->and($applicationLog->old_values)->toMatchArray(['status' => ApplicationStatus::Scored->value])
        ->and($applicationLog->new_values)->toMatchArray(['status' => ApplicationStatus::SurveyPending->value])
        ->and($assessmentLog)->not->toBeNull()
        ->and($assessmentLog->user_id)->toBe($assessor->id)
        ->and($assessmentLog->new_values['decision'])->toBe(AssessmentDecision::LanjutSurvei->value);
});

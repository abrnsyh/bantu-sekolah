<?php

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\Eligibility;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Filament\Widgets\AdminFunnelStats;
use App\Filament\Widgets\AssessorQueueStats;
use App\Filament\Widgets\OperatorIntakeStats;
use App\Filament\Widgets\RecentActivity;
use App\Filament\Widgets\RecentApplications;
use App\Filament\Widgets\RecentAssessments;
use App\Filament\Widgets\ScoreCategoryChart;
use App\Filament\Widgets\SurveyOutcomeChart;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\Document;
use App\Models\FinalDecision;
use App\Models\HomeSurvey;
use App\Models\ScoreResult;
use App\Models\User;
use App\Services\ApplicationValidation;
use App\Services\DashboardMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function dashboardApplication(string $academicYear, array $attributes = []): Application
{
    return Application::factory()->create(array_merge([
        'academic_year' => $academicYear,
        'created_by' => User::factory()->operator(),
    ], $attributes));
}

test('dashboard widgets render without data', function () {
    $this->actingAs(User::factory()->admin()->create());

    $widgets = [
        OperatorIntakeStats::class,
        RecentApplications::class,
        AssessorQueueStats::class,
        ScoreCategoryChart::class,
        RecentAssessments::class,
        AdminFunnelStats::class,
        SurveyOutcomeChart::class,
        RecentActivity::class,
    ];

    foreach ($widgets as $widget) {
        Livewire::test($widget)->assertOk();
    }
});

test('each role can load the dashboard', function (string $role) {
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();
})->with(['operator', 'asesor', 'admin']);

test('widget visibility follows the role', function () {
    $operator = User::factory()->operator()->create();
    $assessor = User::factory()->asesor()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($operator);

    expect(OperatorIntakeStats::canView())->toBeTrue()
        ->and(AssessorQueueStats::canView())->toBeFalse()
        ->and(AdminFunnelStats::canView())->toBeFalse();

    $this->actingAs($assessor);

    expect(OperatorIntakeStats::canView())->toBeFalse()
        ->and(AssessorQueueStats::canView())->toBeTrue()
        ->and(AdminFunnelStats::canView())->toBeFalse();

    $this->actingAs($admin);

    expect(OperatorIntakeStats::canView())->toBeTrue()
        ->and(AssessorQueueStats::canView())->toBeTrue()
        ->and(AdminFunnelStats::canView())->toBeTrue();
});

test('dashboard metrics count current-year data', function () {
    $year = ApplicationValidation::currentAcademicYear();

    $portalApplication = dashboardApplication($year, [
        'created_by' => null,
        'submitted_at' => now(),
    ]);

    Document::factory()->create([
        'application_id' => $portalApplication->id,
        'type' => DocumentType::Sktm,
    ]);

    ScoreResult::query()
        ->where('application_id', $portalApplication->id)
        ->firstOrFail()
        ->update([
            'category' => ScoreCategory::Direkomendasikan,
            'flags' => [],
        ]);

    Assessment::factory()->create([
        'application_id' => $portalApplication->id,
        'is_override' => true,
    ]);

    FinalDecision::factory()->create([
        'application_id' => $portalApplication->id,
        'decision' => Eligibility::Layak,
    ]);

    HomeSurvey::factory()->create([
        'application_id' => $portalApplication->id,
        'result' => SurveyResult::Sesuai,
    ]);

    dashboardApplication($year, [
        'family_members' => null,
        'submitted_at' => now()->subDay(),
    ]);

    $staffApplication = dashboardApplication($year, [
        'submitted_at' => now()->subDays(3),
    ]);

    ScoreResult::query()
        ->where('application_id', $staffApplication->id)
        ->firstOrFail()
        ->update([
            'category' => ScoreCategory::Tidak,
            'flags' => ['sktm_expired'],
        ]);

    Assessment::factory()->create([
        'application_id' => $staffApplication->id,
        'is_override' => false,
    ]);

    FinalDecision::factory()->create([
        'application_id' => $staffApplication->id,
        'decision' => Eligibility::TidakLayak,
    ]);

    HomeSurvey::factory()->create([
        'application_id' => $staffApplication->id,
        'result' => SurveyResult::TidakSesuai,
    ]);

    dashboardApplication('1999/2000', [
        'submitted_at' => now(),
    ]);

    $metrics = app(DashboardMetrics::class);

    expect($metrics->operatorStats())->toMatchArray([
        'applications' => 3,
        'drafts' => 1,
        'submitted_today' => 1,
        'portal_share' => 1 / 3,
        'scored_missing_sktm' => 1,
    ])->and($metrics->queueStats())->toMatchArray([
        'queued' => 2,
        'flagged' => 1,
        'overrides' => 1,
        'oldest_age_days' => 3,
    ])->and($metrics->funnelStats())->toMatchArray([
        'statuses' => [
            ApplicationStatus::Draft->value => 1,
            ApplicationStatus::Scored->value => 2,
            ApplicationStatus::Assessed->value => 0,
            ApplicationStatus::SurveyPending->value => 0,
            ApplicationStatus::Surveyed->value => 0,
            ApplicationStatus::Decided->value => 0,
        ],
        'layak' => 1,
        'tidak_layak' => 1,
        'eligibility_rate' => 0.5,
        'override_rate' => 0.5,
    ])->and($metrics->categoryCounts())->toBe([
        ScoreCategory::Direkomendasikan->value => 1,
        ScoreCategory::Dipertimbangkan->value => 0,
        ScoreCategory::Tidak->value => 1,
    ])->and($metrics->surveyCounts())->toBe([
        SurveyResult::Sesuai->value => 1,
        SurveyResult::TidakSesuai->value => 1,
    ]);
});

test('dashboard metrics handle an empty database', function () {
    $metrics = app(DashboardMetrics::class);

    expect($metrics->operatorStats())->toMatchArray([
        'applications' => 0,
        'drafts' => 0,
        'submitted_today' => 0,
        'portal_share' => null,
        'scored_missing_sktm' => 0,
    ])->and($metrics->queueStats())->toMatchArray([
        'queued' => 0,
        'flagged' => 0,
        'overrides' => 0,
        'oldest_age_days' => null,
    ])->and($metrics->funnelStats())->toMatchArray([
        'layak' => 0,
        'tidak_layak' => 0,
        'eligibility_rate' => null,
        'override_rate' => null,
    ])->and($metrics->categoryCounts())->toBe([
        ScoreCategory::Direkomendasikan->value => 0,
        ScoreCategory::Dipertimbangkan->value => 0,
        ScoreCategory::Tidak->value => 0,
    ])->and($metrics->surveyCounts())->toBe([
        SurveyResult::Sesuai->value => 0,
        SurveyResult::TidakSesuai->value => 0,
    ]);
});

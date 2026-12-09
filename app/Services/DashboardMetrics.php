<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\Eligibility;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\FinalDecision;
use App\Models\HomeSurvey;
use App\Models\ScoreResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class DashboardMetrics
{
    public function academicYear(): string
    {
        return ApplicationValidation::currentAcademicYear();
    }

    /**
     * @return array{applications: int, drafts: int, submitted_today: int, portal_share: float|null, scored_missing_sktm: int}
     */
    public function operatorStats(): array
    {
        $applications = $this->applications()->count();
        $portalApplications = $this->applications()->whereNull('created_by')->count();

        return [
            'applications' => $applications,
            'drafts' => $this->applications()->where('status', ApplicationStatus::Draft)->count(),
            'submitted_today' => $this->applications()
                ->whereDate('submitted_at', today()->toDateString())
                ->count(),
            'portal_share' => $this->rate($portalApplications, $applications),
            'scored_missing_sktm' => $this->applications()
                ->where('status', ApplicationStatus::Scored)
                ->whereDoesntHave(
                    'documents',
                    fn (Builder $query): Builder => $query->where('type', DocumentType::Sktm),
                )
                ->count(),
        ];
    }

    /**
     * @return array{queued: int, flagged: int, overrides: int, oldest_age_days: int|null}
     */
    public function queueStats(): array
    {
        $queued = $this->applications()->where('status', ApplicationStatus::Scored);
        $oldestSubmittedAt = (clone $queued)->min('submitted_at');

        return [
            'queued' => (clone $queued)->count(),
            'flagged' => (clone $queued)
                ->whereHas(
                    'scoreResult',
                    fn (Builder $query): Builder => $query->whereJsonLength('flags', '>', 0),
                )
                ->count(),
            'overrides' => $this->assessments()->where('is_override', true)->count(),
            'oldest_age_days' => $oldestSubmittedAt === null
                ? null
                : (int) Carbon::parse($oldestSubmittedAt)->startOfDay()->diffInDays(today(), true),
        ];
    }

    /**
     * @return array{statuses: array<string, int>, layak: int, tidak_layak: int, eligibility_rate: float|null, override_rate: float|null}
     */
    public function funnelStats(): array
    {
        $statusCounts = $this->applications()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statuses = [];

        foreach (ApplicationStatus::cases() as $status) {
            $statuses[$status->value] = (int) ($statusCounts[$status->value] ?? 0);
        }

        $decisionCounts = $this->decisions()
            ->selectRaw('decision, count(*) as aggregate')
            ->groupBy('decision')
            ->pluck('aggregate', 'decision');

        $layak = (int) ($decisionCounts[Eligibility::Layak->value] ?? 0);
        $tidakLayak = (int) ($decisionCounts[Eligibility::TidakLayak->value] ?? 0);

        $assessmentCounts = $this->assessments()
            ->selectRaw('is_override, count(*) as aggregate')
            ->groupBy('is_override')
            ->pluck('aggregate', 'is_override');

        $assessmentTotal = (int) $assessmentCounts->sum();
        $overrides = (int) ($assessmentCounts[1] ?? 0);

        return [
            'statuses' => $statuses,
            'layak' => $layak,
            'tidak_layak' => $tidakLayak,
            'eligibility_rate' => $this->rate($layak, $layak + $tidakLayak),
            'override_rate' => $this->rate($overrides, $assessmentTotal),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function categoryCounts(): array
    {
        $counts = ScoreResult::query()
            ->whereHas(
                'application',
                fn (Builder $query): Builder => $query->where('academic_year', $this->academicYear()),
            )
            ->selectRaw('category, count(*) as aggregate')
            ->groupBy('category')
            ->pluck('aggregate', 'category');

        return $this->countsForCases(ScoreCategory::cases(), $counts);
    }

    /**
     * @return array<string, int>
     */
    public function surveyCounts(): array
    {
        $counts = HomeSurvey::query()
            ->whereHas(
                'application',
                fn (Builder $query): Builder => $query->where('academic_year', $this->academicYear()),
            )
            ->selectRaw('result, count(*) as aggregate')
            ->groupBy('result')
            ->pluck('aggregate', 'result');

        return $this->countsForCases(SurveyResult::cases(), $counts);
    }

    private function applications(): Builder
    {
        return Application::query()->where('academic_year', $this->academicYear());
    }

    private function assessments(): Builder
    {
        return Assessment::query()->whereHas(
            'application',
            fn (Builder $query): Builder => $query->where('academic_year', $this->academicYear()),
        );
    }

    private function decisions(): Builder
    {
        return FinalDecision::query()->whereHas(
            'application',
            fn (Builder $query): Builder => $query->where('academic_year', $this->academicYear()),
        );
    }

    private function rate(int $part, int $total): ?float
    {
        return $total === 0 ? null : $part / $total;
    }

    /**
     * @param  list<ScoreCategory|SurveyResult>  $cases
     * @param  Collection<string, int|string>  $counts
     * @return array<string, int>
     */
    private function countsForCases(array $cases, Collection $counts): array
    {
        $result = [];

        foreach ($cases as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }

        return $result;
    }
}

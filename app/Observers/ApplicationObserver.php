<?php

namespace App\Observers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Document;
use App\Services\ApplicationValidation;
use App\Services\ScoringService;
use Illuminate\Support\Facades\DB;

class ApplicationObserver
{
    /**
     * Prepare the automatic status before the application is persisted.
     */
    public function saving(Application $application): void
    {
        if (! $this->isAutoScorable($application)) {
            return;
        }

        if (! ApplicationValidation::isComplete($application)) {
            $application->status = ApplicationStatus::Draft;

            return;
        }

        $application->status = ApplicationStatus::Scored;

        if (blank($application->submitted_at)) {
            $application->submitted_at = now();
        }
    }

    /**
     * Write or remove the score row after the application is persisted.
     */
    public function saved(Application $application): void
    {
        $this->syncScore($application);
    }

    /**
     * Recalculate an application after its documents change.
     */
    public function syncScore(Application $application): void
    {
        if (! in_array($application->status, [ApplicationStatus::Draft, ApplicationStatus::Scored], true)) {
            return;
        }

        if ($application->status === ApplicationStatus::Draft) {
            DB::table('score_results')
                ->where('application_id', $application->getKey())
                ->delete();

            return;
        }

        if (! ApplicationValidation::isComplete($application)) {
            return;
        }

        $application->load('documents');

        $result = app(ScoringService::class)->hitung([
            'total_income' => (int) $application->total_income,
            'family_members' => (int) $application->family_members,
            'school_children' => (int) $application->school_children,
            'parent_status' => $application->parent_status->value,
            'father_job' => $application->father_job->value,
            'house_status' => $application->house_status->value,
            'building_type' => $application->building_type->value,
            'electricity' => $application->electricity->value,
            'documents' => $application->documents->map(
                fn (Document $document): array => [
                    'type' => $document->type->value,
                    'expired_at' => $document->expired_at?->toDateString(),
                ],
            )->all(),
        ]);

        DB::table('score_results')->updateOrInsert(
            ['application_id' => $application->getKey()],
            [
                'total_score' => $result['skor'],
                'category' => $result['kategori'],
                'breakdown' => json_encode($result['rincian']),
                'flags' => json_encode($result['flags']),
                'scored_at' => now()->format('Y-m-d H:i:s'),
            ],
        );
    }

    private function isAutoScorable(Application $application): bool
    {
        return $application->status === null
            || in_array($application->status, [ApplicationStatus::Draft, ApplicationStatus::Scored], true);
    }
}

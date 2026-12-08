<?php

namespace App\Observers;

use App\Models\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AuditObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created', null, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();

        if ($changes === []) {
            return;
        }

        $this->record(
            $model,
            'updated',
            array_intersect_key($model->getPrevious(), $changes),
            $changes,
        );
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', $model->getAttributes(), null);
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function record(Model $model, string $action, ?array $oldValues, ?array $newValues): void
    {
        $applicationId = $model instanceof Application
            ? $model->getKey()
            : $model->getAttribute('application_id');

        if ($applicationId === null) {
            return;
        }

        DB::table('audit_logs')->insert([
            'user_id' => auth()->id(),
            'application_id' => $applicationId,
            'action' => $action,
            'old_values' => $oldValues === null ? null : json_encode($oldValues),
            'new_values' => $newValues === null ? null : json_encode($newValues),
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }
}

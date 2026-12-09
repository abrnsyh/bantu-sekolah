<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Enums\ApplicationStatus;
use App\Filament\Resources\Applications\ApplicationResource;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditApplication extends EditRecord
{
    protected static string $resource = ApplicationResource::class;

    private ?string $studentAddress = null;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->studentAddress = $data['student_address'] ?? null;

        unset($data['student_address']);

        return $data;
    }

    protected function afterSave(): void
    {
        if (blank($this->studentAddress) || $this->record->student === null) {
            return;
        }

        $this->record->student->update(['address' => $this->studentAddress]);
        $this->record->refresh();
    }

    protected function getSavedNotification(): ?Notification
    {
        $notification = parent::getSavedNotification();

        if ($notification !== null && $this->record->status === ApplicationStatus::Draft) {
            $notification
                ->warning()
                ->body('Aplikasi masih draft. Lengkapi data siswa (termasuk alamat) dan data keluarga.');
        }

        return $notification;
    }
}

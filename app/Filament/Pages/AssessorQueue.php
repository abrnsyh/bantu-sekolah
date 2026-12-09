<?php

namespace App\Filament\Pages;

use App\Enums\ApplicationStatus;
use App\Enums\AssessmentDecision;
use App\Enums\ScoreCategory;
use App\Enums\UserRole;
use App\Filament\Resources\Applications\Schemas\ApplicationDetailSchema;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\ScoreResult;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AssessorQueue extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Antrean Asesor';

    protected static ?string $navigationLabel = 'Antrean Asesor';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected string $view = 'filament.pages.assessor-queue';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && in_array($user->role, [UserRole::Asesor, UserRole::Admin], true);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->where('status', ApplicationStatus::Scored)
                    ->with(['student', 'scoreResult']),
            )
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByDesc(
                    ScoreResult::query()
                        ->select('total_score')
                        ->whereColumn('score_results.application_id', 'applications.id'),
                )
                ->orderByDesc('applications.id'))
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.nisn')
                    ->label('NISN')
                    ->searchable(),
                TextColumn::make('student.class_name')
                    ->label('Kelas')
                    ->sortable(),
                TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('scoreResult.total_score')
                    ->label('Skor')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),
                TextColumn::make('scoreResult.category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (ScoreCategory|string $state): string => $state instanceof ScoreCategory
                        ? $state->value
                        : $state),
                TextColumn::make('scoreResult.flags')
                    ->label('Flag')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ApplicationDetailSchema::flagLabel($state))
                    ->color(fn (string $state): string => ApplicationDetailSchema::flagColor($state))
                    ->placeholder('Tidak ada'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(ScoreCategory::class)
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'scoreResult',
                            fn (Builder $query): Builder => $query->where('category', $data['value']),
                        );
                    }),
                SelectFilter::make('has_flags')
                    ->label('Flag')
                    ->options([
                        'with' => 'Ada flag',
                        'without' => 'Tanpa flag',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'scoreResult',
                            fn (Builder $query): Builder => $data['value'] === 'with'
                                ? $query->where('flags', '!=', '[]')
                                : $query->where('flags', '=', '[]'),
                        );
                    }),
                SelectFilter::make('class_name')
                    ->label('Kelas')
                    ->options(fn (): array => Student::query()
                        ->distinct()
                        ->orderBy('class_name')
                        ->pluck('class_name', 'class_name')
                        ->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'student',
                            fn (Builder $query): Builder => $query->where('class_name', $data['value']),
                        );
                    }),
                SelectFilter::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => Application::query()
                        ->where('status', ApplicationStatus::Scored)
                        ->distinct()
                        ->orderByDesc('academic_year')
                        ->pluck('academic_year', 'academic_year')
                        ->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->where('academic_year', $data['value']);
                    }),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (Application $record): string => 'Detail: '.$record->student?->name)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->stickyModalHeader()
                    ->stickyModalFooter()
                    ->schema(ApplicationDetailSchema::components()),
                Action::make('proceed')
                    ->label('Lanjut Survei')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->modalHeading('Lanjut ke Survei Rumah')
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn (Application $record, array $data) => $this->decide(
                        $record,
                        AssessmentDecision::LanjutSurvei,
                        $data['notes'],
                    )),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->modalHeading('Tolak Aplikasi')
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn (Application $record, array $data) => $this->decide(
                        $record,
                        AssessmentDecision::Tolak,
                        $data['notes'],
                    )),
            ]);
    }

    private function decide(Application $record, AssessmentDecision $decision, string $notes): void
    {
        $application = Application::query()
            ->with('scoreResult')
            ->find($record->getKey());

        if ($application === null || $application->status !== ApplicationStatus::Scored) {
            Notification::make()
                ->title('Aplikasi sudah diproses')
                ->body('Aplikasi ini tidak lagi berada di antrean.')
                ->warning()
                ->send();

            return;
        }

        $category = $application->scoreResult?->category;

        $isOverride = match ($decision) {
            AssessmentDecision::LanjutSurvei => $category === ScoreCategory::Tidak,
            AssessmentDecision::Tolak => $category === ScoreCategory::Direkomendasikan,
        };

        $newStatus = $decision === AssessmentDecision::LanjutSurvei
            ? ApplicationStatus::SurveyPending
            : ApplicationStatus::Assessed;

        try {
            DB::transaction(function () use ($application, $decision, $isOverride, $notes, $newStatus): void {
                Assessment::create([
                    'application_id' => $application->getKey(),
                    'assessor_id' => auth()->id(),
                    'decision' => $decision,
                    'notes' => $notes,
                    'is_override' => $isOverride,
                ]);

                $application->update(['status' => $newStatus]);
            });
        } catch (QueryException $exception) {
            report($exception);

            Notification::make()
                ->title('Aplikasi sudah diproses')
                ->body('Aplikasi ini sudah memiliki asesmen.')
                ->warning()
                ->send();

            return;
        }

        $this->resetTable();

        Notification::make()
            ->title($decision === AssessmentDecision::LanjutSurvei
                ? 'Aplikasi dilanjutkan ke survei'
                : 'Aplikasi ditolak')
            ->success()
            ->send();
    }
}

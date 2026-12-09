<?php

namespace App\Filament\Pages;

use App\Enums\ApplicationStatus;
use App\Enums\Eligibility;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Enums\UserRole;
use App\Filament\Resources\Applications\Schemas\ApplicationDetailSchema;
use App\Models\Application;
use App\Models\FinalDecision;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class FinalDecisionQueue extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Keputusan Akhir';

    protected static ?string $navigationLabel = 'Keputusan Akhir';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected string $view = 'filament.pages.final-decision-queue';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->role === UserRole::Admin;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->where('status', ApplicationStatus::Surveyed)
                    ->with(['student', 'scoreResult', 'homeSurvey.surveyor']),
            )
            ->defaultSort('applications.id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('student.nisn')
                    ->label('NISN'),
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
                TextColumn::make('homeSurvey.result')
                    ->label('Hasil Survei')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => match (true) {
                        $state === SurveyResult::Sesuai, $state === SurveyResult::Sesuai->value => 'Sesuai',
                        $state === SurveyResult::TidakSesuai, $state === SurveyResult::TidakSesuai->value => 'Tidak sesuai',
                        default => (string) $state,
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
                    ->schema(ApplicationDetailSchema::components(includeSurveyResult: true)),
                Action::make('decide')
                    ->label('Putuskan')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->modalHeading(fn (Application $record): string => 'Keputusan Akhir: '.$record->student?->name)
                    ->modalDescription(fn (Application $record): string => 'Hasil survei: '
                        .($record->homeSurvey?->result?->value ?? '-')
                        .' — '.($record->homeSurvey?->notes ?? 'Tanpa catatan'))
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        Select::make('decision')
                            ->label('Keputusan')
                            ->options([
                                Eligibility::Layak->value => 'Layak',
                                Eligibility::TidakLayak->value => 'Tidak layak',
                            ])
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn (Application $record, array $data) => $this->decide($record, $data)),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function decide(Application $record, array $data): void
    {
        $application = Application::query()
            ->with('finalDecision')
            ->find($record->getKey());

        if ($application === null || $application->status !== ApplicationStatus::Surveyed) {
            Notification::make()
                ->title('Keputusan tidak dapat disimpan')
                ->body('Aplikasi ini tidak berada pada tahap survei selesai.')
                ->warning()
                ->send();

            return;
        }

        try {
            DB::transaction(function () use ($application, $data): void {
                FinalDecision::create([
                    'application_id' => $application->getKey(),
                    'decided_by' => auth()->id(),
                    'decision' => $data['decision'],
                    'notes' => $data['notes'],
                    'decided_at' => now(),
                ]);

                $application->update(['status' => ApplicationStatus::Decided]);
            });
        } catch (QueryException $exception) {
            report($exception);

            Notification::make()
                ->title('Keputusan gagal disimpan')
                ->body('Aplikasi ini sudah memiliki keputusan akhir.')
                ->warning()
                ->send();

            return;
        }

        $this->resetTable();

        Notification::make()
            ->title('Keputusan akhir disimpan')
            ->success()
            ->send();
    }
}

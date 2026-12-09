<?php

namespace App\Filament\Pages;

use App\Enums\ApplicationStatus;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Enums\UserRole;
use App\Filament\Resources\Applications\Schemas\ApplicationDetailSchema;
use App\Models\Application;
use App\Models\HomeSurvey;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

class SurveyQueue extends Page implements HasTable
{
    use InteractsWithTable;

    private const CHECKLIST_DEFAULTS = [
        'rumah_sesuai_data' => false,
        'barang_rumah_tangga' => false,
        'kendaraan' => false,
        'kondisi_ekonomi_sesuai_sktm' => false,
        'hasil_wawancara' => false,
    ];

    protected static ?string $title = 'Survei Rumah';

    protected static ?string $navigationLabel = 'Survei Rumah';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected string $view = 'filament.pages.survey-queue';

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
                    ->whereIn('status', [ApplicationStatus::SurveyPending, ApplicationStatus::Surveyed])
                    ->with(['student', 'scoreResult', 'homeSurvey', 'assessment']),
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
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof ScoreCategory
                        ? $state->value
                        : (string) $state),
                TextColumn::make('survey_status')
                    ->label('Status Survei')
                    ->badge()
                    ->state(fn (Application $record): string => self::surveyStatus($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Sesuai' => 'success',
                        'Tidak sesuai' => 'danger',
                        'Belum disurvei' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        ApplicationStatus::SurveyPending->value => 'Menunggu survei',
                        ApplicationStatus::Surveyed->value => 'Survei selesai',
                    ])
                    ->default(ApplicationStatus::SurveyPending->value),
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
                        ->whereIn('status', [ApplicationStatus::SurveyPending, ApplicationStatus::Surveyed])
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
            ->headerActions([
                Action::make('export')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (): StreamedResponse {
                        $query = $this->getTableQueryForExport();

                        return response()->streamDownload(function () use ($query): void {
                            $handle = fopen('php://output', 'wb');

                            fputcsv($handle, [
                                'nama',
                                'nisn',
                                'kelas',
                                'tahun_ajaran',
                                'skor',
                                'kategori',
                                'status_survei',
                                'alamat',
                            ], ',', '"', '\\');

                            foreach ($query->cursor() as $application) {
                                fputcsv($handle, [
                                    $application->student?->name,
                                    $application->student?->nisn,
                                    $application->student?->class_name,
                                    $application->academic_year,
                                    $application->scoreResult?->total_score,
                                    $application->scoreResult?->category?->value,
                                    self::surveyStatus($application),
                                    $application->student?->address,
                                ], ',', '"', '\\');
                            }

                            fclose($handle);
                        }, 'survei-rumah-'.now()->format('Ymd-His').'.csv', [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                        ]);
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
                Action::make('survey')
                    ->label(fn (Application $record): string => $record->status === ApplicationStatus::Surveyed
                        ? 'Edit Survei'
                        : 'Isi Survei')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->modalHeading(fn (Application $record): string => 'Survei: '.$record->student?->name)
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(function (Application $record): array {
                        $survey = $record->homeSurvey;

                        return [
                            'checklist' => array_merge(
                                self::CHECKLIST_DEFAULTS,
                                $survey?->checklist ?? [],
                            ),
                            'result' => $survey?->result?->value,
                            'notes' => $survey?->notes,
                        ];
                    })
                    ->schema([
                        TextEntry::make('assessor_notes')
                            ->label('Catatan Asesor')
                            ->state(fn (Application $record): ?string => $record->assessment?->notes)
                            ->placeholder('Tidak ada catatan dari asesor.')
                            ->columnSpanFull(),
                        Toggle::make('checklist.rumah_sesuai_data')
                            ->label('Rumah sesuai data'),
                        Toggle::make('checklist.barang_rumah_tangga')
                            ->label('Barang rumah tangga sesuai'),
                        Toggle::make('checklist.kendaraan')
                            ->label('Kendaraan sesuai'),
                        Toggle::make('checklist.kondisi_ekonomi_sesuai_sktm')
                            ->label('Kondisi ekonomi sesuai SKTM'),
                        Toggle::make('checklist.hasil_wawancara')
                            ->label('Hasil wawancara sesuai'),
                        Select::make('result')
                            ->label('Hasil Survei')
                            ->options([
                                SurveyResult::Sesuai->value => 'Sesuai',
                                SurveyResult::TidakSesuai->value => 'Tidak sesuai',
                            ])
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(fn (Application $record, array $data) => $this->saveSurvey($record, $data)),
            ]);
    }

    private static function surveyStatus(Application $application): string
    {
        if ($application->status === ApplicationStatus::SurveyPending) {
            return 'Belum disurvei';
        }

        return match ($application->homeSurvey?->result) {
            SurveyResult::Sesuai => 'Sesuai',
            SurveyResult::TidakSesuai => 'Tidak sesuai',
            default => 'Survei selesai',
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveSurvey(Application $record, array $data): void
    {
        $application = Application::query()
            ->find($record->getKey());

        if (
            $application === null
            || ! in_array($application->status, [ApplicationStatus::SurveyPending, ApplicationStatus::Surveyed], true)
            || $application->finalDecision()->exists()
        ) {
            Notification::make()
                ->title('Survei tidak dapat disimpan')
                ->body('Aplikasi ini tidak berada pada tahap survei.')
                ->warning()
                ->send();

            return;
        }

        $checklist = array_merge(self::CHECKLIST_DEFAULTS, $data['checklist'] ?? []);

        try {
            DB::transaction(function () use ($application, $checklist, $data): void {
                HomeSurvey::updateOrCreate(
                    ['application_id' => $application->getKey()],
                    [
                        'surveyor_id' => auth()->id(),
                        'checklist' => $checklist,
                        'result' => $data['result'],
                        'notes' => $data['notes'],
                        'surveyed_at' => now(),
                    ],
                );

                $application->update(['status' => ApplicationStatus::Surveyed]);
            });
        } catch (QueryException $exception) {
            report($exception);

            Notification::make()
                ->title('Survei gagal disimpan')
                ->body('Data survei tidak dapat disimpan.')
                ->danger()
                ->send();

            return;
        }

        $this->resetTable();

        Notification::make()
            ->title('Survei disimpan')
            ->success()
            ->send();
    }
}

<?php

namespace App\Filament\Pages;

use App\Enums\ApplicationStatus;
use App\Enums\AssessmentDecision;
use App\Enums\DocumentType;
use App\Enums\ScoreCategory;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\Document;
use App\Models\ScoreResult;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AssessorQueue extends Page implements HasTable
{
    use InteractsWithTable;

    private const FLAG_LABELS = [
        'sktm_penghasilan_tinggi' => 'SKTM dengan penghasilan tinggi',
        'sktm_listrik_besar' => 'SKTM dengan listrik besar',
        'pns_tanpa_penghasilan' => 'PNS tanpa penghasilan',
        'tanggungan_tidak_konsisten' => 'Tanggungan melebihi anggota keluarga',
        'sktm_kedaluwarsa' => 'SKTM kedaluwarsa',
    ];

    private const FLAG_COLORS = [
        'sktm_penghasilan_tinggi' => 'danger',
        'sktm_listrik_besar' => 'warning',
        'pns_tanpa_penghasilan' => 'danger',
        'tanggungan_tidak_konsisten' => 'danger',
        'sktm_kedaluwarsa' => 'warning',
    ];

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
                    ->formatStateUsing(fn (string $state): string => self::flagLabel($state))
                    ->color(fn (string $state): string => self::FLAG_COLORS[$state] ?? 'warning')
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
                    ->schema([
                        Tabs::make('Detail Aplikasi')
                            ->tabs([
                                Tab::make('Data Siswa')
                                    ->columns(['sm' => 2])
                                    ->schema([
                                        TextEntry::make('student.name')->label('Nama'),
                                        TextEntry::make('student.nisn')->label('NISN'),
                                        TextEntry::make('student.nik')->label('NIK'),
                                        TextEntry::make('student.class_name')->label('Kelas'),
                                        TextEntry::make('student.gender')
                                            ->label('Jenis Kelamin')
                                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                                'L' => 'Laki-laki',
                                                'P' => 'Perempuan',
                                                default => '—',
                                            }),
                                        TextEntry::make('student.birth_date')
                                            ->label('Tanggal Lahir')
                                            ->date('d M Y'),
                                        TextEntry::make('student.address')
                                            ->label('Alamat')
                                            ->columnSpanFull(),
                                    ]),
                                Tab::make('Data Keluarga')
                                    ->columns(['sm' => 2])
                                    ->schema([
                                        TextEntry::make('academic_year')->label('Tahun Ajaran'),
                                        TextEntry::make('total_income')
                                            ->label('Penghasilan per Bulan')
                                            ->formatStateUsing(fn (?int $state): string => 'Rp '.number_format((int) $state, 0, ',', '.')),
                                        TextEntry::make('family_members')->label('Anggota Keluarga')->numeric(),
                                        TextEntry::make('school_children')->label('Anak Sekolah')->numeric(),
                                        TextEntry::make('parent_status')
                                            ->label('Status Orang Tua')
                                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                                        TextEntry::make('father_job')
                                            ->label('Pekerjaan Ayah')
                                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                                        TextEntry::make('house_status')
                                            ->label('Status Rumah')
                                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                                        TextEntry::make('building_type')
                                            ->label('Jenis Bangunan')
                                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                                        TextEntry::make('electricity')
                                            ->label('Daya Listrik')
                                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                                    ]),
                                Tab::make('Hasil Skor')
                                    ->columns(['sm' => 2])
                                    ->schema([
                                        TextEntry::make('scoreResult.total_score')
                                            ->label('Skor Total')
                                            ->numeric(decimalPlaces: 1),
                                        TextEntry::make('scoreResult.category')
                                            ->label('Kategori')
                                            ->badge()
                                            ->formatStateUsing(fn (?ScoreCategory $state): string => self::enumLabel($state))
                                            ->color(fn (?ScoreCategory $state): string => match ($state) {
                                                ScoreCategory::Direkomendasikan => 'success',
                                                ScoreCategory::Dipertimbangkan => 'warning',
                                                ScoreCategory::Tidak => 'danger',
                                                default => 'gray',
                                            }),
                                        Text::make('Rincian Skor')
                                            ->weight(FontWeight::Bold)
                                            ->columnSpanFull(),
                                        TextEntry::make('penghasilan_points')
                                            ->label('Penghasilan')
                                            ->state(fn (Application $record): string => self::points($record, 'penghasilan'))
                                            ->belowContent(fn (Application $record): string => self::incomeBenchmark($record)),
                                        TextEntry::make('tanggungan_points')
                                            ->label('Tanggungan')
                                            ->state(fn (Application $record): string => self::points($record, 'tanggungan'))
                                            ->belowContent(fn (Application $record): string => self::dependentsBenchmark($record)),
                                        TextEntry::make('orang_tua_points')
                                            ->label('Orang Tua')
                                            ->state(fn (Application $record): string => self::points($record, 'orang_tua'))
                                            ->belowContent(fn (Application $record): string => self::parentsBenchmark($record)),
                                        TextEntry::make('tempat_tinggal_points')
                                            ->label('Tempat Tinggal')
                                            ->state(fn (Application $record): string => self::points($record, 'tempat_tinggal'))
                                            ->belowContent(fn (Application $record): string => self::housingBenchmark($record)),
                                        TextEntry::make('dokumen_points')
                                            ->label('Dokumen')
                                            ->state(fn (Application $record): string => self::points($record, 'dokumen'))
                                            ->belowContent(fn (Application $record): string => self::documentsBenchmark($record)),
                                        TextEntry::make('scoreResult.flags')
                                            ->label('Flag')
                                            ->badge()
                                            ->listWithLineBreaks()
                                            ->formatStateUsing(fn (string $state): string => self::flagLabel($state))
                                            ->color(fn (string $state): string => self::FLAG_COLORS[$state] ?? 'warning')
                                            ->placeholder('Tidak ada')
                                            ->columnSpanFull(),
                                    ]),
                                Tab::make('Dokumen')
                                    ->schema([
                                        RepeatableEntry::make('documents')
                                            ->hiddenLabel()
                                            ->schema([
                                                TextEntry::make('type')
                                                    ->label('Jenis')
                                                    ->badge()
                                                    ->formatStateUsing(fn (DocumentType $state): string => match ($state) {
                                                        DocumentType::Sktm => 'Surat Keterangan Tidak Mampu (SKTM)',
                                                        DocumentType::Kk => 'Kartu Keluarga (KK)',
                                                        DocumentType::SuratPenghasilan => 'Surat Penghasilan',
                                                    }),
                                                TextEntry::make('file_path')
                                                    ->label('Berkas')
                                                    ->color('primary')
                                                    ->formatStateUsing(fn (string $state): string => basename($state))
                                                    ->url(fn (Document $record): string => Storage::disk('public')->url($record->file_path))
                                                    ->openUrlInNewTab(),
                                            ])
                                            ->columns(['sm' => 2])
                                            ->placeholder('Belum ada dokumen'),
                                    ]),
                            ]),
                    ]),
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

    private static function flagLabel(string $flag): string
    {
        return self::FLAG_LABELS[$flag] ?? $flag;
    }

    private static function enumLabel(?BackedEnum $state): string
    {
        return $state === null ? '—' : ucfirst(str_replace('_', ' ', $state->value));
    }

    private static function points(Application $application, string $component): string
    {
        $breakdown = $application->scoreResult?->breakdown ?? [];
        $value = $breakdown[$component] ?? null;

        return $value === null ? '—' : $value[0].' / '.$value[1].' poin';
    }

    private static function incomeBenchmark(Application $application): string
    {
        $members = max(1, (int) $application->family_members);
        $income = (int) $application->total_income;
        $perCapita = (int) round($income / $members);
        $threshold = (int) config('scoring.income.threshold');
        $percentage = $threshold > 0 ? (int) round($perCapita / $threshold * 100) : 0;

        $prefix = $income < 1_000_000 ? 'Penghasilan di bawah Rp1 juta per bulan. ' : '';

        return $prefix
            .'Rp'.number_format($income, 0, ',', '.').'/bulan dibagi '.$members
            .' jiwa = Rp'.number_format($perCapita, 0, ',', '.').'/jiwa, '
            .$percentage.'% dari ambang Rp'.number_format($threshold, 0, ',', '.').'/jiwa.';
    }

    private static function dependentsBenchmark(Application $application): string
    {
        $children = (int) $application->school_children;
        $members = (int) $application->family_members;
        $maximum = (int) config('scoring.dependents.max_children');
        $perChild = (int) config('scoring.dependents.per_child');
        $counted = min($children, $maximum);

        $countText = $children > $maximum
            ? $maximum.' dari '.$children.' anak dihitung'
            : $children.' anak dihitung';

        return $children.' anak sekolah dari '.$members.' anggota keluarga; '
            .$countText.' × '.$perChild.' poin.';
    }

    private static function parentsBenchmark(Application $application): string
    {
        $parentStatus = $application->parent_status?->value;
        $fatherJob = $application->father_job?->value;

        $parentPoints = (int) config('scoring.parent_status.'.$parentStatus);
        $jobPoints = (int) config('scoring.father_job.'.$fatherJob);

        return 'Status '.strtolower(self::enumLabel($application->parent_status))
            .' (+'.$parentPoints.'), pekerjaan ayah '
            .strtolower(self::enumLabel($application->father_job)).' (+'.$jobPoints.').';
    }

    private static function housingBenchmark(Application $application): string
    {
        $houseStatus = $application->house_status?->value;
        $buildingType = $application->building_type?->value;
        $electricity = $application->electricity?->value;

        return 'Rumah '.strtolower(self::enumLabel($application->house_status))
            .' (+'.(int) config('scoring.house_status.'.$houseStatus).'), bangunan '
            .strtolower(self::enumLabel($application->building_type))
            .' (+'.(int) config('scoring.building_type.'.$buildingType).'), listrik '
            .strtolower(self::enumLabel($application->electricity))
            .' (+'.(int) config('scoring.electricity.'.$electricity).').';
    }

    private static function documentsBenchmark(Application $application): string
    {
        $documents = $application->documents;

        if ($documents->isEmpty()) {
            return 'Belum ada dokumen pendukung.';
        }

        $parts = [];
        $sktmDocuments = $documents->filter(fn (Document $document): bool => $document->type === DocumentType::Sktm);

        if ($sktmDocuments->isNotEmpty()) {
            $hasValidSktm = $sktmDocuments->contains(
                fn (Document $document): bool => $document->expired_at === null || $document->expired_at->gte(today()),
            );

            $parts[] = $hasValidSktm
                ? 'SKTM (+'.(int) config('scoring.documents.sktm').')'
                : 'SKTM kedaluwarsa (0 poin)';
        }

        if ($documents->contains(fn (Document $document): bool => $document->type === DocumentType::Kk)) {
            $parts[] = 'KK (+'.(int) config('scoring.documents.kk').')';
        }

        if ($documents->contains(fn (Document $document): bool => $document->type === DocumentType::SuratPenghasilan)) {
            $parts[] = 'Surat penghasilan (+'.(int) config('scoring.documents.surat_penghasilan').')';
        }

        return $parts === [] ? 'Belum ada dokumen pendukung.' : implode(', ', $parts).'.';
    }
}

<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Enums\DocumentType;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Models\Application;
use App\Models\Document;
use App\Services\ApplicationProgress;
use App\Services\ApplicationScoreSummary;
use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Facades\Storage;

final class ApplicationDetailSchema
{
    public const FLAG_COLORS = [
        'sktm_penghasilan_tinggi' => 'danger',
        'sktm_listrik_besar' => 'warning',
        'pns_tanpa_penghasilan' => 'danger',
        'tanggungan_tidak_konsisten' => 'danger',
        'sktm_kedaluwarsa' => 'warning',
    ];

    public const FLAG_LABELS = [
        'sktm_penghasilan_tinggi' => 'SKTM dengan penghasilan tinggi',
        'sktm_listrik_besar' => 'SKTM dengan listrik besar',
        'pns_tanpa_penghasilan' => 'PNS tanpa penghasilan',
        'tanggungan_tidak_konsisten' => 'Tanggungan melebihi anggota keluarga',
        'sktm_kedaluwarsa' => 'SKTM kedaluwarsa',
    ];

    public const CHECKLIST_LABELS = [
        'rumah_sesuai_data' => 'Rumah sesuai data',
        'barang_rumah_tangga' => 'Barang rumah tangga sesuai',
        'kendaraan' => 'Kendaraan sesuai',
        'kondisi_ekonomi_sesuai_sktm' => 'Kondisi ekonomi sesuai SKTM',
        'hasil_wawancara' => 'Hasil wawancara sesuai',
    ];

    /**
     * @return array<int, mixed>
     */
    public static function components(bool $includeSurveyResult = false): array
    {
        return [
            Section::make('Progres Aplikasi')
                ->columnSpanFull()
                ->schema([
                    View::make('filament.applications.progress')
                        ->viewData(fn (Application $record): array => ApplicationProgress::for($record)),
                ]),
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
                            TextEntry::make('id')
                                ->label('ID Aplikasi')
                                ->formatStateUsing(fn (int $state): string => '#'.$state),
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
                                ->state(fn (Application $record): string => ApplicationScoreSummary::points($record, 'penghasilan'))
                                ->belowContent(fn (Application $record): string => ApplicationScoreSummary::incomeBenchmark($record)),
                            TextEntry::make('tanggungan_points')
                                ->label('Tanggungan')
                                ->state(fn (Application $record): string => ApplicationScoreSummary::points($record, 'tanggungan'))
                                ->belowContent(fn (Application $record): string => ApplicationScoreSummary::dependentsBenchmark($record)),
                            TextEntry::make('orang_tua_points')
                                ->label('Orang Tua')
                                ->state(fn (Application $record): string => ApplicationScoreSummary::points($record, 'orang_tua'))
                                ->belowContent(fn (Application $record): string => ApplicationScoreSummary::parentsBenchmark($record)),
                            TextEntry::make('tempat_tinggal_points')
                                ->label('Tempat Tinggal')
                                ->state(fn (Application $record): string => ApplicationScoreSummary::points($record, 'tempat_tinggal'))
                                ->belowContent(fn (Application $record): string => ApplicationScoreSummary::housingBenchmark($record)),
                            TextEntry::make('dokumen_points')
                                ->label('Dokumen')
                                ->state(fn (Application $record): string => ApplicationScoreSummary::points($record, 'dokumen'))
                                ->belowContent(fn (Application $record): string => ApplicationScoreSummary::documentsBenchmark($record)),
                            TextEntry::make('scoreResult.flags')
                                ->label('Flag')
                                ->badge()
                                ->listWithLineBreaks()
                                ->formatStateUsing(fn (string $state): string => self::flagLabel($state))
                                ->color(fn (string $state): string => self::flagColor($state))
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
                    ...($includeSurveyResult ? [self::surveyResultTab()] : []),
                ]),
        ];
    }

    private static function surveyResultTab(): Tab
    {
        return Tab::make('Hasil Survei')
            ->columns(['sm' => 2])
            ->schema([
                TextEntry::make('homeSurvey.result')
                    ->label('Hasil Survei')
                    ->badge()
                    ->formatStateUsing(fn (?SurveyResult $state): string => match ($state) {
                        SurveyResult::Sesuai => 'Sesuai',
                        SurveyResult::TidakSesuai => 'Tidak sesuai',
                        default => '—',
                    })
                    ->color(fn (?SurveyResult $state): string => match ($state) {
                        SurveyResult::Sesuai => 'success',
                        SurveyResult::TidakSesuai => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('—'),
                TextEntry::make('homeSurvey.surveyed_at')
                    ->label('Tanggal Survei')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—'),
                TextEntry::make('homeSurvey.surveyor.name')
                    ->label('Petugas Survei')
                    ->placeholder('—'),
                TextEntry::make('homeSurvey.notes')
                    ->label('Catatan Survei')
                    ->columnSpanFull()
                    ->placeholder('—'),
                TextEntry::make('survey_checklist')
                    ->label('Checklist')
                    ->state(fn (Application $record): array => collect($record->homeSurvey?->checklist ?? [])
                        ->map(fn (mixed $value, string $key): string => (self::CHECKLIST_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key)))
                            .': '.($value ? 'Ya' : 'Tidak'))
                        ->values()
                        ->all())
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->placeholder('—')
                    ->columnSpanFull(),
            ]);
    }

    public static function flagLabel(string $flag): string
    {
        return self::FLAG_LABELS[$flag] ?? $flag;
    }

    public static function flagColor(string $flag): string
    {
        return self::FLAG_COLORS[$flag] ?? 'warning';
    }

    private static function enumLabel(?BackedEnum $state): string
    {
        return $state === null ? '—' : ucfirst(str_replace('_', ' ', $state->value));
    }
}

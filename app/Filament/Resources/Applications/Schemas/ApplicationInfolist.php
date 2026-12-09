<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\Document;
use App\Services\ApplicationProgress;
use App\Services\ApplicationScoreSummary;
use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Facades\Storage;

class ApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Progres Aplikasi')
                    ->columnSpanFull()
                    ->schema([
                        View::make('filament.applications.progress')
                            ->viewData(fn (Application $record): array => ApplicationProgress::for($record)),
                    ]),
                Section::make('Data Siswa')
                    ->columns(['sm' => 2, 'lg' => 3])
                    ->columnSpanFull()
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
                Section::make('Data Keluarga')
                    ->columns(['sm' => 2, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('id')
                            ->label('ID Aplikasi')
                            ->formatStateUsing(fn (int $state): string => '#'.$state),
                        TextEntry::make('academic_year')->label('Tahun Ajaran'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('total_income')
                            ->label('Penghasilan per Bulan')
                            ->formatStateUsing(fn (?int $state): string => $state === null
                                ? '—'
                                : 'Rp '.number_format($state, 0, ',', '.')),
                        TextEntry::make('family_members')->label('Anggota Keluarga')->numeric(),
                        TextEntry::make('school_children')->label('Anak Sekolah')->numeric(),
                        TextEntry::make('parent_status')
                            ->label('Status Orang Tua')
                            ->badge()
                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                        TextEntry::make('father_job')
                            ->label('Pekerjaan Ayah')
                            ->badge()
                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                        TextEntry::make('house_status')
                            ->label('Status Rumah')
                            ->badge()
                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                        TextEntry::make('building_type')
                            ->label('Jenis Bangunan')
                            ->badge()
                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                        TextEntry::make('electricity')
                            ->label('Daya Listrik')
                            ->badge()
                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state)),
                        TextEntry::make('submitted_at')
                            ->label('Dikirim Pada')
                            ->dateTime('d M Y H:i'),
                    ]),
                Section::make('Hasil Skor')
                    ->columns(['sm' => 2, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('scoreResult.total_score')
                            ->label('Total Skor')
                            ->numeric(decimalPlaces: 1)
                            ->placeholder('—'),
                        TextEntry::make('scoreResult.category')
                            ->label('Kategori')
                            ->badge()
                            ->formatStateUsing(fn (?BackedEnum $state): string => self::enumLabel($state))
                            ->placeholder('—'),
                        TextEntry::make('scoreResult.scored_at')
                            ->label('Dinilai Pada')
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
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
                            ->placeholder('Tidak ada')
                            ->columnSpanFull(),
                    ]),
                Section::make('Dokumen')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('documents')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('type')
                                    ->label('Jenis')
                                    ->badge()
                                    ->formatStateUsing(fn (?DocumentType $state): string => match ($state) {
                                        DocumentType::Sktm => 'Surat Keterangan Tidak Mampu (SKTM)',
                                        DocumentType::Kk => 'Kartu Keluarga (KK)',
                                        DocumentType::SuratPenghasilan => 'Surat Penghasilan',
                                        default => '—',
                                    }),
                                TextEntry::make('file_path')
                                    ->label('Berkas')
                                    ->color('primary')
                                    ->formatStateUsing(fn (?string $state): string => $state === null
                                        ? '—'
                                        : basename($state))
                                    ->url(fn (Document $record): string => Storage::disk('public')->url($record->file_path))
                                    ->openUrlInNewTab(),
                                TextEntry::make('expired_at')
                                    ->label('Masa Berlaku')
                                    ->date('d M Y')
                                    ->placeholder('—'),
                            ])
                            ->columns(['sm' => 3])
                            ->placeholder('Belum ada dokumen'),
                    ]),
            ]);
    }

    private static function enumLabel(?BackedEnum $state): string
    {
        return $state === null ? '—' : ucfirst(str_replace('_', ' ', $state->value));
    }
}

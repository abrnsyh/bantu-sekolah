<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Models\ScoreResult;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class ApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Siswa')
                    ->schema([
                        TextEntry::make('student.name')->label('Nama'),
                        TextEntry::make('student.nisn')->label('NISN'),
                        TextEntry::make('student.nik')->label('NIK'),
                        TextEntry::make('student.class_name')->label('Kelas'),
                        TextEntry::make('student.gender')->label('Jenis Kelamin'),
                        TextEntry::make('student.birth_date')->label('Tanggal Lahir')->date(),
                        TextEntry::make('student.address')->label('Alamat')->columnSpanFull(),
                    ])
                    ->columns(3),
                Section::make('Data Keluarga')
                    ->schema([
                        TextEntry::make('academic_year')->label('Tahun Ajaran'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('total_income')->label('Penghasilan per Bulan')->numeric(),
                        TextEntry::make('family_members')->label('Anggota Keluarga')->numeric(),
                        TextEntry::make('school_children')->label('Anak Sekolah')->numeric(),
                        TextEntry::make('parent_status')->label('Status Orang Tua')->badge(),
                        TextEntry::make('father_job')->label('Pekerjaan Ayah')->badge(),
                        TextEntry::make('house_status')->label('Status Rumah')->badge(),
                        TextEntry::make('building_type')->label('Jenis Bangunan')->badge(),
                        TextEntry::make('electricity')->label('Daya Listrik')->badge(),
                        TextEntry::make('submitted_at')->label('Dikirim Pada')->dateTime(),
                    ])
                    ->columns(3),
                Section::make('Hasil Skor')
                    ->schema([
                        TextEntry::make('scoreResult.total_score')->label('Total Skor')->numeric(decimalPlaces: 1)->placeholder('—'),
                        TextEntry::make('scoreResult.category')->label('Kategori')->badge()->placeholder('—'),
                        TextEntry::make('scoreResult.scored_at')->label('Dinilai Pada')->dateTime()->placeholder('—'),
                        TextEntry::make('scoreResult')
                            ->label('Rincian')
                            ->formatStateUsing(fn (?ScoreResult $state): ?HtmlString => $state === null
                                ? null
                                : new HtmlString(
                                    collect($state->breakdown ?? [])
                                        ->map(fn (array $value, string $key): string => '<div>'.e($key).': '.e($value[0]).' / '.e($value[1]).'</div>')
                                        ->implode(''),
                                ))
                            ->html(),
                        TextEntry::make('scoreResult.flags')
                            ->label('Flag')
                            ->listWithLineBreaks()
                            ->placeholder('Tidak ada'),
                    ])
                    ->columns(3),
                Section::make('Dokumen')
                    ->schema([
                        RepeatableEntry::make('documents')
                            ->schema([
                                TextEntry::make('type')->label('Jenis')->badge(),
                                TextEntry::make('file_path')
                                    ->label('File')
                                    ->formatStateUsing(fn (?string $state): HtmlString => new HtmlString(
                                        $state === null
                                            ? '—'
                                            : '<a class="underline" href="'.e(Storage::disk('public')->url($state)).'" target="_blank">'.e(basename($state)).'</a>',
                                    ))
                                    ->html(),
                                TextEntry::make('expired_at')->label('Masa Berlaku')->date()->placeholder('—'),
                            ])
                            ->columns(3)
                            ->placeholder('Belum ada dokumen'),
                    ]),
            ]);
    }
}

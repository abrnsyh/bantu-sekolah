<?php

namespace App\Filament\Resources\Applications\Schemas;

use App\Enums\BuildingType;
use App\Enums\DocumentType;
use App\Enums\Electricity;
use App\Enums\FatherJob;
use App\Enums\HouseStatus;
use App\Enums\ParentStatus;
use App\Filament\Resources\Students\Schemas\StudentForm;
use App\Models\Application;
use App\Models\Student;
use App\Services\ApplicationValidation;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;

class ApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Siswa')
                    ->schema([
                        Select::make('student_id')
                            ->label('Siswa')
                            ->relationship('student', 'name')
                            ->searchable(['name', 'nisn'])
                            ->getOptionLabelFromRecordUsing(
                                fn (Student $record): string => "{$record->name} ({$record->nisn})",
                            )
                            ->createOptionForm(StudentForm::components())
                            ->rule(fn (Get $get, ?Application $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $academicYear = $get('academic_year');

                                if (blank($value) || blank($academicYear)) {
                                    return;
                                }

                                if (ApplicationValidation::applicationExists((int) $value, (string) $academicYear, $record?->getKey())) {
                                    $fail('Siswa sudah memiliki aplikasi pada tahun ajaran ini.');
                                }
                            })
                            ->required(),
                        TextInput::make('academic_year')
                            ->label('Tahun Ajaran')
                            ->default(fn (): string => ApplicationValidation::currentAcademicYear())
                            ->rules(ApplicationValidation::applicationRules()['academic_year'])
                            ->maxLength(20)
                            ->required(),
                        Textarea::make('student_address')
                            ->label('Alamat Siswa')
                            ->rules(ApplicationValidation::studentFormatRules()['address'])
                            ->columnSpanFull()
                            ->visible(fn (string $operation): bool => $operation === 'edit')
                            ->afterStateHydrated(function (Textarea $component, ?Application $record): void {
                                if ($record?->student !== null) {
                                    $component->state($record->student->address);
                                }
                            }),
                    ])
                    ->columns(['sm' => 2])
                    ->columnSpanFull(),
                Section::make('Data Keluarga')
                    ->schema([
                        TextInput::make('total_income')
                            ->label('Penghasilan Total per Bulan')
                            ->prefix('Rp')
                            ->numeric()
                            ->rules(ApplicationValidation::applicationRules()['total_income']),
                        TextInput::make('family_members')
                            ->label('Jumlah Anggota Keluarga')
                            ->numeric()
                            ->rules(ApplicationValidation::applicationRules()['family_members']),
                        TextInput::make('school_children')
                            ->label('Jumlah Anak Sekolah')
                            ->numeric()
                            ->rules(ApplicationValidation::applicationRules()['school_children'])
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if (ApplicationValidation::schoolChildrenExceedsFamilyMembers([
                                    'family_members' => $get('family_members'),
                                    'school_children' => $value,
                                ])) {
                                    $fail('Jumlah anak sekolah tidak boleh melebihi jumlah anggota keluarga.');
                                }
                            }),
                        Select::make('parent_status')
                            ->label('Status Orang Tua')
                            ->options(ParentStatus::class)
                            ->rules(ApplicationValidation::applicationRules()['parent_status']),
                        Select::make('father_job')
                            ->label('Pekerjaan Ayah')
                            ->options(FatherJob::class)
                            ->rules(ApplicationValidation::applicationRules()['father_job']),
                        Select::make('house_status')
                            ->label('Status Rumah')
                            ->options(HouseStatus::class)
                            ->rules(ApplicationValidation::applicationRules()['house_status']),
                        Select::make('building_type')
                            ->label('Jenis Bangunan')
                            ->options(BuildingType::class)
                            ->rules(ApplicationValidation::applicationRules()['building_type']),
                        Select::make('electricity')
                            ->label('Daya Listrik')
                            ->options(Electricity::class)
                            ->rules(ApplicationValidation::applicationRules()['electricity']),
                    ])
                    ->columns(['sm' => 2, 'xl' => 4])
                    ->columnSpanFull(),
                Section::make('Dokumen')
                    ->schema([
                        Repeater::make('documents')
                            ->hiddenLabel()
                            ->relationship()
                            ->schema([
                                Select::make('type')
                                    ->label('Jenis Dokumen')
                                    ->options(DocumentType::class)
                                    ->live()
                                    ->required(),
                                DatePicker::make('expired_at')
                                    ->label('Masa Berlaku'),
                                FileUpload::make('file_path')
                                    ->label('File')
                                    ->disk('public')
                                    ->directory('documents')
                                    ->columnSpanFull()
                                    ->required(),
                            ])
                            ->columns(['sm' => 2])
                            ->defaultItems(0)
                            ->reorderable(false)
                            ->itemLabel(fn (array $state): string => match ($state['type'] ?? null) {
                                DocumentType::Sktm->value => 'Surat Keterangan Tidak Mampu (SKTM)',
                                DocumentType::Kk->value => 'Kartu Keluarga (KK)',
                                DocumentType::SuratPenghasilan->value => 'Surat Penghasilan',
                                default => 'Dokumen',
                            })
                            ->addActionLabel('Tambah Dokumen')
                            ->addActionAlignment(Alignment::Start)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

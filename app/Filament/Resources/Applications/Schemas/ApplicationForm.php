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
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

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
                            ->default(fn (): string => self::currentAcademicYear())
                            ->rules(ApplicationValidation::applicationRules()['academic_year'])
                            ->maxLength(20)
                            ->required(),
                    ])
                    ->columns(2),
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
                                $familyMembers = $get('family_members');

                                if (blank($value) || blank($familyMembers)) {
                                    return;
                                }

                                if ((int) $value > (int) $familyMembers) {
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
                    ->columns(2),
                Section::make('Dokumen')
                    ->schema([
                        Repeater::make('documents')
                            ->relationship()
                            ->schema([
                                Select::make('type')
                                    ->label('Jenis Dokumen')
                                    ->options(DocumentType::class)
                                    ->required(),
                                FileUpload::make('file_path')
                                    ->label('File')
                                    ->disk('public')
                                    ->directory('documents')
                                    ->required(),
                                DatePicker::make('expired_at')
                                    ->label('Masa Berlaku'),
                            ])
                            ->columns(3)
                            ->addActionLabel('Tambah Dokumen')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    private static function currentAcademicYear(): string
    {
        $year = (int) now()->format('Y');

        return (int) now()->format('n') >= 7
            ? $year.'/'.($year + 1)
            : ($year - 1).'/'.$year;
    }
}

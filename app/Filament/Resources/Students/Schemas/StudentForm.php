<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Services\ApplicationValidation;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

class StudentForm
{
    /**
     * @return list<Component>
     */
    public static function components(): array
    {
        return [
            TextInput::make('nik')
                ->label('NIK')
                ->rules(ApplicationValidation::studentRules()['nik'])
                ->maxLength(16),
            TextInput::make('nisn')
                ->label('NISN')
                ->rules(ApplicationValidation::studentRules()['nisn'])
                ->maxLength(10),
            TextInput::make('name')
                ->label('Nama')
                ->rules(ApplicationValidation::studentRules()['name'])
                ->maxLength(255),
            TextInput::make('class_name')
                ->label('Kelas')
                ->rules(ApplicationValidation::studentRules()['class_name'])
                ->maxLength(255),
            Select::make('gender')
                ->label('Jenis Kelamin')
                ->options([
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan',
                ])
                ->rules(ApplicationValidation::studentRules()['gender'])
                ->required(),
            DatePicker::make('birth_date')
                ->label('Tanggal Lahir')
                ->rules(ApplicationValidation::studentRules()['birth_date'])
                ->required(),
            Textarea::make('address')
                ->label('Alamat')
                ->rules(ApplicationValidation::studentRules()['address'])
                ->columnSpanFull(),
        ];
    }
}

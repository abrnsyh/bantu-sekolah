<?php

namespace App\Filament\Resources\Students\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StudentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Siswa')
                    ->columns(['sm' => 2])
                    ->schema([
                        TextEntry::make('nisn')->label('NISN'),
                        TextEntry::make('nik')->label('NIK'),
                        TextEntry::make('name')->label('Nama'),
                        TextEntry::make('class_name')->label('Kelas'),
                        TextEntry::make('gender')
                            ->label('Jenis Kelamin')
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'L' => 'Laki-laki',
                                'P' => 'Perempuan',
                                default => '—',
                            }),
                        TextEntry::make('birth_date')
                            ->label('Tanggal Lahir')
                            ->date('d M Y'),
                        TextEntry::make('address')
                            ->label('Alamat')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}

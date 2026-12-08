<?php

namespace App\Filament\Resources\Students\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class StudentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('nisn'),
                TextEntry::make('nik'),
                TextEntry::make('name'),
                TextEntry::make('class_name'),
                TextEntry::make('gender'),
                TextEntry::make('birth_date')
                    ->date(),
                TextEntry::make('address')
                    ->columnSpanFull(),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Applications\Tables;

use App\Enums\ApplicationStatus;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('student.name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('student.nisn')
                    ->label('NISN')
                    ->searchable(),
                TextColumn::make('student.class_name')
                    ->label('Kelas')
                    ->searchable(),
                TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('scoreResult.total_score')
                    ->label('Skor')
                    ->numeric(decimalPlaces: 1)
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('scoreResult.category')
                    ->label('Kategori')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('submitted_at')
                    ->label('Dikirim Pada')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ApplicationStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}

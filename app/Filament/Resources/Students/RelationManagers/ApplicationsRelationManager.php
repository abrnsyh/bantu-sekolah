<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Filament\Resources\Applications\ApplicationResource;
use App\Models\Application;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApplicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'applications';

    protected static ?string $title = 'Aplikasi';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('academic_year')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('scoreResult.total_score')
                    ->label('Skor')
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('—'),
                TextColumn::make('scoreResult.category')
                    ->label('Kategori')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('submitted_at')
                    ->label('Dikirim Pada')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Application $record): string => ApplicationResource::getUrl('view', ['record' => $record])),
            ]);
    }
}

<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Models\Application;
use App\Models\AuditLog;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Portal siswa'),
                TextColumn::make('application_id')
                    ->label('Aplikasi')
                    ->placeholder('—'),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'created' => 'Dibuat',
                        'updated' => 'Diperbarui',
                        'deleted' => 'Dihapus',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('application_id')
                    ->label('Aplikasi')
                    ->searchable()
                    ->options(fn (): array => Application::query()
                        ->whereIn(
                            'id',
                            AuditLog::query()
                                ->whereNotNull('application_id')
                                ->distinct()
                                ->pluck('application_id'),
                        )
                        ->with('student')
                        ->orderByDesc('applications.id')
                        ->get()
                        ->mapWithKeys(fn (Application $application): array => [
                            $application->getKey() => '#'.$application->getKey().' '.($application->student?->name ?? ''),
                        ])
                        ->all()),
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options([
                        'created' => 'Dibuat',
                        'updated' => 'Diperbarui',
                        'deleted' => 'Dihapus',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentActivity extends TableWidget
{
    protected static ?int $sort = 22;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->role === UserRole::Admin;
    }

    protected function getTableHeading(): string
    {
        return 'Aktivitas Terbaru';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AuditLog::query()
                ->with(['user', 'application.student'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(8))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByDesc('created_at')
                ->orderByDesc('id'))
            ->defaultKeySort(false)
            ->paginated(false)
            ->emptyStateHeading('Belum ada aktivitas')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->since(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Portal siswa'),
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
                TextColumn::make('application_id')
                    ->label('Aplikasi')
                    ->formatStateUsing(fn (?int $state, AuditLog $record): string => $record->application === null
                        ? '—'
                        : '#'.$state.' '.($record->application->student?->name ?? '')),
            ]);
    }
}

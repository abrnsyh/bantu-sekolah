<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')
                    ->label('Waktu')
                    ->dateTime(),
                TextEntry::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Portal siswa'),
                TextEntry::make('application_id')
                    ->label('Aplikasi')
                    ->placeholder('—'),
                TextEntry::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'created' => 'Dibuat',
                        'updated' => 'Diperbarui',
                        'deleted' => 'Dihapus',
                        default => $state,
                    }),
                KeyValueEntry::make('old_values')
                    ->label('Nilai Lama')
                    ->formatStateUsing(fn (?array $state): array => self::keyValues($state))
                    ->placeholder('—')
                    ->columnSpanFull(),
                KeyValueEntry::make('new_values')
                    ->label('Nilai Baru')
                    ->formatStateUsing(fn (?array $state): array => self::keyValues($state))
                    ->placeholder('—')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>
     */
    private static function keyValues(?array $values): array
    {
        return collect($values ?? [])
            ->mapWithKeys(fn (mixed $value, string $key): array => [
                str($key)->replace('_', ' ')->title()->toString() => $value,
            ])
            ->all();
    }
}

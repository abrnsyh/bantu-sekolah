<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\Application;
use App\Services\DashboardMetrics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentApplications extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, [UserRole::Operator, UserRole::Admin], true);
    }

    protected function getTableHeading(): string
    {
        return 'Pengajuan Terbaru';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Application::query()
                    ->where('academic_year', app(DashboardMetrics::class)->academicYear())
                    ->with(['student', 'scoreResult'])
                    ->orderByDesc('submitted_at')
                    ->orderByDesc('id')
                    ->limit(10),
            )
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByDesc('submitted_at')
                ->orderByDesc('id'))
            ->defaultKeySort(false)
            ->paginated(false)
            ->emptyStateHeading('Belum ada pengajuan')
            ->columns([
                TextColumn::make('student.name')
                    ->label('Nama'),
                TextColumn::make('student.class_name')
                    ->label('Kelas'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('creator.name')
                    ->label('Sumber')
                    ->placeholder('Portal siswa'),
                TextColumn::make('scoreResult.total_score')
                    ->label('Skor')
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('—'),
                TextColumn::make('submitted_at')
                    ->label('Dikirim')
                    ->dateTime()
                    ->placeholder('—'),
            ]);
    }
}

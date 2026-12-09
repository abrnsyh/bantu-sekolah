<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Services\DashboardMetrics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class AssessorQueueStats extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, [UserRole::Asesor, UserRole::Admin], true);
    }

    protected function getHeading(): ?string
    {
        return 'Antrean Asesor';
    }

    protected function getDescription(): ?string
    {
        return 'Tahun ajaran '.app(DashboardMetrics::class)->academicYear();
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $metrics = app(DashboardMetrics::class)->queueStats();

        return [
            Stat::make('Menunggu Penilaian', Number::format($metrics['queued']))
                ->description('Aplikasi berstatus scored')
                ->color($metrics['queued'] > 0 ? 'warning' : 'success')
                ->icon(Heroicon::OutlinedQueueList),
            Stat::make('Perlu Cek Anomali', Number::format($metrics['flagged']))
                ->description('Aplikasi di antrean dengan flag')
                ->color($metrics['flagged'] > 0 ? 'danger' : 'gray')
                ->icon(Heroicon::OutlinedFlag),
            Stat::make('Keputusan Override', Number::format($metrics['overrides']))
                ->description('Keputusan berbeda dari kategori otomatis')
                ->icon(Heroicon::OutlinedArrowPathRoundedSquare),
            Stat::make('Antrean Tertua', $metrics['oldest_age_days'] === null
                ? '—'
                : Number::format($metrics['oldest_age_days']).' hari')
                ->description('Usia pengajuan tertua di antrean')
                ->icon(Heroicon::OutlinedClock),
        ];
    }
}

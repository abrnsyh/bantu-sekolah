<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Services\DashboardMetrics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class OperatorIntakeStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|array|null $columns = [
        '@xl' => 5,
        '@lg' => 3,
    ];

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, [UserRole::Operator, UserRole::Admin], true);
    }

    protected function getHeading(): ?string
    {
        return 'Penerimaan Operator';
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
        $metrics = app(DashboardMetrics::class)->operatorStats();

        return [
            Stat::make('Pengajuan Tahun Ini', Number::format($metrics['applications']))
                ->description('Semua status pada tahun ajaran berjalan')
                ->icon(Heroicon::OutlinedDocumentText),
            Stat::make('Draf Belum Lengkap', Number::format($metrics['drafts']))
                ->description('Perlu dilengkapi operator')
                ->color($metrics['drafts'] > 0 ? 'warning' : 'gray')
                ->icon(Heroicon::OutlinedPencilSquare),
            Stat::make('Masuk Hari Ini', Number::format($metrics['submitted_today']))
                ->description('Pengajuan baru hari ini')
                ->color($metrics['submitted_today'] > 0 ? 'success' : 'gray')
                ->icon(Heroicon::OutlinedArrowDownTray),
            Stat::make('Dari Portal Siswa', $metrics['portal_share'] === null
                ? '—'
                : Number::percentage($metrics['portal_share'] * 100, 1))
                ->description('Pengajuan tanpa akun staf')
                ->icon(Heroicon::OutlinedGlobeAlt),
            Stat::make('Skor Tanpa SKTM', Number::format($metrics['scored_missing_sktm']))
                ->description('Sudah diskor, belum ada SKTM')
                ->color($metrics['scored_missing_sktm'] > 0 ? 'warning' : 'gray')
                ->icon(Heroicon::OutlinedDocumentMagnifyingGlass),
        ];
    }
}

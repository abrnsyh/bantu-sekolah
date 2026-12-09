<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Services\DashboardMetrics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class AdminFunnelStats extends StatsOverviewWidget
{
    protected static ?int $sort = 20;

    protected int|array|null $columns = [
        '@xl' => 5,
        '@lg' => 3,
    ];

    public static function canView(): bool
    {
        return auth()->user()?->role === UserRole::Admin;
    }

    protected function getHeading(): ?string
    {
        return 'Corong Pengajuan';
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
        $metrics = app(DashboardMetrics::class)->funnelStats();

        return [
            Stat::make('Draf', Number::format($metrics['statuses'][ApplicationStatus::Draft->value]))
                ->color('gray')
                ->icon(Heroicon::OutlinedPencilSquare),
            Stat::make('Sudah Diskor', Number::format($metrics['statuses'][ApplicationStatus::Scored->value]))
                ->color('warning')
                ->icon(Heroicon::OutlinedCalculator),
            Stat::make('Sudah Dinilai', Number::format($metrics['statuses'][ApplicationStatus::Assessed->value]))
                ->color('info')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck),
            Stat::make('Menunggu Survei', Number::format($metrics['statuses'][ApplicationStatus::SurveyPending->value]))
                ->color('info')
                ->icon(Heroicon::OutlinedHomeModern),
            Stat::make('Sudah Disurvei', Number::format($metrics['statuses'][ApplicationStatus::Surveyed->value]))
                ->color('info')
                ->icon(Heroicon::OutlinedMapPin),
            Stat::make('Diputuskan', Number::format($metrics['statuses'][ApplicationStatus::Decided->value]))
                ->color('success')
                ->icon(Heroicon::OutlinedCheckBadge),
            Stat::make('Layak', Number::format($metrics['layak']))
                ->color('success')
                ->icon(Heroicon::OutlinedHandThumbUp),
            Stat::make('Tidak Layak', Number::format($metrics['tidak_layak']))
                ->color('danger')
                ->icon(Heroicon::OutlinedHandThumbDown),
            Stat::make('Tingkat Kelayakan', $metrics['eligibility_rate'] === null
                ? '—'
                : Number::percentage($metrics['eligibility_rate'] * 100, 1))
                ->description('Layak dibagi total keputusan akhir')
                ->icon(Heroicon::OutlinedChartPie),
            Stat::make('Tingkat Override', $metrics['override_rate'] === null
                ? '—'
                : Number::percentage($metrics['override_rate'] * 100, 1))
                ->description('Override dibagi total asesmen')
                ->icon(Heroicon::OutlinedArrowPathRoundedSquare),
        ];
    }
}

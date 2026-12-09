<?php

namespace App\Filament\Widgets;

use App\Enums\SurveyResult;
use App\Enums\UserRole;
use App\Services\DashboardMetrics;
use Filament\Widgets\ChartWidget;

class SurveyOutcomeChart extends ChartWidget
{
    protected static ?int $sort = 21;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return auth()->user()?->role === UserRole::Admin;
    }

    public function getHeading(): string
    {
        return 'Hasil Survei Rumah';
    }

    public function getDescription(): string
    {
        return 'Hasil survei pada tahun ajaran berjalan';
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = app(DashboardMetrics::class)->surveyCounts();

        return [
            'labels' => ['Sesuai', 'Tidak Sesuai'],
            'datasets' => [
                [
                    'label' => 'Survei',
                    'data' => [
                        $counts[SurveyResult::Sesuai->value],
                        $counts[SurveyResult::TidakSesuai->value],
                    ],
                    'backgroundColor' => ['#10b981', '#ef4444'],
                ],
            ],
        ];
    }
}

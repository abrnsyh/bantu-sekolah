<?php

namespace App\Filament\Widgets;

use App\Enums\ScoreCategory;
use App\Enums\UserRole;
use App\Services\DashboardMetrics;
use Filament\Widgets\ChartWidget;

class ScoreCategoryChart extends ChartWidget
{
    protected static ?int $sort = 11;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return in_array(auth()->user()?->role, [UserRole::Asesor, UserRole::Admin], true);
    }

    public function getHeading(): string
    {
        return 'Sebaran Kategori Skor';
    }

    public function getDescription(): string
    {
        return 'Aplikasi tahun ajaran berjalan yang sudah diskor';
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
        $counts = app(DashboardMetrics::class)->categoryCounts();

        return [
            'labels' => ['Direkomendasikan', 'Dipertimbangkan', 'Tidak'],
            'datasets' => [
                [
                    'label' => 'Aplikasi',
                    'data' => [
                        $counts[ScoreCategory::Direkomendasikan->value],
                        $counts[ScoreCategory::Dipertimbangkan->value],
                        $counts[ScoreCategory::Tidak->value],
                    ],
                    'backgroundColor' => ['#10b981', '#f59e0b', '#ef4444'],
                ],
            ],
        ];
    }
}

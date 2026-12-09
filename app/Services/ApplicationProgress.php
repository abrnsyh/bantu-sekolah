<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\Eligibility;
use App\Models\Application;

final class ApplicationProgress
{
    /**
     * @return array{
     *     label: string,
     *     description: string,
     *     color: string,
     *     steps: list<array{label: string, state: string}>,
     *     stamp: array{label: string, tone: string}|null
     * }
     */
    public static function for(Application $application): array
    {
        $status = $application->status ?? ApplicationStatus::Draft;
        $stamp = self::stamp($application);

        [$label, $description, $color, $states] = match ($status) {
            ApplicationStatus::Draft => [
                'Draf — data belum lengkap',
                'Lengkapi data siswa dan keluarga agar skor otomatis dapat dihitung.',
                'gray',
                ['current', 'pending', 'pending', 'pending', 'pending'],
            ],
            ApplicationStatus::Scored => [
                'Menunggu penilaian asesor',
                'Skor otomatis sudah tersedia. Asesor menentukan lanjut survei atau tolak.',
                'warning',
                ['complete', 'complete', 'current', 'pending', 'pending'],
            ],
            ApplicationStatus::Assessed => [
                'Ditolak asesor',
                'Asesor menolak pengajuan. Proses berhenti pada tahap penilaian.',
                'danger',
                ['complete', 'complete', 'complete', 'skipped', 'skipped'],
            ],
            ApplicationStatus::SurveyPending => [
                'Menunggu survei rumah',
                'Asesor melanjutkan pengajuan. Menunggu hasil survei rumah.',
                'warning',
                ['complete', 'complete', 'complete', 'current', 'pending'],
            ],
            ApplicationStatus::Surveyed => [
                'Telah disurvei — menunggu keputusan',
                'Survei rumah sudah dicatat. Menunggu keputusan akhir admin.',
                'info',
                ['complete', 'complete', 'complete', 'complete', 'current'],
            ],
            ApplicationStatus::Decided => [
                'Diputuskan',
                $stamp !== null && $stamp['tone'] === 'success'
                    ? 'Pemohon dinyatakan layak menerima bantuan.'
                    : 'Pemohon dinyatakan tidak layak menerima bantuan.',
                $stamp['tone'] ?? 'gray',
                ['complete', 'complete', 'complete', 'complete', 'complete'],
            ],
        };

        $stepLabels = [
            'Pengajuan',
            'Penilaian otomatis',
            'Penilaian asesor',
            'Survei rumah',
            'Keputusan akhir',
        ];

        $steps = [];

        foreach ($stepLabels as $index => $stepLabel) {
            $steps[] = [
                'label' => $stepLabel,
                'state' => $states[$index],
            ];
        }

        return [
            'label' => $label,
            'description' => $description,
            'color' => $color,
            'steps' => $steps,
            'stamp' => $stamp,
        ];
    }

    /**
     * @return array{label: string, tone: string}|null
     */
    private static function stamp(Application $application): ?array
    {
        if ($application->status === ApplicationStatus::Assessed) {
            return ['label' => 'DITOLAK ASESOR', 'tone' => 'danger'];
        }

        if ($application->status !== ApplicationStatus::Decided) {
            return null;
        }

        return match ($application->finalDecision?->decision) {
            Eligibility::Layak => ['label' => 'LAYAK', 'tone' => 'success'],
            Eligibility::TidakLayak => ['label' => 'TIDAK LAYAK', 'tone' => 'danger'],
            default => ['label' => 'DIPUTUSKAN', 'tone' => 'gray'],
        };
    }
}

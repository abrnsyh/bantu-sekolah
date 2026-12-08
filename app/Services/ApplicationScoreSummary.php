<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Application;
use App\Models\Document;
use BackedEnum;

final class ApplicationScoreSummary
{
    public static function points(Application $application, string $component): string
    {
        $breakdown = $application->scoreResult?->breakdown ?? [];
        $value = $breakdown[$component] ?? null;

        return $value === null ? '—' : $value[0].' / '.$value[1].' poin';
    }

    public static function incomeBenchmark(Application $application): string
    {
        $members = max(1, (int) $application->family_members);
        $income = (int) $application->total_income;
        $perCapita = (int) round($income / $members);
        $threshold = (int) config('scoring.income.threshold');
        $percentage = $threshold > 0 ? (int) round($perCapita / $threshold * 100) : 0;

        $prefix = $income < 1_000_000 ? 'Penghasilan di bawah Rp1 juta per bulan. ' : '';

        return $prefix
            .'Rp'.number_format($income, 0, ',', '.').'/bulan dibagi '.$members
            .' jiwa = Rp'.number_format($perCapita, 0, ',', '.').'/jiwa, '
            .$percentage.'% dari ambang Rp'.number_format($threshold, 0, ',', '.').'/jiwa.';
    }

    public static function dependentsBenchmark(Application $application): string
    {
        $children = (int) $application->school_children;
        $members = (int) $application->family_members;
        $maximum = (int) config('scoring.dependents.max_children');
        $perChild = (int) config('scoring.dependents.per_child');
        $counted = min($children, $maximum);

        $countText = $children > $maximum
            ? $maximum.' dari '.$children.' anak dihitung'
            : $children.' anak dihitung';

        return $children.' anak sekolah dari '.$members.' anggota keluarga; '
            .$countText.' × '.$perChild.' poin.';
    }

    public static function parentsBenchmark(Application $application): string
    {
        $parentStatus = $application->parent_status?->value;
        $fatherJob = $application->father_job?->value;

        $parentPoints = (int) config('scoring.parent_status.'.$parentStatus);
        $jobPoints = (int) config('scoring.father_job.'.$fatherJob);

        return 'Status '.strtolower(self::enumLabel($application->parent_status))
            .' (+'.$parentPoints.'), pekerjaan ayah '
            .strtolower(self::enumLabel($application->father_job)).' (+'.$jobPoints.').';
    }

    public static function housingBenchmark(Application $application): string
    {
        $houseStatus = $application->house_status?->value;
        $buildingType = $application->building_type?->value;
        $electricity = $application->electricity?->value;

        return 'Rumah '.strtolower(self::enumLabel($application->house_status))
            .' (+'.(int) config('scoring.house_status.'.$houseStatus).'), bangunan '
            .strtolower(self::enumLabel($application->building_type))
            .' (+'.(int) config('scoring.building_type.'.$buildingType).'), listrik '
            .strtolower(self::enumLabel($application->electricity))
            .' (+'.(int) config('scoring.electricity.'.$electricity).').';
    }

    public static function documentsBenchmark(Application $application): string
    {
        $documents = $application->documents;

        if ($documents->isEmpty()) {
            return 'Belum ada dokumen pendukung.';
        }

        $parts = [];
        $sktmDocuments = $documents->filter(fn (Document $document): bool => $document->type === DocumentType::Sktm);

        if ($sktmDocuments->isNotEmpty()) {
            $hasValidSktm = $sktmDocuments->contains(
                fn (Document $document): bool => $document->expired_at === null || $document->expired_at->gte(today()),
            );

            $parts[] = $hasValidSktm
                ? 'SKTM (+'.(int) config('scoring.documents.sktm').')'
                : 'SKTM kedaluwarsa (0 poin)';
        }

        if ($documents->contains(fn (Document $document): bool => $document->type === DocumentType::Kk)) {
            $parts[] = 'KK (+'.(int) config('scoring.documents.kk').')';
        }

        if ($documents->contains(fn (Document $document): bool => $document->type === DocumentType::SuratPenghasilan)) {
            $parts[] = 'Surat penghasilan (+'.(int) config('scoring.documents.surat_penghasilan').')';
        }

        return $parts === [] ? 'Belum ada dokumen pendukung.' : implode(', ', $parts).'.';
    }

    private static function enumLabel(?BackedEnum $state): string
    {
        return $state === null ? '—' : ucfirst(str_replace('_', ' ', $state->value));
    }
}

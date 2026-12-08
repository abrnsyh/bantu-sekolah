<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\FatherJob;
use App\Enums\ScoreCategory;
use Carbon\CarbonImmutable;

class ScoringService
{
    /**
     * Calculate the score, category, breakdown, and anomaly flags.
     *
     * @param  array{
     *     total_income: int,
     *     family_members: int,
     *     school_children: int,
     *     parent_status: string,
     *     father_job: string,
     *     house_status: string,
     *     building_type: string,
     *     electricity: string,
     *     documents: list<array{type: string, expired_at: string|null}>
     * }  $data
     * @return array{
     *     skor: float,
     *     kategori: string,
     *     rincian: array{
     *         penghasilan: array{0: float, 1: int},
     *         tanggungan: array{0: int, 1: int},
     *         orang_tua: array{0: int, 1: int},
     *         tempat_tinggal: array{0: int, 1: int},
     *         dokumen: array{0: int, 1: int}
     *     },
     *     flags: list<string>
     * }
     */
    public function hitung(array $data): array
    {
        $incomeThreshold = (float) config('scoring.income.threshold');
        $familyMembers = max(1, (int) $data['family_members']);
        $perCapita = (float) $data['total_income'] / $familyMembers;

        $penghasilan = round(
            (float) config('scoring.income.max') * max(0, 1 - ($perCapita / $incomeThreshold)),
            1,
        );

        $tanggungan = config('scoring.dependents.per_child') * min(
            (int) $data['school_children'],
            (int) config('scoring.dependents.max_children'),
        );

        $orangTua = (int) config('scoring.parent_status.'.$data['parent_status'])
            + (int) config('scoring.father_job.'.$data['father_job']);

        $tempatTinggal = (int) config('scoring.house_status.'.$data['house_status'])
            + (int) config('scoring.building_type.'.$data['building_type'])
            + (int) config('scoring.electricity.'.$data['electricity']);

        [$dokumen, $hasSktm, $hasExpiredSktm] = $this->documentScore($data['documents']);

        $skor = round($penghasilan + $tanggungan + $orangTua + $tempatTinggal + $dokumen, 1);

        return [
            'skor' => $skor,
            'kategori' => $this->kategori($skor),
            'rincian' => [
                'penghasilan' => [$penghasilan, (int) config('scoring.income.max')],
                'tanggungan' => [
                    $tanggungan,
                    (int) config('scoring.dependents.per_child') * (int) config('scoring.dependents.max_children'),
                ],
                'orang_tua' => [
                    $orangTua,
                    (int) max(config('scoring.parent_status')) + (int) max(config('scoring.father_job')),
                ],
                'tempat_tinggal' => [
                    $tempatTinggal,
                    (int) max(config('scoring.house_status'))
                        + (int) max(config('scoring.building_type'))
                        + (int) max(config('scoring.electricity')),
                ],
                'dokumen' => [$dokumen, (int) array_sum(config('scoring.documents'))],
            ],
            'flags' => $this->flags($data, $perCapita, $hasSktm, $hasExpiredSktm),
        ];
    }

    /**
     * @param  list<array{type: string, expired_at: string|null}>  $documents
     * @return array{0: int, 1: bool, 2: bool}
     */
    private function documentScore(array $documents): array
    {
        $points = 0;
        $hasSktm = false;
        $hasValidSktm = false;
        $hasExpiredSktm = false;
        $types = [];

        foreach ($documents as $document) {
            $types[$document['type']] = true;

            if ($document['type'] !== DocumentType::Sktm->value) {
                continue;
            }

            $hasSktm = true;
            $expiredAt = $document['expired_at'] ?? null;
            $isExpired = $expiredAt !== null
                && CarbonImmutable::parse($expiredAt)->startOfDay()->lt(CarbonImmutable::today());

            if ($isExpired) {
                $hasExpiredSktm = true;
            } else {
                $hasValidSktm = true;
            }
        }

        if ($hasValidSktm) {
            $points += (int) config('scoring.documents.sktm');
        }

        if (isset($types[DocumentType::Kk->value])) {
            $points += (int) config('scoring.documents.kk');
        }

        if (isset($types[DocumentType::SuratPenghasilan->value])) {
            $points += (int) config('scoring.documents.surat_penghasilan');
        }

        return [$points, $hasSktm, $hasExpiredSktm];
    }

    /**
     * @param  array{
     *     total_income: int,
     *     family_members: int,
     *     school_children: int,
     *     parent_status: string,
     *     father_job: string,
     *     house_status: string,
     *     building_type: string,
     *     electricity: string,
     *     documents: list<array{type: string, expired_at: string|null}>
     * }  $data
     * @return list<string>
     */
    private function flags(array $data, float $perCapita, bool $hasSktm, bool $hasExpiredSktm): array
    {
        $flags = [];
        $highIncomeThreshold = (float) config('scoring.income.threshold')
            * (float) config('scoring.flags.income_multiplier');

        if ($hasSktm && $perCapita > $highIncomeThreshold) {
            $flags[] = 'sktm_penghasilan_tinggi';
        }

        if ($hasSktm && $data['electricity'] === config('scoring.flags.high_electricity')) {
            $flags[] = 'sktm_listrik_besar';
        }

        if ($data['father_job'] === FatherJob::Pns->value && (int) $data['total_income'] === 0) {
            $flags[] = 'pns_tanpa_penghasilan';
        }

        if ((int) $data['school_children'] > (int) $data['family_members']) {
            $flags[] = 'tanggungan_tidak_konsisten';
        }

        if ($hasExpiredSktm) {
            $flags[] = 'sktm_kedaluwarsa';
        }

        return $flags;
    }

    private function kategori(float $skor): string
    {
        if ($skor >= (float) config('scoring.categories.direkomendasikan')) {
            return ScoreCategory::Direkomendasikan->value;
        }

        if ($skor >= (float) config('scoring.categories.dipertimbangkan')) {
            return ScoreCategory::Dipertimbangkan->value;
        }

        return ScoreCategory::Tidak->value;
    }
}

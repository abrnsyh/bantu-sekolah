<?php

use App\Services\ScoringService;
use Tests\TestCase;

uses(TestCase::class);

function scoringInput(array $overrides = []): array
{
    return array_replace([
        'total_income' => 1_800_000,
        'family_members' => 5,
        'school_children' => 3,
        'parent_status' => 'yatim',
        'father_job' => 'buruh_harian',
        'house_status' => 'sewa',
        'building_type' => 'semen_papan',
        'electricity' => '450',
        'documents' => [
            ['type' => 'sktm', 'expired_at' => null],
            ['type' => 'kk', 'expired_at' => null],
            ['type' => 'surat_penghasilan', 'expired_at' => null],
        ],
    ], $overrides);
}

test('scores the PRD worked example', function () {
    $result = app(ScoringService::class)->hitung(scoringInput());

    expect($result)->toBe([
        'skor' => 73.6,
        'kategori' => 'direkomendasikan',
        'rincian' => [
            'penghasilan' => [26.6, 35],
            'tanggungan' => [9, 15],
            'orang_tua' => [14, 20],
            'tempat_tinggal' => [9, 15],
            'dokumen' => [15, 15],
        ],
        'flags' => [],
    ]);
});

test('scores the PRD reference cases', function (array $data, float $skor, string $kategori) {
    $result = app(ScoringService::class)->hitung($data);

    expect($result['skor'])->toBe($skor)
        ->and($result['kategori'])->toBe($kategori);
})->with([
    'very poor' => [
        scoringInput([
            'total_income' => 0,
            'family_members' => 4,
            'school_children' => 4,
            'parent_status' => 'yatim_piatu',
            'father_job' => 'tidak_bekerja',
            'house_status' => 'menumpang',
            'building_type' => 'tanah_bambu',
            'electricity' => 'tidak_ada',
        ]),
        97.0,
        'direkomendasikan',
    ],
    'poor' => [
        scoringInput([
            'total_income' => 1_000_000,
            'school_children' => 2,
            'parent_status' => 'cerai',
            'father_job' => 'informal',
            'electricity' => '900',
            'documents' => [
                ['type' => 'sktm', 'expired_at' => null],
                ['type' => 'kk', 'expired_at' => null],
            ],
        ]),
        66.3,
        'dipertimbangkan',
    ],
    'exactly at the 70 cutoff' => [
        scoringInput([
            'total_income' => 7_200_000,
            'family_members' => 7,
            'parent_status' => 'yatim_piatu',
            'father_job' => 'tidak_bekerja',
            'house_status' => 'menumpang',
            'building_type' => 'tanah_bambu',
            'electricity' => 'tidak_ada',
        ]),
        70.0,
        'direkomendasikan',
    ],
    'well-off' => [
        scoringInput([
            'total_income' => 10_000_000,
            'family_members' => 3,
            'school_children' => 1,
            'parent_status' => 'lengkap',
            'father_job' => 'pns',
            'house_status' => 'milik',
            'building_type' => 'keramik_tembok',
            'electricity' => '1300_plus',
            'documents' => [],
        ]),
        3.0,
        'tidak',
    ],
    'anomaly' => [
        scoringInput([
            'total_income' => 0,
            'family_members' => 4,
            'school_children' => 5,
            'parent_status' => 'lengkap',
            'father_job' => 'pns',
            'house_status' => 'milik',
            'building_type' => 'keramik_tembok',
            'electricity' => '1300_plus',
        ]),
        65.0,
        'dipertimbangkan',
    ],
]);

test('flags an SKTM with income above twice the threshold', function () {
    $result = app(ScoringService::class)->hitung(scoringInput([
        'total_income' => 10_000_000,
        'family_members' => 3,
    ]));

    expect($result['flags'])->toBe(['sktm_penghasilan_tinggi']);
});

test('flags an SKTM with high electricity', function () {
    $result = app(ScoringService::class)->hitung(scoringInput([
        'electricity' => '1300_plus',
    ]));

    expect($result['flags'])->toBe(['sktm_listrik_besar']);
});

test('flags a PNS father with no income', function () {
    $result = app(ScoringService::class)->hitung(scoringInput([
        'father_job' => 'pns',
        'total_income' => 0,
    ]));

    expect($result['flags'])->toBe(['pns_tanpa_penghasilan']);
});

test('flags dependents greater than family members', function () {
    $result = app(ScoringService::class)->hitung(scoringInput([
        'school_children' => 6,
    ]));

    expect($result['flags'])->toBe(['tanggungan_tidak_konsisten']);
});

test('flags an expired SKTM and gives it no document points', function () {
    $result = app(ScoringService::class)->hitung(scoringInput([
        'documents' => [
            ['type' => 'sktm', 'expired_at' => now()->subDay()->toDateString()],
            ['type' => 'kk', 'expired_at' => null],
            ['type' => 'surat_penghasilan', 'expired_at' => null],
        ],
    ]));

    expect($result['flags'])->toBe(['sktm_kedaluwarsa'])
        ->and($result['rincian']['dokumen'])->toBe([7, 15]);
});

test('does not flag a valid SKTM', function () {
    $result = app(ScoringService::class)->hitung(scoringInput([
        'documents' => [
            ['type' => 'sktm', 'expired_at' => now()->addYear()->toDateString()],
            ['type' => 'kk', 'expired_at' => null],
            ['type' => 'surat_penghasilan', 'expired_at' => null],
        ],
    ]));

    expect($result['flags'])->toBe([])
        ->and($result['rincian']['dokumen'])->toBe([15, 15]);
});

test('reads the income threshold from config', function () {
    config(['scoring.income.threshold' => 3_000_000]);

    $result = app(ScoringService::class)->hitung(scoringInput());

    expect($result['rincian']['penghasilan'])->toBe([30.8, 35])
        ->and($result['skor'])->toBe(77.8);
});

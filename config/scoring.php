<?php

return [
    'income' => [
        'max' => 35,
        'threshold' => 1_500_000,
    ],

    'dependents' => [
        'per_child' => 3,
        'max_children' => 5,
    ],

    'parent_status' => [
        'yatim_piatu' => 12,
        'yatim' => 8,
        'piatu' => 8,
        'cerai' => 6,
        'lengkap' => 0,
    ],

    'father_job' => [
        'tidak_bekerja' => 8,
        'buruh_harian' => 6,
        'informal' => 4,
        'wiraswasta' => 1,
        'pns' => 0,
    ],

    'house_status' => [
        'menumpang' => 5,
        'sewa' => 3,
        'milik' => 0,
    ],

    'building_type' => [
        'tanah_bambu' => 5,
        'semen_papan' => 3,
        'keramik_tembok' => 0,
    ],

    'electricity' => [
        'tidak_ada' => 5,
        '450' => 3,
        '900' => 2,
        '1300_plus' => 0,
    ],

    'documents' => [
        'sktm' => 8,
        'kk' => 4,
        'surat_penghasilan' => 3,
    ],

    'categories' => [
        'direkomendasikan' => 70,
        'dipertimbangkan' => 50,
    ],

    'flags' => [
        'income_multiplier' => 2,
        'high_electricity' => '1300_plus',
    ],
];

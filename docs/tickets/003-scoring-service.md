# 003 — Scoring service

- Status: pending
- Depends on: 002
- PRD: §7, §8.2, §11.1–11.2

## Goal

One pure service calculates the score, category, breakdown, and anomaly flags. Every weight, threshold, and cutoff comes from `config/scoring.php`.

## Scope

### Config

Create `config/scoring.php` containing:

- `income.max = 35` and `income.threshold = 1_500_000`.
- `dependents.per_child = 3` and `dependents.max_children = 5`.
- Point maps for `parent_status`, `father_job`, `house_status`, `building_type`, and `electricity`, with the exact values from §7.1.
- `documents` points: `sktm = 8`, `kk = 4`, `surat_penghasilan = 3`.
- Category cutoffs: `direkomendasikan = 70`, `dipertimbangkan = 50`.
- Flag settings: income multiplier `2`, high electricity value `1300_plus`.

Use the enum string values as map keys so the config stays readable and matches storage.

### Service

Create `App\Services\ScoringService` with `hitung(array $data): array`.

- Pure: no Eloquent, no database access, no side effects. The caller supplies attributes and documents.
- Input shape:

```php
[
    'total_income' => 1800000,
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
]
```

- Output shape, exactly §7.3: `skor`, `kategori`, `rincian` (each component as `[earned, max]`), and `flags`.
- Round earned component values and the total to one decimal place. Do not let rounding drift over a category cutoff: compare the rounded total with the cutoffs.
- Guard income with `max(1, family_members)` exactly as the formula states.
- Missing or malformed data is the caller's problem: the service assumes complete input. Completeness gating lives in tickets 005 and 006.
- Add PHPDoc array-shape definitions for input and output.

### Flags

Return stable machine codes; the UI maps them to Indonesian labels in ticket 007:

- `sktm_penghasilan_tinggi`: SKTM present and per-capita income > 2 × threshold.
- `sktm_listrik_besar`: SKTM present and electricity is `1300_plus`.
- `pns_tanpa_penghasilan`: father job `pns` and income 0.
- `tanggungan_tidak_konsisten`: `school_children` > `family_members`.
- `sktm_kedaluwarsa`: SKTM `expired_at` before today.

Flags never change the score.

## Out of scope

- Saving results, status transitions, and UI.
- Import validation.

## Tests

Create `tests/Unit/ScoringServiceTest.php` with Pest:

- The worked example from §7.4: total 73.6, category `direkomendasikan`, breakdown `[26.6, 35]`, `[9, 15]`, `[14, 20]`, `[9, 15]`, `[15, 15]`.
- Five cases from §11.1: very poor, poor, exactly at the 70 boundary (70.0 → `direkomendasikan`), well-off, and an anomaly case.
- One test per flag rule, including an expired SKTM and a valid SKTM.
- Assert the service reads thresholds/weights from config by overriding a config value in one test.

No database access in this test file.

## Decisions

- Service accepts plain arrays so tests need no models.
- Flags are stored as stable codes, with labels only in the presentation layer.

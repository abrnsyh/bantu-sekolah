<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ScoreResult;
use App\Models\Student;
use App\Models\User;
use App\Services\ApplicationImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function importHeaders(): array
{
    return [
        'nisn',
        'nik',
        'name',
        'class_name',
        'gender',
        'birth_date',
        'address',
        'academic_year',
        'total_income',
        'family_members',
        'school_children',
        'parent_status',
        'father_job',
        'house_status',
        'building_type',
        'electricity',
    ];
}

function validImportRow(array $overrides = []): array
{
    return array_replace([
        'nisn' => '0099999999',
        'nik' => '3201010101010001',
        'name' => 'Ahmad Fauzi',
        'class_name' => '7A',
        'gender' => 'L',
        'birth_date' => '2012-05-14',
        'address' => 'Jl. Merdeka No. 1',
        'academic_year' => '2026/2027',
        'total_income' => '1800000',
        'family_members' => '5',
        'school_children' => '3',
        'parent_status' => 'yatim',
        'father_job' => 'buruh_harian',
        'house_status' => 'sewa',
        'building_type' => 'semen_papan',
        'electricity' => '450',
    ], $overrides);
}

function writeImportCsv(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'bantu-import-');
    $handle = fopen($path, 'wb');

    fputcsv($handle, importHeaders(), ',', '"', '\\');

    foreach ($rows as $row) {
        fputcsv(
            $handle,
            array_map(fn (string $header): mixed => $row[$header] ?? '', importHeaders()),
            ',',
            '"',
            '\\',
        );
    }

    fclose($handle);

    return $path;
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir().'/bantu-import-*') as $path) {
        @unlink($path);
    }
});

test('valid CSV creates a scored application with a score row', function () {
    $user = User::factory()->operator()->create();
    $path = writeImportCsv([validImportRow()]);

    $report = app(ApplicationImporter::class)->import($path, $user->id);

    expect($report['succeeded'])->toBe(1)
        ->and($report['failed'])->toBe(0)
        ->and($report['drafts'])->toBe(0)
        ->and($report['failures'])->toBe([]);

    $application = Application::query()->sole();

    expect($application->status)->toBe(ApplicationStatus::Scored)
        ->and($application->scoreResult)->not->toBeNull()
        ->and((float) $application->scoreResult->total_score)->toBe(58.6)
        ->and(Student::query()->count())->toBe(1)
        ->and(ScoreResult::query()->count())->toBe(1);
});

test('a duplicate NIK inside the file fails only that row', function () {
    $user = User::factory()->operator()->create();
    $path = writeImportCsv([
        validImportRow(),
        validImportRow(['nisn' => '0099999998']),
    ]);

    $report = app(ApplicationImporter::class)->import($path, $user->id);

    expect($report['succeeded'])->toBe(1)
        ->and($report['failed'])->toBe(1)
        ->and($report['failures'][0]['row'])->toBe(3)
        ->and($report['failures'][0]['reason'])->toContain('NIK duplikat')
        ->and(Application::query()->count())->toBe(1);
});

test('an invalid enum fails only that row', function () {
    $user = User::factory()->operator()->create();
    $path = writeImportCsv([
        validImportRow(['parent_status' => 'tidak_valid']),
    ]);

    $report = app(ApplicationImporter::class)->import($path, $user->id);

    expect($report['succeeded'])->toBe(0)
        ->and($report['failed'])->toBe(1)
        ->and($report['failures'][0]['row'])->toBe(2)
        ->and($report['failures'][0]['reason'])->toContain('invalid')
        ->and(Application::query()->count())->toBe(0);
});

test('a missing required value creates a draft without a score row', function () {
    $user = User::factory()->operator()->create();
    $path = writeImportCsv([
        validImportRow(['total_income' => '']),
    ]);

    $report = app(ApplicationImporter::class)->import($path, $user->id);

    expect($report['succeeded'])->toBe(0)
        ->and($report['failed'])->toBe(0)
        ->and($report['drafts'])->toBe(1)
        ->and($report['draftRows'][0]['row'])->toBe(2);

    $application = Application::query()->sole();

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->scoreResult)->toBeNull()
        ->and(ScoreResult::query()->count())->toBe(0);
});

test('importing the same file twice fails the second pass on duplicates', function () {
    $user = User::factory()->operator()->create();
    $path = writeImportCsv([validImportRow()]);
    $importer = app(ApplicationImporter::class);

    $first = $importer->import($path, $user->id);
    $second = $importer->import($path, $user->id);

    expect($first['succeeded'])->toBe(1)
        ->and($second['succeeded'])->toBe(0)
        ->and($second['failed'])->toBe(1)
        ->and($second['failures'][0]['reason'])->toContain('sudah ada')
        ->and(Application::query()->count())->toBe(1)
        ->and(Student::query()->count())->toBe(1);
});

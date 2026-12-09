<?php

use App\Enums\ApplicationStatus;
use App\Enums\FatherJob;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Student;
use App\Services\ApplicationValidation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function validPortalData(array $overrides = []): array
{
    return array_replace([
        'nisn' => '0099999999',
        'nik' => '3201010101010001',
        'name' => 'Ahmad Fauzi',
        'class_name' => '7A',
        'gender' => 'L',
        'birth_date' => '2012-05-14',
        'address' => 'Jl. Merdeka No. 1',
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

test('a guest submits a complete application with documents', function () {
    Storage::fake('public');

    $this->get(route('student.create'))->assertOk();

    $response = $this->post(route('student.store'), [
        ...validPortalData(),
        'sktm' => UploadedFile::fake()->create('sktm.pdf', 500, 'application/pdf'),
        'kk' => UploadedFile::fake()->create('kk.jpg', 500, 'image/jpeg'),
        'surat_penghasilan' => UploadedFile::fake()->create('penghasilan.png', 500, 'image/png'),
    ]);

    $application = Application::sole();

    $response->assertRedirect(route('student.confirmation', $application));

    expect($application->status)->toBe(ApplicationStatus::Scored)
        ->and($application->created_by)->toBeNull()
        ->and($application->academic_year)->toBe(ApplicationValidation::currentAcademicYear())
        ->and($application->scoreResult)->not->toBeNull();

    expect($application->documents)->toHaveCount(3);

    foreach ($application->documents as $document) {
        Storage::disk('public')->assertExists($document->file_path);
        expect($document->file_path)->toStartWith('documents/');
    }

    $this->assertGuest();

    $this->get(route('student.confirmation', $application))
        ->assertOk()
        ->assertSee('#'.$application->getKey())
        ->assertSee('scored');
});

test('a fatherless application does not require a father job', function (string $parentStatus) {
    $this->post(route('student.store'), validPortalData([
        'parent_status' => $parentStatus,
        'father_job' => '',
    ]))->assertSessionHasNoErrors();

    expect(Application::sole()->father_job)->toBe(FatherJob::TidakBekerja);
})->with(['yatim', 'yatim_piatu']);

test('a non-orphan application still requires a father job', function () {
    $this->post(route('student.store'), validPortalData([
        'parent_status' => 'lengkap',
        'father_job' => '',
    ]))->assertSessionHasErrors('father_job');

    expect(Application::query()->count())->toBe(0);
});

test('invalid student data returns field errors and creates nothing', function (array $overrides, string $field) {
    $this->post(route('student.store'), validPortalData($overrides))
        ->assertSessionHasErrors($field);

    expect(Student::query()->count())->toBe(0)
        ->and(Application::query()->count())->toBe(0);
})->with([
    'invalid NIK' => [['nik' => '123'], 'nik'],
    'invalid NISN' => [['nisn' => '123'], 'nisn'],
    'invalid enum' => [['parent_status' => 'tidak_dikenal'], 'parent_status'],
    'inconsistent family counts' => [['family_members' => '2', 'school_children' => '3'], 'school_children'],
]);

test('a duplicate NIK or NISN is rejected', function (array $overrides) {
    $student = Student::factory()->create([
        'nik' => '3201010101010001',
        'nisn' => '0000000001',
    ]);

    Application::factory()->create([
        'student_id' => $student->getKey(),
        'academic_year' => ApplicationValidation::currentAcademicYear(),
    ]);

    $this->post(route('student.store'), validPortalData($overrides))
        ->assertSessionHasErrors('nik');

    expect(Application::query()->count())->toBe(1);
})->with([
    'duplicate NIK' => [['nik' => '3201010101010001', 'nisn' => '0099999999']],
    'duplicate NISN' => [['nisn' => '0000000001', 'nik' => '3201010101010002']],
]);

test('an existing student is reused for a new academic year', function () {
    $student = Student::factory()->create([
        'nik' => '3201010101010001',
        'nisn' => '0000000001',
    ]);

    Application::factory()->create([
        'student_id' => $student->getKey(),
        'academic_year' => '2020/2021',
    ]);

    $this->post(route('student.store'), validPortalData())->assertSessionHasNoErrors();

    expect(Student::query()->count())->toBe(1)
        ->and(Application::query()->count())->toBe(2);
});

test('a NIK and NISN pointing at different students is rejected', function () {
    Student::factory()->create(['nik' => '3201010101010001', 'nisn' => '0000000001']);
    Student::factory()->create(['nik' => '3201010101010002', 'nisn' => '0099999999']);

    $this->post(route('student.store'), validPortalData())
        ->assertSessionHasErrors('nik');

    expect(Application::query()->count())->toBe(0);
});

test('a second application for the same student and academic year is rejected', function () {
    $data = validPortalData();

    $this->post(route('student.store'), $data)->assertSessionHasNoErrors();

    $this->post(route('student.store'), $data)
        ->assertSessionHasErrors('nik');

    expect(Application::query()->count())->toBe(1);
});

test('a disallowed upload type is rejected', function () {
    Storage::fake('public');

    $this->post(route('student.store'), [
        ...validPortalData(),
        'sktm' => UploadedFile::fake()->create('sktm.txt', 100, 'text/plain'),
    ])->assertSessionHasErrors('sktm');

    expect(Application::query()->count())->toBe(0)
        ->and(Document::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('documents'))->toBe([]);
});

test('the honeypot field rejects a filled value', function () {
    $this->post(route('student.store'), validPortalData(['website' => 'https://spam.test']))
        ->assertSessionHasErrors('website');

    expect(Application::query()->count())->toBe(0);
});

test('a guest submission writes an audit row with a null user', function () {
    Storage::fake('public');

    $this->post(route('student.store'), validPortalData());

    $application = Application::sole();

    $log = AuditLog::query()
        ->where('application_id', $application->getKey())
        ->where('action', 'created')
        ->sole();

    expect($log->user_id)->toBeNull();
});

test('the portal store route is throttled to five requests per minute', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('student.store'), validPortalData(['nik' => '123']))
            ->assertSessionHasErrors('nik');
    }

    $this->post(route('student.store'), validPortalData(['nik' => '123']))
        ->assertTooManyRequests();
});

<?php

use App\Enums\Eligibility;
use App\Models\Application;
use App\Models\FinalDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a guest can open the status lookup page', function () {
    $this->get(route('student.status'))
        ->assertOk()
        ->assertSee('Cek Status Pengajuan')
        ->assertSee('Nomor Pengajuan');
});

test('a decided application shows progress and the eligibility stamp', function (
    Eligibility $decision,
    string $stamp,
    string $description,
) {
    $application = Application::factory()->decided()->create();

    FinalDecision::factory()->create([
        'application_id' => $application->getKey(),
        'decision' => $decision,
    ]);

    $this->get(route('student.status', ['application_id' => $application->getKey()]))
        ->assertOk()
        ->assertSee('#'.$application->getKey())
        ->assertSee('Diputuskan')
        ->assertSee($stamp)
        ->assertSee($description);
})->with([
    'eligible' => [Eligibility::Layak, 'LAYAK', 'Pemohon dinyatakan layak menerima bantuan.'],
    'not eligible' => [Eligibility::TidakLayak, 'TIDAK LAYAK', 'Pemohon dinyatakan tidak layak menerima bantuan.'],
]);

test('a survey pending application shows the waiting narrative', function () {
    $application = Application::factory()->surveyPending()->create();

    $this->get(route('student.status', ['application_id' => $application->getKey()]))
        ->assertOk()
        ->assertSee('Menunggu survei rumah')
        ->assertSee('Survei rumah');
});

test('an unknown or invalid application id returns a field error', function (string $value) {
    $this->get(route('student.status', ['application_id' => $value]))
        ->assertSessionHasErrors('application_id');
})->with([
    'non numeric' => ['abc'],
    'unknown id' => ['999999'],
]);

test('the status result hides personal data and documents', function () {
    $application = Application::factory()->decided()->create();

    FinalDecision::factory()->create([
        'application_id' => $application->getKey(),
        'decision' => Eligibility::Layak,
    ]);

    $application->load('student');

    $this->get(route('student.status', ['application_id' => $application->getKey()]))
        ->assertOk()
        ->assertDontSee($application->student->nik)
        ->assertDontSee($application->student->address)
        ->assertDontSee('documents/');
});

test('the status lookup is throttled to ten requests per minute', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77']);

    foreach (range(1, 10) as $attempt) {
        $this->get(route('student.status'))->assertOk();
    }

    $this->get(route('student.status'))->assertTooManyRequests();
});

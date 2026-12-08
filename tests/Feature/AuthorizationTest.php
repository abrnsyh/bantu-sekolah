<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an operator cannot access restricted workflow pages', function () {
    $operator = User::factory()->operator()->create();

    $this->actingAs($operator)
        ->get(route('filament.admin.pages.final-decision-queue'))
        ->assertForbidden();

    $this->actingAs($operator)
        ->get(route('filament.admin.pages.assessor-queue'))
        ->assertForbidden();

    $this->actingAs($operator)
        ->get(route('filament.admin.pages.survey-queue'))
        ->assertForbidden();

    $this->actingAs($operator)
        ->get(route('filament.admin.resources.audit-logs.index'))
        ->assertForbidden();
});

test('an assessor cannot access the audit log', function () {
    $assessor = User::factory()->asesor()->create();

    $this->actingAs($assessor)
        ->get(route('filament.admin.resources.audit-logs.index'))
        ->assertForbidden();
});

test('an admin can access the workflow pages', function (string $route) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route($route))
        ->assertOk();
})->with([
    'applications' => ['filament.admin.resources.applications.index'],
    'students' => ['filament.admin.resources.students.index'],
    'assessor queue' => ['filament.admin.pages.assessor-queue'],
    'survey queue' => ['filament.admin.pages.survey-queue'],
    'final decision queue' => ['filament.admin.pages.final-decision-queue'],
    'audit log' => ['filament.admin.resources.audit-logs.index'],
]);

<?php

namespace App\Services;

use App\Enums\BuildingType;
use App\Enums\Electricity;
use App\Enums\FatherJob;
use App\Enums\HouseStatus;
use App\Enums\ParentStatus;
use App\Models\Application;
use Illuminate\Validation\Rule;

final class ApplicationValidation
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function studentRules(): array
    {
        return [
            'nisn' => ['required', 'digits:10', Rule::unique('students', 'nisn')],
            'nik' => ['required', 'digits:16', Rule::unique('students', 'nik')],
            'name' => ['required', 'string', 'max:255'],
            'class_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_date' => ['required', 'date'],
            'address' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function applicationRules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'academic_year' => ['required', 'string', 'max:20'],
            'total_income' => ['nullable', 'integer', 'min:0'],
            'family_members' => ['nullable', 'integer', 'min:1'],
            'school_children' => ['nullable', 'integer', 'min:1'],
            'parent_status' => ['nullable', Rule::enum(ParentStatus::class)],
            'father_job' => ['nullable', Rule::enum(FatherJob::class)],
            'house_status' => ['nullable', Rule::enum(HouseStatus::class)],
            'building_type' => ['nullable', Rule::enum(BuildingType::class)],
            'electricity' => ['nullable', Rule::enum(Electricity::class)],
        ];
    }

    public static function applicationExists(int $studentId, string $academicYear, ?int $ignoreId = null): bool
    {
        return Application::query()
            ->where('student_id', $studentId)
            ->where('academic_year', $academicYear)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public static function isComplete(Application $application): bool
    {
        $student = $application->student;

        if ($student === null) {
            return false;
        }

        foreach (['nisn', 'nik', 'name', 'class_name', 'gender', 'birth_date', 'address'] as $field) {
            if (blank($student->{$field})) {
                return false;
            }
        }

        if (blank($application->academic_year)) {
            return false;
        }

        if ($application->total_income === null || $application->total_income < 0) {
            return false;
        }

        $familyMembers = $application->family_members;
        $schoolChildren = $application->school_children;

        if ($familyMembers === null || $familyMembers < 1) {
            return false;
        }

        if ($schoolChildren === null || $schoolChildren < 1 || $schoolChildren > $familyMembers) {
            return false;
        }

        foreach (['parent_status', 'father_job', 'house_status', 'building_type', 'electricity'] as $field) {
            if ($application->{$field} === null) {
                return false;
            }
        }

        return true;
    }
}

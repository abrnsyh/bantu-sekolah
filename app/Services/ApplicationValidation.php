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
    public static function studentFormatRules(): array
    {
        return [
            'nisn' => ['required', 'digits:10'],
            'nik' => ['required', 'digits:16'],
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
    public static function studentRules(): array
    {
        $rules = self::studentFormatRules();
        $rules['nisn'][] = Rule::unique('students', 'nisn');
        $rules['nik'][] = Rule::unique('students', 'nik');

        return $rules;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function applicationFieldRules(): array
    {
        return [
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

    /**
     * @return array<string, list<mixed>>
     */
    public static function applicationRules(): array
    {
        return array_merge([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'academic_year' => ['required', 'string', 'max:20'],
        ], self::applicationFieldRules());
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function importRules(): array
    {
        return array_merge(
            self::studentFormatRules(),
            ['academic_year' => ['required', 'string', 'max:20']],
            self::applicationFieldRules(),
        );
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function portalRules(): array
    {
        $rules = self::studentFormatRules();

        foreach (self::applicationFieldRules() as $field => $fieldRules) {
            $rules[$field] = array_map(
                fn (mixed $rule): mixed => $rule === 'nullable' ? 'required' : $rule,
                $fieldRules,
            );
        }

        return $rules;
    }

    public static function currentAcademicYear(): string
    {
        $year = (int) now()->format('Y');

        return (int) now()->format('n') >= 7
            ? $year.'/'.($year + 1)
            : ($year - 1).'/'.$year;
    }

    public static function fatherJobIsRequired(?string $parentStatus): bool
    {
        return ! in_array($parentStatus, [ParentStatus::Yatim->value, ParentStatus::YatimPiatu->value], true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function schoolChildrenExceedsFamilyMembers(array $data): bool
    {
        $familyMembers = $data['family_members'] ?? null;
        $schoolChildren = $data['school_children'] ?? null;

        return filled($familyMembers)
            && filled($schoolChildren)
            && ((int) $schoolChildren > (int) $familyMembers);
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

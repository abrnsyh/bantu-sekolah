<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\FatherJob;
use App\Http\Requests\StudentApplicationRequest;
use App\Models\Application;
use App\Models\Document;
use App\Models\Student;
use App\Services\ApplicationValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentApplicationController extends Controller
{
    public function create(): View
    {
        return view('student.create');
    }

    public function store(StudentApplicationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $academicYear = ApplicationValidation::currentAcademicYear();

        $application = DB::transaction(function () use ($data, $request, $academicYear): Application {
            $student = $this->resolveStudent($data);

            if (ApplicationValidation::applicationExists($student->getKey(), $academicYear)) {
                throw ValidationException::withMessages([
                    'nik' => 'Siswa sudah memiliki aplikasi pada tahun ajaran ini.',
                ]);
            }

            $application = Application::create([
                'student_id' => $student->getKey(),
                'created_by' => null,
                'academic_year' => $academicYear,
                'total_income' => $data['total_income'],
                'family_members' => $data['family_members'],
                'school_children' => $data['school_children'],
                'parent_status' => $data['parent_status'],
                'father_job' => ApplicationValidation::fatherJobIsRequired($data['parent_status'])
                    ? $data['father_job']
                    : FatherJob::TidakBekerja->value,
                'house_status' => $data['house_status'],
                'building_type' => $data['building_type'],
                'electricity' => $data['electricity'],
            ]);

            foreach (DocumentType::cases() as $type) {
                if (! $request->hasFile($type->value)) {
                    continue;
                }

                Document::create([
                    'application_id' => $application->getKey(),
                    'type' => $type,
                    'file_path' => $request->file($type->value)->store('documents', 'public'),
                ]);
            }

            return $application;
        });

        return redirect()->route('student.confirmation', $application);
    }

    public function confirmation(Application $application): View
    {
        return view('student.confirmation', ['application' => $application]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveStudent(array $data): Student
    {
        $byNik = Student::query()->where('nik', $data['nik'])->first();
        $byNisn = Student::query()->where('nisn', $data['nisn'])->first();

        if ($byNik !== null && $byNisn !== null && ! $byNik->is($byNisn)) {
            throw ValidationException::withMessages([
                'nik' => 'NIK dan NISN menunjuk ke siswa yang berbeda.',
            ]);
        }

        return $byNik ?? $byNisn ?? Student::create([
            'nisn' => $data['nisn'],
            'nik' => $data['nik'],
            'name' => $data['name'],
            'class_name' => $data['class_name'],
            'gender' => $data['gender'],
            'birth_date' => $data['birth_date'],
            'address' => $data['address'],
        ]);
    }
}

<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

final class ApplicationImporter
{
    private const HEADERS = [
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

    /**
     * @return array{
     *     succeeded: int,
     *     failed: int,
     *     drafts: int,
     *     failures: list<array{row: int, reason: string}>,
     *     draftRows: list<array{row: int, reason: string}>
     * }
     */
    public function import(string $path, int $userId): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new InvalidArgumentException('File CSV tidak dapat dibaca.');
        }

        $report = [
            'succeeded' => 0,
            'failed' => 0,
            'drafts' => 0,
            'failures' => [],
            'draftRows' => [],
        ];

        try {
            $header = fgetcsv($handle, null, ',', '"', '\\');

            if ($header === false) {
                throw new InvalidArgumentException('File CSV kosong.');
            }

            $header = array_map(fn (mixed $value): string => trim((string) $value), $header);
            $header[0] = ltrim($header[0], "\xEF\xBB\xBF");

            $missingHeaders = array_diff(self::HEADERS, $header);

            if ($missingHeaders !== []) {
                throw new InvalidArgumentException('Kolom CSV tidak lengkap: '.implode(', ', $missingHeaders));
            }

            $headerIndexes = array_flip($header);
            $seenNik = [];
            $seenNisn = [];
            $rowNumber = 1;

            while (($values = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
                $rowNumber++;

                if ($this->isEmptyRow($values)) {
                    continue;
                }

                $row = [];

                foreach (self::HEADERS as $column) {
                    $value = $values[$headerIndexes[$column]] ?? null;
                    $value = is_string($value) ? trim($value) : $value;
                    $row[$column] = $value === '' ? null : $value;
                }

                try {
                    if (filled($row['nik']) && isset($seenNik[$row['nik']])) {
                        throw ValidationException::withMessages(['nik' => 'NIK duplikat di dalam file.']);
                    }

                    if (filled($row['nisn']) && isset($seenNisn[$row['nisn']])) {
                        throw ValidationException::withMessages(['nisn' => 'NISN duplikat di dalam file.']);
                    }

                    $draftReason = DB::transaction(fn (): ?string => $this->importRow($row, $userId));

                    $seenNik[$row['nik']] = true;
                    $seenNisn[$row['nisn']] = true;

                    if ($draftReason === null) {
                        $report['succeeded']++;
                    } else {
                        $report['drafts']++;
                        $report['draftRows'][] = [
                            'row' => $rowNumber,
                            'reason' => $draftReason,
                        ];
                    }
                } catch (ValidationException $exception) {
                    $report['failed']++;
                    $report['failures'][] = [
                        'row' => $rowNumber,
                        'reason' => collect($exception->errors())->flatten()->implode(' '),
                    ];
                } catch (QueryException $exception) {
                    report($exception);

                    $report['failed']++;
                    $report['failures'][] = [
                        'row' => $rowNumber,
                        'reason' => 'Data tidak dapat disimpan karena duplikat atau nilai tidak valid.',
                    ];
                } catch (Throwable $exception) {
                    report($exception);

                    $report['failed']++;
                    $report['failures'][] = [
                        'row' => $rowNumber,
                        'reason' => 'Baris gagal diproses.',
                    ];
                }
            }
        } finally {
            fclose($handle);
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importRow(array $row, int $userId): ?string
    {
        Validator::make($row, ApplicationValidation::importRules())->validate();

        if (ApplicationValidation::schoolChildrenExceedsFamilyMembers($row)) {
            throw ValidationException::withMessages([
                'school_children' => 'Jumlah anak sekolah tidak boleh melebihi jumlah anggota keluarga.',
            ]);
        }

        $byNik = Student::query()->where('nik', $row['nik'])->first();
        $byNisn = Student::query()->where('nisn', $row['nisn'])->first();

        if ($byNik !== null && $byNisn !== null && ! $byNik->is($byNisn)) {
            throw ValidationException::withMessages([
                'nik' => 'NIK dan NISN menunjuk ke siswa yang berbeda.',
            ]);
        }

        $student = $byNik ?? $byNisn;

        if ($student === null) {
            $student = Student::create([
                'nisn' => $row['nisn'],
                'nik' => $row['nik'],
                'name' => $row['name'],
                'class_name' => $row['class_name'],
                'gender' => $row['gender'],
                'birth_date' => $row['birth_date'],
                'address' => $row['address'],
            ]);
        }

        if (ApplicationValidation::applicationExists($student->getKey(), $row['academic_year'])) {
            throw ValidationException::withMessages([
                'academic_year' => 'Aplikasi untuk siswa dan tahun ajaran ini sudah ada.',
            ]);
        }

        $application = Application::create([
            'student_id' => $student->getKey(),
            'created_by' => $userId,
            'academic_year' => $row['academic_year'],
            'total_income' => $row['total_income'],
            'family_members' => $row['family_members'],
            'school_children' => $row['school_children'],
            'parent_status' => $row['parent_status'],
            'father_job' => $row['father_job'],
            'house_status' => $row['house_status'],
            'building_type' => $row['building_type'],
            'electricity' => $row['electricity'],
        ]);

        if ($application->status !== ApplicationStatus::Draft) {
            return null;
        }

        $missingFields = collect([
            'total_income',
            'family_members',
            'school_children',
            'parent_status',
            'father_job',
            'house_status',
            'building_type',
            'electricity',
        ])->filter(fn (string $field): bool => blank($application->{$field}))->implode(', ');

        return $missingFields === ''
            ? 'Data belum lengkap; disimpan sebagai draft.'
            : 'Data belum lengkap ('.$missingFields.'); disimpan sebagai draft.';
    }

    /**
     * @param  list<mixed>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if (filled($value)) {
                return false;
            }
        }

        return true;
    }
}

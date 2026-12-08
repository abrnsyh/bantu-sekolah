<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\AssessmentDecision;
use App\Enums\BuildingType;
use App\Enums\DocumentType;
use App\Enums\Electricity;
use App\Enums\Eligibility;
use App\Enums\FatherJob;
use App\Enums\HouseStatus;
use App\Enums\ParentStatus;
use App\Enums\ScoreCategory;
use App\Enums\SurveyResult;
use App\Services\ScoringService;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    private const STUDENT_COUNT = 1100;

    private const DRAFT_COUNT = 30;

    private const ASSESSED_COUNT = 15;

    private const SURVEY_PENDING_COUNT = 20;

    private const SURVEYED_COUNT = 15;

    private const DECIDED_COUNT = 15;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $password = Hash::make('password');

        $operatorId = DB::table('users')->insertGetId([
            'name' => 'Operator Sekolah',
            'email' => 'operator@sibantu.test',
            'password' => $password,
            'role' => 'operator',
            'created_at' => $now->format('Y-m-d H:i:s'),
            'updated_at' => $now->format('Y-m-d H:i:s'),
        ]);

        $assessorId = DB::table('users')->insertGetId([
            'name' => 'Asesor',
            'email' => 'asesor@sibantu.test',
            'password' => $password,
            'role' => 'asesor',
            'created_at' => $now->format('Y-m-d H:i:s'),
            'updated_at' => $now->format('Y-m-d H:i:s'),
        ]);

        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin',
            'email' => 'admin@sibantu.test',
            'password' => $password,
            'role' => 'admin',
            'created_at' => $now->format('Y-m-d H:i:s'),
            'updated_at' => $now->format('Y-m-d H:i:s'),
        ]);

        $faker = fake('id_ID');
        $scoringService = app(ScoringService::class);
        $academicYear = $this->academicYear();
        $documentPath = $this->placeholderDocumentPath();

        $students = [];
        $applications = [];
        $documents = [];
        $scoreResults = [];
        $assessments = [];
        $homeSurveys = [];
        $finalDecisions = [];

        for ($index = 0; $index < self::STUDENT_COUNT; $index++) {
            $id = $index + 1;
            $profile = $this->profileFor($index);
            $attributes = $this->profileAttributes($faker, $profile);
            $status = $this->statusFor($index);

            $submittedAt = $now->copy()
                ->subDays($faker->numberBetween(0, 120))
                ->subMinutes($faker->numberBetween(0, 1440))
                ->format('Y-m-d H:i:s');

            $student = [
                'id' => $id,
                'nisn' => $faker->unique()->numerify('##########'),
                'nik' => $faker->unique()->numerify('################'),
                'name' => $faker->name(),
                'class_name' => $faker->randomElement(['7A', '7B', '7C', '8A', '8B', '8C', '9A', '9B', '9C']),
                'gender' => $faker->randomElement(['L', 'P']),
                'birth_date' => $faker->dateTimeBetween('-18 years', '-12 years')->format('Y-m-d'),
                'address' => str_replace(["\r", "\n"], ' ', $faker->address()),
            ];

            $application = [
                'id' => $id,
                'student_id' => $id,
                'created_by' => $operatorId,
                'academic_year' => $academicYear,
                'status' => $status->value,
                'total_income' => $attributes['total_income'],
                'family_members' => $attributes['family_members'],
                'school_children' => $attributes['school_children'],
                'parent_status' => $attributes['parent_status'],
                'father_job' => $attributes['father_job'],
                'house_status' => $attributes['house_status'],
                'building_type' => $attributes['building_type'],
                'electricity' => $attributes['electricity'],
                'submitted_at' => $submittedAt,
            ];

            $applicationDocuments = $attributes['documents'];

            if ($status === ApplicationStatus::Draft) {
                $student['address'] = '';
                $applicationDocuments = [];
            }

            [$application, $applicationDocuments] = $this->applyInjectedProblem(
                $index,
                $application,
                $applicationDocuments,
                $now,
            );

            $students[] = $student;
            $applications[] = $application;

            foreach ($applicationDocuments as $document) {
                $documents[] = [
                    'application_id' => $id,
                    'type' => $document['type'],
                    'file_path' => $documentPath,
                    'expired_at' => $document['expired_at'],
                ];
            }

            if ($status === ApplicationStatus::Draft) {
                continue;
            }

            $result = $scoringService->hitung([
                'total_income' => $application['total_income'],
                'family_members' => $application['family_members'],
                'school_children' => $application['school_children'],
                'parent_status' => $application['parent_status'],
                'father_job' => $application['father_job'],
                'house_status' => $application['house_status'],
                'building_type' => $application['building_type'],
                'electricity' => $application['electricity'],
                'documents' => $applicationDocuments,
            ]);

            $scoreResults[] = [
                'application_id' => $id,
                'total_score' => $result['skor'],
                'category' => $result['kategori'],
                'breakdown' => json_encode($result['rincian']),
                'flags' => json_encode($result['flags']),
                'scored_at' => $submittedAt,
            ];

            if (in_array($status, [ApplicationStatus::Assessed, ApplicationStatus::SurveyPending, ApplicationStatus::Surveyed, ApplicationStatus::Decided], true)) {
                $decision = $status === ApplicationStatus::Assessed
                    ? AssessmentDecision::Tolak
                    : AssessmentDecision::LanjutSurvei;

                $isOverride = match ($status) {
                    ApplicationStatus::Assessed => $result['kategori'] === ScoreCategory::Direkomendasikan->value,
                    ApplicationStatus::SurveyPending,
                    ApplicationStatus::Surveyed,
                    ApplicationStatus::Decided => $result['kategori'] === ScoreCategory::Tidak->value,
                    default => false,
                };

                $assessments[] = [
                    'application_id' => $id,
                    'assessor_id' => $assessorId,
                    'decision' => $decision->value,
                    'notes' => $decision === AssessmentDecision::Tolak
                        ? 'Ditolak: data keluarga tidak sesuai dengan kondisi sebenarnya.'
                        : 'Lanjut survei rumah untuk verifikasi data.',
                    'is_override' => $isOverride,
                ];
            }

            $surveyResult = null;

            if (in_array($status, [ApplicationStatus::Surveyed, ApplicationStatus::Decided], true)) {
                $surveyResult = $faker->boolean(85) ? SurveyResult::Sesuai : SurveyResult::TidakSesuai;

                $homeSurveys[] = [
                    'application_id' => $id,
                    'surveyor_id' => $assessorId,
                    'checklist' => json_encode([
                        'rumah_sesuai_data' => $faker->boolean(80),
                        'barang_rumah_tangga' => $faker->boolean(70),
                        'kendaraan' => $faker->boolean(60),
                        'kondisi_ekonomi_sesuai_sktm' => $surveyResult === SurveyResult::Sesuai,
                        'hasil_wawancara' => $surveyResult === SurveyResult::Sesuai,
                    ]),
                    'result' => $surveyResult->value,
                    'notes' => $surveyResult === SurveyResult::Sesuai
                        ? 'Kondisi rumah sesuai dengan data yang dilaporkan.'
                        : 'Kondisi rumah tidak sesuai dengan data yang dilaporkan.',
                    'surveyed_at' => $now->copy()->subDays($faker->numberBetween(1, 30))->format('Y-m-d H:i:s'),
                ];
            }

            if ($status === ApplicationStatus::Decided) {
                $finalDecisions[] = [
                    'application_id' => $id,
                    'decided_by' => $adminId,
                    'decision' => ($surveyResult === SurveyResult::Sesuai ? Eligibility::Layak : Eligibility::TidakLayak)->value,
                    'notes' => $surveyResult === SurveyResult::Sesuai
                        ? 'Layak menerima bantuan.'
                        : 'Tidak layak menerima bantuan.',
                    'decided_at' => $now->copy()->subDays($faker->numberBetween(1, 10))->format('Y-m-d H:i:s'),
                ];
            }
        }

        $this->insertChunks('students', $students);
        $this->insertChunks('applications', $applications);
        $this->insertChunks('documents', $documents);
        $this->insertChunks('score_results', $scoreResults);
        $this->insertChunks('assessments', $assessments);
        $this->insertChunks('home_surveys', $homeSurveys);
        $this->insertChunks('final_decisions', $finalDecisions);
    }

    private function academicYear(): string
    {
        $year = (int) now()->format('Y');

        return (int) now()->format('n') >= 7
            ? $year.'/'.($year + 1)
            : ($year - 1).'/'.$year;
    }

    private function profileFor(int $index): string
    {
        $bucket = $index % 20;

        return match (true) {
            $bucket < 5 => 'very_poor',
            $bucket < 11 => 'poor',
            $bucket < 17 => 'middle',
            default => 'well_off',
        };
    }

    /**
     * @return array{
     *     total_income: int,
     *     family_members: int,
     *     school_children: int,
     *     parent_status: string,
     *     father_job: string,
     *     house_status: string,
     *     building_type: string,
     *     electricity: string,
     *     documents: list<array{type: string, expired_at: string|null}>
     * }
     */
    private function profileAttributes(Generator $faker, string $profile): array
    {
        $familyMembers = match ($profile) {
            'very_poor' => $faker->numberBetween(5, 7),
            'poor' => $faker->numberBetween(4, 6),
            'middle' => $faker->numberBetween(3, 5),
            'well_off' => $faker->numberBetween(3, 4),
        };

        $schoolChildren = match ($profile) {
            'very_poor' => $faker->numberBetween(3, min(5, $familyMembers)),
            'poor' => $faker->numberBetween(2, min(4, $familyMembers)),
            'middle' => $faker->numberBetween(1, min(3, $familyMembers)),
            'well_off' => $faker->numberBetween(1, min(2, $familyMembers)),
        };

        $documents = match ($profile) {
            'very_poor' => $this->documentSet([
                DocumentType::Sktm,
                DocumentType::Kk,
                DocumentType::SuratPenghasilan,
            ]),
            'poor' => $this->documentSet([
                DocumentType::Sktm,
                DocumentType::Kk,
            ]),
            'middle' => $this->documentSet([
                DocumentType::Kk,
                DocumentType::SuratPenghasilan,
            ]),
            'well_off' => $faker->boolean(40) ? $this->documentSet([DocumentType::Kk]) : [],
        };

        return [
            'total_income' => match ($profile) {
                'very_poor' => $faker->numberBetween(300_000, 900_000),
                'poor' => $faker->numberBetween(1_200_000, 2_500_000),
                'middle' => $faker->numberBetween(2_500_000, 4_500_000),
                'well_off' => $faker->numberBetween(6_000_000, 12_000_000),
            },
            'family_members' => $familyMembers,
            'school_children' => $schoolChildren,
            'parent_status' => match ($profile) {
                'very_poor' => $faker->randomElement([
                    ParentStatus::YatimPiatu->value,
                    ParentStatus::Yatim->value,
                    ParentStatus::Piatu->value,
                    ParentStatus::Cerai->value,
                ]),
                'poor' => $faker->randomElement([
                    ParentStatus::Yatim->value,
                    ParentStatus::Piatu->value,
                    ParentStatus::Cerai->value,
                    ParentStatus::Lengkap->value,
                ]),
                'middle' => $faker->randomElement([
                    ParentStatus::Lengkap->value,
                    ParentStatus::Cerai->value,
                ]),
                'well_off' => ParentStatus::Lengkap->value,
            },
            'father_job' => match ($profile) {
                'very_poor' => $faker->randomElement([
                    FatherJob::TidakBekerja->value,
                    FatherJob::BuruhHarian->value,
                    FatherJob::Informal->value,
                ]),
                'poor' => $faker->randomElement([
                    FatherJob::BuruhHarian->value,
                    FatherJob::Informal->value,
                    FatherJob::Wiraswasta->value,
                ]),
                'middle' => $faker->randomElement([
                    FatherJob::Informal->value,
                    FatherJob::Wiraswasta->value,
                    FatherJob::Pns->value,
                ]),
                'well_off' => $faker->randomElement([
                    FatherJob::Wiraswasta->value,
                    FatherJob::Pns->value,
                ]),
            },
            'house_status' => match ($profile) {
                'very_poor' => $faker->randomElement([
                    HouseStatus::Menumpang->value,
                    HouseStatus::Sewa->value,
                ]),
                'poor' => $faker->randomElement([
                    HouseStatus::Sewa->value,
                    HouseStatus::Milik->value,
                ]),
                'middle' => $faker->randomElement([
                    HouseStatus::Milik->value,
                    HouseStatus::Sewa->value,
                ]),
                'well_off' => HouseStatus::Milik->value,
            },
            'building_type' => match ($profile) {
                'very_poor' => $faker->randomElement([
                    BuildingType::TanahBambu->value,
                    BuildingType::SemenPapan->value,
                ]),
                'poor' => $faker->randomElement([
                    BuildingType::TanahBambu->value,
                    BuildingType::SemenPapan->value,
                ]),
                'middle' => $faker->randomElement([
                    BuildingType::SemenPapan->value,
                    BuildingType::KeramikTembok->value,
                ]),
                'well_off' => BuildingType::KeramikTembok->value,
            },
            'electricity' => match ($profile) {
                'very_poor' => $faker->randomElement([
                    Electricity::TidakAda->value,
                    Electricity::VA450->value,
                ]),
                'poor' => $faker->randomElement([
                    Electricity::VA450->value,
                    Electricity::VA900->value,
                ]),
                'middle' => $faker->randomElement([
                    Electricity::VA900->value,
                    Electricity::VA1300Plus->value,
                ]),
                'well_off' => Electricity::VA1300Plus->value,
            },
            'documents' => $documents,
        ];
    }

    private function statusFor(int $index): ApplicationStatus
    {
        $assessedEnd = self::DRAFT_COUNT + self::ASSESSED_COUNT;
        $surveyPendingEnd = $assessedEnd + self::SURVEY_PENDING_COUNT;
        $surveyedEnd = $surveyPendingEnd + self::SURVEYED_COUNT;
        $decidedEnd = $surveyedEnd + self::DECIDED_COUNT;

        return match (true) {
            $index < self::DRAFT_COUNT => ApplicationStatus::Draft,
            $index < $assessedEnd => ApplicationStatus::Assessed,
            $index < $surveyPendingEnd => ApplicationStatus::SurveyPending,
            $index < $surveyedEnd => ApplicationStatus::Surveyed,
            $index < $decidedEnd => ApplicationStatus::Decided,
            default => ApplicationStatus::Scored,
        };
    }

    /**
     * @param  list<DocumentType>  $types
     * @return list<array{type: string, expired_at: string|null}>
     */
    private function documentSet(array $types): array
    {
        return array_map(
            fn (DocumentType $type): array => [
                'type' => $type->value,
                'expired_at' => null,
            ],
            $types,
        );
    }

    /**
     * @param  array<string, mixed>  $application
     * @param  list<array{type: string, expired_at: string|null}>  $documents
     * @return array{0: array<string, mixed>, 1: list<array{type: string, expired_at: string|null}>}
     */
    private function applyInjectedProblem(
        int $index,
        array $application,
        array $documents,
        Carbon $now,
    ): array {
        $problemStart = 200;

        if ($index >= $problemStart && $index < $problemStart + 4) {
            $application['total_income'] = 15_000_000;
            $application['family_members'] = 3;
            $application['school_children'] = 3;
            $documents = $this->documentSet([
                DocumentType::Sktm,
                DocumentType::Kk,
            ]);
        }

        if ($index >= $problemStart + 4 && $index < $problemStart + 8) {
            $application['electricity'] = Electricity::VA1300Plus->value;
            $documents = $this->documentSet([
                DocumentType::Sktm,
                DocumentType::Kk,
            ]);
        }

        if ($index >= $problemStart + 8 && $index < $problemStart + 12) {
            $application['total_income'] = 0;
            $application['father_job'] = FatherJob::Pns->value;
            $documents = $this->documentSet([DocumentType::Kk]);
        }

        if ($index >= $problemStart + 12 && $index < $problemStart + 16) {
            $documents = [
                [
                    'type' => DocumentType::Sktm->value,
                    'expired_at' => $now->copy()->subDays(30)->toDateString(),
                ],
                [
                    'type' => DocumentType::Kk->value,
                    'expired_at' => null,
                ],
            ];
        }

        return [$application, $documents];
    }

    private function placeholderDocumentPath(): string
    {
        $directory = storage_path('app/public/documents');
        $path = $directory.'/placeholder.pdf';

        File::ensureDirectoryExists($directory);

        if (! File::exists($path)) {
            File::put($path, <<<'PDF'
%PDF-1.4
1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj
2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj
trailer << /Root 1 0 R >>
%%EOF
PDF);
        }

        return 'documents/placeholder.pdf';
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertChunks(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}

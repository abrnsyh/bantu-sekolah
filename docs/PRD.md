# PRD: Bantu Sekolah — Pre-screening for Educational Financial Aid Applications

| | |
|---|---|
| Version | 2.0 |
| Date | 2026-12-08 |
| Supersedes | `docs/archived/PRD-v1.md` |

> Version 2 adds student self-submission through a public portal. Every other requirement from version 1 is unchanged unless this document says otherwise.
>
> This document is a specification for a coding agent. Build the application exactly as described. If anything is ambiguous, choose the simplest option and record it under "Assumptions and Technical Decisions" in the README.

## Changelog from version 1

- Students now submit their own data and documents through a public, unauthenticated form at `/daftar`.
- `applications.created_by` becomes nullable; `null` means the student portal created the row.
- `audit_logs.user_id` becomes nullable; `null` means an unauthenticated submission.
- New controller, routes, and Blade views outside the Filament panel.
- New validation, rate limiting, upload rules, tests, and acceptance criteria for the portal.

## 1. Context

A school with more than 1,000 students runs a financial aid program for students in need. The process is still manual:

1. Students gather their personal data and supporting documents (including an SKTM, a certificate of poverty / "Surat Keterangan Tidak Mampu") and hand them to a school operator.
2. The operator checks the data and documents.
3. The operator types each student into Microsoft Excel.
4. An assessor reviews and scores each application manually.
5. Recommended students move on to a home survey.
6. Based on the survey results, the school decides eligibility.

Problems: slow, labor-intensive, prone to data-entry errors, and inconsistent scoring between assessors.

This is a take-home test for a Software Engineer position with a 24-hour deadline. Evaluation priorities: solution quality, data-processing correctness, and implementation simplicity. Not feature count, and not production readiness.

## 2. Goals

- Let students submit their own application data and documents without staff retyping it.
- Automate administration, data processing, and the initial assessment before the home survey.
- Make scoring consistent, transparent, and explainable.
- Reduce input errors through validation and bulk import.
- Automatically produce the list of students recommended for a home survey.

### Non-goals (deliberately NOT built)

AI/LLM/ML, document OCR, external document verification, DTKS integration (Indonesia's national social welfare database), microservices, public server deployment, WhatsApp/email notifications, complex analytics dashboards, multi-tenancy, multi-language support, student accounts, student login, and application tracking beyond the on-screen confirmation. All of these only get a mention in the README under "Future Development".

## 3. Users and Roles

| Role | Permissions |
|---|---|
| `operator` | Enter applications (form and CSV import), review and correct student-submitted applications, upload documents (simulated), view scores and flags |
| `asesor` (assessor) | View the score-ordered queue, approve or override with notes, fill in home survey results |
| `admin` (principal) | Everything an assessor can do, plus final decisions, user management, and the audit log |
| student (public, unauthenticated) | Submit one application per academic year with documents through `/daftar`. No account, no login, no access to other students' data |

Staff authentication uses the framework's built-in mechanism. Email and password login only, no public registration. The student portal is a separate public route outside the panel and requires no account.

## 4. Tech Stack (mandatory)

- **Laravel**, latest stable version, with a compatible **PHP** version
- **Filament** (latest compatible version) for the admin panel, CRUD, tables, filters, import, and roles
- **SQLite** as the database (single file, no extra installation)
- **Pest or PHPUnit** for tests
- **Faker** for seeders

Rationale: cheapest and fastest option. Filament generates CRUD UI, tables, and import in a matter of hours. SQLite means `php artisan migrate --seed` is enough to run a demo.

Constraints: do not add large libraries beyond this list without a strong reason. No required Docker, no Redis, no queue worker.

The student portal uses plain Blade views and a controller. It does not add a second panel, a second UI framework, or a JavaScript build step.

## 5. Application Flow (mapping the 6 steps in the case study)

| Case-study step | Application feature |
|---|---|
| 1–2 Students submit data | Public form at `/daftar` with document upload (simulated: save the file locally) |
| 3 Operator types into Excel | Operator review and correction of submitted rows + **bulk CSV/Excel import** with a per-row error report |
| 4 Assessor scores manually | **Automatic scoring** + assessor queue sorted by score, reason breakdown, anomaly flags, approve or override |
| 5 Home survey | Auto-generated survey recommendation list from approved applications, then a survey result form (checklist) |
| 6 Eligibility decision | Final decision form + persisted status |
| Cross-cutting | Audit log of who changed what |

### Application status (`applications.status`)

`draft` → `scored` → `assessed` → `survey_pending` → `surveyed` → `decided`

Transition rules:

- `draft`: data is incomplete. No score is calculated.
- `scored`: data is valid and the automatic score has been calculated.
- `assessed`: the assessor has made a decision (approve, override, or reject).
- `survey_pending`: the assessor's decision is to proceed to a survey.
- `surveyed`: the survey result has been filled in.
- `decided`: the final decision has been recorded.

## 6. Data Model

Use the schema below (table and column names are final).

```mermaid
erDiagram
  STUDENTS ||--o{ APPLICATIONS : submits
  USERS ||--o{ APPLICATIONS : creates
  APPLICATIONS ||--o{ DOCUMENTS : attaches
  APPLICATIONS ||--o| SCORE_RESULTS : auto_scored
  APPLICATIONS ||--o| ASSESSMENTS : reviewed
  USERS ||--o{ ASSESSMENTS : assessor
  APPLICATIONS ||--o| HOME_SURVEYS : surveyed
  APPLICATIONS ||--o| FINAL_DECISIONS : decided
  USERS ||--o{ AUDIT_LOGS : performs
  APPLICATIONS ||--o{ AUDIT_LOGS : logged
```

### Tables

**users**: `id`, `name`, `email` (unique), `password`, `role` (`operator|asesor|admin`)

**students**: `id`, `nisn` (unique), `nik` (unique), `name`, `class_name`, `gender`, `birth_date`, `address`

**applications**: `id`, `student_id` (FK), `created_by` (FK users, nullable), `academic_year`, `status`, `total_income` (bigint, Rupiah per month), `family_members` (int), `school_children` (int, including the applicant), `parent_status` (`lengkap|yatim|piatu|yatim_piatu|cerai`), `father_job` (`tidak_bekerja|buruh_harian|informal|wiraswasta|pns`), `house_status` (`menumpang|sewa|milik`), `building_type` (`tanah_bambu|semen_papan|keramik_tembok`), `electricity` (`tidak_ada|450|900|1300_plus`), `submitted_at`

**documents**: `id`, `application_id` (FK), `type` (`sktm|kk|surat_penghasilan`), `file_path`, `expired_at` (nullable)

**score_results**: `id`, `application_id` (FK, unique), `total_score` (decimal 5,1), `category` (`direkomendasikan|dipertimbangkan|tidak`), `breakdown` (json), `flags` (json), `scored_at`

**assessments**: `id`, `application_id` (FK, unique), `assessor_id` (FK users), `decision` (`lanjut_survei|tolak`), `notes` (text), `is_override` (boolean)

**home_surveys**: `id`, `application_id` (FK, unique), `surveyor_id` (FK users), `checklist` (json), `result` (`sesuai|tidak_sesuai`), `notes`, `surveyed_at`

**final_decisions**: `id`, `application_id` (FK, unique), `decided_by` (FK users), `decision` (`layak|tidak_layak`), `notes`, `decided_at`

**audit_logs**: `id`, `user_id` (FK users, nullable), `application_id` (FK nullable), `action`, `old_values` (json), `new_values` (json), `created_at`

Notes:

- A student may have many applications (different academic years). A student may have only one application per `academic_year`.
- Family data is stored per application, not on `students`.
- Add foreign keys and indexes on FK columns, `status`, and `total_score`.
- Enum values are kept in Indonesian because they mirror the domain terms on the real forms. Keep them as listed.
- `applications.created_by = null` identifies a row created by the student portal. `audit_logs.user_id = null` identifies an action taken by an unauthenticated student.
- Version 2 migration: alter `applications.created_by` and `audit_logs.user_id` to nullable. No other schema change.

## 7. Scoring Rules (the core of the solution)

Approach: **weighted rule-based scoring**. No ML. Reasons: there is no labeled historical data, assessments must be transparent, and results must be consistent.

All weights and thresholds live in `config/scoring.php` so they are easy to change. The logic sits in a single class, `App\Services\ScoringService`, which must be pure (no database side effects) so it is easy to test.

### 7.1 Score components (total 100)

**A. Per-capita income (max 35)**

```
per_capita = total_income / max(1, family_members)
score = 35 × max(0, 1 − per_capita / THRESHOLD)
```

`THRESHOLD` = 1,500,000 (assumption, configurable).

**B. Dependents (max 15)**

```
score = 3 × min(school_children, 5)
```

**C. Parental status (max 20) = status (max 12) + head-of-household occupation (max 8)**

| `parent_status` | Points |
|---|---|
| yatim_piatu | 12 |
| yatim / piatu | 8 |
| cerai | 6 |
| lengkap | 0 |

| `father_job` | Points |
|---|---|
| tidak_bekerja | 8 |
| buruh_harian | 6 |
| informal | 4 |
| wiraswasta | 1 |
| pns | 0 |

**D. Housing condition (max 15) = house (5) + building (5) + electricity (5)**

| `house_status` | Points | `building_type` | Points | `electricity` | Points |
|---|---|---|---|---|---|
| menumpang | 5 | tanah_bambu | 5 | tidak_ada | 5 |
| sewa | 3 | semen_papan | 3 | 450 | 3 |
| milik | 0 | keramik_tembok | 0 | 900 | 2 |
|  |  |  |  | 1300_plus | 0 |

**E. Document completeness (max 15)**

| Document | Points |
|---|---|
| SKTM present and not expired | 8 |
| Family card (KK) | 4 |
| Income statement letter | 3 |

### 7.2 Categories

| Score | Category |
|---|---|
| ≥ 70 | `direkomendasikan` |
| 50 – 69.9 | `dipertimbangkan` |
| < 50 | `tidak` |

### 7.3 Output of `ScoringService::hitung()`

```php
[
  'skor'     => 73.6,
  'kategori' => 'direkomendasikan',
  'rincian'  => [
    'penghasilan'    => [26.6, 35],  // [earned, max]
    'tanggungan'     => [9, 15],
    'orang_tua'      => [14, 20],
    'tempat_tinggal' => [9, 15],
    'dokumen'        => [15, 15],
  ],
  'flags'    => ['...'],
]
```

`rincian` and `flags` are stored as JSON in `score_results` and shown to the assessor as the reasoning behind the score.

### 7.4 Worked example (must become a unit test)

Income Rp1,800,000, 5 family members, 3 school-age children, paternal orphan (yatim), father is a daily laborer, rented house, semi-permanent (cement/plank) building, 450 VA electricity, complete documents:

| Criterion | Score |
|---|---|
| Income (360,000 per capita) | 26.6 |
| Dependents | 9 |
| Parental status (8 + 6) | 14 |
| Housing (3 + 3 + 3) | 9 |
| Documents (8 + 4 + 3) | 15 |
| **Total** | **73.6 → direkomendasikan** |

## 8. Validation and Anomaly Detection

### 8.1 Validation (block the save, or mark as `draft`)

- NIK must be 16 digits, NISN must be 10 digits.
- `family_members` ≥ 1, and 1 ≤ `school_children` ≤ `family_members`.
- `total_income` ≥ 0.
- Enum values must be one of the listed options.
- Required fields must not be empty. If any are empty, the status is `draft` and no score is calculated.
- Duplicate NIK/NISN: do not insert a new row. Report it as an error in the import report.
- The student portal applies the same rules. Duplicate NIK/NISN and an existing application for the same academic year return a field error, never a second row.

### 8.2 Anomaly flags (do not change the score, only mark "needs assessor check")

- Has an SKTM but `per_capita` > 2 × `THRESHOLD`.
- Has an SKTM but electricity is `1300_plus`.
- `father_job` = `pns` but `total_income` = 0.
- `school_children` > `family_members`.
- SKTM has expired.

Flags appear as red/orange badges in the assessor queue.

## 9. Feature Details

### 9.1 Student submission portal (public)

- Routes: `GET /daftar` shows the form, `POST /daftar` stores it. Both outside the Filament panel and outside any auth middleware.
- Form fields: all `students` and `applications` fields except `status`, `created_by`, and `submitted_at`. The server sets the current academic year and `submitted_at`.
- Documents: three optional file inputs, one per type (`sktm`, `kk`, `surat_penghasilan`). Accept `pdf`, `jpg`, `jpeg`, `png`, max 2 MB each. Store on the `public` disk under `documents/`. No content verification.
- Validation follows §8.1. If student data already exists, match by NIK and NISN; both identifiers must resolve to the same student. Reuse that student and create the application for the current academic year; fail with a field error if an application already exists for that year.
- On success: one transaction creates the student (or reuses it), the application, and the documents. The existing observer scores it: complete data becomes `scored`, incomplete data becomes `draft`.
- The confirmation page shows the application number and its status. No email, no account, no tracking page.
- Protect the route with `throttle` (5 requests per minute per IP), CSRF, a honeypot field, and shared validation rules. Do not duplicate §8.1 rules between the panel and the portal.

### 9.2 Applications (operator)

- A Filament resource for `applications` with a form (student data and family data) and document upload.
- Document upload only stores the file in `storage/app/public`. No content verification.
- Student-submitted rows appear in the same table, marked by `created_by = null`. Operators review, correct, and complete them.
- The score is calculated automatically every time an application is saved (observer or Filament hook).

### 9.3 Bulk CSV/Excel import (operator)

- An "Import" action on the applications table. CSV columns follow the column names in section 6. Provide a template at `database/samples/template_import.csv`.
- Per-row validation uses the rules in section 8.
- Final result: a "X succeeded, Y failed" summary, plus a file/table listing failed rows with reasons.
- Valid rows are scored immediately.

### 9.4 Assessor queue

- A table of applications with status `scored`, ordered by score descending.
- Filters: category, has flags or not, class, academic year. Search: name, NISN.
- The detail page shows: application data, per-criterion score breakdown, list of flags, documents.
- Actions: **Proceed to survey** or **Reject**, with mandatory notes. If the assessor's decision differs from the automatic category (e.g. score is `tidak` but proceeding to survey), set `is_override = true` and require notes.

### 9.5 Home survey

- A list of applications with status `survey_pending`, exportable to CSV.
- A survey result form with a simple checklist (JSON): housing matches the data, household items, vehicles, economic condition matches the SKTM, interview results. Plus `result` and `notes`.

### 9.6 Final decision (admin)

- A list of applications with status `surveyed`. The admin chooses `layak` (eligible) or `tidak_layak` (not eligible) with notes.
- Status becomes `decided`.

### 9.7 Audit log

- Record changes to `applications`, `assessments`, `home_surveys`, and `final_decisions`: who, when, action, old and new values.
- Portal creations log with a `null` user.
- A read-only admin page to view the log, filterable by application.

### 9.8 Brief dashboard (optional, only if time remains)

Four numbers only: total applications, count per category, assessor queue size, count awaiting final decision.

## 10. Dummy Data / Seeder

`php artisan migrate --seed` must produce:

- 3 users: `operator@sibantu.test`, `asesor@sibantu.test`, `admin@sibantu.test` (password `password`).
- **At least 1,100 students** with applications for the current academic year, with a realistic distribution:
  - ~25% very poor, ~30% poor, ~30% middle, ~15% well-off.
  - Indonesian names and addresses (`Faker` locale `id_ID`).
- Deliberately injected problem data (about 3–5%): SKTM with high income, large electricity capacity, civil servant with zero income, expired SKTM, empty required fields.
- Some applications already in later stages (assessed, survey_pending, surveyed, decided) so every page can be demoed without waiting.
- One file `database/samples/import_demo.csv` with ~50 rows for the import demo, including a few error rows (duplicate NIK, 15-digit NIK, invalid enum).
- Documents are simulated with placeholder files (tiny PDFs) or just dummy paths.
- The seeder must finish in a reasonable time (use batch inserts).
- Student-portal rows are not seeded; the demo submits one live.

## 11. Testing

Minimum:

1. **Unit tests for `ScoringService`**: five cases (very poor, poor, exactly at the 70 boundary, well-off, anomaly case) with expected scores and categories. Include the example from section 7.4.
2. Unit tests for each anomaly flag rule.
3. Feature tests for CSV import: valid rows, duplicate NIK, invalid enum.
4. Feature test for the status flow: scored → assessed → survey_pending → surveyed → decided.
5. Feature test for authorization: an operator cannot access final decisions.
6. Feature tests for the student portal: a guest submits a valid application (creates a `scored` application with documents and no authenticated user), invalid NIK/enum returns field errors, and a duplicate NIK or a second application for the same year is rejected.

All tests must pass with `php artisan test`.

## 12. Expected Project Structure

```
sibantu/
├── app/
│   ├── Filament/Resources/       # Application, Student, Assessment, Survey, FinalDecision, AuditLog
│   ├── Http/Controllers/         # StudentApplicationController
│   ├── Models/
│   ├── Observers/                # auto-scoring + audit log
│   └── Services/ScoringService.php
├── config/scoring.php
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── samples/                  # template_import.csv, import_demo.csv
├── resources/views/student/      # form + confirmation
├── routes/web.php
├── tests/
│   ├── Unit/ScoringServiceTest.php
│   └── Feature/
└── README.md
```

## 13. README Requirements (mandatory deliverable)

The README is written in English and includes:

1. **Understanding of the problem**: brief, in your own words.
2. **Problem-solving approach**: the 6-step flow and how it maps to features, including the student portal.
3. **Assumptions and technical decisions with reasons**: why rule-based (not ML), why SQLite, why Laravel + Filament, why the portal is unauthenticated instead of accounts, the basis for the weights and thresholds, why anomaly flags do not change the score, the assumption that the SKTM is simulated.
4. **How to run the application**: steps from scratch to login, including the demo accounts.
5. **How to demo**: a short click path (submit via `/daftar`, review as operator, import CSV, open the queue, override, survey, final decision, view the audit log).
6. **Limitations and potential improvements**: weights not validated against real data, no OCR/SKTM verification, no DTKS integration, no notifications, no deployment, no student accounts or status tracking, possible lightweight ML once historical data exists, weight tuning through the UI, more advanced reports and exports.
7. Include the ERD (mermaid) and a compact table of the scoring formula.

## 14. Acceptance Criteria

- [ ] `composer install`, then `php artisan migrate --seed`, then `php artisan serve` works with no configuration beyond copying `.env.example` and running `php artisan key:generate`.
- [ ] A guest opens `/daftar` without login, submits a complete application with documents, and sees a confirmation with the application number and status.
- [ ] Invalid NIK/NISN or enums return clear field errors; duplicate NIK/NISN or a second application for the same academic year is rejected without creating a row.
- [ ] Portal uploads accept only pdf/jpg/jpeg/png up to 2 MB, and the route is rate limited to 5 requests per minute per IP.
- [ ] A submitted application appears in the operator table with `created_by = null` and the automatic score.
- [ ] Login works with the three demo accounts, and each role only sees the menus that apply to it.
- [ ] Seeded data has ≥ 1,100 students and tables stay responsive (pagination, filter, sort).
- [ ] Importing `import_demo.csv` produces a correct success/failure report.
- [ ] Score, category, breakdown, and flags appear in the assessor queue and match the formulas in section 7.
- [ ] An assessor override requires notes and is recorded in the audit log.
- [ ] The full flow from application to final decision can be demoed.
- [ ] `php artisan test` passes.
- [ ] The README is complete per section 13.
- [ ] Git history is clean, with small, meaningful commits (e.g. `feat: scoring service`, `feat: student portal`, `test: scoring cases`).

## 15. Suggested Build Order

1. Initialize the project, SQLite, Filament, auth and roles.
2. Migrations + models + relationships.
3. `config/scoring.php` + `ScoringService` + unit tests.
4. Seeder (users, students, applications, problem data).
5. Application resource + automatic scoring (observer).
6. Student portal: public routes, form, uploads, shared validation, confirmation.
7. CSV import + error report.
8. Assessor queue + approve/override actions.
9. Home survey + final decision.
10. Audit log.
11. Feature tests, polish the UI, optional dashboard.
12. README, then verify from a clean clone.

## 16. Implementation Principles

- **Simple beats complete.** When in doubt, choose the option with less code.
- Business logic (scoring, flags) belongs in services, not in views or controllers.
- All weights and thresholds come from `config/scoring.php`, never hard-coded.
- The public portal and the staff panel must share one validation rule set.
- Do not add features beyond this document. Extra ideas go under "Future Development" in the README.

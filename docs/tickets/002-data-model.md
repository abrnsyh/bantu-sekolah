# 002 — Data model

- Status: pending
- Depends on: 001
- PRD: §6

## Goal

All domain tables, enums, models, relationships, and factories match PRD §6 exactly.

## Scope

### Migrations

Create migrations for `students`, `applications`, `documents`, `score_results`, `assessments`, `home_surveys`, `final_decisions`, and `audit_logs`. Use the table and column names from §6 verbatim.

- Do not add `created_at`/`updated_at` to tables the PRD does not list. Set `public $timestamps = false` on those models.
- `users.role` comes from ticket 001.
- Unique constraints: `users.email`, `students.nisn`, `students.nik`, `applications (student_id, academic_year)`, and `application_id` on each one-to-one table (`score_results`, `assessments`, `home_surveys`, `final_decisions`).
- Foreign keys: `applications.student_id`, `applications.created_by`, all `application_id` columns, `assessments.assessor_id`, `home_surveys.surveyor_id`, `final_decisions.decided_by`, `audit_logs.user_id`, and nullable `audit_logs.application_id`.
- Index every foreign key column explicitly, plus `applications.status` and `score_results.total_score` (§6). Default SQLite foreign keys do not add those indexes.
- Types: `total_income` bigint, `family_members` and `school_children` integer, `total_score` decimal(5,1), JSON columns for `breakdown`, `flags`, `checklist`, `old_values`, `new_values`, dates for `birth_date`, `expired_at`, `surveyed_at`, `decided_at`, datetimes for `submitted_at`, `scored_at`.
- `audit_logs` has `created_at` only.

### Enums

Create backed PHP enums in `app/Enums` with TitleCase case names and the exact Indonesian values from §6:

- `ApplicationStatus`: draft, scored, assessed, survey_pending, surveyed, decided.
- `ParentStatus`: lengkap, yatim, piatu, yatim_piatu, cerai.
- `FatherJob`: tidak_bekerja, buruh_harian, informal, wiraswasta, pns.
- `HouseStatus`: menumpang, sewa, milik.
- `BuildingType`: tanah_bambu, semen_papan, keramik_tembok.
- `Electricity`: tidak_ada, 450, 900, 1300_plus. Case names cannot start with a digit; use names such as `VA450`, `VA900`, `VA1300Plus`.
- `DocumentType`: sktm, kk, surat_penghasilan.
- `ScoreCategory`: direkomendasikan, dipertimbangkan, tidak.
- `AssessmentDecision`: lanjut_survei, tolak.
- `SurveyResult`: sesuai, tidak_sesuai.
- `Eligibility`: layak, tidak_layak.

### Models

Create `Student`, `Application`, `Document`, `ScoreResult`, `Assessment`, `HomeSurvey`, `FinalDecision`, and `AuditLog` with:

- Enum casts for every enum column.
- Relationships matching the ERD: student applications, application documents/scoreResult/assessment/homeSurvey/finalDecision/auditLogs, assessor/surveyor/decision-maker users.
- Explicit `$fillable` for request-derived attributes (PRD §9, security).
- `gender` values `L` and `P`.

### Factories

Factory for every model, with states for application status, score category, assessment decision, survey result, and eligibility. Factories must satisfy all foreign keys and unique constraints.

## Out of scope

- Observers, scoring, and seed data.
- Filament resources.

## Acceptance criteria

- [ ] `php artisan migrate:fresh` creates every table with the exact names, columns, uniques, FKs, and indexes.
- [ ] Creating two applications for the same student and academic year fails at the database level.
- [ ] Every relationship resolves and every enum column round-trips through its enum.
- [ ] Factories create valid related records without manual attribute wiring.

## Tests

Schema behavior is exercised by feature tests in tickets 006, 007, and 011. No test file is required in this ticket.

## Decisions

- Backed enums keep the Indonesian storage values while case names follow PHP conventions.
- No timestamp columns beyond those listed in §6.

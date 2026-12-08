# Bantu Sekolah

A Laravel + Filament demo for reviewing school-aid applications. Students submit applications and documents through a public portal, operators also enter student and family data, an automatic rule-based score ranks applications, assessors review and survey homes, and admins record the final eligibility decision. Every change is written to an audit log.

## 1. Problem Understanding

Schools need a repeatable way to decide which students receive aid. The raw case study uses spreadsheets, manual sorting, and paper surveys. That makes scoring inconsistent, hides why an application received a result, and makes changes hard to trace.

This application replaces the spreadsheet workflow with one small admin panel:

- A fixed rule-based score makes every result explainable.
- Anomaly flags point assessors to suspicious data without changing the score.
- Status values make the workflow explicit from draft to final decision.
- Documents and home-survey results stay attached to the application.
- An audit log records who changed which business record and what changed.

The product name is **Bantu Sekolah**. The demo account domain stays `@sibantu.test`, as required by the PRD.

## 2. Approach: the Six Case-Study Steps

| Case-study step | Feature in this build | Main entry point |
| --- | --- | --- |
| 1–2. Students submit data | Public `/daftar` portal for guest submissions with document uploads, plus an operator application form with student selection, inline student creation, family data, and document uploads | `/daftar`, `Applications` Filament resource |
| 3. Operator types data into Excel | CSV import with per-row validation, failure reasons, and draft warnings | Applications table → **Import** |
| 4. Assessor scores manually | Automatic score, breakdown, flags, and a score-ordered queue with approve/reject actions | `Antrean Asesor` page |
| 5. Home survey | Survey queue, CSV export, checklist result form | `Survei Rumah` page |
| 6. Eligibility decision | Admin-only final decision form and persisted status | `Keputusan Akhir` page |
| Cross-cutting | Audit log of creates, updates, and deletes on business records | `Audit Log` resource |

Workflow statuses:

`draft → scored → assessed` (reject path)

`draft → scored → survey_pending → surveyed → decided` (proceed path)

## 3. Assumptions and Technical Decisions

### Platform

- **Laravel + Filament, SQLite only.** The PRD requires the cheapest setup with no Docker, Redis, or queue worker. One SQLite file and one Filament panel satisfy that. See `AGENTS.md` for local Herd usage.
- **Roles are a string column plus policies.** The role set is fixed at `operator`, `asesor`, and `admin`. A roles/permissions package would be a large dependency for three fixed roles.
- **Backed enums keep the Indonesian storage values.** Case names follow PHP conventions, but values stay `yatim_piatu`, `tidak_bekerja`, `1300_plus`, and so on because they mirror the real forms.
- **Domain tables only have the timestamp columns listed in the PRD.** `audit_logs` has `created_at` only. Application workflows use the explicit business timestamps (`submitted_at`, `scored_at`, `surveyed_at`, `decided_at`).
- **The only public route is the student portal.** Guests see the Filament login page for panel routes and the open `/daftar` form for submissions. Registration is disabled.

### Scoring

- **Rule-based scoring, not ML.** There is no labeled historical data. A transparent weighted score is consistent, explainable, and testable.
- **All weights, thresholds, and cutoffs live in `config/scoring.php`.** The service accepts plain arrays, so it has no Eloquent or database dependency.
- **Baseline weights come from the PRD, not real outcome data.** Income is capped at 35 points with a Rp1,500,000 per-capita threshold, dependents at 15, parental status plus father's job at 20, housing at 15, and documents at 15. The thresholds are assumptions to validate with real data later.
- **Flags never change the score.** They only mark an application for manual attention. Flag values are stable machine codes; Indonesian labels live in the presentation layer.
- **Component values and totals are rounded to one decimal.** Category boundaries are compared against the rounded total.
- **Missing required data creates a `draft`, not a validation failure.** Application family fields are nullable for drafts. Malformed values still block the save.
- **Automatic scoring applies only to `draft` and `scored` applications.** Editing an assessed, survey-pending, surveyed, or decided application does not recalculate or downgrade it.
- **Document score is zero until documents exist.** CSV import has no document columns. Upload a document from the application form to add document points.

### Data and imports

- **A student may have one application per academic year.** The database enforces `(student_id, academic_year)` as a unique key.
- **One-to-one stage tables use a unique `application_id`.** An application can have at most one score result, assessment, home survey, and final decision.
- **Import matches existing students by NIK or NISN.** Both identifiers pointing to different students is a row failure. Duplicate NIK/NISN inside the same file fails the later row.
- **Import processes each row in its own transaction.** A bad row does not abort the batch. Complete rows become `scored`; incomplete rows become `draft` warnings.
- **Seeder data uses bulk inserts and bypasses Eloquent events.** It is fast and does not pollute the audit log with demo data. Demo emails keep the PRD's `@sibantu.test` domain verbatim.
- **Documents are simulated.** A tiny placeholder PDF is written to the public disk; uploaded files are stored under `documents/`. No content or SKTM authenticity is verified.

### Student portal

- **The portal is public and unauthenticated.** PRD §9.1 asks for a guest submission form outside the Filament panel with no student accounts. Students have no login, so `applications.created_by` and `audit_logs.user_id` are nullable and both null values mean a student action.
- **Portal submissions require complete data.** Every student and family field is required, so a portal row arrives `scored`. Drafts remain an operator and import outcome.
- **Portal validation reuses the importer's rules and student matching.** `ApplicationValidation` owns the field rules and the current academic-year helper. An existing student is reused by NIK/NISN; both identifiers must point at the same student, and a student can submit one application per academic year.
- **The portal form is deliberately plain.** Blade views with server-side validation, CSRF, a honeypot field, and a 5-per-minute throttle on the POST route. No Vite or JavaScript dependency.
- **Portal uploads have no expiry field.** Documents are optional, and expired-SKTM flags come from operator corrections and seed data. The confirmation page shows the application number and status only; there is no lookup or tracking page.

### Workflow and presentation

- **Workflow lists are Filament pages over `applications`, not one resource per stage.** This keeps the code small; the PRD's expected structure is a guide, not a mandate.
- **Rejecting ends the flow at `assessed`.** Only a proceed decision reaches `survey_pending`.
- **Override is category-based.** Proceeding on `tidak` or rejecting on `direkomendasikan` sets `is_override`; `dipertimbangkan` allows either decision without override.
- **Survey checklist keys are fixed Indonesian identifiers.** They are stored as JSON booleans: `rumah_sesuai_data`, `barang_rumah_tangga`, `kendaraan`, `kondisi_ekonomi_sesuai_sktm`, `hasil_wawancara`.
- **Survey CSV export is a streamed response with no extra package.** It uses the same filtered query as the visible table.
- **Final decisions are one-way in this build.** Reversal is listed as a future limitation.
- **Audit logs store only changed attributes.** Creates store new values, deletes store old values, and updates store only the changed keys. Writes without an authenticated user are recorded with a null user, which the panel shows as `Portal siswa`.
- **Tests are grouped by concern.** The suite keeps a small number of feature tests rather than one file per ticket.
- **The optional dashboard is skipped.** It is not part of the required acceptance criteria.

## 4. How to Run From Scratch

Requirements: PHP 8.3+, Composer, SQLite, and optionally Node.js for the default Vite build. Laravel Herd already provides PHP and a local site, but the commands below work with the PHP CLI as written.

Windows PowerShell:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Open `http://127.0.0.1:8000/admin`. The student portal is at `http://127.0.0.1:8000/daftar`.

With Laravel Herd, open `http://bantu-sekolah.test/admin` instead of running `php artisan serve`. Set `APP_URL` to your Herd URL if needed, then run `php artisan config:clear`.

Demo accounts:

| Role | Email | Password |
| --- | --- | --- |
| Operator | `operator@sibantu.test` | `password` |
| Asesor | `asesor@sibantu.test` | `password` |
| Admin | `admin@sibantu.test` | `password` |

Useful commands:

```powershell
php artisan migrate:fresh --seed
php artisan test
vendor/bin/pint --format agent
```

The seed creates 1,100 students and applications, later-stage demo rows, sample import files, and a placeholder PDF. Expected status counts after a fresh seed: 1,005 `scored`, 15 `assessed`, 20 `survey_pending`, 15 `surveyed`, 15 `decided`, and 30 `draft`.

## 5. Demo Click Path

1. **Submit as a student.** Without signing in, open `/daftar` and submit complete student and family data with optional documents. The confirmation shows the application number and `scored` status. In `Applications`, that row shows **Sumber** `Portal siswa` and `created_by = null`.
2. **Import as operator.** Sign in as `operator@sibantu.test`, open `Applications`, click **Import**, and upload `database/samples/import_demo.csv`. The notification reports **47 succeeded, 3 failed, 0 drafts**. Rows 49, 50, and 51 show the duplicate NIK, 15-digit NIK, and invalid parent status reasons. Import `database/samples/template_import.csv` to prove the clean template path.
3. **Review as assessor.** Sign in as `asesor@sibantu.test`, open `Antrean Asesor`, and search or filter. Open **Detail** to see student data, the score breakdown, flags, and document links. Use **Lanjut Survei** or **Tolak** with notes. To demonstrate override, proceed on a `tidak` application or reject a `direkomendasikan` application.
4. **Survey the home.** Open `Survei Rumah`, keep the default **Menunggu survei** filter, and click **Isi Survei**. Tick the checklist, choose the result, add notes, and save. The application leaves the pending queue and becomes `surveyed`. Switch the status filter to **Survei selesai** to edit that survey before a final decision.
5. **Decide as admin.** Sign in as `admin@sibantu.test`, open `Keputusan Akhir`, and click **Putuskan**. Choose `layak` or `tidak_layak`, add notes, and save. The application becomes `decided` and leaves the queue.
6. **Inspect the audit log.** Open `Audit Log`, filter by the application and action, then open **View**. Old and new values appear as readable key/value lists. A portal submission and an assessor override both produce entries; a portal row shows `Portal siswa` as the user.

Admin can open every workflow page. The operator can work with applications and imports but cannot open the assessor, survey, final-decision, or audit pages.

## 6. Limitations and Future Development

- Score weights and cutoffs are assumptions. They have not been validated against real aid outcomes.
- SKTM and other documents are simulated. There is no OCR, document authenticity check, or SKTM verification.
- There is no DTKS or government data integration.
- There are no student accounts, submission tracking by code, or student notifications. The confirmation page shows the application number once, with no lookup page.
- There are no email/SMS/push notifications and no deployment setup in this build.
- Final decisions are one-way. Reopening or reversing a decision is not implemented.
- Weight tuning from the UI, richer reports, and a lightweight ML model trained on real outcomes are possible later.
- The optional PRD dashboard was deliberately skipped.

## 7. Data Model and Scoring

### ERD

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

### Scoring Formula

| Component | Maximum | Formula / points |
| --- | ---: | --- |
| Per-capita income | 35 | `35 × max(0, 1 − per_capita / 1_500_000)`, where `per_capita = total_income / max(1, family_members)` |
| Dependents | 15 | `3 × min(school_children, 5)` |
| Parental status | 12 | `yatim_piatu=12`, `yatim/piatu=8`, `cerai=6`, `lengkap=0` |
| Father's job | 8 | `tidak_bekerja=8`, `buruh_harian=6`, `informal=4`, `wiraswasta=1`, `pns=0` |
| House status | 5 | `menumpang=5`, `sewa=3`, `milik=0` |
| Building type | 5 | `tanah_bambu=5`, `semen_papan=3`, `keramik_tembok=0` |
| Electricity | 5 | `tidak_ada=5`, `450=3`, `900=2`, `1300_plus=0` |
| Documents | 15 | valid SKTM=8, KK=4, income letter=3 |

Category cutoffs: `≥ 70` → `direkomendasikan`; `50–69.9` → `dipertimbangkan`; `< 50` → `tidak`.

Anomaly flags are informational and never change the score:

- `sktm_penghasilan_tinggi`
- `sktm_listrik_besar`
- `pns_tanpa_penghasilan`
- `tanggungan_tidak_konsisten`
- `sktm_kedaluwarsa`

The service returns `skor`, `kategori`, `rincian` (`[earned, max]` per component), and `flags`. The same values are stored in `score_results` and shown to assessors.

## Verification

The final check on a clean database:

```powershell
php artisan migrate:fresh --seed
php artisan test
vendor/bin/pint --format agent
```

Expected: seed completes well under a minute; import demo reports 47/3/0; the full Pest suite passes; Pint reports no fixes needed. The optional dashboard is intentionally absent.

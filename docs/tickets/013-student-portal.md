# 013 — Student submission portal

- Status: pending
- Depends on: 005
- PRD: §3, §5, §8.1, §9.1, §11.6, §13, §14

## Goal

A guest submits an application and documents at `/daftar` without an account. The operator sees the row in the existing applications table, where `created_by = null` marks it as student-submitted.

## Scope

### Schema and audit

- Add a migration that makes `applications.created_by` and `audit_logs.user_id` nullable. Keep both foreign keys and indexes. `down()` restores NOT NULL.
- Update `AuditObserver`: stop returning early when `auth()->id()` is null, and insert the row with `user_id = null`. Keep skipping when the model has no resolvable application.
- Update `AuditLogResource` so a null user displays as `Portal siswa`, not an empty cell.
- Update the applications table so a null creator is visible as `Portal siswa` (for example a "Sumber" column or a creator placeholder).

### Shared validation

- Extend `ApplicationValidation` with portal rules built from the existing lists. Do not add a second copy of the field rules.
- The portal requires complete data: every student field and every family field is required. Drafts remain an operator/import outcome, not a student outcome.
- Reject `school_children > family_members` through the existing helper.
- Extract the current academic-year calculation (`ApplicationForm::currentAcademicYear()`) into `ApplicationValidation` and use it from both places.
- The portal resolves an existing student by NIK and NISN, matching the importer's logic. Both identifiers must point at the same student. Reject a second application for the same student and academic year.

### Controller, routes, views

- `App\Http\Controllers\StudentApplicationController` with `create`, `store`, and `confirmation`.
- `App\Http\Requests\StudentApplicationRequest` validates the fields from the shared rules plus the uploads.
- Routes in `routes/web.php`:
  - `GET /daftar` — form.
  - `POST /daftar` — store, `throttle:5,1`.
  - `GET /daftar/berhasil/{application}` — confirmation, shows only the application number and status.
- No auth middleware. Keep CSRF. Add a hidden honeypot field validated as prohibited.
- Uploads: three optional file inputs (`sktm`, `kk`, `surat_penghasilan`), `mimes:pdf,jpg,jpeg,png`, `max:2048`, stored on the `public` disk under `documents/`.
- In one transaction: create or reuse the student, create the application with `created_by = null`, `submitted_at` set by the observer, and insert stored documents. The existing observer scores it.
- Blade views in `resources/views/student/`: one minimal layout, the form with `@csrf`, `enctype="multipart/form-data"`, `old()`, and per-field errors, and the confirmation page. Indonesian labels. No Vite or JavaScript dependency.

### Documentation

- Update the README: portal in the approach section, a `/daftar` step in the demo path, unauthenticated-portal reasoning and reused-student assumption under technical decisions, and no accounts or tracking under limitations.

## Out of scope

- Student accounts, login, tracking by code, email, or notifications.
- Editing a submitted application from the portal.
- Portal tests beyond the cases listed below.

## Acceptance criteria

- [ ] A guest opens `/daftar` without login, submits complete data with documents, and sees a confirmation with the application number and `scored` status.
- [ ] The application appears in the operator table with `created_by = null` and the automatic score.
- [ ] Invalid NIK/NISN, invalid enums, or `school_children > family_members` return field errors and create nothing.
- [ ] Duplicate NIK/NISN or a second application for the same academic year is rejected without a row.
- [ ] Uploads accept only pdf/jpg/jpeg/png up to 2 MB; a disallowed file returns a validation error.
- [ ] The POST route is limited to 5 requests per minute per IP.
- [ ] A submission made without a logged-in user writes an audit row with `user_id = null`.
- [ ] `php artisan migrate` upgrades an existing v1 database.

## Tests

Create `tests/Feature/StudentPortalTest.php` with Pest and `RefreshDatabase`, using `Storage::fake('public')`:

- Valid submission creates one `scored` application, stores its documents, and sets `created_by` to null.
- Invalid NIK, invalid enum, and inconsistent family counts return validation errors and create no rows.
- Duplicate NIK is rejected.
- A second application for the same student and academic year is rejected.
- A disallowed upload type is rejected.
- The guest submission writes an audit row with a null user.
- Re-run the existing suite; adjust assertions that assumed every audit row has a user.

## Decisions

- Portal submissions require complete data; drafts stay with operators and import.
- Existing students are reused by NIK/NISN. A student can submit one application per academic year.
- The portal does not ask for document expiry; expired-SKTM flags come from operator corrections and seed data.
- Confirmation shows the application number only, with no lookup page.

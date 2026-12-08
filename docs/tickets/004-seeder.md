# 004 — Seeder and sample data

- Status: pending
- Depends on: 002, 003
- PRD: §10

## Goal

`php artisan migrate:fresh --seed` produces a demo database that makes every screen meaningful, plus the sample import files.

## Scope

### Demo users

Exactly three users, using the PRD's addresses and password `password`:

- `operator@sibantu.test` — role `operator`
- `asesor@sibantu.test` — role `asesor`
- `admin@sibantu.test` — role `admin`

### Students and applications

- At least 1,100 students, each with one application for the current academic year. Respect the one-application-per-student-per-year rule.
- Mix roughly 25% very poor, 30% poor, 30% middle, 15% well-off so scores span all three categories.
- Use Faker `id_ID` for names and addresses. Fill every column from §6 with plausible values; NIK is 16 digits, NISN is 10 digits, both unique.
- `submitted_at` spread across the last months.

### Injected problems (3–5% of applications)

Cover every problem type from §10:

- SKTM with high income (per capita well above twice the threshold).
- SKTM with `1300_plus` electricity.
- `pns` father with zero income.
- Expired SKTM (`expired_at` in the past).
- Empty required fields, stored as `draft` with no score.

### Later stages

Create enough records so every page demos without manual work:

- ~15 rejected applications (`assessed`) with assessments.
- ~20 `survey_pending` with `lanjut_survei` assessments.
- ~15 `surveyed` with home surveys.
- ~15 `decided` with final decisions.
- Every other complete application is `scored` with a score row.

Use `ScoringService` for scores; never re-implement the formulas in the seeder.

### Documents

Write a small placeholder PDF once into `storage/app/public/documents` if missing, and point document rows at it. Include expired SKTM rows and applications with missing documents.

### Sample files

- `database/samples/template_import.csv`: header row matching the import columns plus one valid example row. The template must be importable without edits.
- `database/samples/import_demo.csv`: ~50 rows, mostly valid, plus duplicate NIK, a 15-digit NIK, and an invalid enum value.

### Performance

Bulk insert students and applications in chunks of a few hundred, compute scores in PHP, and insert score rows in batches. Bypass Eloquent events so the seeder neither triggers the audit log nor slows down. Target under one minute on a normal dev machine.

## Out of scope

- UI changes.
- Import logic (ticket 006).

## Acceptance criteria

- [ ] `php artisan migrate:fresh --seed` finishes in under a minute and creates ≥ 1,100 students with applications.
- [ ] The four category buckets are all populated; the score distribution is plausible.
- [ ] All five injected problem types appear and produce the expected flags or `draft` status.
- [ ] Each later-stage table has demo rows and the status counts match the rows.
- [ ] Demo accounts log in and see populated pages.
- [ ] Both sample CSV files exist at the documented paths.

## Tests

No automated test is required for seed volume. Ticket 006 proves the sample import file works.

## Decisions

- Seeder writes with bulk inserts instead of model events, keeping audit logs empty for demo data and the seed fast.
- Demo emails keep the PRD's `@sibantu.test` domain verbatim.

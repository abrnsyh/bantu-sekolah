# 008 — Home survey

- Status: pending
- Depends on: 007
- PRD: §5, §9.4

## Goal

Assessors see the list of applications approved for a home survey, export it, and record survey results.

## Scope

### Survey queue

Create a Filament page `App\Filament\Pages\SurveyQueue`, visible to `asesor` and `admin`:

- Lists applications with status `survey_pending`.
- Columns: student name, NISN, class, academic year, score, category, address.
- Search by name, filter by class and academic year.
- Header action "Export CSV" that streams the filtered list as a CSV download. No extra package.

### Survey form

Row action "Fill survey" opens a form with:

- Checklist as booleans with Indonesian labels:
  - `rumah_sesuai_data`
  - `barang_rumah_tangga`
  - `kendaraan`
  - `kondisi_ekonomi_sesuai_sktm`
  - `hasil_wawancara`
- `result`: `sesuai` or `tidak_sesuai`, required.
- `notes`, required.

On save:

- Create the single `home_surveys` row with `surveyor_id`, `checklist` JSON, `result`, `notes`, and `surveyed_at = now()`.
- Set the application status to `surveyed`.
- Allow editing the survey while status is `surveyed`, before a final decision exists.
- Refuse saving when the application is not `survey_pending` or `surveyed`.

## Out of scope

- Final decision (ticket 009).
- Survey document attachments.

## Acceptance criteria

- [ ] Queue lists only `survey_pending` applications and the CSV matches the visible filters.
- [ ] Saving a survey stores the checklist, result, notes, surveyor, and timestamp, and moves status to `surveyed`.
- [ ] An application can have only one survey.
- [ ] Operators cannot access the survey queue.

## Tests

The `survey_pending → surveyed` transition is asserted in ticket 011.

## Decisions

- Checklist keys are fixed Indonesian identifiers stored as JSON booleans.
- CSV export is a streamed response, not a package.

# 005 — Applications resource

- Status: pending
- Depends on: 002, 003
- PRD: §5, §8.1, §9.1, §12

## Goal

Operators can enter an application with student data and documents. Saving recalculates the score automatically.

## Scope

### Filament resource

Create `ApplicationResource` under `app/Filament/Resources` with the Filament generator, then adjust:

- Form sections: student, family, and documents.
- Student is a relationship select with an inline create form (NIK, NISN, name, class, gender, birth date, address). Existing students are searchable by name and NISN.
- Family fields: academic year (default current), total income, family members, school children, parent status, father job, house status, building type, electricity.
- Documents: repeater of type, file, and optional expiry date. Files go to the `public` disk under `documents/`. No content verification (§9.1).
- Status is not editable; it is driven by the flow.

Also create a minimal `StudentResource` for listing and inspecting students and their applications.

### Validation (§8.1)

- NIK exactly 16 digits, NISN exactly 10 digits, both unique across students.
- `family_members >= 1`; `1 <= school_children <= family_members` (`lte:family_members`).
- `total_income >= 0`.
- Enum fields accept only the listed values.
- Malformed values block the save. Missing required values do not: the application is saved as `draft` with no score. This makes drafts demoable and matches §8.1's "status is draft" rule.

### Automatic scoring

Add `App\Observers\ApplicationObserver`:

- On save, if any required field is missing, force status `draft` and delete any score row.
- Otherwise compute through `ScoringService`, then upsert `score_results` (`total_score`, `category`, `breakdown`, `flags`, `scored_at`) and set status `scored`.
- Never recompute or downgrade applications already at `assessed`, `survey_pending`, `surveyed`, or `decided`; only `draft` and `scored` are auto-scored.
- Avoid observer loops: write the status with `updateQuietly()` and write the score row directly, never via a second application save.
- Set `submitted_at` when the first complete save happens.

## Out of scope

- CSV import (ticket 006).
- Assessor actions and later stages.
- Audit log entries (ticket 010).

## Acceptance criteria

- [ ] An operator can create an application with a new or existing student and upload documents.
- [ ] A complete application becomes `scored` with a score row whose breakdown matches the service.
- [ ] An incomplete application stays `draft` with no score row.
- [ ] Editing family data of a `scored` application updates its score and flags.
- [ ] Editing an `assessed` or later application does not change its status or score.
- [ ] NIK/NISN length and uniqueness errors are visible on the form.
- [ ] Uploaded files are stored on the `public` disk and linked from the application page.

## Tests

Covered by tickets 006 and 011 (status flow, validation). Manual checks above are enough for the form itself.

## Decisions

- Missing required fields produce a `draft` instead of blocking the save.
- Auto-scoring only applies to `draft` and `scored`.

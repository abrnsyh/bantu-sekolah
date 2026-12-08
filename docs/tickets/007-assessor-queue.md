# 007 — Assessor queue

- Status: pending
- Depends on: 003, 005
- PRD: §8.2, §9.3

## Goal

Assessors review scored applications in priority order, see the reasoning, and approve or reject with notes.

## Scope

### Queue page

Create a Filament page `App\Filament\Pages\AssessorQueue`, visible to `asesor` and `admin`:

- Lists applications with status `scored`, ordered by `total_score` descending, then `id` descending for stable pagination.
- Columns: student name, NISN, class, academic year, total score, category, flags.
- Filters: category, has flags / no flags, class, academic year.
- Search: student name and NISN.
- Flag badges use Indonesian labels mapped from the stable codes in ticket 003. Red for hard conflicts, orange for the rest; any deterministic split is fine.

### Detail

A view action on each row shows:

- Student and family data.
- Per-criterion breakdown and total score from `score_results.breakdown`.
- Flag list with labels.
- Uploaded documents as links.

### Decision actions

Two row actions, each opening a modal with a required notes field:

- **Proceed to survey** — assessment decision `lanjut_survei`; status becomes `survey_pending`.
- **Reject** — decision `tolak`; status becomes `assessed` and the application leaves the flow.

Rules:

- Notes are always mandatory.
- `is_override` is true when the decision goes against the automatic category: proceed when the category is `tidak`, or reject when it is `direkomendasikan`. `dipertimbangkan` never counts as an override.
- Create one assessment per application; the unique index enforces it. Record `assessor_id` from the current user.
- Refuse actions on applications that are no longer `scored` (stale page or double submit).

## Out of scope

- Home survey (ticket 008) and final decision (ticket 009).
- Audit log wiring (ticket 010), although the assessment rows it consumes are created here.

## Acceptance criteria

- [ ] Queue shows only `scored` applications, highest score first, with pagination, filters, and search working on seeded data.
- [ ] Detail view shows breakdown, flags, and documents.
- [ ] Proceed sets `survey_pending`; reject sets `assessed`.
- [ ] Notes are required.
- [ ] Override is flagged exactly per the rule above.
- [ ] Operators cannot open the queue.

## Tests

The decision rules and override flag are asserted in ticket 011's flow test. Manual checks cover layout and filters.

## Decisions

- Reject ends the flow at `assessed`; no survey or final decision follows.
- Override rule is category-based as stated above.

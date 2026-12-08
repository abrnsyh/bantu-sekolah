# 009 — Final decision

- Status: done
- Depends on: 008
- PRD: §5, §9.5

## Goal

The admin records the final eligibility decision after a survey.

## Scope

- Create a Filament page `App\Filament\Pages\FinalDecisionQueue`, visible to `admin` only.
- Lists applications with status `surveyed`, with student details, score, category, and survey result.
- Row action "Decide" opens a modal with:
  - `decision`: `layak` or `tidak_layak`, required.
  - `notes`, required.
- On save, create the single `final_decisions` row with `decided_by` and `decided_at = now()`, then set application status to `decided`.
- Refuse saving when the application is not `surveyed`.
- Operators and assessors get 403 on the page and its actions.

## Out of scope

- Reopening or reversing a decision.
- Notifications.

## Acceptance criteria

- [x] Only admin can open the page.
- [x] The list shows exactly the `surveyed` applications.
- [x] Saving a decision stores it, records the admin, and sets status `decided`.
- [x] A second decision for the same application is impossible.
- [x] Notes and decision are required.

## Tests

Authorization and the `surveyed → decided` transition are asserted in ticket 011.

## Decisions

- Decisions are one-way in this build; reversal is listed under README limitations.

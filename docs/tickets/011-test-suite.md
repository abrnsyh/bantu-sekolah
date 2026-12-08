# 011 — Test suite

- Status: pending
- Depends on: 005, 006, 007, 008, 009, 010
- PRD: §11, §14

## Goal

The minimum test matrix from §11 passes with `php artisan test`, plus the audit requirement from §14.

## Scope

Pest tests with `RefreshDatabase` and factories. No test may touch the seeded SQLite database file.

### Unit: `ScoringService`

Delivered in ticket 003. This ticket only confirms it still passes and covers:

- The §7.4 worked example.
- Very poor, poor, exactly-70, well-off, and anomaly cases with expected totals and categories.
- Every anomaly flag rule.

### Feature: import

Delivered in ticket 006. Confirm:

- Valid rows create scored applications.
- Duplicate NIK fails only that row with a reason.
- Invalid enum fails only that row with a reason.

### Feature: status flow

Create `tests/Feature/ApplicationFlowTest.php`:

- `scored → survey_pending → surveyed → decided` by invoking the same code paths as the UI actions.
- A reject decision produces `assessed` and no survey path.
- Override flag is set for proceed-on-`tidak` and reject-on-`direkomendasikan`, and not for either decision on `dipertimbangkan`.
- Notes are required on decisions.
- Saving a survey sets `surveyed` and stores the checklist.
- A final decision sets `decided`.

### Feature: authorization

Create `tests/Feature/AuthorizationTest.php`:

- An operator cannot access the final decision page or its actions (403).
- An operator cannot access the assessor queue or audit log.
- An assessor cannot access the audit log.
- Admin can access all workflow pages.

### Feature: audit

- An assessor override writes an audit row referencing the application and the acting user, with the expected old and new values.

## Acceptance criteria

- [ ] `php artisan test` passes from a clean database.
- [ ] Every §11 item has a covering test, each failing for the right reason if the behavior regresses.
- [ ] Tests create their own data; no dependency on demo seeds or execution order.
- [ ] No test asserts on random demo data.

## Decisions

- Tests are grouped by concern rather than one file per feature ticket, keeping the suite small.

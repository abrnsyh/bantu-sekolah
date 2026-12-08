# 010 — Audit log

- Status: pending
- Depends on: 002
- PRD: §9.6

## Goal

Every create, update, and delete on the four business tables is recorded and visible read-only to the admin.

## Scope

### Recording

Add `App\Observers\AuditObserver` (or one observer per model) attached to `Application`, `Assessment`, `HomeSurvey`, and `FinalDecision`:

- `action`: `created`, `updated`, or `deleted`.
- `user_id`: current authenticated user. Records written with no authenticated user (seeders, imports in tests) are acceptable only if the column is nullable; otherwise skip them. Prefer skipping in code over changing the schema.
- `application_id`: the model's application. For `Application` itself, its own id.
- `old_values` and `new_values`: on update, only the changed attributes with their previous and current values; on create, the new values with null old values; on delete, the old values with null new values.
- `created_at`: now.
- Do not observe `AuditLog`; that would recurse.
- Simple field values only: cast dates and enums to scalars before storing JSON.

### Viewing

Create `AuditLogResource` under `app/Filament/Resources`, admin only:

- Read-only: no create, edit, or delete actions.
- Columns: created at, user, application, action.
- Filter by application and action; default order newest first with `id` as tie-breaker.
- View action showing old and new values as readable key/value lists.

## Out of scope

- Logging user management changes.
- Log retention or exports.

## Acceptance criteria

- [ ] Creating, updating, and deleting an assessment, survey, or final decision writes a log row with correct old/new values.
- [ ] An assessor override, which updates both the application and creates an assessment, is recorded and traceable from the application.
- [ ] The admin page is read-only and filterable by application.
- [ ] Operators and assessors cannot open it.
- [ ] No log row is written for audit log changes themselves.

## Tests

The override-is-audited requirement from §14 is asserted in ticket 011.

## Decisions

- Logs store only changed attributes, keeping rows small.
- Rows created without an authenticated user are skipped rather than attributed to a system user.

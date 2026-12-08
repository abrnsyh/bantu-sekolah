# 001 — Project foundation

- Status: in progress
- Depends on: none
- PRD: §3, §4, §5, §14

## Goal

The application boots on SQLite with a Filament panel, three fixed roles, and email/password login.

## Scope

- SQLite is the only database. `.env.example` sets `DB_CONNECTION=sqlite`; the database file is created by the setup script. No Docker, Redis, or queue worker.
- Add `users.role` with an `App\Enums\UserRole` backed enum: `operator`, `asesor`, `admin` (§3). Cast the column on `User`. Use a string column, not a roles package: PRD §4 forbids extra large dependencies and the role set is fixed.
- `/admin` already exists via `AdminPanelProvider`. Keep login enabled, disable registration, and expose no public routes.
- Authorization uses policies and gates, not package roles. Role matrix to enforce as resources land:
  - `operator`: applications and import.
  - `asesor`: assessor queue, assessments, home surveys.
  - `admin`: everything, plus users, final decisions, and the audit log.
- Add `operator()`, `asesor()`, and `admin()` states to `UserFactory`.

## Out of scope

- Domain tables and models (ticket 002).
- Demo accounts (ticket 004).
- Per-resource permissions (implemented in the ticket that adds the resource).

## Acceptance criteria

- [ ] Fresh clone: `composer install`, copy `.env.example` to `.env`, `php artisan key:generate`, `php artisan migrate` succeeds on SQLite with no extra services.
- [ ] `/admin` redirects unauthenticated users to the login page. No registration page or route exists.
- [ ] `User::factory()->operator()`, `->asesor()`, and `->admin()` exist and persist the right role.
- [ ] `UserRole` is cast on the model; invalid values fail to cast.

## Tests

No test required here. Role authorization is covered by ticket 011.

## Decisions

- Role column plus policies instead of a roles/permissions package.

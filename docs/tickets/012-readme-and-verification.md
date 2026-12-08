# 012 — README and verification

- Status: pending
- Depends on: 001–011
- PRD: §13, §14

## Goal

A reviewer can clone, install, seed, and demo the app from the README alone. Every acceptance criterion in §14 is verified.

## Scope

### README (English)

Write `README.md` with the seven required parts from §13:

1. Understanding of the problem, in your own words.
2. Approach: how the six case-study steps map to features.
3. Assumptions and technical decisions with reasons: rule-based scoring not ML, SQLite, Laravel + Filament, weight and threshold basis, flags do not change the score, simulated SKTM, plus every decision listed in the tickets and in `docs/tickets/index.md`.
4. How to run from scratch: copy `.env.example`, `php artisan key:generate`, `composer install`, `php artisan migrate --seed`, `php artisan serve`, demo accounts.
5. Demo click path: import `database/samples/import_demo.csv`, open the queue, override an application, fill a survey, record a final decision, view the audit log.
6. Limitations and future development: weights unvalidated against real data, no OCR or SKTM verification, no DTKS integration, no notifications, no deployment, possible lightweight ML later, weight tuning in the UI, richer reports. No extra features in the build itself.
7. ERD (mermaid, copy §6) and a compact scoring formula table.

Mention the demo emails verbatim, including the `@sibantu.test` domain.

### Verification

Run through §14 on a clean clone or fresh database:

- [ ] `composer install`, `.env` copy, `key:generate`, `migrate --seed`, `serve` needs nothing else.
- [ ] Three demo accounts log in; each role sees only its menus and is blocked from other pages.
- [ ] ≥ 1,100 students; tables paginate, filter, and sort without slowdown.
- [ ] `import_demo.csv` gives the documented success/failure report.
- [ ] Score, category, breakdown, and flags match §7 values.
- [ ] Override requires notes and appears in the audit log.
- [ ] Full flow from application to final decision is demoable.
- [ ] `php artisan test` passes.
- [ ] README covers §13.
- [ ] Git history is small, meaningful commits, no secrets or generated files.

### Optional

The §9.7 dashboard (four numbers) only if time remains. Skip it by default; it is not a failure.

## Out of scope

- New features.
- Deployment.

## Acceptance criteria

- [ ] Every §14 checkbox passes on a fresh clone.
- [ ] The README's commands work exactly as written on Windows with Laravel Herd.
- [ ] No leftover debug code, unused imports, or commented-out blocks.

## Decisions

- The optional dashboard is skipped unless the rest is complete.
- Final pass: `vendor/bin/pint --format agent`.

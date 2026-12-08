# 014 — Role dashboards

- Status: pending
- Depends on: 005, 010, 013
- PRD: §9.8, §13, §14

## Goal

Each role lands on a dashboard that answers its daily questions using data already stored. No new tables, no dead metrics, no separate panels.

## Scope

### Approach

- Keep the default Filament `Dashboard` page and build `App\Filament\Widgets\*` widgets.
- Widgets are auto-discovered by `AdminPanelProvider`. Gate each one with `public static function canView(): bool` reading `auth()->user()->role`.
- Move every aggregate query into `App\Services\DashboardMetrics` so counts are testable and shared between widgets.
- Scope applicant metrics to the current academic year via `ApplicationValidation::currentAcademicYear()` (from ticket 013). Say so in the widget descriptions.
- Remove `FilamentInfoWidget` from the panel widget list; it is not informative. Keep `AccountWidget`.

### Visibility

| Widget group | Operator | Asesor | Admin |
|---|---|---|---|
| Operator intake | yes | no | yes |
| Assessor queue | no | yes | yes |
| Admin funnel and activity | no | no | yes |

Admin sees everything. No widget may leak data to a role that cannot open the matching page.

### Operator widgets

- **Intake stats** — current-year applications, drafts awaiting completion, submissions today, portal share (`created_by = null`), scored applications missing an SKTM.
- **Recent applications** — `TableWidget`, latest 8 by `submitted_at` then `id`: student name, class, status, source (`Portal siswa` when creator is null), score, submitted date.

### Assessor widgets

- **Queue stats** — `scored` queue size, flagged queue size (`whereJsonLength('flags', '>', 0)`), override count, age in days of the oldest queued application.
- **Score category chart** — doughnut of `score_results.category` for current-year applications that have a score.
- **Recent assessments** — `TableWidget`, latest 8 by `id` (the schema has no assessment timestamp): student, decision, override badge, notes excerpt. Note the id ordering as a limitation in the README.

### Admin widgets

- **Funnel stats** — counts per `applications.status`, `final_decisions` split (`layak` / `tidak_layak`), eligibility rate (eligible ÷ decisions), override rate (overrides ÷ assessments).
- **Survey outcomes chart** — doughnut of `home_surveys.result` (`sesuai` / `tidak_sesuai`).
- **Recent activity** — `TableWidget`, latest 8 `audit_logs` by `created_at` then `id`: user (`Portal siswa` when null), action, application, time.

### Data coverage

Every table earns a widget. Nothing is added to the schema.

| Data | Used by |
|---|---|
| `applications.status`, `submitted_at`, `created_by`, `academic_year` | Operator intake, admin funnel |
| `students` | Tables via application relation |
| `documents` | Missing-SKTM stat |
| `score_results.category`, `flags`, `total_score` | Queue stats, category chart, recent applications |
| `assessments.decision`, `is_override` | Queue stats, recent assessments, override rate |
| `home_surveys.result` | Survey outcomes chart |
| `final_decisions.decision` | Funnel stats, eligibility rate |
| `audit_logs` | Recent activity |
| `users.role` | Widget visibility |

### Presentation rules

- Format counts with `Number::format`. Show `-` for undefined rates instead of `NaN` or division errors.
- Empty database: widgets render zeros or an empty state, never an exception.
- Tables eager-load `student`, `scoreResult`, `creator`, and `application.student` as needed; no N+1.
- Charts use Filament chart widgets and built-in assets. No new dependency and no build step.
- Set `$sort` so operator widgets appear first, then assessor, then admin.

### Documentation

- README: add a dashboard section describing the three role views, the current-year scope, and the id-ordered assessment limitation. Add a dashboard step to the demo path.

## Out of scope

- Exports, date-range filters, polling, caching, or queued metric jobs.
- Custom dashboard layouts per role; visibility gating is enough.
- New columns or tables.

## Acceptance criteria

- [ ] Operator dashboard shows only operator widgets; assessor only assessor widgets; admin shows all three groups.
- [ ] Every number matches a direct `sqlite`/Eloquent check on the seeded database.
- [ ] Portal share counts `created_by = null` rows; the label reads `Portal siswa` in tables.
- [ ] Flagged count uses stored flag arrays and excludes empty flags.
- [ ] Rates handle zero denominators.
- [ ] Dashboard loads without errors on an empty database.
- [ ] `php artisan test` passes.
- [ ] README describes the dashboards and their scope.

## Tests

Create `tests/Feature/DashboardTest.php` with Pest and `RefreshDatabase`:

- Operator, assessor, and admin can load `/admin` (dashboard) successfully.
- `canView()` is true/false per role for one widget from each group.
- `DashboardMetrics` returns correct status, category, survey, decision, override, and portal-share counts from factory data.
- Rates are `null` or zero-safe with no assessments and no decisions.

## Decisions

- This expands PRD §9.8 from four numbers to three role views, using existing data only.
- Metrics use the current academic year; historical comparisons are out of scope.
- Assessment recency uses `id` descending because the schema has no timestamp; documented as a limitation.
- The panel keeps the default dashboard and gates widgets by role instead of creating three dashboard pages.

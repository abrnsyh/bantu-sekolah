# Tickets — Bantu Sekolah

Implementation plan derived from [`../PRD.md`](../PRD.md). Work top to bottom. A ticket is done when its acceptance criteria hold and the listed tests pass.

| #   | Ticket                                               | Depends on        | PRD                                       | Status      |
| --- | ---------------------------------------------------- | ----------------- | ----------------------------------------- | ----------- |
| 001 | [Project foundation](001-project-foundation.md)       | —                 | §3, §4, §5                                | done        |
| 002 | [Data model](002-data-model.md)                       | 001               | §6                                        | done        |
| 003 | [Scoring service](003-scoring-service.md)             | 002               | §7, §8.2, §11.1–11.2                      | done        |
| 004 | [Seeder and sample data](004-seeder.md)               | 002, 003          | §10                                       | done        |
| 005 | [Applications resource](005-applications-resource.md) | 002, 003          | §5, §8.1, §9.2, §12                       | done        |
| 006 | [CSV import](006-csv-import.md)                       | 003, 005          | §8.1, §9.3, §11.3                         | done        |
| 007 | [Assessor queue](007-assessor-queue.md)               | 003, 005          | §8.2, §9.4                                | done        |
| 008 | [Home survey](008-home-survey.md)                     | 007               | §5, §9.5                                  | done        |
| 009 | [Final decision](009-final-decision.md)               | 008               | §5, §9.6                                  | done        |
| 010 | [Audit log](010-audit-log.md)                         | 002               | §9.7                                      | done        |
| 011 | [Test suite](011-test-suite.md)                       | 005–010           | §11, §14                                  | done        |
| 012 | [README and verification](012-readme-and-verification.md) | 001–011       | §13, §14                                  | done        |
| 013 | [Student submission portal](013-student-portal.md)    | 005               | §3, §5, §8.1, §9.1, §11.6, §13, §14       | done        |
| 014 | [Role dashboards](014-role-dashboards.md)             | 005, 010, 013     | §9.8, §13, §14                            | done        |
| 015 | [Public home page](015-public-home-page.md)           | 013               | §2, §9.1, §13, §14                        | done        |
| 016 | [Student status lookup](016-student-status-lookup.md) | 013, 015          | §9.1, §14                                 | done        |

## Conventions

- One ticket is roughly one small commit, or a short series of small commits. PRD §14 requires a clean, meaningful history.
- The PRD wins when a ticket and the PRD disagree.
- Every assumption listed under a ticket's "Decisions" section must also appear in the README under "Assumptions and Technical Decisions".
- Before closing a ticket: run the narrowest tests for the slice, then `vendor/bin/pint --dirty --format agent`.
- Tests use Pest with `RefreshDatabase` and factories. No test may depend on the seeded demo database.
- The seeder writes with bulk inserts and bypasses Eloquent events, so demo data does not pollute the audit log.

## Decisions tracked across tickets

- Import CSV has no document columns; document score is 0 until an operator uploads files.
- Rejecting an application ends at status `assessed`; only a proceed decision reaches `survey_pending`.
- Override means a decision against the automatic category: proceed when the category is `tidak`, or reject when it is `direkomendasikan`. `dipertimbangkan` allows either decision without override.
- Workflow lists (queue, survey, final decision) are Filament pages over the `applications` table, not one resource per stage. This keeps the smallest code; §12's expected structure is a guide.
- Demo accounts use the PRD's `@sibantu.test` addresses verbatim, even though the product is named Bantu Sekolah.
- The student portal is public and unauthenticated. `applications.created_by = null` and `audit_logs.user_id = null` mark student actions.
- Portal submissions require complete data, so portal rows arrive `scored`; drafts remain an operator/import outcome.
- Portal and panel share `ApplicationValidation` field rules and the current academic-year helper. Existing students are reused by NIK/NISN.
- Dashboards reuse the default Filament dashboard and gate widgets by role. All metrics come from existing tables, scoped to the current academic year; no schema change.

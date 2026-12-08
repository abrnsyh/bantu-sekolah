# 006 — CSV import

- Status: pending
- Depends on: 003, 005
- PRD: §8.1, §9.2, §11.3

## Goal

Operators import applications from CSV and get an accurate per-row report.

## Scope

### Import action

- Add an "Import" action to the applications table, visible to operators and admins.
- Use Filament's import action when it can express the rules below; otherwise add one small importer service behind the same action. Do not build a second UI.
- Show a summary: X succeeded, Y failed, plus rows saved as draft with warnings.
- List failed rows with row number and reason. Filament's downloadable failure file is acceptable.
- Process rows independently (transaction per row) so one bad row does not abort the batch.

### Columns

Header names match §6 column names. Include only student and application fields; the import has no document columns.

```
nisn,nik,name,class_name,gender,birth_date,address,academic_year,total_income,family_members,school_children,parent_status,father_job,house_status,building_type,electricity
```

- The operator first enters student data, so `name`, `nik`, `nisn`, `class_name`, `gender`, `birth_date`, and `address` are part of the row.
- Document score is 0 for imported applications until files are uploaded. State this in the README.

### Row rules

- Malformed values fail the row: NIK not 16 digits, NISN not 10 digits, invalid enum, negative income, `school_children` greater than `family_members`, `family_members < 1`.
- Missing required values save the row as `draft` with no score and count as a warning, not a failure (§8.1).
- Duplicate NIK or NISN against the database fails the row with an explicit reason. A duplicate inside the file also fails.
- Match an existing student by NIK/NISN; if both identifiers point at different students, fail the row.
- An application for the same student and academic year already exists: fail the row.
- Valid complete rows are scored immediately via `ScoringService`, store their score row, and get status `scored`.
- Reuse the same validation rules as ticket 005 from one shared source; do not duplicate the rule list.

### Sample files

`database/samples/template_import.csv` and `database/samples/import_demo.csv` come from ticket 004. The template must import cleanly.

## Out of scope

- Excel/xlsx parsing. CSV only unless Filament provides more for free.
- Editing existing applications from import.

## Acceptance criteria

- [ ] Importing `import_demo.csv` reports the exact success/failure counts, and each failed row states its reason.
- [ ] Valid rows appear as `scored` with score rows.
- [ ] Duplicate NIK in the file fails only that row.
- [ ] Invalid enum fails only that row.
- [ ] A row with missing required values is saved as `draft` and reported as a warning.
- [ ] Importing the same file twice fails the second pass on duplicates instead of creating duplicates.

## Tests

Create `tests/Feature/ApplicationImportTest.php` with Pest (`RefreshDatabase`):

- Valid CSV creates scored applications with score rows.
- Duplicate NIK row fails and reports the reason; other rows still import.
- Invalid enum row fails and reports the reason.
- Missing required value creates a `draft` with no score row.

## Decisions

- CSV import excludes documents; document points stay 0 until upload.
- Missing required values import as drafts and are reported separately from failures.

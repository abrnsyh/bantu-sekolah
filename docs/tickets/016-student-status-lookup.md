# 016 — Student application status lookup

- Status: pending
- Depends on: 013, 015
- PRD: §9.1, §14 (post-PRD extension)

## Goal

A guest checks an application by its application ID from the public site. The result shows the current progress and the final eligibility stamp, without exposing personal data or documents.

## Scope

### Route and controller

- Add `GET /cek-status` named `student.status`, outside auth and outside the Filament panel.
- Protect the route with `throttle:10,1`.
- Add `App\Http\Controllers\StudentStatusController` with a single `__invoke(Request $request): View`.
- Read `application_id` from the query string. Validate it as `required|integer|min:1`.
- Missing or malformed input renders the form with a field error. Unknown IDs render `Nomor pengajuan tidak ditemukan.` Do not throw a 404 for a normal lookup miss.

### Result data

- Reuse `App\Services\ApplicationProgress::for()` as the only source of status labels, descriptions, steps, and the eligibility stamp. Do not duplicate the status mapping.
- Show the application number (`#ID`), academic year, progress label, progress description, step states, and the `LAYAK` / `TIDAK LAYAK` / `DITOLAK ASESOR` stamp when present.
- Do not show student name, NIK, NISN, address, documents, scores, assessor notes, or survey notes.
- Render the result in `resources/views/student/status.blade.php` extending `student.layout`. Keep it plain Blade with inline CSS; no new JavaScript or frontend dependency.

### Home page link

- Add a third CTA on `resources/views/home.blade.php`: **Cek Status Pengajuan** → `route('student.status')`.

### Documentation

- README: add the lookup step to the demo path.
- Document the privacy limitation: lookup uses only the sequential application ID, so the response is deliberately limited to status and eligibility. No personal data.

## Out of scope

- Login, accounts, email or WhatsApp notifications, application editing, document download, and recovery of a lost application ID.
- Adding an unguessable lookup token or NIK/NISN verification.

## Acceptance criteria

- [ ] The home page shows a working **Cek Status Pengajuan** CTA.
- [ ] `/cek-status` loads for guests and shows the ID form.
- [ ] A valid ID shows the application number, progress narrative, step states, and the decision stamp.
- [ ] Unknown or invalid IDs show a field error and never a second row or exception.
- [ ] The response contains no student PII, document path, score, or review notes.
- [ ] The route is limited to 10 requests per minute per IP.
- [ ] `php artisan test` passes.
- [ ] README documents the lookup flow and its privacy limitation.

## Tests

Create `tests/Feature/StudentStatusTest.php` with Pest and `RefreshDatabase`:

- A guest can open `/cek-status`.
- A valid application ID returns the status label and step labels.
- A decided `layak` application returns the `LAYAK` stamp; `tidak_layak` returns `TIDAK LAYAK`.
- An unknown ID and a non-numeric ID return an `application_id` field error.
- The response does not contain the student's NIK, address, or document path.
- The lookup route returns 429 after 10 requests in one minute.

## Decisions

- Lookup by ID only is an explicit product choice. Because IDs are sequential, the result is restricted to non-sensitive status data and rate limited.
- The public progress view reuses `ApplicationProgress` but renders its own plain-Blade markup. The Filament progress view depends on panel CSS.
- Status lookup does not reveal assessor or survey notes, scores, or documents.

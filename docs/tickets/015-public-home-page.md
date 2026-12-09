# 015 — Public home page

- Status: pending
- Depends on: 013
- PRD: §2, §9.1, §13, §14 (post-PRD extension)

## Goal

Replace the `/` redirect with a public landing page that explains the aid program and routes visitors to the student form or the staff login. All visible copy is Indonesian.

## Scope

### Route and view

- Change `GET /` from the redirect closure to `Route::view('/', 'home')->name('home')`. The page stays public and outside the Filament panel.
- Create `resources/views/home.blade.php` extending `student.layout`. Keep the existing plain Blade approach: inline CSS, no Vite, no JavaScript framework.
- Keep the copy short: program name, one-paragraph explanation, three simple steps, and the calls to action.

### Content and calls to action

- Primary CTA: **Daftar Bantuan Pendidikan** → `route('student.create')`.
- Secondary CTA: **Masuk Panel Staf** → `route('filament.admin.auth.login')`.
- Use a single `<h1>` and descriptive link text. No decorative images or new assets.
- The staff CTA targets the login page, not `/admin`, so guests never land on an auth redirect.

### Documentation

- README: add the home page to the demo path and describe its two CTAs.
- Add an assumption: the home page introduces the program but does not replace the PRD portal or panel.

## Out of scope

- Ticket 016 status lookup CTA.
- Announcements, statistics, contact forms, localization files, or admin-editable content.
- Authentication changes.

## Acceptance criteria

- [ ] `GET /` returns 200 and no longer redirects.
- [ ] The page is entirely in Indonesian.
- [ ] The primary CTA opens `/daftar`.
- [ ] The staff CTA opens `/admin/login`.
- [ ] Both routes are reachable without authentication.
- [ ] `php artisan test` passes.
- [ ] README mentions the home page and its CTAs.

## Tests

Create `tests/Feature/HomePageTest.php` with Pest:

- A guest can load `/` successfully.
- The page shows the Indonesian headline and both CTA labels.
- The CTA links resolve to the student form and Filament login routes.
- A fresh guest request does not redirect.

## Decisions

- The landing page lives in the Blade portal layout. It is not a Filament page.
- Two CTAs only. More sections wait until there is real content to show.
- Existing `/` redirect is replaced, not kept as a fallback.

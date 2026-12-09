---
paths:
  - 'app/Filament/**'
---

# Filament

## Reuse ApplicationValidation rules
Never duplicate field rules. Build HTTP and Filament validation from the rule arrays and helpers in `App\Services\ApplicationValidation`.

## Workflow pages and role gating
Model workflow stages as Filament Pages over the `applications` table, not one resource per stage. Gate pages and widgets by role with `canAccess()` or `canView()` reading `auth()->user()?->role`; admins see every group.

## Literal Indonesian UI copy
Write user-facing copy as literal Indonesian strings. Do not add `lang` files or `__()` translation keys.

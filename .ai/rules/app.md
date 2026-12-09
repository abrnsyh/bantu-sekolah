---
paths:
  - 'app/**'
---

# App

## Services own business logic
Put business logic in `app/Services` classes, not controllers, Filament pages, or models. Services query Eloquent directly and exchange plain arrays; there is no Actions, repository, DTO, or event/listener layer. Resolve services with `app()` inside observers and Filament closures.

## Prefer global helpers over facades
Use global helpers such as `auth()`, `config()`, `now()`, and `today()` instead of `Auth::`, `Config::`, or other facades in application code.

---
paths:
  - 'app/Models/**'
---

# Models

## Observers own model side effects
Register model side effects as observer classes in `app/Observers` and wire them explicitly in `AppServiceProvider::boot()`. Do not use `booted()` closures, events, or listeners.

## Domain models disable timestamps
Set `public $timestamps = false` on domain models and record times in explicit domain columns such as `submitted_at` or `scored_at`. `User` keeps framework timestamps.

## Domain models use $fillable
Use `protected $fillable` for mass assignment on domain models. `User` is the framework exception and may use `#[Fillable]` attributes.

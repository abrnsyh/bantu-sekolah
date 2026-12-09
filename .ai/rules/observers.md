---
paths:
  - 'app/Observers/**'
---

# Observers

## Observers own model side effects
Register model side effects as observer classes in `app/Observers` and wire them explicitly in `AppServiceProvider::boot()`. Do not use `booted()` closures, events, or listeners.

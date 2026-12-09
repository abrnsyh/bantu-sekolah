---
paths:
  - 'database/migrations/**'
---

# Migrations

## Store enums as strings
Store enum values in string columns and cast them to backed enums in models. Do not use database `enum()` columns.

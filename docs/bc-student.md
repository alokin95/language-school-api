# BC: Student

Responsible for **student identity** — the single source of truth for student profiles. No other BC may create or mutate student records without going through this context.

---

## Domain concepts

### Student

A student has a first name, last name, and an optional nickname, email, and phone. The full name is a computed value — never stored separately.

Every student has a type that determines what data is tracked and what the billing model is:

| Type | Meaning |
|------|---------|
| `platform` | Subscribed to the platform only. Has a tier, streak, and content level. |
| `one_on_one` | Private lessons only. No platform data. |
| `both` | Active on the platform and attending private lessons. |

Students imported from legacy data are always created as `one_on_one`.

### StudentId

UUID value object. The only thing other BCs are allowed to hold — never a `Student` entity reference.

---

## Routes

| Method | Route | Description |
|--------|-------|-------------|
| `POST` | `/api/students` | Create a student |
| `GET` | `/api/students/{id}` | Get a student by ID |
| `POST` | `/api/students/import/preview` | Preview XLS import (streaming response) |
| `POST` | `/api/students/import` | Confirm import |

---

## Import flow

Follows the shared Preview → Confirm pattern (see `BUSINESS-LOGIC.md`).

### Preview specifics

- Input: `.xlsx` file upload.
- Each row contains a name cell that may encode one or more students using Serbian naming conventions (e.g. `Ana,Marta Jovic`, `Jasmina i Boško Šarović`). The parser resolves these into individual `firstName`/`lastName` pairs.
- A bulk database lookup checks which students already exist.
- Each row in the response carries an `alreadyExists` flag. Existing students are shown but not re-created on Confirm.
- Response is streamed row by row — do not buffer the full file in memory.

### Confirm specifics

- Input: array of `firstName`/`lastName` pairs.
- The handler independently re-queries the database — does not trust the `alreadyExists` flag from Preview.
- Duplicates within the payload itself are also skipped.
- Only genuinely new students are created and committed.

---

## Invariants

1. `firstName` and `lastName` must not be empty — enforced by the aggregate constructor.
2. Imported students are always `one_on_one` — this is not configurable at import time.
3. Confirm is idempotent with respect to existing students — re-submitting a name that already exists is silently skipped, not an error.

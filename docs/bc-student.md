# BC: Student

Responsible for **student identity** — the single source of truth for student profiles. No other BC may create or mutate student records without going through this context.

---

## Domain concepts

### Student

A student has a first name, an optional last name, and optional nickname, email, and phone. The full name is a computed value — never stored separately.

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

## HTTP routes

| Method | Route | Description |
|--------|-------|-------------|
| `POST` | `/api/students` | Create a student manually |
| `GET` | `/api/students/{id}` | Get a student by ID (stub — 501) |

Manual creation via API requires both `firstName` and `lastName`. `lastName` is nullable only for imported students (created via the console command).

---

## Import flow (console command)

Historical student data is imported as Phase 1 of `parliamo:import-lessons`. See `APPLICATION-FLOW.md` — Flow 3 for the full flow.

The Student BC's role:

1. **`StudentFileParser` port** — implemented by `StudentSheetParser`, reads the `Učenici` sheet (column 0 = full name), normalizes names to title case at parse time, yields normalized full name strings.
2. **`ImportStudentsHandler`** — receives a `StringCollection` of names. For each name: splits into `firstName`/`lastName`, checks if a student already exists by that name, creates via `Student::import()` only if not found. Idempotent.

The `Učenici` sheet is the authoritative student source. Students are never created on-the-fly during lesson import.

---

## Adapter: DoctrineParticipantImportResolver

Lives in `Student\Infrastructure\Adapter`. Implements `ParticipantImportResolver` (a Scheduling BC port).

Find-only: for each name in the `StringCollection`, splits into `firstName`/`lastName` and searches the DB. Found students are added to the `ParticipantIdMap`. Not-found names are silently omitted — no student is ever created here.

---

## Invariants

1. `firstName` must not be empty — enforced by the aggregate constructor.
2. `lastName` is nullable — allowed for imported students whose names could not be split (e.g. group names, single-word handles).
3. Imported students are always `one_on_one`.
4. `ImportStudentsHandler` is idempotent — re-submitting an existing name is silently skipped.
5. `DoctrineParticipantImportResolver` never creates students — it only looks them up.

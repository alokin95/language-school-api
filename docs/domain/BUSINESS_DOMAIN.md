# Language School API — Business Domain & User Flow Documentation

## Overview

This application manages lessons and students for a language school. It supports two primary workflows:
scheduling new lessons and importing **legacy data** from `.xlsx` files. This document describes
the business domain concepts, bounded contexts, and the mandatory user flows that drive the system.

---

## Bounded Contexts

The system is split into two isolated Bounded Contexts (BC). Each context owns its data and logic
and communicates with the other only through well-defined interfaces (Ports).

### 1. `Scheduling` BC
Responsible for everything related to **lessons**: scheduling them, tracking their status,
payment status, and associating them with a participant (student) via a UUID reference.

> This context **does not own student data**. It only holds a reference (`ParticipantId`) to a
> student that lives in the `Student` BC. It never stores names directly on a `Lesson` entity.

### 2. `Student` BC
Responsible for managing **student profiles**: creating them, retrieving them, and providing their
identifiers to other contexts upon request.

> This context is the **single source of truth** for student identity. No other context may create
> or mutate student records without going through this context.

---

## Core Domain Concepts

| Concept | Belongs To | Description |
|---|---|---|
| `Lesson` | `Scheduling` | A single teaching session. Has a date, amount, payment status, lesson status, and a participant reference. |
| `ParticipantId` | `Scheduling` | A UUID value object referencing a student from the `Student` BC. |
| `Student` | `Student` | A person enrolled or being tracked in the system. Has a first name, last name, and a unique ID. |
| `StudentId` | `Student` | A UUID value object representing a student's unique identity. |

---

## Feature: Legacy Data Import (Lesson Import)

### Business Purpose

Lesson Import exists to allow administrators to **migrate historical lesson records** from spreadsheet
files (`.xlsx`) into the system. This is not a regular scheduling operation — it is a one-time or
occasional bulk data entry tool for legacy data.

Because the imported data may reference students that do not yet exist in the system, the import
process must handle both known and unknown participants gracefully.

---

## Mandatory Two-Step Flow: Preview → Confirm

> ⚠️ **IMPORTANT: Import cannot happen without a preceding Preview.**
>
> The `Confirm Import` endpoint (`POST /api/lessons/import`) **must not be called directly**
> without first completing the Preview step. The Preview step is what resolves participant
> identities and prepares the enriched payload that Confirm expects.
>
> Calling Confirm with unresolved participant data (e.g., names instead of IDs) will result
> in a validation error.

---

### Step 1 — Preview (`POST /api/lessons/import/preview`)

**Who triggers it:** The administrator uploads an `.xlsx` file via the UI.

**What happens:**

1. The file is parsed row by row (streaming, memory-efficient).
2. For each row, the system attempts to parse: date, full name, lesson status, payment status,
   and amount paid.
3. Rows with parsing errors (invalid date format, missing fields, unknown status, etc.) are marked
   as **invalid** and returned to the UI with an error message. They are **not skipped silently**.
4. For valid rows, the system performs a **bulk lookup** in the `Student` BC to check whether each
   participant already exists in the database:
   - If a student **exists** → their `StudentId` (UUID) is attached to that row.
   - If a student **does not exist** → the row is returned with `participantId: null`,
     indicating they will be created during the Confirm step.
5. The enriched preview data is returned to the UI as a streamed JSON response.

**What does NOT happen during Preview:**
- No `Lesson` entities are created.
- No students are created in the database.
- Nothing is written to the database at all.

**Why:** If the user reviews the preview table and decides to abandon the import, the system
remains in a clean state. No orphan records are left behind.

**UI responsibility after Preview:**
- Display the enriched table to the administrator.
- Allow editing of rows (changing amount, status, date).
- If a name is changed → the `participantId` for that row must be reset to `null` by the frontend,
  signaling that the identity is now unresolved and must be re-resolved on Confirm.
- Allow adding new rows or removing rows.
- The administrator clicks **"Confirm Import"** only when satisfied with the data.

---

### Step 2 — Confirm Import (`POST /api/lessons/import`)

**Who triggers it:** The administrator clicks "Confirm Import" on the UI after reviewing the preview.

**What the UI sends:**
The full, possibly edited, list of lesson rows. Each row contains:
- `date`, `amount`, `paymentStatus`, `status`
- `participantId` (UUID if the student was known from Preview, `null` if unknown or name was changed)
- `firstName`, `lastName` (used only for resolving unknown participants — not stored on the Lesson)

**What happens:**

1. **Structural validation:** The payload is validated for type correctness (valid date format, numeric
   amount, known enum values for status fields).
2. **Identity vetting (Anti-Corruption):** All rows that carry a non-null `participantId` are
   collected into a single list. A **bulk existence check** is performed against the `Student` BC:
   - If any UUID in the list does not exist in the database → the entire import is **rejected**
     with a 422 error. This prevents tampered or stale IDs from being persisted.
3. **Participant resolution for unknown rows:** For rows where `participantId` is `null`,
   the system calls the `Student` BC to **get or create** the student by name. The resulting
   `StudentId` is used for that row's `Lesson` entity.
4. **Domain aggregate creation:** For each valid row, a `Lesson` aggregate is created via
   `Lesson::import(...)`. The aggregate enforces internal business invariants (e.g. status
   consistency rules). If a domain rule is violated, an exception is thrown.
5. **Atomic persistence:** All `Lesson` entities are persisted in a single transaction.
   If any row fails at the domain level, **no lessons are written** to the database.
   The operation is all-or-nothing.
6. **Event dispatch:** Upon successful commit, a `LessonImported` domain event is fired for
   each created lesson. Other parts of the system (e.g. notifications) may react to these events.

**HTTP response:** `201 Created` on success, or an appropriate 4xx error with a description of
what failed and on which row.

---

## Feature: Legacy Data Import (Student Import)

### Business Purpose

Similar to Lesson Import, we allow a bulk import of Students from `.xls/.xlsx` legacy files. This is also split into two mandatory steps to keep the frontend stateless and maintain data integrity.

### Step 1 — Preview Students (`POST /api/students/import/preview`)

**What happens:**
1. File uploaded (usually single column with `Firstname Lastname` pairs).
2. The server reads the file in streamed chunks (memory efficiency).
3. Complex name parsing resolves typical Serbian naming conventions (`Ana,Marta Jovic`, `Jasmina i Boško Šarović`).
4. A bulk query identifies which students already exist.
5. Streamed JSON array is yielded back with an `alreadyExists: true/false` flag.

### Step 2 — Confirm Students (`POST /api/students/import`)

**What happens:**
1. The administrator sends the finalized JSON payload containing an array of `firstName` and `lastName`.
2. The server does NOT trust the frontend. It fetches the database again with a dynamic Domain Specification query to build a quick lookup map of existing students.
3. The server iteratively checks the payload against this map and skips duplicates (both from the DB and within the payload itself).
4. New participants are created as aggregates and atomically committed.

---

## Flow Diagram

```
Administrator
     │
     │  1. Uploads .xlsx file
     ▼
POST /api/lessons/import/preview
     │
     │  Parses file (streaming)
     │  Bulk checks Student BC (read-only)
     │  Returns enriched rows (with/without participantId)
     │
     ▼
UI Preview Table
     │
     │  Administrator reviews, edits, removes, adds rows
     │  (name change → participantId set to null by frontend)
     │
     ▼ (Administrator clicks "Confirm Import")
     │
POST /api/lessons/import
     │
     ├─► Structural validation
     ├─► Bulk vetting of existing participantIds (anti-corruption)
     ├─► Get-or-create students for null participantId rows
     ├─► Domain aggregate creation (Lesson::import)
     ├─► Atomic commit (all or nothing)
     └─► LessonImported events dispatched
          │
          └─► (future) Email notification, reporting, etc.
```

---

## Important Architectural Notes for Developers

### Why does `Lesson` not store `firstName`/`lastName`?

The `Scheduling` BC stores only a `ParticipantId` reference on the `Lesson` entity, not the
student's name. This is intentional:
- Names can change. Storing them on `Lesson` would require updating thousands of records
  whenever a student profile is updated.
- The `Scheduling` domain has no business logic that depends on a student's name.
  It only needs to know **who** (by ID) is assigned to a lesson.
- Names are only used for **read (query) purposes**, resolved via a JOIN or API composition
  at query time. They are never part of the write model.

### Why is Preview read-only toward the database?

Creating students during Preview would leave orphan `Student` records if the administrator
abandons the import after the Preview step. By deferring all writes to the Confirm step,
the system guarantees that every created `Student` has at least one associated `Lesson`.

### Why is there a bulk vetting step on Confirm?

The frontend is not trusted. Between Preview and Confirm, the administrator (or a malicious actor)
could modify `participantId` values in the payload. The vetting step ensures that every
non-null UUID actually exists in the `Student` BC before any lesson is persisted.

### Transaction scope

The `UnitOfWork` commit on the `Scheduling` side covers only `Lesson` aggregates.
Student creation (for `null` participant rows) is committed by the `Student` BC independently,
before the lesson commit begins. If lesson creation fails after students have been created,
those students remain in the database — this is acceptable because a student without a lesson
is a valid state (they can be assigned to future lessons). What is never acceptable is a
lesson with a non-existent participant.

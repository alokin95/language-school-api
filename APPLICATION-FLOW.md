# Application Flow — language-school-api

> This document explains how the API is used end-to-end — which routes exist, who calls them, in what order, and why. Read this before reading individual BC docs.

---

## System overview

This is a **REST API** consumed exclusively by the `parliamo-admin` frontend (a React SPA running on `localhost:5173` in dev). There is no public-facing API and no authentication yet.

```
[parliamo-admin SPA]  ──HTTP──►  [language-school-api]  ──►  [MySQL database]
  localhost:5173                    localhost:8000

[CLI]  ──────────────────────────►  [language-school-api]  ──►  [MySQL database]
         bin/console parliamo:*
```

The SPA communicates through a Vite dev proxy: all `/api/*` requests from the browser are forwarded transparently to `http://127.0.0.1:8000`.

---

## All HTTP routes

| Method | Route | Description |
|--------|-------|-------------|
| `POST` | `/api/students` | Create a single student |
| `GET` | `/api/students/{id}` | Fetch one student by UUID (stub — returns 501) |
| `POST` | `/api/packages` | Create a package template |
| `GET` | `/api/packages/{id}` | Fetch one package by UUID (stub — returns 501) |

---

## All console commands

| Command | Description |
|---------|-------------|
| `parliamo:import-lessons` | Import historical lessons from an Excel file |

---

## Flow 1 — Create a student manually

The admin fills a form in the Students page and submits.

```
SPA  ──POST /api/students──►  CreateStudentController
                                   │
                                   ▼
                              CommandBus.dispatch(CreateStudent)
                                   │
                                   ▼
                              CreateStudentHandler
                                   │
                                   ├── Student::create(...)
                                   ├── repository.save(student)  [persist]
                                   └── dispatch StudentCreated event
                                         → StudentProjection writes student_read_model
                                         [DoctrineTransactionalMiddleware flushes + commits]

◄── 201 Created  { "id": "<uuid>" }
```

---

## Flow 2 — Create a package template

The admin fills a package form in the Packages page.

```
SPA  ──POST /api/packages──►  CreatePackageController
                                   │
                                   ▼
                              CommandBus.dispatch(CreatePackage)
                                   │
                                   ▼
                              CreatePackageHandler
                                   │
                                   ├── check name uniqueness (PackageRepository.existsByName)
                                   │     if duplicate → throw PackageNameAlreadyExistsException → 409 Conflict
                                   ├── Package::create(...)
                                   ├── repository.save(package)  [persist]
                                   └── dispatch PackageCreated event
                                         [DoctrineTransactionalMiddleware flushes + commits]

◄── 201 Created  { "id": "<uuid>" }  +  Location header
```

---

## Flow 3 — Import historical lessons (console command)

Imports student and lesson data from the `Evidencija časova.xlsx` Excel file. Two-phase, idempotent, safe to re-run.

```
bin/console parliamo:import-lessons <file.xlsx> [--dry-run]
                │
                │   [TransactionManager opens a single outer transaction]
                │   [DoctrineTransactionalMiddleware detects it and acts as pass-through for both phases]
                │
                ├── PHASE 1: students
                │     StudentSheetParser.parse(file)  [implements StudentFileParser port]
                │           finds sheet "Učenici", yields normalized full names
                │           (title-cased via mb_convert_case)
                │                 │
                │                 ▼
                │           MessageBus.handle(ImportStudents)
                │                 │
                │                 ▼
                │           ImportStudentsHandler
                │                 └── for each name:
                │                       ├── splitName → firstName, lastName
                │                       ├── searchBy(firstName, lastName) → skip if found
                │                       └── Student::import() + save + dispatch StudentImported
                │                             → StudentProjection writes student_read_model
                │
                ├── [em->flush() — students written to DB within transaction so resolver can find them]
                │
                ├── PHASE 2: lessons
                │     LessonSheetParser.parse(file)  [implements LessonFileParser port]
                │           finds sheet "Časovi", yields LessonRow DTOs
                │           (participant name title-cased at parse time)
                │                 │
                │                 ▼
                │           MessageBus.handle(ImportLessons)
                │                 │
                │                 ▼
                │           ImportLessonsHandler
                │                 ├── ParticipantImportResolver.resolveAll(names)
                │                 │     [ACL: DoctrineParticipantImportResolver in Student BC]
                │                 │     ├── searchBy(firstName + lastName) for each name
                │                 │     ├── found → added to ParticipantIdMap
                │                 │     └── not found → omitted (lesson will be skipped)
                │                 │
                │                 └── for each LessonRow:
                │                       ├── resolveId(participantName) → null → skip
                │                       ├── track occurrence count for (date, participantId)
                │                       ├── LessonImportLedger.hasBeenImported(date, id, occurrence) → skip
                │                       ├── Lesson::import(LessonSchedule(date, time=null, tz=Europe/Belgrade), ...)
                │                       └── if !dryRun:
                │                             ├── repository.save(lesson)
                │                             └── LessonImportLedger.record(date, id, occurrence)
                │
                └── [TransactionManager: flush + commit — or rollback if either phase threw]
                      If lesson import fails, student creation is also rolled back.

Output table:
  Students created | N
  Lessons imported | N
  Lessons skipped  | N
```

### Idempotency

Tracked by the `lesson_import_ledger` table with PK `(date, participant_id, occurrence)`. The occurrence counter handles the case where a participant has multiple legitimate lessons on the same date — each gets its own occurrence slot. Re-running the command skips any `(date, participant_id, occurrence)` triple already in the ledger.

### Dry run

Pass `--dry-run` to parse and preview without persisting anything. Students are not created and the ledger is not updated.

### Name normalization

All names are normalized at parse time in both parsers using `mb_convert_case(MB_CASE_TITLE)`:

```
"elena nedeljkovic"  →  "Elena Nedeljkovic"
"IVAN PETROVIĆ"      →  "Ivan Petrović"
```

This ensures consistent matching between student names (from `Učenici`) and participant names (from `Časovi`) without requiring manual Excel fixes.

### Name splitting heuristic

After normalization, names are split into `firstName`/`lastName` for DB lookup:

- Exactly 2 words, second word has no spaces and is not a conjunction (`i`) → `firstName lastName` (e.g. `"Nikolina Gagovic"`)
- Anything else → entire string as `firstName`, `lastName = null` (e.g. `"Jasmina I Bosko"`, `"Četvrtaci"`)

---

## Error response shape

All domain errors return `application/problem+json` (RFC 7807):

```json
{
  "type":   "/errors/package/name-already-exists",
  "title":  "Conflict",
  "status": 409,
  "detail": "A package named \"Italian A1\" already exists"
}
```

| Exception type | HTTP status |
|----------------|-------------|
| `InvalidArgumentException` | 422 Unprocessable Entity |
| `NotFoundException` | 404 Not Found |
| Any other `DomainException` | 409 Conflict |

---

## What is NOT yet implemented

All routes listed here are the only ones that exist. The rest of the admin UI (engagements, contracts, payments, schedule, inquiries, lessons list) still runs on mock in-memory state in the frontend. When these features are added to the API, each page file in `parliamo-admin` has a comment at the top documenting the intended endpoint.

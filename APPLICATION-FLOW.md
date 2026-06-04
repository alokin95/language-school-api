# Application Flow — language-school-api

> This document explains how the API is used end-to-end — which routes exist, who calls them, in what order, and why. Read this before reading individual BC docs.

---

## System overview

This is a **REST API** consumed exclusively by the `parliamo-admin` frontend (a React SPA running on `localhost:5173` in dev). There is no public-facing API and no authentication yet.

```
[parliamo-admin SPA]  ──HTTP──►  [language-school-api]  ──►  [MySQL database]
  localhost:5173                    localhost:8000
```

The SPA communicates through a Vite dev proxy: all `/api/*` requests from the browser are forwarded transparently to `http://127.0.0.1:8000`.

---

## All routes

| Method | Route | Description |
|--------|-------|-------------|
| `POST` | `/api/students` | Create a single student |
| `GET` | `/api/students/{id}` | Fetch one student by UUID |
| `POST` | `/api/students/import/preview` | Preview an XLS student import (streaming, read-only) |
| `POST` | `/api/students/import` | Confirm and persist a student import |
| `POST` | `/api/packages` | Create a package template |
| `POST` | `/api/lessons/import/preview` | Preview an XLS lesson import (streaming, read-only) |
| `POST` | `/api/lessons/import` | Confirm and persist a lesson import |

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
                                   ├── check for duplicate name (StudentRepository.existsByName)
                                   ├── Student::create(...)
                                   └── repository.save(student)
                                         [DoctrineTransactionalMiddleware flushes + commits]

◄── 201 Created  { "id": "<uuid>" }
```

---

## Flow 2 — Two-phase student import (Preview → Confirm)

The admin uploads an `.xlsx` file with student names. The UI shows a preview, lets the admin edit rows, then confirms.

### Step 1 — Preview (read-only)

```
SPA  ──POST /api/students/import/preview  (multipart, file)──►  PreviewStudentsImportController
                                                                      │
                                                                      ▼
                                                                 QueryBus.query(PreviewStudentsImport)
                                                                      │
                                                                      ▼
                                                                 PreviewStudentsImportHandler
                                                                      │
                                                                      ├── parse .xlsx rows (XlsFileParser)
                                                                      ├── batch DB lookup: which names already exist?
                                                                      └── yield PreviewRowReadModel per row

◄── 200 StreamedJsonResponse  { "data": [ { firstName, lastName, alreadyExists }, ... ] }
```

Response is streamed — rows arrive as they are parsed. No database writes happen here.

### Step 2 — Confirm

The SPA sends back the (possibly edited) rows. The API re-validates and creates only genuinely new students.

```
SPA  ──POST /api/students/import  (JSON body: [{ firstName, lastName }, ...])──►  ConfirmStudentsImportController
                                                                                        │
                                                                                        ▼
                                                                                   CommandBus.dispatch(ConfirmStudentsImport)
                                                                                        │
                                                                                        ▼
                                                                                   ConfirmStudentsImportHandler
                                                                                        │
                                                                                        ├── re-query DB for existing names (does NOT trust preview result)
                                                                                        ├── skip duplicates within payload
                                                                                        ├── create Student aggregates for new names
                                                                                        └── repository.save() for each new student
                                                                                              [DoctrineTransactionalMiddleware flushes + commits atomically]

◄── 201 Created  []
```

**Important:** Confirm is idempotent — submitting the same name twice never errors; it just skips.

---

## Flow 3 — Two-phase lesson import (Preview → Confirm)

The admin uploads an `.xlsx` file with lesson records. Identical two-phase pattern to student import.

### Step 1 — Preview (read-only)

```
SPA  ──POST /api/lessons/import/preview  (multipart, file)──►  PreviewLessonsImportController
                                                                     │
                                                                     ▼
                                                                QueryBus.query(PreviewLessonsImport)
                                                                     │
                                                                     ▼
                                                                PreviewLessonsImportHandler
                                                                     │
                                                                     ├── parse .xlsx rows (XlsFileParser)
                                                                     │     each row: date, full name, status, payment status, amount
                                                                     ├── buffer 100 rows at a time
                                                                     ├── batch DB lookup: resolve names → participant UUIDs (ParticipantResolver)
                                                                     └── yield PreviewRowReadModel per row
                                                                           { isValid, errorCode|null, date|null, firstName|null, lastName|null,
                                                                             status|null, paymentStatus|null, amountPaid|null, participantId|null, rawRow }

◄── 200 StreamedJsonResponse  { "data": [ ... ] }
```

`participantId: null` on a valid row means the student was not found in the system — they will be created on Confirm.

Invalid rows (`isValid: false`) are yielded immediately with an `errorCode` (machine-readable translation key). **Partial parse data is included**: fields that were successfully parsed before the error point are populated; fields the parser never reached are `null`. The frontend uses this to pre-fill inline correction inputs. They appear before their neighbouring valid rows in the stream because valid rows are buffered for batch resolution.

### Step 2 — Confirm

```
SPA  ──POST /api/lessons/import  (JSON body: ConfirmLessonImportCollection)──►  ConfirmLessonsImportController
                                                                                      │
                                                                                      ▼
                                                                                 CommandBus.dispatch(ConfirmLessonsImport)
                                                                                      │
                                                                                      ▼
                                                                                 ConfirmLessonsImportHandler
                                                                                      │
                                                                                      ├── anti-corruption: bulk-check all non-null participantIds still exist
                                                                                      │     if any UUID is invalid → reject entire import (422)
                                                                                      ├── for rows with participantId=null → get-or-create student by name (Student BC)
                                                                                      ├── create Lesson aggregates
                                                                                      └── persist atomically

◄── 201 Created  []
```

---

## Flow 4 — Create a package template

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
                                   └── repository.save(package)
                                         [DoctrineTransactionalMiddleware flushes + commits]

◄── 201 Created  { "id": "<uuid>" }  +  Location header
```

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

Non-domain exceptions (bugs, unhandled cases) return Symfony's default 500 HTML in dev.

---

## What is NOT yet implemented

All routes listed here are the only ones that exist. The rest of the admin UI (engagements, contracts, payments, schedule, inquiries) still runs on mock in-memory state in the frontend. When these features are added to the API, each page file in `parliamo-admin` has a comment at the top documenting the intended endpoint.

# BC: Scheduling

Responsible for **lessons** — scheduling, status, and payment tracking. This context does not own student data. It holds only an opaque ID reference to a student that lives in the Student BC.

---

## Domain concepts

### Lesson

A lesson represents a single teaching session. It has:

- **Date** — when the lesson takes place.
- **Participant ID** — an opaque UUID reference to the Student BC. Never a name, never a Student entity.
- **Amount** — monetary value of the lesson.
- **Payment status** — whether the lesson has been paid (`paid`, `unpaid`, or `na` for engagement-billed lessons).
- **Status** — `scheduled`, `held`, or `cancelled`.

A lesson never stores the student's name. Names are resolved at query time via a join or API composition — they are not part of the write model.

### Why no names on Lesson

Names can change. Storing them on lessons would require updating thousands of records whenever a student profile is updated. The Scheduling domain has no business logic that depends on a name — it only needs to know *who* (by ID) attended.

---

## Routes

| Method | Route | Description |
|--------|-------|-------------|
| `POST` | `/api/lessons/import/preview` | Preview XLS import (streaming response) |
| `POST` | `/api/lessons/import` | Confirm import |

---

## Import flow

Follows the shared Preview → Confirm pattern (see `BUSINESS-LOGIC.md`).

### Preview specifics

- Input: `.xlsx` file upload.
- Each row is parsed for: date, full name, lesson status, payment status, and amount.
- Parse errors (invalid date, unknown status value, missing fields) are returned with an error message per row — never silently skipped.
- A bulk lookup in the Student BC resolves names to participant IDs:
  - Known student → row carries a `participantId` (UUID).
  - Unknown student → row carries `participantId: null`.
- Response is streamed row by row — do not buffer the full file in memory.

### Preview read model

The handler yields `PreviewRowReadModel` — a flat DTO that is the public contract of this query. It does not expose any domain types (`Status` and `PaymentStatus` enums are serialized to their string values; `errorCode` is a string key, not a domain exception).

| Field | Valid row | Invalid row |
|-------|-----------|-------------|
| `isValid` | `true` | `false` |
| `errorCode` | `null` | key string (e.g. `parseErrorInvalidDate`) |
| `date` | parsed date string | `null` if date failed, otherwise the parsed value |
| `firstName` | parsed value | `null` if name failed, otherwise the parsed value |
| `lastName` | parsed value | `null` if name failed, otherwise the parsed value |
| `status` | enum string value | `null` if status failed or not yet reached |
| `paymentStatus` | enum string value | `null` if payment failed or not yet reached |
| `amountPaid` | float | `null` if amount failed or not yet reached |
| `participantId` | UUID or `null` if student not found | always `null` |
| `rawRow` | original cell values from the file | original cell values from the file |

**Partial data on invalid rows:** The parser validates fields in order (date → name → status → payment → amount). Fields that were successfully parsed before the error are included in the read model even for invalid rows. The frontend uses this to pre-fill inline correction forms.

**Error codes** are machine-readable translation keys consumed by the frontend (`sr.json` `Lessons` namespace). Do not use human-readable strings here.

| `errorCode` | Trigger |
|-------------|---------|
| `parseErrorInvalidDate` | Column 1 is not a date |
| `parseErrorStudentNameRequired` | Column 2 is blank |
| `parseErrorLastNameRequired` | Column 2 contains only one word (no last name) |
| `parseErrorMultipleStudentsInCell` | Column 2 contains `,`, `;`, or ` i ` |
| `parseErrorLessonStatusMissing` | Column 3 is blank |
| `parseErrorUnknownLessonStatus` | Column 3 is not `Održan` or `Neodržan` |
| `parseErrorPaymentStatusMissing` | Column 4 is blank |
| `parseErrorUnknownPaymentStatus` | Column 4 is not `Da` or `Ne` |
| `parseErrorAmountNotNumeric` | Column 5 is not numeric |

Invalid rows (`isValid: false`) are yielded immediately when encountered. Valid rows are buffered in batches of 100, resolved in a single bulk query, then yielded as enriched read models. **This means invalid rows may appear before their neighbouring valid rows in the output stream.** The administrator is expected to handle this ordering in the UI.

`ParsedRowDto` is an internal artifact of the file parser — it never appears in the HTTP response. It uses the same flat field structure as `PreviewRowReadModel` but carries typed domain enums (`Status`, `PaymentStatus`) instead of their string representations.

### Confirm specifics

- Input: enriched payload from Preview, possibly edited by the administrator.
- **Anti-corruption vetting**: all non-null `participantId` values are bulk-checked against the Student BC. If any UUID does not exist, the entire import is rejected (HTTP 422). This prevents tampered or stale IDs from being persisted.
- For rows with `participantId: null`: the handler resolves the participant by calling the Student BC (get-or-create by name). The resulting ID is used for the lesson — the name is discarded.
- All lessons are created as domain aggregates and committed atomically.

**Transaction note:** Student creation (for null-participant rows) is committed by the Student BC before the lesson commit begins. If the lesson commit fails afterward, those students remain in the database. This is acceptable — a student without a lesson is a valid state. A lesson with a non-existent participant is not.

---

## Port: ParticipantResolver

The Scheduling Application layer depends on a port interface to resolve participant identities. The implementation is an adapter in Infrastructure that calls the Student BC. This keeps the Application layer free of any direct dependency on the Student BC's internals.

---

## Invariants

1. A lesson never stores a student's name — only a participant ID.
2. Confirm must vet all non-null participant IDs before any lesson is persisted.
3. If any row fails domain validation, no rows are written to the database.
4. Preview is strictly read-only — no database writes under any circumstances.
5. Student records created during Confirm (for null-participant rows) are not rolled back if the lesson commit fails — this is intentional.

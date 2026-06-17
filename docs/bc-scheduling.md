# BC: Scheduling

Responsible for **lessons** — scheduling, status, and payment tracking. This context does not own student data. It holds only an opaque ID reference to a student that lives in the Student BC.

---

## Domain concepts

### Lesson

A lesson represents a single teaching session. It has:

- **Schedule** — a `LessonSchedule` value object (see below).
- **Participant ID** — an opaque UUID reference to the Student BC. Never a name, never a Student entity.
- **Amount** — monetary value of the lesson.
- **Payment status** — whether the lesson has been paid (`paid`, `unpaid`, or `na` for engagement-billed lessons).
- **Status** — `scheduled`, `held`, or `cancelled`.

A lesson never stores the student's name. Names are resolved at query time via a join or API composition — they are not part of the write model.

### Why no names on Lesson

Names can change. Storing them on lessons would require updating thousands of records whenever a student profile is updated. The Scheduling domain has no business logic that depends on a name — it only needs to know *who* (by ID) attended.

### LessonSchedule (value object)

Encapsulates when a lesson takes place:

| Field | Type | Description |
|-------|------|-------------|
| `date` | `DateTimeImmutable` | Calendar date of the lesson |
| `time` | `?string` | Start time as `"HH:MM"`, or `null` when unknown |
| `timezone` | `DateTimeZone` | Timezone of the lesson location |

Stored as a single JSON column (`lesson_schedule` Doctrine type):
```json
{"date": "2025-10-15", "time": "10:30", "tz": "Europe/Belgrade"}
```

Lessons imported from the historical Excel file always have `time = null` and `timezone = Europe/Belgrade`.

---

## Import flow (console command)

Historical lesson data is imported via `parliamo:import-lessons`. See `APPLICATION-FLOW.md` — Flow 3 for the full two-phase flow.

The entire import (students + lessons) is atomic — both phases share a single database transaction managed by the `TransactionManager` port. If lesson import fails after students were created, the student creation is rolled back. See `bc-shared.md` for how `TransactionManager` interacts with `DoctrineTransactionalMiddleware`.

The Scheduling BC's role in the import:

1. **`LessonFileParser` port** — implemented by `LessonSheetParser`, reads the `Časovi` sheet, normalizes participant names to title case at parse time, yields `LessonRow` DTOs.
2. **`ParticipantImportResolver` port** — implemented by `DoctrineParticipantImportResolver` (Student BC adapter). Find-only: resolves names to participant UUIDs. Names not found in the DB are omitted — the corresponding lesson row is skipped. No on-the-fly student creation happens here.
3. **`LessonImportLedger` port** — implemented by `DoctrineLessonImportLedger`, backed by the `lesson_import_ledger` table. Tracks `(date, participant_id, occurrence)` to allow multiple legitimate lessons per participant per day while still preventing re-import on subsequent runs.

---

## Port: ParticipantImportResolver

```php
interface ParticipantImportResolver
{
    public function resolveAll(StringCollection $names): ParticipantIdMap;
}
```

Returns a `ParticipantIdMap` keyed by normalized full name → raw UUID string. Names not found in the DB are simply absent from the map — `resolveId()` returns `null` for them. The adapter lives in `Student\Infrastructure\Adapter\DoctrineParticipantImportResolver`.

---

## Port: LessonImportLedger

```php
interface LessonImportLedger
{
    public function hasBeenImported(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): bool;
    public function record(DateTimeImmutable $date, ParticipantId $participantId, int $occurrence): void;
}
```

The `occurrence` field handles multiple lessons for the same participant on the same date. First lesson of the day = occurrence 1, second = 2, and so on.

---

## Invariants

1. A lesson never stores a student's name — only a participant ID.
2. `ParticipantImportResolver.resolveAll` never creates students — it only looks them up.
3. A lesson row is silently skipped if its participant name is not in the `ParticipantIdMap`.
4. The ledger is the sole source of truth for import dedup — there is no unique DB constraint on `(date, participant_id)`.

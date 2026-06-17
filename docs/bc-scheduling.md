# BC: Scheduling

Responsible for **lessons** — scheduling, status, and payment tracking. This context does not own student data. It holds only an opaque `engagementId` reference for engagement lessons; standalone lesson participants live in the `lesson_participants` join table.

---

## Domain concepts

### Lesson

A lesson represents a single teaching session. It has:

- **Schedule** — a `LessonSchedule` value object (see below).
- **Engagement ID** — opaque string reference to the Engagement BC. Set for engagement lessons, `null` for standalone lessons.
- **Package template ID** — snapshot of the package template at creation time. Always set; `"system_standalone"` for standalone and consultation lessons.
- **Amount** — monetary value of the lesson.
- **Payment status** — `paid`, `unpaid`, or `not_applicable` for engagement-billed lessons.
- **Status** — `scheduled`, `held`, or `cancelled`.

### Participant ownership

There is no `participantId` on `Lesson`. Participants are tracked in two separate locations depending on lesson type:

| Case | `engagementId` | Where participants live |
|------|----------------|------------------------|
| Standalone (1-on-1 or multi-participant, one-time) | `null` | `lesson_participants` join table |
| Engagement lesson (individual/duo/course via engagement) | set | `Engagement.students` (Engagement BC) |
| Consultation | `null` | `lesson_participants` join table |

There is no XOR invariant between `studentId` and `engagementId` — `Lesson` has no `studentId` field at all.

### lesson_participants join table

Stores the participants for standalone lessons only:

```sql
lesson_participants (
  lesson_id   VARCHAR(255) NOT NULL,
  student_id  VARCHAR(255) NOT NULL,
  PRIMARY KEY (lesson_id, student_id)
)
```

Engagement lessons never have rows in `lesson_participants` — their participants are read from the Engagement aggregate.

### packageTemplateId snapshot

Every lesson carries a snapshot of the package template that was active at creation time:

- Engagement lessons: copied from the engagement's package at lesson creation.
- Standalone and consultation lessons: `"system_standalone"` (the null-object package, never shown in UI dropdowns).

This field is **never updated retroactively**. If a package template changes, existing lessons keep their original snapshot.

### Factory methods

| Method | Use case |
|--------|----------|
| `Lesson::standalone(id, schedule, packageTemplateId, amount, paymentStatus, status)` | Standalone lesson (no engagement). Participants added to `lesson_participants` separately. Use `"system_standalone"` when no package applies. Fires no domain events. |
| `Lesson::forEngagement(id, schedule, engagementId, packageTemplateId, amount, paymentStatus, status)` | Lesson within an engagement. Participants owned by the Engagement. Fires no domain events. |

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

---

## Import flow (console command)

Historical lesson data is imported via `parliamo:import-lessons`. The command writes to **staging tables** (`students_draft`, `lessons_draft`) — it never touches production `students` or `lessons` tables directly.

```
bin/console parliamo:import-lessons /path/to/Evidencija\ časova.xlsx
bin/console parliamo:import-lessons /path/to/file.xlsx --dry-run
```

### Staging flow

**One phase — Parse Časovi sheet only**
Reads the `Časovi` sheet. For each unique participant name encountered, a `students_draft` row is created (idempotent: skipped if `raw_name` already exists). For each lesson row, a `lessons_draft` row is created linked to the matching `students_draft`.

### Dedup key

`(student_draft_id, date, occurrence)` on `lessons_draft` — multiple legitimate lessons per day are allowed (occurrence increments per day), but re-running the command is idempotent. Occurrence is tracked in-memory per batch run: the Nth lesson for a given (student_draft_id, date) is occurrence N.

### Cleanup UI (admin)

After import, the professor resolves each `students_draft` through the Import Cleanup page:

1. Professor enters participant names (first + last) for the raw name (e.g. "Četvrtaci" → two real students).
2. Professor selects which draft lessons to resolve (can skip individual lessons).
3. On confirm: creates `Student` records, creates `Lesson` records (standalone, `packageTemplateId = "system_standalone"`), creates `lesson_participants` rows, marks draft lessons as `resolved` (or `skipped`).
4. When all `lessons_draft` for a `students_draft` are resolved/skipped, the `students_draft` is auto-marked `resolved`.

### Draft statuses

| Entity | Status values |
|--------|--------------|
| `students_draft` | `pending`, `resolved` |
| `lessons_draft` | `pending`, `resolved`, `skipped` |

---

## Migrations

**Rule: one SQL statement per migration file.** If a migration fails partway through, Doctrine cannot roll back partial DDL on most engines — split statements ensure each step is independently re-runnable.

| Migration | Description |
|-----------|-------------|
| `Version20260617000011` | Make `lessons.participant_id` nullable |
| `Version20260617000012` | Add `lessons.engagement_id VARCHAR(255) NULL` |
| `Version20260617000013` | Add `lessons.package_template_id VARCHAR(255) NOT NULL DEFAULT 'system_standalone'` |
| `Version20260617000014` | Create `lesson_participants` join table |
| `Version20260617000015` | Create `students_draft` staging table |
| `Version20260617000016` | Drop `lessons.participant_id` |
| `Version20260617000017` | Create `lessons_draft` staging table |

---

## Invariants

1. A lesson never stores a student's name — participant identity is in `lesson_participants` (standalone) or the Engagement aggregate (engagement lessons).
2. `Lesson.engagementId` is `null` for standalone and consultation lessons, set for all engagement lessons.
3. `Lesson.packageTemplateId` is **always set** — never null. Use `"system_standalone"` when no package applies.
4. `PaymentStatus::NotApplicable` is used for engagement lessons — billing is tracked through Contract, not on the lesson.
5. `lesson_participants` rows exist only for standalone/consultation lessons — engagement lessons never have rows there.
6. `packageTemplateId` is a snapshot — editing the `PackageTemplate` does not update existing lesson snapshots.
7. Draft staging tables (`students_draft`, `lessons_draft`) are never read by production lesson queries — they exist only for the import cleanup flow.
8. Each migration file contains exactly one SQL statement.

# Learning Roadmap — Senior / Tech-Lead Topics

> This document maps advanced engineering topics to concrete use cases in this project.
> Every topic listed has a real home in this domain — no Hello World examples.
> Topics are grouped by theme. Suggested order is bottom-up within each group.

---

## Bounded Contexts (current state)

| BC | Owns |
|---|---|
| `Scheduling` | Engagement + Lesson |
| `Student` | Student + Inquiry |
| `Package` | PackageTemplate |
| `Billing` *(to be built)* | Contract + Payment |

Cross-BC communication: ID references only. No shared tables, no shared ORM entities.

---

## Group 1 — Messaging & Async

### Domain Events + RabbitMQ

**What:** When a lesson is marked as held (`LessonHeld`), three BCs need to react:
- `Billing` — check if an installment is due
- `Scheduling` — decrement remaining lessons on the contract snapshot
- `Notification` *(future)* — alert the student

**Without RabbitMQ:** You call all three synchronously in the command handler. One failure rolls back everything. BCs are coupled.

**With RabbitMQ:** `Scheduling` publishes `LessonHeld { lessonId, engagementId, date }` to an exchange. Each BC has its own queue and consumer. They fail and retry independently.

**What you build:**
- Symfony Messenger transport configured for AMQP
- `LessonHeld`, `PaymentRecorded`, `InquiryConverted`, `ContractCreated` event classes
- Separate consumer handlers per BC
- Dead Letter Queue (see below)

---

### Dead Letter Queue (DLQ)

**What:** Billing consumer tries to process `LessonHeld` but the DB is down. What happens to the message?

Without DLQ: message is re-queued forever, blocks the queue, or is silently dropped depending on config.

With DLQ: after N retries the message moves to a `*.dead` queue. Alerting fires. You inspect, fix, and replay manually or automatically.

**What you build:**
- `x-dead-letter-exchange` config per queue in RabbitMQ
- Retry policy with exponential backoff in Messenger
- Admin command: `app:replay-dead-letters --queue=billing`

---

### Outbox Pattern

**What:** When recording a payment you do two things: save `Payment` to DB and publish `PaymentRecorded` to RabbitMQ. If the service crashes between the two — the DB has the record but the event is lost. Billing projection is now stale forever.

**Solution:** Write the event into an `outbox` table **in the same DB transaction** as the aggregate. A separate process (`OutboxRelay`) polls the table and publishes to the broker, then marks the row as sent.

**What you build:**
- `outbox` table with `(id, event_type, payload, published_at)`
- Doctrine event subscriber that writes to outbox on flush
- `OutboxRelayCommand` — runs every few seconds via Supervisor
- Exactly-once delivery guarantee for all financial events

---

### Kafka + Event Log (Revenue Reporting)

**What:** The revenue dashboard aggregates data from Billing, Scheduling, and Package BCs. You cannot JOIN across BC databases. Instead:

Every BC appends events to Kafka topics:
- `billing.payments` → `PaymentRecorded`
- `scheduling.lessons` → `LessonHeld`, `LessonCancelled`
- `package.templates` → `PackageCreated`, `PackagePriceChanged`

A dedicated **Reporting Service** consumes all topics and builds a denormalized read database (Postgres or ClickHouse) purely for analytics. The write side never knows about reporting.

**What you build:**
- Kafka producer in each BC (or via Outbox relay)
- `ReportingService` as a standalone Symfony app consuming Kafka
- Read schema: `revenue_by_month`, `lessons_per_engagement`, `payment_lag_per_student`
- Dashboard query hits only the reporting DB — zero cross-BC joins

---

## Group 2 — State & Consistency

### Event Sourcing (Billing BC)

**What:** Instead of storing current state (`contract.currentInstallment = 3`), you store the history of events:

```
ContractCreated   { contractId, studentId, totalInstallments: 6, amount: 5400 }
PaymentRecorded   { contractId, installmentNumber: 1, paidAt: 2024-01-15, amount: 900 }
PaymentRecorded   { contractId, installmentNumber: 2, paidAt: 2024-02-15, amount: 900 }
PackageExpired    { contractId, expiredAt: 2024-06-01 }
```

Current state = replay. You get audit trail, time travel (what did this contract look like on Feb 10?), and the ability to add new projections retroactively from past events.

**Why Billing is the right place:** Financial records must never be mutated. This is how banks work. An event log is the source of truth; the table view is a derived projection.

**What you build:**
- `EventStore` (append-only table: `aggregate_id, event_type, payload, version, occurred_at`)
- `Contract` aggregate reconstructed from event stream
- `BillingProjection` — read model rebuilt from events, stored in a regular table for queries
- Snapshot mechanism for long-lived aggregates (replay 1000 events every time = slow)

---

### Optimistic Locking

**What:** Two admins open the same contract and both click "Record Payment" within seconds of each other. Without locking: last write wins, one payment is silently lost.

**Solution:** Every aggregate row has a `version: int`. On update: `WHERE id = ? AND version = ?`. If no row matched — someone else updated it. Return a conflict error (`409`), let the user retry.

**Where it matters most in this domain:**
- `Contract` — concurrent payment recording
- `Engagement` — concurrent student add/remove
- `PackageTemplate` — concurrent price changes

**What you build:**
- Doctrine `@Version` annotation on aggregate roots
- `OptimisticLockException` handler in command handlers → return 409 with human-readable message

---

### Saga / Process Manager (Enrollment Flow)

**What:** Enrolling a student spans 4 BCs:

```
1. [CRM]       InquiryConverted
2. [Student]   StudentCreated
3. [Scheduling] EngagementCreated, student added
4. [Billing]   ContractCreated
```

If step 3 succeeds but step 4 fails — you have an engagement with no contract. System is inconsistent.

A **Saga** coordinates this: it listens to events, issues commands, and executes compensating actions on failure.

```
InquiryConverted
  → CreateStudent command
StudentCreated
  → AddStudentToEngagement command
StudentAddedToEngagement
  → CreateContract command
CreateContractFailed
  → RemoveStudentFromEngagement (compensating action)
  → MarkEnrollmentFailed
```

**What you build:**
- `EnrollmentSaga` class — state machine with event handlers
- Saga state persisted in DB (so it survives service restarts)
- Timeout handling: if `StudentCreated` not received within 30s → compensate

---

### Idempotency

**What:** Admin has a slow connection and double-clicks "Record Payment". Without protection: two `PaymentRecorded` events, student is charged twice.

**Solution:** Client generates a UUID (`idempotency-key` header) per intent. Server stores `(key → result)`. Second identical request returns the stored result without executing again.

**Where it matters:**
- `POST /api/contracts/:id/payments` — never charge twice
- `POST /api/lessons/import` — never import the same file twice
- Any command that produces a financial side effect

**What you build:**
- `IdempotencyMiddleware` in Symfony — checks/stores keys in Redis (TTL 24h)
- `IdempotencyKey` value object
- Test: send same request twice, assert DB has exactly one record

---

## Group 3 — Observability

### Distributed Tracing (OpenTelemetry)

**What:** `LessonHeld` event travels: HTTP handler → Messenger dispatch → RabbitMQ → Billing consumer → PaymentDue check → Notification dispatch. Something is slow or fails. Which hop?

Without tracing: grep logs across 3 services by timestamp. Takes an hour.

With OpenTelemetry: one `traceId` propagated through all hops. Jaeger/Zipkin shows the full call tree — which span took how long, which threw an exception.

**What you build:**
- `open-telemetry/opentelemetry-php` SDK + `symfony/opentelemetry-bundle`
- Trace context propagated via Messenger stamps
- Jaeger running in Docker compose
- Custom spans around expensive DB queries

---

### Structured Logging

**What:** `error.log` lines like `"Something went wrong"` are useless in production. Structured logging means every log entry is a JSON object:

```json
{
  "level": "error",
  "message": "PaymentRecorded handler failed",
  "contractId": "ctr_123",
  "studentId": "stu_456",
  "attempt": 3,
  "exception": "Doctrine\\DBAL\\Exception\\ConnectionException",
  "traceId": "4bf92f3577b34da6"
}
```

Now you can query logs in Grafana/Loki: `{contractId="ctr_123"} |= "error"`.

**What you build:**
- Monolog configured with JSON formatter
- `LoggingMiddleware` for Messenger — logs every message with context
- Correlation ID injected per HTTP request, propagated to async handlers

---

## Group 4 — Testing

### Consumer-Driven Contract Testing (Pact)

**What:** `Scheduling` publishes `LessonHeld { lessonId, engagementId, heldAt }`. `Billing` consumes it. Someone on the Scheduling team renames `heldAt` to `occurredAt`. Billing breaks in production.

Pact = the **consumer** (Billing) defines what it expects from the event schema. The **provider** (Scheduling) runs these expectations as part of its CI pipeline. If the contract is broken, the provider's build fails — before deployment.

**What you build:**
- `pact-foundation/pact-php` in both services
- Billing defines: `LessonHeld must have lessonId (uuid), engagementId (uuid), heldAt (ISO8601)`
- Scheduling CI runs: `pact:verify` — fails if event shape changed

---

### Architecture Testing (Deptrac)

**What:** A junior dev imports a Billing entity directly into a Scheduling command handler. BC boundary violated. You don't notice until the codebase is a mess.

Deptrac = define rules like "Scheduling namespace must never import from Billing namespace". Runs in CI. Fails the build on violation.

**What you build:**
- `deptrac.yaml` with BC layer definitions
- CI step: `vendor/bin/deptrac analyse`
- Rules enforced: no cross-BC direct imports, no domain importing infrastructure

---

## Group 5 — Performance

### Read Model with Redis Cache

**What:** The billing dashboard for one student requires: fetch contract, fetch all payments, fetch all lessons for the engagement, compute status, compute remaining budget. 4 queries, N+1 risk.

Instead: domain events rebuild a denormalized `BillingReadModel` stored in Redis as JSON. Dashboard = one Redis GET. O(1).

**Invalidation strategy:** Not TTL-based. `PaymentRecorded` → rebuild `BillingReadModel` for that student. `LessonHeld` → rebuild. Read is always fresh, never stale by more than one event.

**What you build:**
- `BillingReadModelProjector` — listens to events, writes to Redis
- `GET /api/admin/students/:id/billing` hits only Redis
- Rebuild command: `app:rebuild-projections billing` — replays all events

---

## Group 6 — Security & Compliance

### GDPR — Crypto-shredding

**What:** Student requests deletion of personal data (GDPR Article 17). You have Event Sourcing in Billing — you cannot delete events without destroying the audit trail.

**Solution:** Encrypt all PII fields per student with a **per-student key** stored in a separate key store (not the event store). Deletion = delete the key. The encrypted blobs remain in the event log but are permanently unreadable. Audit trail intact, PII gone.

**Fields that need encryption in this domain:**
- `Student.firstName`, `Student.lastName`, `Student.email`, `Student.phone`
- `Payment.payer` (payer name)
- `Inquiry.firstMessage` (can contain personal info)

**What you build:**
- `CryptoService` — encrypt/decrypt with per-aggregate key
- `KeyStore` — separate table or AWS KMS
- `AnonymizeStudentCommand` — deletes key, verifies data is unreadable
- Test: after anonymization, replay contract events → PII fields return `[redacted]`

---

### JWT + Role-Based Access

**What:** Right now the app assumes a single admin user. Real scenario: school has an owner, two teachers, and a receptionist. Teachers should see only their own schedule. Receptionist can record payments but cannot delete students. Owner sees everything.

**What you build:**
- `lexik/jwt-authentication-bundle`
- Roles: `ROLE_OWNER`, `ROLE_TEACHER`, `ROLE_RECEPTIONIST`
- Voter per aggregate: `TeacherVoter` — teacher can only view/update lessons where `teacherId = jwt.sub`
- Row-level security test: teacher A cannot fetch teacher B's lessons

---

## Group 7 — Migration & Deployment

### Strangler Fig Pattern

**What:** The Next.js frontend currently hits mock data. You want to replace it with this Symfony backend gradually — one endpoint at a time — without a big-bang rewrite that risks breaking everything.

Strangler Fig: the API proxy (Next.js `rewrites` in `next.config.mjs`) already exists. You route one endpoint to the real backend, the rest still hit mock. When all endpoints are real, mock is deleted.

**Order for this project:**
1. `POST /api/packages` *(already done)*
2. `GET /api/students`, `POST /api/students`
3. `GET /api/engagements`, `POST /api/engagements`
4. `GET /api/contracts`, `POST /api/contracts/:id/payments`
5. `GET /api/schedule`

**What you build:**
- Feature flag per endpoint (see below) to control routing
- Smoke test suite that runs against both mock and real backend
- Canary: run real backend in shadow mode, compare responses to mock — catch discrepancies before switching

---

### Feature Flags (proper backend)

**What:** The `FEATURES` object in the frontend is hardcoded — requires a deploy to change. Real feature flags let you:
- Enable a feature for one user to test it
- Roll out to 10% of users first
- Kill a feature instantly without deploy (kill switch)

**What you build:**
- `unleash/unleash-client-php` or custom `FeatureFlagService` backed by DB
- `GET /api/feature-flags` — frontend fetches flags on boot
- Flags stored in DB, editable via admin UI without deploy
- Audit log: who toggled what flag when

---

## Group 8 — Background Processing

### Scheduled Jobs

**Real needs in this domain:**

| Job | Trigger | What it does |
|---|---|---|
| `PaymentReminderJob` | Daily at 09:00 | Find contracts where next payment due in ≤ 3 days → queue notification |
| `ExpiredPackageJob` | Daily at 00:00 | Find contracts past `durationInDays` → set status `expired` |
| `OverdueLessonJob` | Every hour | Find lessons with `status=scheduled` and `date < now` → flag as overdue |
| `WeeklyRevenueReport` | Monday 08:00 | Aggregate last week's payments → send summary to owner |

**What you build:**
- Symfony Scheduler component (`#[AsSchedule]`)
- Each job is a Messenger message dispatched by the scheduler → processed by worker
- Jobs are idempotent (safe to run twice)
- Job execution logged with duration + outcome

---

## Group 9 — New Business Features (with technical consequences)

These are features that make business sense for a language school and each introduces a non-trivial technical problem.

---

### Multi-Teacher Support

**Business value:** School has multiple teachers. Each teacher manages their own students and schedule. Owner sees everything.

**Technical consequence:**
- Row-level data isolation (teacher sees only their data)
- JWT with `teacherId` claim
- All queries filtered by `teacherId` — easy to forget, creates security holes
- Solution: Doctrine Filter applied globally, impossible to bypass
- New complexity: shared students (student attends classes with two teachers)

---

### Automated Payment Reminders (Email / WhatsApp)

**Business value:** Admin stops manually chasing payments. System sends reminders automatically.

**Technical consequence:**
- `NotificationService` as a separate BC
- Listens to: `PaymentDueSoon`, `PackageExpiringSoon`, `LessonCancelled`
- Template engine per channel (email HTML vs WhatsApp text)
- Delivery tracking: `sent`, `delivered`, `failed`
- Retry on failure with DLQ
- Unsubscribe mechanism (GDPR)
- **New problem:** deduplication — don't send 3 reminders if job runs 3 times

---

### Student Self-Service Portal

**Business value:** Student can log in, see their schedule, remaining lessons, payment status, and download invoices. Removes admin overhead for "how many lessons do I have left?" questions.

**Technical consequence:**
- Separate auth domain (`ROLE_STUDENT` vs `ROLE_ADMIN`)
- Public-facing read API must be fast → Redis read models mandatory
- Rate limiting per student (prevent scraping)
- Student can only see their own data → enforced at query level
- **New problem:** CQRS becomes mandatory — student portal queries are completely different shapes than admin queries

---

### Invoice PDF Generation

**Business value:** After payment is recorded, system generates a PDF invoice and emails it to the student.

**Technical consequence:**
- PDF generation is slow (100-500ms) — must be async
- `PaymentRecorded` event → `GenerateInvoiceMessage` dispatched to queue → worker generates PDF
- Storage: S3-compatible (MinIO for local dev, AWS S3 for prod)
- Presigned URL with expiry for download link
- **New problem:** what if PDF generation fails? Student paid but has no invoice. Retry strategy + DLQ + alert.

---

### Payment Gateway Integration (Stripe)

**Business value:** Student pays online via card instead of cash. Admin confirms automatically.

**Technical consequence:**
- Stripe webhook → `PaymentRecorded` event (webhook must be idempotent — Stripe retries on timeout)
- Webhook signature verification (security)
- Reconciliation job: compare Stripe ledger with local `Payment` records daily — flag discrepancies
- **New problem:** partial payments, refunds, chargebacks — each a new event type in Billing BC
- **New problem:** currency handling (if school has international students) — Money value object, never store floats

---

### Recurring Lesson Scheduling (rrule)

**Business value:** Instead of scheduling 40 lessons one by one, admin says "every Tuesday 17:00 for 3 months" and all lessons are created.

**Technical consequence:**
- `rrule` library for recurrence expansion
- Lessons created as a batch (one command → N aggregates) — transaction scope matters
- Edit one vs edit all (wedding RSVP problem — "this occurrence only" vs "this and all future")
- Cancellation of one occurrence must not break the recurrence pattern
- **New problem:** if teacher changes price mid-series, which lessons get the new price?

---

### Lesson Recordings & Materials

**Business value:** Teacher uploads a recording or PDF after each lesson. Student can access from their portal.

**Technical consequence:**
- File upload → S3 (presigned POST, never proxy through Symfony for large files)
- Virus scan before making available (async, ClamAV)
- Access control: only the student who attended the lesson can download
- Expiry: recording available for 30 days only (configurable per package)
- **New problem:** storage costs grow unbounded — lifecycle policy on S3 bucket

---

### Analytics & Progress Tracking

**Business value:** Teacher sees student progress over time (lessons completed, payment history, engagement duration). School owner sees which packages sell most, which months have highest cancellation rate.

**Technical consequence:**
- OLTP (operational DB) is wrong for analytics — slow aggregations, locks
- Separate OLAP read store (ClickHouse or Postgres with materialized views)
- Built from Kafka event stream (see Kafka section above)
- **New problem:** retroactive analytics — when you add a new metric, you need to replay all past events to populate history
- Solution: event log in Kafka is the source of truth, projections are always rebuildable

---

## Group 10 — Business Features for a Solo Professor

> Context: single professor, internal tool only. No student-facing UI. Goal: maximum
> evidence with minimum manual work. Each feature below is realistic for this use case
> and introduces a technical problem class not covered elsewhere in this document.

---

### Progress Log per Lesson

**Business value:** After each lesson the professor writes what was covered, how the student
responded, what needs revisiting. Over months this becomes a searchable teaching journal —
invaluable when picking up after a summer break or when a student returns after months away.

**Technical consequence:**
- New BC candidate: `Pedagogy` — owns `ProgressEntry { lessonId, content, tags[], createdAt }`
- Full-text search: Postgres `tsvector`/`tsquery` or Elasticsearch index
- Tag taxonomy: professor tags entries (`grammar`, `pronunciation`, `vocabulary`) — faceted search
- Timeline projection per student: query all entries ordered by lesson date → progress arc
- **New problem:** entries reference `lessonId` from `Scheduling` BC — cross-BC read via ID
  only, student name resolved at query time, never stored in `ProgressEntry`

---

### Make-up Lesson Tracking

**Business value:** A lesson is cancelled. Was it the professor's fault or the student's?
Does it need to be made up? System tracks open make-ups per student and flags them until
resolved — professor never loses track of owed lessons.

**Technical consequence:**
- New aggregate: `MakeupCredit { id, studentId, originLessonId, reason: "professor"|"student", resolvedAt: null }`
- `LessonCancelled` event → handler creates `MakeupCredit` if `reason = "professor"`
- `MakeupCredit` resolved when a new lesson is explicitly linked to it (`resolvesMakeupId`)
- Open credits projection: fast read of unresolved debts per student
- **New problem:** professor cancels the make-up too — does it generate another credit?
  Domain policy decision, must be explicit in code

---

### Lesson Conflict Detection

**Business value:** Professor tries to schedule two lessons at the same time. System refuses
before the record is written — no manual double-checking of the calendar.

**Technical consequence:**
- Temporal invariant on `Lesson` aggregate — enforced at domain layer, not UI
- Overlap check: `[start, start+duration)` intervals must not intersect for the same professor
- Implementation: query before persist (`SELECT 1 FROM lessons WHERE date BETWEEN ? AND ? AND status != 'cancelled'`)
- **Concurrency problem:** two requests arrive simultaneously, both pass the check, both persist
  → double-booking. Solution: pessimistic lock on the time slot or unique constraint on
  `(professor_id, date, time_slot)` at DB level as last line of defence
- Teaches the difference between domain invariants and DB constraints — both are needed

---

### Debt Aging Report

**Business value:** Standard accounting concept. Unpaid lessons bucketed by age:
0–30 days, 31–60, 61–90, 90+ days. Longer outstanding = lower probability of collection.
Professor sees at a glance which old debts to write off or chase.

**Technical consequence:**
- `Money` value object — amount + currency, never a raw `float` in the domain
- Aging calculation: `today - lesson.date` grouped into buckets
- Projection rebuilt from `PaymentRecorded` and `LessonHeld` events nightly
- Export to CSV for the accountant — streaming response for large datasets
- **New concept:** `bad_debt` status on a payment — explicitly writing off uncollectable amounts
  as a domain event (`DebtWrittenOff`), not a soft delete

---

### Financial Forecasting (Cash Flow Projection)

**Business value:** Based on active contracts and their installment schedules, how much money
is expected in the next 30 / 60 / 90 days? Professor can plan expenses and see if a slow
month is coming.

**Technical consequence:**
- Projection from `Contract` event stream into the future — not historical, but predictive
- `ExpectedPayment { contractId, studentId, dueDate, amount }` — derived from installment schedule
- Actual vs expected comparison: `PaymentRecorded` events matched against expected payments
- Variance tracking: student paid late → delay metric per student
- **New concept:** `FiscalPeriod` as a domain concept — month boundaries matter for grouping
- Builds on Event Sourcing (Billing BC) — impossible without a clean event log

---

### Tax Export / Annual Income Report

**Business value:** Professor is a freelancer or sole trader. Accountant needs annual income
summary: total per month, total per student, breakdown by payment type. Currently done
manually in Excel — here it is generated automatically.

**Technical consequence:**
- `FiscalYear` aggregate: groups all `PaymentRecorded` events within a calendar year
- PDF generation (more complex than an invoice — multi-page, tables, monthly totals, YoY comparison)
- Export in two formats: PDF (for accountant) and CSV (for import into accounting software)
- **New problem:** currency conversion if any payments were in EUR — `ExchangeRate` service,
  snapshot rate at payment date (never current rate — tax law requires rate at transaction date)
- Immutability: once a fiscal year is closed, its report must not change
  → snapshot stored as a file, not recomputed dynamically

---

### Contract Renewal Flow

**Business value:** Package expires in 2 weeks → system flags the student for renewal
conversation. Professor marks outcome: renewed (new contract created), paused, or churned.
Pipeline view shows all students at renewal stage simultaneously.

**Technical consequence:**
- Extends the `EnrollmentSaga` with a `RenewalPhase`
- New contract statuses: `expiring_soon` (< 14 days), `pending_renewal`, `renewed`, `churned`
- `ContractExpiryJob` runs nightly, publishes `ContractExpiringSoon` event
- Professor sees a "renewal kanban" — 3 columns, drag to move status
- **New problem:** renewal creates a new Contract linked to the old one (`renewedFromContractId`)
  — historical chain of contracts per student, queryable as a timeline

---

### Lesson Gap Detection

**Business value:** Student has an active contract but no lesson for 3+ weeks. Either they
are sick, ghosting, or the professor forgot to schedule. System flags this automatically.

**Technical consequence:**
- Scheduled nightly job: for each active contract, find `MAX(lesson.date WHERE status = held)`
  — if `today - MAX > threshold` → publish `StudentInactive { studentId, daysSinceLastLesson }`
- Threshold configurable per student (some students do bi-weekly lessons by agreement)
- Cross-BC query: job reads from both `Scheduling` (lesson dates) and `Billing` (active contracts)
  → done on the read model, never on write-side aggregates
- Notification goes to professor's dashboard as an alert badge, not email (internal tool)

---

### Churn Signals (Rule-Based Risk Flagging)

**Business value:** Pattern recognition without ML. If a student shows 2+ of these signals
in 30 days: payment delayed >7 days, cancelled 2+ lessons, no lesson in 3 weeks → flag as
"at risk". Professor gets a heads-up before the student quietly disappears.

**Technical consequence:**
- `ChurnRiskPolicy` — a domain Policy object that evaluates a set of rules against recent events
- Rules are data-driven (configurable thresholds), not hardcoded `if` chains
- `StudentRiskAssessment { studentId, signals[], riskLevel: low|medium|high, assessedAt }`
  rebuilt nightly from event stream
- **Architectural insight:** Policy objects are the DDD way to express business rules that
  span multiple events over time. They belong in the domain layer, not in a job or handler.
- Foundation for actual ML later — the feature engineering (signal extraction) is already done

---

### Package Utilization Analytics (Cohort Analysis)

**Business value:** Which packages get completed? Which get abandoned at 50%? Do students on
monthly installment plans complete more often than upfront payers? Answers help the professor
price and structure future packages.

**Technical consequence:**
- Cohort: group contracts by `startDate` month, track completion rate per cohort
- Funnel: `created → first_lesson → 50% → completed → renewed`
- Built as a Kafka consumer projection (see Group 1) — replays all `ContractCreated`,
  `LessonHeld`, `ContractCompleted` events to build cohort table
- **New concept:** point-in-time snapshots — cohort report for "Q1 2024" must not change
  when new data arrives. Snapshot on period close.

---

### Effective Hourly Rate Tracker

**Business value:** Professor charges 2500 RSD per lesson (60 min). But after cancelled
lessons, unpaid debts, and prep time — what is the actual effective rate? Is it improving
over time or eroding? Makes invisible inefficiencies visible.

**Technical consequence:**
- Derived metric — not stored as an entity, computed from multiple projections:
  `(total_collected_revenue) / (total_held_lesson_minutes / 60)`
- Tracked monthly → trend line
- `PrepTime` as optional field on `ProgressEntry` — professor logs prep minutes per lesson
- **Architectural insight:** derived metrics must never be stored on aggregates. They live
  on read models only. Changing the formula = rebuild projection, not migrate data.
- Cross-BC: Billing (revenue) + Scheduling (duration) + Pedagogy (prep time) joined on read side

---

## Group 11 — External Infrastructure

> These topics require integrating external systems and cloud services.
> Each one is a real production concern — not a toy integration.

---

### Docker + Docker Compose (Local Parity)

**Problem it solves:** "works on my machine." New developer clones the repo and runs
`docker compose up` — Postgres, Redis, RabbitMQ, MinIO, Jaeger, MailHog all start.
No manual setup, no version mismatches.

**What you build:**
- `compose.yaml`: `api` (Symfony PHP-FPM), `nginx`, `postgres`, `redis`, `rabbitmq`,
  `minio` (S3-compatible), `jaeger` (tracing), `mailhog` (email preview)
- `compose.override.yaml`: dev-only overrides (Xdebug, mounted source, hot reload)
- Multi-stage `Dockerfile`: `builder` stage (composer install, asset build) → `prod` stage
  (no dev deps, no source, runs as non-root user)
- `.dockerignore` that excludes `vendor/`, `var/`, `.git/`
- **New concept:** image layers and cache invalidation — `COPY composer.json` before
  `COPY src/` so a code change doesn't invalidate the dependency install layer

---

### CI/CD Pipeline (GitHub Actions)

**Problem it solves:** Every push is manually tested. One broken commit reaches the server.

**What you build:**
- `test.yml`: on PR → `composer install` → `phpstan` → `deptrac` → `phpunit` → `pact:verify`
- `deploy.yml`: on merge to `main` → build Docker image → push to registry → SSH deploy
- Matrix testing: PHP 8.2 + 8.3, Postgres 15 + 16
- Secrets management: `DOCKER_REGISTRY_TOKEN`, `SSH_DEPLOY_KEY` in GitHub Secrets — never in code
- **New concept:** environment parity — test pipeline uses the same Docker image as production,
  not a different environment with different PHP extensions

---

### AWS S3 + CloudFront (File Storage & CDN)

**Problem it solves:** Lesson materials and PDF invoices stored on the server filesystem —
lost on redeploy, no backups, slow downloads.

**What you build:**
- Upload flow: Symfony generates a **presigned POST URL** → frontend uploads directly to S3
  (Symfony never proxies the file, no memory spike, no timeout risk)
- Download flow: Symfony generates a **presigned GET URL** with 15-minute expiry → sent to professor
- CloudFront in front of S3: CDN for static assets (PDF templates, lesson material thumbnails)
- S3 lifecycle policy: move files older than 1 year to `Glacier Instant Retrieval` (90% cheaper)
- **New concept:** the difference between a storage URL and a delivery URL — never expose
  S3 bucket directly, always route through CloudFront or presigned URLs

---

### AWS SES (Transactional Email)

**Problem it solves:** Payment confirmations, renewal reminders, annual tax report — sent
via Gmail SMTP, which has rate limits, deliverability issues, and no bounce handling.

**What you build:**
- SES verified domain + DKIM/SPF/DMARC records (deliverability fundamentals)
- Symfony Mailer with SES transport
- Bounce + complaint webhooks → SNS → SQS → Symfony consumer
  - Hard bounce → mark email as `invalid` on Student aggregate
  - Complaint → unsubscribe automatically (GDPR + reputation protection)
- **New concept:** email reputation — a single unhandled bounce loop can blacklist your domain.
  Bounce handling is not optional.

---

### Sentry (Error Tracking & Performance Monitoring)

**Problem it solves:** Production throws a 500. You find out when the professor messages you.
With Sentry: you know before they do.

**What you build:**
- `sentry/sentry-symfony` SDK — auto-captures unhandled exceptions with full stack trace,
  request context, and user identity
- **Performance monitoring:** Sentry transaction tracing on every HTTP request and every
  Messenger handler — p95 latency visible per endpoint
- **Alerting rules:** new error type → Slack notification immediately; same error 10+ times/hour
  → page on-call
- Source maps / stack frame linking: Sentry links stack frames directly to GitHub lines
- **New concept:** error grouping — Sentry fingerprints errors so 10,000 occurrences of the
  same bug show as one issue, not 10,000 alerts

---

### Cloudflare (DNS, DDoS, WAF)

**Problem it solves:** Admin panel is publicly accessible. A bot discovers it and starts
hammering `/api/lessons/import/preview` with large files — server dies.

**What you build:**
- Cloudflare as DNS + reverse proxy (orange-cloud)
- WAF rule: block requests to `/api/*` from countries the professor never works with
- Rate limiting rule: max 10 requests/minute per IP to `/api/lessons/import/*`
- Bot Fight Mode: automatic CAPTCHA for suspicious traffic patterns
- **New concept:** the difference between Cloudflare WAF (L7, HTTP rules) and DDoS protection
  (L3/L4, volumetric attacks) — they solve different problems and both are needed
- **Useful for free:** Cloudflare's free tier covers all of the above for a project this size

---

### Redis (Beyond Cache — as a Data Structure Server)

**Problem it solves:** You already use Redis for read model cache (Group 5). But Redis can
do more — and understanding its data structures is a senior-level skill.

**What you build per use case:**

| Use case | Redis structure | Why |
|---|---|---|
| Rate limiting on import endpoint | `INCR` + `EXPIRE` on `rate:ip:endpoint` | Atomic counter with TTL |
| Real-time dashboard counters | `INCR` on `stats:lessons:held:2024-11` | No DB query for "lessons this month" |
| Lesson conflict lock | `SET NX PX` (distributed lock) | Prevent double-booking race condition |
| Idempotency key store | `SET EX` with 24h TTL | Keys expire automatically, no cleanup job |
| Sorted set for debt aging | `ZADD` with score = days_overdue | O(log N) range queries by age bucket |

**New concept:** Redis is not a cache with a TTL knob — it is a data structure server.
`ZADD`/`ZRANGE`, `INCR`, `SET NX`, `LPUSH`/`BRPOP` (simple queue), `PUBLISH`/`SUBSCRIBE`
(pub/sub) — each solves a different class of problem.

---

### Postgres Advanced Features

**Problem it solves:** The DB is used as a dumb key-value store. Postgres can do significantly
more — and using its features correctly removes entire service layers.

**What you build per use case:**

| Feature | Use case in this domain |
|---|---|
| `tsvector` + `tsquery` | Full-text search on `ProgressLog` entries without Elasticsearch |
| Partial indexes | `CREATE INDEX ON lessons (date) WHERE status = 'scheduled'` — fast scheduled lookup |
| `GENERATED ALWAYS AS` | Computed columns: `full_name GENERATED ALWAYS AS (first_name || ' ' || last_name)` |
| Row-level security (RLS) | When multi-teacher arrives: enforce `teacher_id = current_setting('app.teacher_id')` at DB level |
| `pg_cron` | Run aging projection rebuild nightly inside Postgres — no external job scheduler needed |
| `LISTEN`/`NOTIFY` | Postgres notifies Symfony worker when a new outbox row is ready — replaces polling |

**New concept:** RLS is the only guarantee that cross-tenant data leaks are impossible —
application-level filters can be bypassed by a bug in one query; RLS cannot.

---

### Observability Stack (Prometheus + Grafana)

**Problem it solves:** Sentry catches errors. But what about slow queries, queue depth,
memory usage, worker backlog? These are metrics, not errors — different tool.

**What you build:**
- `prometheus/client_php` — expose `/metrics` endpoint from Symfony
- Custom metrics:
  - `app_lessons_held_total` (counter) — lessons held per day
  - `app_payment_processing_seconds` (histogram) — time to process `PaymentRecorded`
  - `app_rabbitmq_queue_depth` (gauge) — messages waiting in billing queue
  - `app_contracts_expiring_soon` (gauge) — contracts expiring in < 14 days
- Grafana dashboards: one per BC, one business dashboard for the professor
- Alert rules: queue depth > 100 for 5 minutes → something is consuming slowly

**New concept:** the difference between metrics (aggregates over time, cheap to store),
logs (full event detail, expensive), and traces (request paths, context). Each answers
a different question. Using only one of the three leaves you blind in production.

---

### MinIO (Local S3 Parity)

**Problem it solves:** S3 integration is tested manually against a real AWS bucket.
Dev environment uses the filesystem adapter. Bugs that only appear on S3 (presigned URL
expiry, multipart upload, lifecycle rules) are caught in production.

**What you build:**
- MinIO container in `compose.yaml` — S3-compatible, runs locally
- Single `StorageService` interface with two implementations: `S3Adapter` (prod) and
  `MinioAdapter` (dev/test) — same code, different config
- Integration tests run against MinIO — presigned URL generation, upload, download, expiry
- **New concept:** infrastructure ports — your domain never calls AWS SDK directly.
  It calls `StoragePort::upload(file, path): Url`. The adapter swaps transparently.

---

### Vault / AWS Secrets Manager (Secret Management)

**Problem it solves:** `.env` file with `DATABASE_URL`, `STRIPE_SECRET_KEY`, `JWT_PRIVATE_KEY`
committed to git accidentally. Or stored in plaintext on the server.

**What you build:**
- HashiCorp Vault (self-hosted) or AWS Secrets Manager
- Symfony reads secrets at boot via `vault://secret/language-school/database_url`
- Secret rotation: DB password rotated every 90 days without redeployment
- Audit log: who accessed which secret and when
- **New concept:** the difference between a secret (rotatable, auditable, revocable) and
  an environment variable (static, unaudited, travels with the process). In production,
  never use env vars for credentials.

---

### Queue Monitoring (CloudAMQP / RabbitMQ Management)

**Problem it solves:** RabbitMQ queue has 5,000 messages. Why? Consumer is down?
Processing too slowly? Message size too large? You find out by SSHing to the server.

**What you build:**
- RabbitMQ Management Plugin — HTTP API for queue depth, consumer count, message rates
- Prometheus scraper for RabbitMQ metrics → Grafana dashboard
- Alerting: `billing.payments` queue depth > 500 → PagerDuty / Slack
- CloudAMQP (managed RabbitMQ) for production — removes ops burden of running the broker
- **New concept:** consumer lag — the gap between messages produced and messages processed.
  A growing lag means consumers are slower than producers. Horizontal scaling (more workers)
  is the fix, but only after profiling which handler is slow.

---

### Zero-Downtime Deployment

**Problem it solves:** Deploying to production kills active requests, drops WebSocket
connections, loses in-flight Messenger messages.

**What you build:**
- Blue/green deployment: two identical environments, load balancer switches traffic atomically
- Database migrations run **before** code deploy (additive only — no column renames in a single deploy)
- Symfony Messenger workers: `SIGTERM` is caught, current message is finished before shutdown
- Health check endpoint: `GET /health` returns 200 only when DB + Redis + RabbitMQ are reachable
- **New concept:** the deployment pipeline is part of the architecture. Schema changes that
  require downtime are an architectural failure — not a deployment process failure.

---

## Suggested Learning Order

```
Phase 1 — Foundation
  Docker Compose (local parity)
  Domain Events (in-process)
  RabbitMQ + Messenger transports
  Dead Letter Queue

Phase 2 — Reliability
  Outbox Pattern
  Idempotency
  Optimistic Locking
  Lesson Conflict Detection (temporal invariant)

Phase 3 — Observability
  Structured Logging
  Sentry (error tracking)
  Distributed Tracing (OpenTelemetry + Jaeger)
  Prometheus + Grafana (metrics)

Phase 4 — Advanced State
  Event Sourcing (Billing BC)
  Read Models + Redis projections
  Redis advanced data structures

Phase 5 — Business Features (solo professor)
  Progress Log + full-text search (Postgres FTS)
  Make-up Lesson Tracking (new aggregate)
  Lesson Gap Detection (scheduled job)
  Debt Aging Report (Money value object)
  Contract Renewal Flow (Saga extension)

Phase 6 — Coordination
  Saga / Process Manager (Enrollment + Renewal)
  Scheduled Jobs (reminders, expiry, gap detection)
  Churn Signal Policy object

Phase 7 — Infrastructure
  CI/CD (GitHub Actions)
  AWS S3 + MinIO (presigned URLs)
  AWS SES + bounce handling
  Cloudflare (WAF, rate limiting)
  Vault / Secrets Manager

Phase 8 — Scale & Reporting
  Kafka + Reporting Service
  CQRS with separate read DB
  Cohort analysis + Effective rate tracker
  Financial forecasting + Tax export

Phase 9 — Safety & Compliance
  Consumer-Driven Contract Testing (Pact)
  Architecture Testing (Deptrac)
  GDPR / Crypto-shredding
  Zero-downtime deployment

Phase 10 — Product Expansion
  Stripe integration (idempotency + reconciliation)
  Invoice PDF (async, S3, CDN)
  Recurring scheduling (rrule)
  JWT RBAC (if multi-teacher ever needed)
```

Each phase builds on the previous. You can stop at any phase and have a coherent, production-grade system.

---

## Quick Reference — "What do I use for X?"

| Problem | Tool / Pattern |
|---|---|
| Cross-BC async communication | RabbitMQ + Symfony Messenger |
| Guaranteed event delivery | Outbox Pattern |
| Financial audit trail | Event Sourcing |
| Duplicate request protection | Idempotency Keys (Redis) |
| Concurrent update protection | Optimistic Locking (`@Version`) |
| Double-booking prevention | Temporal invariant + DB unique constraint |
| Unpaid debt visibility | Debt Aging projection |
| Student disappearing silently | Gap Detection job + Churn Risk Policy |
| Cash flow planning | Financial Forecasting from Contract events |
| Tax reporting | FiscalYear aggregate + PDF export |
| File storage | AWS S3 + presigned URLs (MinIO in dev) |
| Transactional email | AWS SES + bounce/complaint webhooks |
| Error visibility in prod | Sentry |
| Performance visibility in prod | Prometheus + Grafana |
| Request tracing across services | OpenTelemetry + Jaeger |
| Secret management | Vault / AWS Secrets Manager |
| DDoS + bot protection | Cloudflare WAF |
| BC boundary enforcement in CI | Deptrac |
| Event schema contract safety | Pact (consumer-driven) |
| PII deletion with event sourcing | Crypto-shredding |
| Zero-downtime schema changes | Additive migrations only, deploy before code |

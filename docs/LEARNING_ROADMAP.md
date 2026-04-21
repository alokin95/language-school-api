# Engineering Learning Roadmap — language-school-api

> Primary goal: learning. Secondary goal: a working product.
> Every topic maps to a concrete place in this codebase.
> Bounded contexts: `Student` · `Scheduling` · `Package` · `Billing` (to be built) · `Pedagogy` (to be built)

---

## Market Relevance After AI (Read This First)

> This section is honest, not motivational. Skip it if you want encouragement.

### What AI already does well (HIGH risk — invest less here)

These are skills where Copilot/Cursor/Claude produces acceptable output in seconds.
Investing heavily in speed and volume here is diminishing returns.

| Skill | Why it's high risk |
|---|---|
| Boilerplate CRUD endpoints | AI generates these faster than you type |
| Writing unit tests from a spec | AI does this correctly most of the time |
| Basic SQL queries | AI writes them reliably for standard schemas |
| Config files (YAML, Docker, nginx) | AI knows every option, you just describe intent |
| Simple React components | AI produces correct JSX from a description |
| Documentation and README | AI writes better prose than most developers |
| Repetitive refactoring | "rename this field everywhere" — AI is faster |
| Scaffolding | Generating the skeleton of a new feature |

### What AI cannot reliably do (LOW risk — invest here)

These are skills where AI either fails silently, produces subtly wrong output,
or cannot be used without deep human verification. These are your moat.

| Skill | Why it's low risk |
|---|---|
| **Distributed systems design** | Trade-offs are context-dependent. AI proposes patterns; you decide if they fit. |
| **Domain modeling** | Business invariants come from conversations with domain experts, not from code patterns. |
| **Production incident diagnosis** | Reading traces, correlating logs, interpreting metrics under pressure is a human skill. |
| **Event Sourcing + CQRS design** | AI generates the code; the projection design requires understanding the business. |
| **Saga / Process Manager logic** | Compensating actions require knowing what "consistency" means for the domain. |
| **Security threat modeling** | AI misses business logic vulnerabilities — it only knows OWASP patterns. |
| **Performance profiling** | Identifying root cause from flame graphs requires experience, not patterns. |
| **Architecture decisions with real trade-offs** | AI presents options; it cannot weigh the cost of operational complexity for your team size. |
| **Cross-system integration debugging** | Outbox + Kafka + consumer lag + RabbitMQ DLQ — the failure modes are unique to your config. |
| **Hiring and code review** | Evaluating whether a junior's Event Sourcing implementation is correct requires you to know it deeply. |

### Concrete focus stack for 2025–2026 (solo senior, remote European market)

The European remote market (Netherlands, Germany, UK, Scandinavia) values:
1. **PHP/Symfony + DDD/CQRS** — still dominant in enterprise and scale-up backend
2. **Distributed systems fluency** — RabbitMQ, Kafka, event-driven architecture
3. **Observability ownership** — senior devs who can operate what they build (OTel, Grafana, Sentry)
4. **Full-stack credibility** — a solo dev who can own a feature end-to-end without blocking on a frontend team
5. **Go as a second language** — microservice extraction, cloud-native tooling

Avoid over-investing in:
- Frontend frameworks beyond what you need for this project
- AI/ML from scratch (use APIs, don't build models)
- Kubernetes until you need it (it needs a team to operate safely)
- Bleeding-edge JS tooling (it changes every 6 months)

**The honest positioning:** a PHP/Symfony developer who deeply understands DDD, event-driven
architecture, and can operate their own infrastructure is genuinely rare in 2025.
AI makes juniors look like mids and mids look like seniors on greenfield CRUD.
It does not yet make juniors look like seniors on distributed system design.
That gap is your market position.

---

## Phased Learning Plan

> Time estimates = days of focused work to reach "can apply in production code" level.
> Anchor = where in this codebase the topic lives.

---

### Phase 1 — 0 to 3 Months
**Goal:** Apply to the existing codebase immediately. Every topic here has a concrete home
in the code that already exists or is one PR away.

---

#### 1.1 Docker + Docker Compose · **3 days**
**Anchor:** Root `compose.yaml` — add `redis`, `rabbitmq`, `minio`, `jaeger`, `mailhog` services alongside existing `postgres`.
Write a multi-stage `Dockerfile` for the Symfony app: `builder` (composer install) → `prod` (no dev deps, non-root user).

**Why now:** Every other topic in this roadmap depends on running services locally.
This is day one infrastructure. Without it you are setting up software by hand every time.

**Key concepts to lock in:**
- Image layer cache order — `COPY composer.json` before `COPY src/` or every code change reinstalls all packages
- `compose.override.yaml` for dev-only config (Xdebug, mounted source) that never reaches production
- `.dockerignore` — `vendor/`, `var/`, `.git/` must never enter the image build context

---

#### 1.2 CI/CD with GitHub Actions · **2 days**
**Anchor:** Create `.github/workflows/test.yml` and `deploy.yml`.
Pipeline: `composer install` → `phpstan` → `phpunit` → build Docker image → push to registry → deploy via SSH.

**Why now:** Every change you make from this point forward should be validated automatically.
Deptrac and Pact (later topics) only work if CI exists to run them.

**Key concepts:**
- Secrets in GitHub (`DATABASE_URL`, `SSH_DEPLOY_KEY`) — never in `.env` committed to git
- Matrix strategy: test on PHP 8.2 and 8.3 simultaneously
- Test pipeline uses the same Docker image as production, not a different environment

---

#### 1.3 Structured Logging · **2 days**
**Anchor:** `config/packages/monolog.yaml` — replace default formatter with `JsonFormatter`.
Add `LoggingMiddleware` to Symfony Messenger that logs every message with context (`lessonId`, `contractId`, `studentId`).

**Why now:** Every handler you write from this point should produce queryable log output.
Setting this up after the fact means retroactively adding context to dozens of handlers.

**Key concepts:**
- Every log line is a JSON object with `level`, `message`, `traceId`, domain IDs
- Correlation ID injected per HTTP request and propagated to async handlers via Messenger stamps
- `traceId` field links log lines to OTel traces (Phase 2)

---

#### 1.4 Sentry · **1 day**
**Anchor:** `config/packages/sentry.yaml` — install `sentry/sentry-symfony`.
Configure DSN, attach user context (professor ID), link stack frames to GitHub.

**Why now:** Cheapest ROI in this entire document. One config file, immediate production visibility.
You should not deploy anything without error tracking.

**Key concepts:**
- Error grouping by fingerprint — 10,000 occurrences of the same exception = one issue
- Performance monitoring: p95 latency per endpoint visible without any extra instrumentation
- Alerting: new error type → immediate Slack notification

---

#### 1.5 JWT + Role-Based Access · **4 days**
**Anchor:** `Student` BC — professor authenticates via `POST /api/auth/token`.
`Voter` classes enforce per-aggregate authorization in `Scheduling` and `Billing` command handlers.

**Why now:** The app currently has no auth. Every endpoint is open. This should be fixed
before any other feature is added on top.

**Key concepts:**
- `lexik/jwt-authentication-bundle` — stateless tokens, no sessions
- Symfony Voters — authorization logic belongs in Voters, not in controllers
- The difference between authentication (who are you) and authorization (what can you do)

---

#### 1.6 Domain Events (in-process) · **5 days**
**Anchor:** `Scheduling` BC — `Lesson::markAsHeld()` raises `LessonHeld` domain event.
`Billing` handler responds synchronously (same process, no broker yet).

**Why now:** This is the foundation for RabbitMQ, Event Sourcing, Saga, and Outbox.
None of those topics make sense without events existing first.

**Key concepts:**
- Aggregate raises events; events are dispatched after the transaction commits (not inside it)
- Event = something that happened (past tense, immutable). Command = intent to do something.
- Doctrine `postFlush` listener dispatches collected events after the write succeeds

---

#### 1.7 Optimistic Locking · **2 days**
**Anchor:** `Contract` aggregate in `Billing` BC — Doctrine `@Version` annotation.
`RecordPaymentHandler` catches `OptimisticLockException` → returns 409 with a human-readable message.

**Why now:** As soon as two users (or two browser tabs) can modify the same record,
last-write-wins data loss becomes possible. The Billing BC is the first place this matters.

**Key concepts:**
- `WHERE id = ? AND version = ?` — no match means concurrent update, return 409
- Doctrine handles this automatically once `@Version` is added
- Client retries on 409: re-fetch the resource, re-apply the change, re-submit

---

#### 1.8 Lesson Conflict Detection · **2 days**
**Anchor:** `Scheduling` BC — `CreateLessonHandler` queries for overlapping lessons before persisting.
Add a unique DB constraint on `(date, time_slot)` as the last line of defence.

**Why now:** This is a domain invariant that should exist from day one.
Adding it later means auditing existing data for violations.

**Key concepts:**
- Domain invariants belong in the domain layer (handler or aggregate), not the UI
- DB constraint is the safety net — domain check is the first line of defence
- Two simultaneous requests can both pass the domain check; only the DB constraint guarantees uniqueness

---

#### 1.9 Idempotency · **3 days**
**Anchor:** `POST /api/contracts/:id/payments` and `POST /api/lessons/import` in `Billing` and `Scheduling` BCs.
`IdempotencyMiddleware` checks Redis for a stored result keyed by `Idempotency-Key` header.

**Why now:** Double-click on "Record Payment" = two payments created. This must be fixed
before the payment flow is wired to any real money.

**Key concepts:**
- Client generates a UUID per intent, sends it as a header
- Server stores `(key → serialized response)` in Redis with 24h TTL
- Second identical request returns the stored response; no handler runs again
- `IdempotencyKey` value object — validated UUID, not a raw string

---

#### 1.10 AWS S3 + MinIO · **3 days**
**Anchor:** `Scheduling` BC — `POST /api/lessons/:id/materials` generates a presigned POST URL.
MinIO container in `compose.yaml` for local dev. `StoragePort` interface with `S3Adapter` and `MinioAdapter`.

**Why now:** File uploads directly to the server disk are lost on redeploy.
Any file-handling feature needs a storage layer first.

**Key concepts:**
- Symfony never proxies file uploads — generates a presigned POST URL, client uploads directly to S3
- Download = presigned GET URL with 15-minute expiry — never a public bucket URL
- `StoragePort` interface: domain calls `StoragePort::upload()`, never the AWS SDK directly
- MinIO is S3-compatible — same code, runs in Docker, no AWS account needed for testing

---

#### 1.11 Postgres Advanced Features · **4 days**
**Anchor:** `Scheduling` BC — add a partial index on `lessons(date) WHERE status = 'scheduled'`.
`Student` BC — add `tsvector` column on student notes for full-text search.
`Billing` BC — enable RLS policies for future multi-teacher isolation.

**Why now:** Most Postgres installations are used as dumb row stores.
These features remove entire service layers and solve real problems with zero new dependencies.

**Key concepts:**
- Partial indexes: index only the rows you actually query (scheduled lessons, not all lessons)
- `tsvector`/`tsquery`: full-text search without Elasticsearch for moderate data volumes
- `LISTEN`/`NOTIFY`: Postgres notifies Symfony worker when an outbox row is ready — replaces polling
- RLS: the only guarantee against data isolation bugs that cannot be bypassed by a forgotten `WHERE` clause

---

### Phase 2 — 3 to 9 Months
**Goal:** Expand the system with async, event-driven architecture.
Build the `Billing` BC properly. Wire the frontend to real data.

---

#### 2.1 RabbitMQ + Symfony Messenger · **5 days**
**Anchor:** `Scheduling` BC publishes `LessonHeld` to exchange `scheduling.events`.
`Billing` BC has its own queue and consumer handler. They run as separate Supervisor workers.

**Key concepts:**
- Exchange types: `topic` exchange routes by routing key pattern (`scheduling.#`, `billing.#`)
- Each BC owns its queue — the consumer failure in Billing does not affect Scheduling
- Symfony Messenger transport: `AMQP` with serializer configured to JSON

---

#### 2.2 Dead Letter Queue · **2 days**
**Anchor:** `billing.payments` queue — configure `x-dead-letter-exchange` → `billing.payments.dead`.
Add `app:replay-dead-letters --queue=billing` command.

**Key concepts:**
- After N retries with exponential backoff, the message moves to the dead queue automatically
- Dead queue = holding area, not a trash can — messages are replayed after fixing the root cause
- Consumer lag metric: a growing dead queue means something is systemically broken

---

#### 2.3 Outbox Pattern · **3 days**
**Anchor:** `Billing` BC — `RecordPaymentHandler` writes `Payment` + `outbox` row in one transaction.
`OutboxRelayCommand` polls the table every 2 seconds and publishes to RabbitMQ.

**Key concepts:**
- Exactly-once delivery: DB write and event publish are atomic — crash between them is impossible
- `outbox` table: `(id, event_type, payload, published_at nullable)`
- Doctrine `postFlush` subscriber writes to outbox inside the same connection
- `LISTEN`/`NOTIFY` (Postgres) can replace polling for lower latency

---

#### 2.4 Event Sourcing (Billing BC) · **10 days**
**Anchor:** `Billing` BC — `Contract` aggregate rebuilt from event stream.
`EventStore` table: `(aggregate_id, event_type, payload, version, occurred_at)`.
`BillingProjection` rebuilt from events, stored as a regular table for queries.

**Key concepts:**
- Append-only event store — no UPDATE or DELETE ever
- Aggregate reconstruction: load all events for an aggregate ID, apply them in order
- Snapshot: store current state every N events to avoid replaying thousands of events on load
- Projection: a read model derived from events — can always be rebuilt from scratch
- The difference between the event stream (source of truth) and the projection (query cache)

---

#### 2.5 CQRS + Redis Read Models · **7 days**
**Anchor:** `Billing` BC — `GET /api/admin/students/:id/billing` returns a pre-built Redis read model.
`BillingReadModelProjector` listens to events and writes to Redis on every relevant event.

**Key concepts:**
- Write side: command → aggregate → event store (normalized, consistent, slow to query)
- Read side: projector → Redis JSON blob (denormalized, eventually consistent, O(1) to read)
- Invalidation: not TTL-based — `PaymentRecorded` triggers an immediate rebuild for that contract
- Rebuild command: `app:rebuild-projections billing` replays all events into a fresh projection

---

#### 2.6 Distributed Tracing (OpenTelemetry + Jaeger) · **5 days**
**Anchor:** HTTP handlers in all BCs + Messenger handlers — instrument with `opentelemetry-php` SDK.
Trace context propagated via Messenger stamps across async hops.

**Key concepts:**
- One `traceId` follows a request from HTTP handler → Messenger dispatch → RabbitMQ → consumer
- Spans: each logical unit of work (DB query, HTTP call, message handler) is a span
- Jaeger UI: see the full call tree, spot which span is slow or erroring
- Tail-based sampling: keep 100% of error traces, 1% of success traces (cost control in production)

---

#### 2.7 Prometheus + Grafana · **4 days**
**Anchor:** Expose `/metrics` endpoint from Symfony with custom counters and histograms.
Grafana dashboards: one per BC, one business dashboard showing today's revenue and lesson count.

**Key concepts:**
- Counter: `app_lessons_held_total` — monotonically increasing, use `rate()` in queries
- Gauge: `app_contracts_expiring_soon` — current value, can go up or down
- Histogram: `app_payment_processing_seconds` — distribution of latencies, p95/p99
- Alert: RabbitMQ queue depth > 100 for 5 minutes → Slack notification

---

#### 2.8 Scheduled Jobs · **3 days**
**Anchor:** `Billing` BC — `PaymentReminderJob`, `ExpiredPackageJob`.
`Scheduling` BC — `OverdueLessonJob`. All via Symfony Scheduler `#[AsSchedule]`.

**Key concepts:**
- Scheduler dispatches a Messenger message → worker processes it asynchronously
- Every job must be idempotent: safe to run twice without side effects
- Job execution logged with duration and outcome for Grafana visibility
- `ExpiredPackageJob` publishes `ContractExpired` domain event — Saga picks it up

---

#### 2.9 Saga / Process Manager (Enrollment + Renewal) · **10 days**
**Anchor:** New `EnrollmentSaga` class spanning `Student`, `Scheduling`, and `Billing` BCs.
Saga state persisted in `sagas` table. Compensating actions on failure.

**Key concepts:**
- Saga = state machine that reacts to events and issues commands
- Compensating action: if `ContractCreated` fails after student was added to engagement →
  `RemoveStudentFromEngagement` command is issued automatically
- Timeout: if `StudentCreated` event not received within 30 seconds → mark enrollment as failed
- Saga state is stored in DB — survives process restarts

---

#### 2.10 Strangler Fig (Mock → Real API migration) · **ongoing**
**Anchor:** `next.config.mjs` rewrites already exist.
Migration order: `POST /api/packages` (done) → students → engagements → contracts → schedule.

**Key concepts:**
- One endpoint at a time, controlled by feature flags
- Smoke tests run against both mock and real backend simultaneously during transition
- Canary mode: real backend in shadow, responses compared to mock — discrepancies caught before switch

---

#### 2.11 Feature Flags · **2 days**
**Anchor:** Replace hardcoded `FEATURES` object in Next.js with `GET /api/feature-flags` from Symfony.
`FeatureFlagService` backed by DB, editable at runtime without deploy.

**Key concepts:**
- Kill switch: disable a broken feature instantly without a deploy
- Flags stored in DB with audit log: who toggled what, when
- Frontend fetches flags on boot and caches them

---

#### 2.12 AWS SES + Bounce Handling · **2 days**
**Anchor:** `Billing` BC — payment confirmation emails. Bounce webhook → `StudentEmailInvalidated` event.

**Key concepts:**
- SES verified domain + DKIM/SPF/DMARC — deliverability requires DNS records, not just code
- Hard bounce → mark `Student.email` as `invalid` → no future emails sent
- Complaint → unsubscribe immediately (GDPR + reputation)
- Bounce handling is not optional: a single bounce loop can blacklist your domain permanently

---

#### 2.13 Consumer-Driven Contract Testing (Pact) · **4 days**
**Anchor:** `Billing` BC defines Pact consumer contract for `LessonHeld` event.
`Scheduling` BC CI verifies the contract on every PR.

**Key concepts:**
- Consumer defines the minimum shape it needs from the event
- Provider verifies it has not broken any consumer contract — CI fails if it has
- Without this: renaming `heldAt` to `occurredAt` in Scheduling breaks Billing silently in production

---

#### 2.14 Architecture Testing (Deptrac) · **2 days**
**Anchor:** `deptrac.yaml` in project root. CI step in `test.yml`.
Rules: no cross-BC direct imports, no domain importing infrastructure.

**Key concepts:**
- Deptrac enforces BC boundaries at the namespace level automatically
- A junior importing a `Billing` entity into a `Scheduling` handler fails the CI build
- Architectural rules become executable, not just documented

---

#### 2.15 Cloudflare · **1 day**
**Anchor:** DNS + WAF in front of the admin panel.
Rate limit: `POST /api/lessons/import/preview` — max 5 requests/minute per IP.

**Key concepts:**
- WAF rule: block `/api/*` from geographic regions not relevant to the professor's students
- Rate limiting at the edge — before the request reaches Symfony, before it costs CPU
- Bot Fight Mode: automatic challenge for suspicious traffic patterns
- Free tier covers all of this for a project this size

---

### Phase 3 — 9 to 18 Months
**Goal:** Specialization. Topics that differentiate at the senior/tech-lead level.
Introduce second language (Go). Build for scale and AI integration.

---

#### 3.1 Kafka + Reporting Service · **8 days**
**Anchor:** Each BC appends events to Kafka topics. Standalone `ReportingService` consumes
all topics and builds a denormalized analytics DB (Postgres or ClickHouse).

**Key concepts:**
- Kafka is a log, not a queue — messages are retained and replayable
- Consumer group: multiple consumers read the same topic independently at their own offset
- Reporting service can be rebuilt from scratch by replaying all events from offset 0
- Compacted topics: retain only the latest event per key (useful for student profile snapshots)

---

#### 3.2 Elasticsearch (Progress Log full-text search) · **7 days**
**Anchor:** `Pedagogy` BC — `ProgressEntry` indexed in Elasticsearch.
Custom analyzer for Serbian text. Queries: `match`, `highlight`, `aggregations`.

**Key concepts:**
- Inverted index: how full-text search works — the difference from a B-tree index
- `text` (analyzed, tokenized, relevance-ranked) vs `keyword` (exact match, filterable)
- BM25 relevance scoring — why term frequency and field length affect ranking
- Index aliases: `progress_entries_v1` → `progress_entries` alias — swap without downtime on reindex
- Eventual consistency: Postgres is the write source of truth; Elasticsearch is the read projection

---

#### 3.3 Mercure / Server-Sent Events · **4 days**
**Anchor:** Dashboard in Next.js — `LessonHeld` event triggers an immediate counter update
without page refresh. Import job completion sends a progress notification.

**Key concepts:**
- SSE vs WebSockets: SSE is unidirectional, HTTP/1.1 compatible, auto-reconnects, Cloudflare-safe
- Mercure Hub: topic-based pub/sub over SSE — professor subscribes to `billing/professor-1`
- JWT-signed subscription tokens — professor can only subscribe to their own topics
- Backpressure: Mercure buffers; if the client is slow, events queue server-side

---

#### 3.4 gRPC · **7 days**
**Anchor:** When `Scheduling` is extracted as a microservice, `Billing` calls it via gRPC
to check slot availability synchronously: `CheckSlotAvailability(date, time) → bool`.

**Key concepts:**
- Protobuf: binary encoding, 5-10x smaller than JSON, strongly typed
- Code generation: `.proto` is the contract — both sides generated from it
- HTTP/2 multiplexing: multiple calls over one connection, no head-of-line blocking
- Streaming RPCs: server streams upcoming lessons as they load instead of batching all
- When to use gRPC vs REST: internal sync between services you control vs public-facing APIs

---

#### 3.5 MCP — Model Context Protocol · **5 days**
**Anchor:** New `src/MCP/` directory — Symfony HTTP endpoint (SSE transport) exposing tools.
Professor uses Claude Desktop to query and mutate the system via natural language.

**Key concepts:**
- Tools: `get_unpaid_lessons`, `check_slot_availability`, `record_payment`, `create_lesson`
- Resources: `student://stu_123` — Claude can load a student's full context
- Human-in-the-loop: write tools require confirmation before executing
- Security: every MCP call is validated as if it came from an untrusted client
- This is a genuinely rare skill in 2025 — most PHP developers have not touched it

---

#### 3.6 OTel Collector · **3 days**
**Anchor:** Add `otelcol` to `compose.yaml`. Reconfigure Symfony to send to Collector instead of Jaeger directly.
Add tail sampling and health check trace filtering.

**Key concepts:**
- Collector as a buffer: if Jaeger is down, traces queue in the Collector — app is unaffected
- Tail-based sampling requires the Collector to see the full trace before deciding to keep it
- Single pipeline: one SDK in Symfony, four backends (Jaeger, Prometheus, Loki, Sentry) via Collector

---

#### 3.7 ELK / OpenSearch (Log Aggregation) · **5 days**
**Anchor:** Filebeat tails `var/log/*.json`, ships to OpenSearch.
Dashboard: error rate per hour, consumer lag, slow queries over time.

**Key concepts:**
- Log aggregation pipeline: app → Filebeat → OpenSearch (no Logstash needed if logs are already JSON)
- Index lifecycle: hot (7 days) → warm (30 days) → delete — logs are time-series, old data is cheap to move
- Alert: `level:error` count > 10 in 5 minutes → Slack (via OpenSearch Alerting plugin)
- `traceId` in every log line → one click from a log to the Jaeger trace

---

#### 3.8 GDPR + Crypto-shredding · **5 days**
**Anchor:** `Student` BC — `AnonymizeStudentCommand` deletes the encryption key for all PII fields.
Event store retains encrypted blobs; replay returns `[redacted]` for deleted keys.

**Key concepts:**
- Per-student encryption key stored in a separate keystore (not the event store)
- Fields encrypted: `Student.firstName/lastName/email/phone`, `Payment.payer`, `Inquiry.firstMessage`
- Key deletion = permanent PII removal without touching the event log
- Test: after anonymization, replay contract events → PII returns `[redacted]`

---

#### 3.9 Zero-Downtime Deployment · **4 days**
**Anchor:** Deployment pipeline — blue/green swap.
DB migration discipline: additive-only, deploy migration before code.

**Key concepts:**
- Blue/green: two identical environments, load balancer switches atomically
- Additive migrations only in a single deploy: add column with default, backfill, then remove old column in a later deploy
- Messenger workers catch `SIGTERM`, finish current message, then exit — no in-flight message loss
- Health check: `GET /health` returns 200 only when Postgres + Redis + RabbitMQ are reachable

---

#### 3.10 Vault / Secrets Manager · **3 days**
**Anchor:** Replace `.env` credentials with Vault integration.
Symfony reads `DATABASE_URL` from `vault://secret/language-school/database_url` at boot.

**Key concepts:**
- Secret vs environment variable: secrets are rotatable, auditable, revocable; env vars are not
- Secret rotation: DB password rotated every 90 days without redeployment (Vault agent handles it)
- Audit log: who accessed which secret and when — required for SOC 2 / ISO 27001

---

## Dependency Graph

Topics that require other topics to be meaningful first.
Do not start a topic until its dependencies are in place.

```
Docker + Docker Compose
└── CI/CD
    ├── Deptrac (needs CI to enforce)
    └── Pact (needs CI to run verification)

Structured Logging
└── Distributed Tracing (traceId links logs to traces)
    └── OTel Collector (aggregates all signals)
        └── ELK / OpenSearch (receives logs from Collector)

Domain Events (in-process)
├── RabbitMQ + Messenger (events become async)
│   ├── Dead Letter Queue (reliability for async)
│   └── Outbox Pattern (guaranteed delivery)
│       └── Kafka (high-throughput event log)
├── Event Sourcing (events become the state)
│   ├── CQRS + Redis Read Models (read side of ES)
│   ├── Financial Forecasting (projection from event stream)
│   ├── GDPR + Crypto-shredding (PII in event store)
│   └── Cohort Analytics (replay events for reporting)
└── Saga / Process Manager (coordinates events across BCs)
    └── Contract Renewal Flow (extends EnrollmentSaga)

Idempotency
└── Stripe integration (idempotency is mandatory for payment webhooks)

JWT + RBAC
└── MCP (MCP server validates tokens the same way)

AWS S3 + MinIO
└── Invoice PDF (async, stored in S3)
    └── AWS SES (email with presigned URL attachment)

Elasticsearch
└── Progress Log full-text search (Elasticsearch as read store)

RabbitMQ + Messenger
└── Mercure / SSE (real-time push after async event processing)

Scheduling (microservice extraction)
└── gRPC (internal communication once it's a separate process)

Lesson Conflict Detection (temporal invariant)
└── Recurring Scheduling / rrule (conflict detection needed for bulk creation)
```

---

## Next.js for Backend Developers

> You maintain the Next.js frontend. This section covers only the gaps
> for a solo full-stack developer who thinks primarily in PHP.
> Not a React curriculum — just what you need to stop being blocked on the frontend.

---

### App Router Architecture · **2 days**

**What a PHP developer needs to understand:**
Next.js App Router is a server-side rendering framework. The mental model is closer to
Symfony than to a traditional SPA. Pages are PHP-like: they run on the server, fetch data,
and return HTML. The "React" part only activates in the browser for interactivity.

**Key concepts:**
- `app/` directory: every `page.tsx` is a route. Every `layout.tsx` wraps child routes.
  This is `routing.yaml` + `base.html.twig` merged into one file tree.
- Route groups `(admin)/` — organize routes without affecting the URL (like Symfony route prefix with no path)
- `loading.tsx` and `error.tsx` — automatic suspense boundaries and error pages per route segment
- `not-found.tsx` — renders when `notFound()` is called (equivalent to throwing a 404 exception)

---

### Server Components vs Client Components · **2 days**

**What a PHP developer needs to understand:**
Server Components are the default. They run only on the server, can access the DB directly,
and produce zero JavaScript in the browser. `"use client"` at the top of a file opts into
the browser runtime — that component and all its children become client-side.

**The rule:** push `"use client"` as far down the tree as possible.
A page that is 95% static data + 5% interactive button should have one `"use client"` component
for the button, not a `"use client"` page that fetches everything client-side.

**Key concepts:**
- Server Component: no `useState`, no `useEffect`, no browser APIs. Direct `async/await` DB calls. Zero JS shipped.
- Client Component: full React. Can use hooks. Receives serialized data from server as props.
- The boundary: you can pass data from server to client components as props.
  You cannot pass functions or non-serializable objects.
- `Suspense`: wrap a slow server component in `<Suspense fallback={<Skeleton />}>` —
  the page streams to the browser, skeleton shows while the slow part loads

---

### Data Fetching Patterns · **3 days**

**What a PHP developer needs to understand:**
There are three distinct data fetching patterns in App Router. Using the wrong one
is the most common mistake when coming from a traditional SPA background.

| Pattern | Where | When |
|---|---|---|
| `async` Server Component | Server, at render | Data needed for initial HTML — schedule, billing dashboard |
| Server Action (`"use server"`) | Server, called from client | Form submissions, mutations — record payment, create lesson |
| `fetch` / SWR in Client Component | Browser | Data that changes in real-time or needs client-side filtering |

**Key concepts:**
- Server Actions replace `fetch` to your own API for mutations — the form submits, Next.js calls a server function,
  revalidates the cache, and the component re-renders. No API endpoint needed.
- `revalidatePath('/contracts')` after a mutation — forces the server component to re-fetch on next render
- `cache: 'no-store'` on a server component fetch — disables caching, always fresh (like no-cache in HTTP)
- `unstable_cache` — cache expensive DB queries with explicit tags, invalidate by tag on mutation

---

### Optimistic UI · **2 days**

**Anchor:** Recording a payment — the counter decrements immediately while the server action runs.

**What a PHP developer needs to understand:**
Optimistic UI = update the UI immediately with the expected result, then confirm or revert
when the server responds. Without it, every mutation feels slow.

**Key concepts:**
- `useOptimistic` hook: takes current state and an update function.
  Applies the update immediately. If the server action fails, reverts automatically.
- `useTransition` + `startTransition`: wrap the server action call — while pending, UI stays interactive
  (no full-page freeze while the action runs)
- Revert on error: catch the server action error in the component, call `showToast("error")`,
  the optimistic state automatically reverts because `useOptimistic` was not committed

```tsx
const [optimisticPayments, addOptimistic] = useOptimistic(payments, (state, newPayment) => [...state, newPayment])

async function handleRecord(data: FormData) {
  addOptimistic({ id: "temp", amount: data.get("amount"), ...})
  await recordPaymentAction(data) // server action
}
```

---

### Form Handling Without Libraries · **2 days**

**Anchor:** Every modal in the admin panel — AddLesson, RecordPayment, CreatePackage.

**What a PHP developer needs to understand:**
You do not need Formik, React Hook Form, or Zod for forms in an internal tool.
Native `FormData` + Server Actions + inline validation is enough and produces less code.

**Key concepts:**
- `<form action={serverAction}>` — native HTML form with a Server Action. No `onSubmit`, no `preventDefault`.
  Submits on Enter by default, works without JavaScript.
- `FormData` in the Server Action: `const name = formData.get("name") as string`
- Return validation errors from the action: `return { error: "Name is required" }` → render in component
- `useFormState` (React 19: `useActionState`) — wraps a server action to capture its return value in state
- For client-side validation (before submit): simple `if (!name.trim())` — no library needed

---

### Integration Patterns with Symfony API · **2 days**

**Anchor:** `next.config.mjs` rewrites — already configured.
Extend with: auth token injection, error normalization, typed response handling.

**Key concepts:**
- All `/api/*` requests rewritten to `${SYMFONY_API_URL}/api/*` — Next.js is a proxy, not the backend
- Auth: JWT stored in an `httpOnly` cookie (set by Next.js middleware on login, not accessible to JS).
  On each proxy request, Next.js reads the cookie and adds `Authorization: Bearer {token}` header.
- Typed responses: create `api.ts` wrapper around `fetch` that throws `ApiError` on non-2xx responses
  and returns typed data — no `response.json() as any` scattered through the codebase
- Error normalization: Symfony returns `{ title, detail, violations }` (API Problem spec).
  Next.js maps this to a consistent `{ message, fieldErrors }` shape before it reaches components.

---

### Next.js Middleware (Auth Guard) · **1 day**

**Anchor:** `middleware.ts` in project root — redirect unauthenticated users to `/login`.

**Key concepts:**
- Middleware runs before every request, at the edge (before the server component renders)
- JWT verification in middleware: decode the cookie, check expiry, redirect if invalid
- Matcher config: only run on `/(admin)/*` routes, skip `/login` and `/api/*`
- The middleware cannot use Node.js APIs — it runs in the Edge Runtime (Web APIs only)

---

## Go for Symfony Developers

> Go as a second backend language for microservice extraction.
> Framed entirely in terms of what transfers from PHP/Symfony and what is genuinely different.

---

### What Transfers Directly

| PHP/Symfony concept | Go equivalent |
|---|---|
| Type hints everywhere (`string`, `int`, custom classes) | Static typing everywhere — same discipline, enforced by compiler |
| Interface + implementation separation | `interface{}` works identically — Go interfaces are implicit (no `implements`) |
| Value objects (immutable, no setters) | Structs with unexported fields + constructor function |
| `readonly` properties | Unexported fields + no setter methods |
| Explicit error handling (no silent failures) | `error` return value — Go makes this more explicit than PHP |
| `final` classes (no inheritance) | Go has no inheritance — composition is the only option |
| `#[MapRequestPayload]` validation | `encoding/json` + manual validation or `go-playground/validator` |
| Named constructors (`Lesson::schedule(...)`) | Constructor functions: `func NewLesson(date time.Time, ...) (*Lesson, error)` |

### What Is Genuinely Different

**No dependency injection container.**
In Symfony, `services.yaml` wires everything. In Go, you wire manually in `main.go` or a `bootstrap.go`.
This is initially uncomfortable but forces you to understand what depends on what.
There is no magic — if it compiles, the dependency graph is visible in code.

```go
// main.go — this is your services.yaml
db := postgres.New(cfg.DatabaseURL)
lessonRepo := lesson.NewPostgresRepository(db)
schedulingService := scheduling.NewService(lessonRepo)
handler := http.NewCreateLessonHandler(schedulingService)
```

**No exceptions.**
Go functions return `(result, error)`. You check `if err != nil` after every call that can fail.
This is not boilerplate — it is explicit control flow. Coming from PHP, this feels verbose.
After a month, you miss it in PHP because silent exception swallowing becomes visible.

```go
lesson, err := repo.FindByID(ctx, id)
if err != nil {
    return nil, fmt.Errorf("find lesson %s: %w", id, err)
}
```

**Goroutines are not threads.**
A goroutine costs ~2KB of stack (a thread costs ~1MB). You can run 100,000 concurrently.
The mental model: `goroutine` = a lightweight coroutine. `channel` = typed pipe between goroutines.
This is how Go handles the equivalent of Symfony Messenger async workers — but built into the language.

**No `foreach` — `range` instead.**
```go
for _, lesson := range lessons {
    // lesson is a copy, not a reference
}
```

---

### Practical Stack

| Purpose | Library | Why |
|---|---|---|
| HTTP router | `go-chi/chi` | Lightweight, middleware-first, idiomatic. No magic. |
| DB queries | `sqlc` | Generate type-safe Go code from raw SQL. You write SQL, not ORM magic. |
| DB migrations | `golang-migrate/migrate` | Same as Doctrine migrations but for raw SQL |
| Config | `spf13/viper` | Reads from env, files, or flags. Equivalent to Symfony `config/` |
| Logging | `rs/zerolog` | Structured JSON logging. Same output as Monolog with JsonFormatter. |
| Testing | `testify` | Assertions + mocking. Table-driven tests are idiomatic Go. |
| HTTP client | `net/http` (stdlib) | No third-party needed for basic HTTP calls |

---

### Which Part of language-school-api to Extract in Go

**Best candidate: `Scheduling` BC** — specifically the conflict detection and slot availability service.

Reasons:
1. **No complex domain logic** — it checks time intervals and returns a boolean. Pure function territory.
2. **High call frequency** — every lesson creation + every calendar render calls it. Go's throughput is 10x PHP-FPM.
3. **No Doctrine dependency** — can use `sqlc` directly against the same Postgres DB.
4. **Clear interface** — one gRPC service, two RPCs: `CheckSlotAvailability` and `GetLessonsInRange`.
5. **Stateless** — no session, no auth state, no complex dependencies. Easy to deploy independently.

**What you build:**
```
language-school-scheduling/
  cmd/
    server/
      main.go              ← wire everything here
  internal/
    lesson/
      repository.go        ← sqlc-generated queries
      service.go           ← conflict detection logic
    grpc/
      handler.go           ← gRPC server implementation
  proto/
    scheduling.proto       ← service definition (shared with PHP client)
  migrations/              ← golang-migrate SQL files
  Dockerfile
```

**What you learn by doing this:**
- Manual dependency wiring (no container) — you understand every dependency in the system
- `sqlc`: write SQL, get type-safe Go functions. Teaches you the value of explicit queries over ORM.
- gRPC in Go: the idiomatic way, without a framework. Protobuf code generation.
- Table-driven tests: Go's testing pattern — one test function, many input cases in a slice
- Docker multi-stage build for Go: final image is ~10MB (vs ~300MB for PHP-FPM). Understand why.

---

### Go Time Estimates

| Topic | Days | Blocks |
|---|---|---|
| Go basics (types, structs, interfaces, errors, range) | 5 | Nothing |
| `net/http` + `chi` HTTP server | 3 | Go basics |
| `sqlc` + `golang-migrate` | 3 | Go basics |
| Goroutines + channels (concurrency) | 7 | Go basics |
| gRPC + Protobuf | 5 | Go basics |
| Table-driven tests + testify | 3 | Go basics |
| Full microservice extraction (Scheduling) | 10 | All of the above |

**Total to production-ready Go microservice: ~36 focused days.**

---

## Reference Catalog

> All original topic descriptions. Use this as a lookup when implementing.
> The phased plan above tells you *when*. This tells you *what exactly to build*.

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
- Built from Kafka event stream (see Group 1) — retroactive analytics: replay all past events to populate history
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

## Group 12 — Search, Real-Time, AI & Protocols

---

### Elasticsearch (Full-Text Search + Analytics)

**Where it lives in this domain:** Progress Log BC. Professor searches across hundreds of
lesson notes: "sve beleške gde sam radio subjunctive sa studentima B1 nivoa u poslednjih 6 meseci".
Postgres `tsvector` handles simple keyword search — Elasticsearch handles everything else.

**What you build:**
- `elasticsearch/elasticsearch-php` client in Symfony
- Index: `progress_entries` with custom analyzer for Serbian language (stopwords, stemming)
- Mappings: `content` (text, analyzed), `tags` (keyword, not analyzed), `lessonDate` (date),
  `studentId` (keyword), `level` (keyword)
- Queries: `match` (relevance), `term` (exact tag filter), `range` (date window),
  `highlight` (show matched fragment in UI), `aggregations` (tag frequency per student)
- Sync strategy: `ProgressEntryCreated` event → Elasticsearch indexer via Messenger
- Reindex command: `app:reindex progress-entries` — replays all entries into a fresh index,
  then alias swap (zero-downtime reindex)

**What you learn:**
- Inverted index — how full-text search actually works under the hood
- The difference between `text` (analyzed, tokenized) and `keyword` (exact match) field types
- Relevance scoring (BM25) — why "Italian grammar B2" ranks higher than "grammar"
- Index aliases — how to reindex without downtime (blue/green for data)
- Eventual consistency between Postgres (write) and Elasticsearch (read) — and why that is acceptable

---

### Mercure / Server-Sent Events (Real-Time Dashboard)

**Where it lives:** Professor marks a lesson as held → the unpaid counter on the dashboard
decrements immediately. Import job finishes in background → "Import complete: 47 lessons"
banner appears without page refresh.

**What you build:**
- Symfony Mercure bundle — runs a Mercure Hub (SSE broker) as a separate process
- On `LessonHeld` event: Symfony publishes to Mercure topic `billing/professor-1`
- Next.js frontend subscribes via `EventSource` — receives JSON patch, updates React state
- Topics: `dashboard/stats`, `import/job-{id}`, `alerts/professor`
- Auth: JWT-signed Mercure subscription token (professor can only subscribe to their own topics)

**What you learn:**
- SSE vs WebSockets: SSE is unidirectional (server → client), HTTP/1.1 compatible,
  auto-reconnects, works through Cloudflare without special config — correct choice here
- Mercure protocol: topic-based pub/sub over SSE, built on HTTP
- The difference between polling (client asks every N seconds), long-polling (client hangs
  until response), and SSE (server pushes when ready)
- Backpressure: what happens when the client is slower than the server publishes

---

### GraphQL (when the second client arrives)

**When:** Student self-service portal (mobile app or separate web app) needs different
data shapes than the admin panel. Admin needs full contract details; student needs only
"remaining lessons" and "next payment date".

**What you build:**
- `webonyx/graphql-php` or API Platform with GraphQL mode
- Schema: `Student`, `Contract`, `Lesson`, `ProgressEntry` types
- Queries: `student(id)`, `mySchedule(from, to)`, `unpaidLessons`
- Mutations: `recordPayment`, `cancelLesson`, `createLesson`
- Subscriptions (via Mercure): `onLessonStatusChanged`
- DataLoader pattern: batch-load students for N lessons in one query instead of N queries

**What you learn:**
- N+1 problem — GraphQL makes it worse than REST if you don't handle it. `lessonList` returns
  100 lessons, each with a `student` field → 100 separate Student queries. DataLoader batches
  these into one `SELECT WHERE id IN (...)`
- Schema-first vs code-first design
- The resolver chain — how a GraphQL query maps to domain queries
- Authorization at field level — student can query `contract.remainingLessons` but not
  `contract.totalPaid` (that's the professor's data)
- Why GraphQL is **not always better than REST** — for a single client with known query patterns,
  REST is simpler. GraphQL pays off when clients are autonomous.

---

### gRPC (Internal Microservice Communication)

**When:** Scheduling is extracted as a standalone microservice (Phase 10). It needs to
answer: "does student X have a lesson on date Y?" — called synchronously from the Billing
service when computing next payment due date.

**What you build:**
- `.proto` file defining the contract:
  ```proto
  service SchedulingService {
    rpc GetLessonsByStudent (StudentLessonsRequest) returns (LessonList);
    rpc CheckSlotAvailability (SlotRequest) returns (AvailabilityResponse);
    rpc StreamUpcomingLessons (StreamRequest) returns (stream Lesson);
  }
  ```
- Symfony gRPC server (via `spiral/roadrunner-grpc`)
- Billing service calls Scheduling via generated PHP stub — strongly typed, no JSON parsing
- Server-side streaming: `StreamUpcomingLessons` pushes lessons as they are processed
  (instead of waiting for all N lessons to load before responding)

**What you learn:**
- Protobuf binary encoding — why it is 5-10x smaller and faster than JSON
- HTTP/2 multiplexing — multiple gRPC calls over one connection, no head-of-line blocking
- The difference between unary (request/response), server streaming, client streaming,
  and bidirectional streaming RPC
- Code generation — the `.proto` file is the contract, both sides are generated from it.
  Change the `.proto` → regenerate → compile error if either side is out of date
- When gRPC beats REST: internal sync calls between services you control.
  When REST beats gRPC: public APIs, browser clients, anything behind Cloudflare

---

### MCP — Model Context Protocol (AI Integration)

**Where it lives:** Professor opens Claude and types: "Koji studenti su imali više od 2 otkazana
časa ovog meseca?" or "Zakaži Ani Marković čas za utorak u 17h ako je slobodna."
Claude calls your MCP server, which calls your API, and returns a structured answer.

**What you build:**
- MCP server as a Symfony HTTP endpoint (SSE transport)
- Tools exposed to Claude:
  - `get_unpaid_lessons(period?)` → returns list with amounts
  - `get_student_schedule(studentId, from, to)` → returns lesson list
  - `check_slot_availability(date, time)` → returns boolean + conflicting lesson if any
  - `record_payment(contractId, amount, date)` → executes command, returns new balance
  - `create_lesson(studentId, date, time, type)` → validates conflict, creates lesson
  - `get_debt_aging_report` → returns aging buckets as structured data
- Resources exposed:
  - `student://stu_123` → Claude can "load" a student's full context into its window
  - `contract://ctr_456` → billing snapshot + payment history
- Auth: MCP client (Claude Desktop) authenticates with a personal API token

**What you learn:**
- MCP protocol: tools (actions Claude can take), resources (data Claude can read),
  prompts (reusable templates), sampling (Claude can ask the server to call another LLM)
- SSE transport: MCP uses Server-Sent Events for streaming tool results
- Tool schema design — how to define inputs so Claude calls the right tool with the right params
- The difference between giving Claude read-only access (safe) and write access (needs
  confirmation flow — MCP supports "human in the loop" confirmations before executing mutations)
- Security: MCP server must validate every call as if it came from an untrusted client —
  Claude is a client, not a trusted system

---

### OpenTelemetry Collector (Observability Pipeline)

**Where it lives:** You already have OTel instrumentation sending to Jaeger directly.
The Collector sits in the middle and becomes the single receiver for all signals.

```
Symfony → OTel Collector → Jaeger      (traces)
                         → Prometheus  (metrics)
                         → Loki        (logs)
                         → Sentry      (errors, via OTLP exporter)
```

**What you build:**
- `otelcol` container in Docker Compose
- `receivers`: OTLP (from Symfony), `prometheus` (scrape `/metrics`)
- `processors`:
  - `filter`: drop health check traces (`/health`, `/metrics`)
  - `tail_sampling`: keep 100% of error traces, 1% of success traces (cost control)
  - `batch`: buffer before export (reduces network calls)
  - `resource`: attach `service.name`, `deployment.environment` to every signal
- `exporters`: Jaeger, Prometheus remote write, Loki, Sentry OTLP

**What you learn:**
- The three pillars of observability: traces (request paths), metrics (aggregates),
  logs (events) — and why you need all three
- Tail-based vs head-based sampling — head-based decides at request start (fast, loses context),
  tail-based decides after the full trace is assembled (can keep all errors, drop boring successes)
- The Collector as a buffer: if Jaeger goes down, the Collector queues and retries — your app is not affected
- OTLP (OpenTelemetry Protocol) as the universal wire format — one SDK, any backend

---

### ELK / OpenSearch (Log Aggregation)

**Where it lives:** Every Symfony worker, every HTTP request, every Messenger handler emits
structured JSON logs. Right now they go to `var/log/prod.log` — unqueryable, lost on redeploy.

**What you build:**
- Filebeat agent: tails `var/log/*.json`, ships to OpenSearch (open-source Elasticsearch fork)
- Index template: auto-apply correct field mappings for known fields (`level`, `traceId`, `contractId`)
- Index lifecycle: hot (7 days, SSD) → warm (30 days, HDD) → delete
- OpenSearch Dashboards (Kibana fork):
  - Discover: full-text search across all logs
  - Dashboard: error rate per hour, slow query count, RabbitMQ consumer lag over time
  - Alert: `level:error` count > 10 in 5 minutes → Slack notification

**What you learn:**
- Log aggregation pipeline: app → shipper (Filebeat) → buffer (optional: Logstash/Vector) → store (OpenSearch)
- Index lifecycle management — logs are time-series data, old data is cheap to move to slower storage
- The difference between structured logging (what you build) and log parsing (what you avoid):
  if your logs are already JSON, Filebeat ships them without transformation — no Grok patterns, no fragility
- Correlation: `traceId` field in every log line links logs to Jaeger traces — one click from a
  slow trace to the exact log lines that ran during it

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
| Full-text search | Elasticsearch (complex) or Postgres FTS (simple) |
| Real-time dashboard updates | Mercure / SSE |
| AI natural language queries | MCP server |
| Internal microservice sync calls | gRPC |
| Multiple autonomous API clients | GraphQL + DataLoader |
| Log aggregation and alerting | OpenSearch + Filebeat |
| Second backend language | Go (chi + sqlc) |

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
6. **Cloud-native operations** — Kubernetes, Terraform, ArgoCD: the infra stack now expected at senior/lead level
7. **Security posture** — Keycloak/OIDC, Snyk in CI, service mesh mTLS: compliance-aware engineering

Avoid over-investing in:
- Frontend frameworks beyond what you need for this project
- AI/ML from scratch (use APIs, don't build models)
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

<a id="p1-1"></a>
#### 1.1 Docker + Docker Compose · **3 days**
*→ [catalog](#docker--docker-compose-local-parity)*

**Anchor:** Root `compose.yaml` — add `redis`, `rabbitmq`, `minio`, `jaeger`, `mailhog` services alongside existing `postgres`.
Write a multi-stage `Dockerfile` for the Symfony app: `builder` (composer install) → `prod` (no dev deps, non-root user).

**Why now:** Every other topic in this roadmap depends on running services locally.
This is day one infrastructure. Without it you are setting up software by hand every time.

**Key concepts to lock in:**
- Image layer cache order — `COPY composer.json` before `COPY src/` or every code change reinstalls all packages
- `compose.override.yaml` for dev-only config (Xdebug, mounted source) that never reaches production
- `.dockerignore` — `vendor/`, `var/`, `.git/` must never enter the image build context

---

<a id="p1-2"></a>
#### 1.2 CI/CD with GitHub Actions · **2 days**
*→ [catalog](#cicd-pipeline-github-actions)*

**Anchor:** Create `.github/workflows/test.yml` and `deploy.yml`.
Pipeline: `composer install` → `phpstan` → `phpunit` → build Docker image → push to registry → deploy via SSH.

**Why now:** Every change you make from this point forward should be validated automatically.
Deptrac and Pact (later topics) only work if CI exists to run them.

**Key concepts:**
- Secrets in GitHub (`DATABASE_URL`, `SSH_DEPLOY_KEY`) — never in `.env` committed to git
- Matrix strategy: test on PHP 8.2 and 8.3 simultaneously
- Test pipeline uses the same Docker image as production, not a different environment

---

<a id="p1-3"></a>
#### 1.3 Structured Logging · **2 days**
*→ [catalog](#structured-logging)*

**Anchor:** `config/packages/monolog.yaml` — replace default formatter with `JsonFormatter`.
Add `LoggingMiddleware` to Symfony Messenger that logs every message with context (`lessonId`, `contractId`, `studentId`).

**Why now:** Every handler you write from this point should produce queryable log output.
Setting this up after the fact means retroactively adding context to dozens of handlers.

**Key concepts:**
- Every log line is a JSON object with `level`, `message`, `traceId`, domain IDs
- Correlation ID injected per HTTP request and propagated to async handlers via Messenger stamps
- `traceId` field links log lines to OTel traces (Phase 2)

---

<a id="p1-4"></a>
#### 1.4 Sentry · **1 day**
*→ [catalog](#sentry-error-tracking--performance-monitoring)*

**Anchor:** `config/packages/sentry.yaml` — install `sentry/sentry-symfony`.
Configure DSN, attach user context (professor ID), link stack frames to GitHub.

**Why now:** Cheapest ROI in this entire document. One config file, immediate production visibility.
You should not deploy anything without error tracking.

**Key concepts:**
- Error grouping by fingerprint — 10,000 occurrences of the same exception = one issue
- Performance monitoring: p95 latency per endpoint visible without any extra instrumentation
- Alerting: new error type → immediate Slack notification

---

<a id="p1-5"></a>
#### 1.5 JWT + Role-Based Access · **4 days**
*→ [catalog](#jwt--role-based-access)*

**Anchor:** `Student` BC — professor authenticates via `POST /api/auth/token`.
`Voter` classes enforce per-aggregate authorization in `Scheduling` and `Billing` command handlers.

**Why now:** The app currently has no auth. Every endpoint is open. This should be fixed
before any other feature is added on top.

**Key concepts:**
- `lexik/jwt-authentication-bundle` — stateless tokens, no sessions
- Symfony Voters — authorization logic belongs in Voters, not in controllers
- The difference between authentication (who are you) and authorization (what can you do)

---

<a id="p1-6"></a>
#### 1.6 Domain Events (in-process) · **5 days**
*→ [catalog](#domain-events--rabbitmq)*

**Anchor:** `Scheduling` BC — `Lesson::markAsHeld()` raises `LessonHeld` domain event.
`Billing` handler responds synchronously (same process, no broker yet).

**Why now:** This is the foundation for RabbitMQ, Event Sourcing, Saga, and Outbox.
None of those topics make sense without events existing first.

**Key concepts:**
- Aggregate raises events; events are dispatched after the transaction commits (not inside it)
- Event = something that happened (past tense, immutable). Command = intent to do something.
- Doctrine `postFlush` listener dispatches collected events after the write succeeds

---

<a id="p1-7"></a>
#### 1.7 Optimistic Locking · **2 days**
*→ [catalog](#optimistic-locking)*

**Anchor:** `Contract` aggregate in `Billing` BC — Doctrine `@Version` annotation.
`RecordPaymentHandler` catches `OptimisticLockException` → returns 409 with a human-readable message.

**Why now:** As soon as two users (or two browser tabs) can modify the same record,
last-write-wins data loss becomes possible. The Billing BC is the first place this matters.

**Key concepts:**
- `WHERE id = ? AND version = ?` — no match means concurrent update, return 409
- Doctrine handles this automatically once `@Version` is added
- Client retries on 409: re-fetch the resource, re-apply the change, re-submit

---

<a id="p1-8"></a>
#### 1.8 Lesson Conflict Detection · **2 days**
*→ [catalog](#lesson-conflict-detection)*

**Anchor:** `Scheduling` BC — `CreateLessonHandler` queries for overlapping lessons before persisting.
Add a unique DB constraint on `(date, time_slot)` as the last line of defence.

**Why now:** This is a domain invariant that should exist from day one.
Adding it later means auditing existing data for violations.

**Key concepts:**
- Domain invariants belong in the domain layer (handler or aggregate), not the UI
- DB constraint is the safety net — domain check is the first line of defence
- Two simultaneous requests can both pass the domain check; only the DB constraint guarantees uniqueness

---

<a id="p1-9"></a>
#### 1.9 Idempotency · **3 days**
*→ [catalog](#idempotency)*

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

<a id="p1-10"></a>
#### 1.10 AWS S3 + MinIO · **3 days**
*→ [catalog](#aws-s3--cloudfront-file-storage--cdn)*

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

<a id="p1-11"></a>
#### 1.11 Postgres Advanced Features · **4 days**
*→ [catalog](#postgres-advanced-features)*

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

<a id="p2-1"></a>
#### 2.1 RabbitMQ + Symfony Messenger · **5 days**
*→ [catalog](#domain-events--rabbitmq)*

**Anchor:** `Scheduling` BC publishes `LessonHeld` to exchange `scheduling.events`.
`Billing` BC has its own queue and consumer handler. They run as separate Supervisor workers.

**Key concepts:**
- Exchange types: `topic` exchange routes by routing key pattern (`scheduling.#`, `billing.#`)
- Each BC owns its queue — the consumer failure in Billing does not affect Scheduling
- Symfony Messenger transport: `AMQP` with serializer configured to JSON

---

<a id="p2-2"></a>
#### 2.2 Dead Letter Queue · **2 days**
*→ [catalog](#dead-letter-queue-dlq)*

**Anchor:** `billing.payments` queue — configure `x-dead-letter-exchange` → `billing.payments.dead`.
Add `app:replay-dead-letters --queue=billing` command.

**Key concepts:**
- After N retries with exponential backoff, the message moves to the dead queue automatically
- Dead queue = holding area, not a trash can — messages are replayed after fixing the root cause
- Consumer lag metric: a growing dead queue means something is systemically broken

---

<a id="p2-3"></a>
#### 2.3 Outbox Pattern · **3 days**
*→ [catalog](#outbox-pattern)*

**Anchor:** `Billing` BC — `RecordPaymentHandler` writes `Payment` + `outbox` row in one transaction.
`OutboxRelayCommand` polls the table every 2 seconds and publishes to RabbitMQ.

**Key concepts:**
- Exactly-once delivery: DB write and event publish are atomic — crash between them is impossible
- `outbox` table: `(id, event_type, payload, published_at nullable)`
- Doctrine `postFlush` subscriber writes to outbox inside the same connection
- `LISTEN`/`NOTIFY` (Postgres) can replace polling for lower latency

---

<a id="p2-4"></a>
#### 2.4 Event Sourcing (Billing BC) · **10 days**
*→ [catalog](#event-sourcing-billing-bc)*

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

<a id="p2-5"></a>
#### 2.5 CQRS + Redis Read Models · **7 days**
*→ [catalog](#read-model-with-redis-cache)*

**Anchor:** `Billing` BC — `GET /api/admin/students/:id/billing` returns a pre-built Redis read model.
`BillingReadModelProjector` listens to events and writes to Redis on every relevant event.

**Key concepts:**
- Write side: command → aggregate → event store (normalized, consistent, slow to query)
- Read side: projector → Redis JSON blob (denormalized, eventually consistent, O(1) to read)
- Invalidation: not TTL-based — `PaymentRecorded` triggers an immediate rebuild for that contract
- Rebuild command: `app:rebuild-projections billing` replays all events into a fresh projection

---

<a id="p2-6"></a>
#### 2.6 Distributed Tracing (OpenTelemetry + Jaeger) · **5 days**
*→ [catalog](#distributed-tracing-opentelemetry)*

**Anchor:** HTTP handlers in all BCs + Messenger handlers — instrument with `opentelemetry-php` SDK.
Trace context propagated via Messenger stamps across async hops.

**Key concepts:**
- One `traceId` follows a request from HTTP handler → Messenger dispatch → RabbitMQ → consumer
- Spans: each logical unit of work (DB query, HTTP call, message handler) is a span
- Jaeger UI: see the full call tree, spot which span is slow or erroring
- Tail-based sampling: keep 100% of error traces, 1% of success traces (cost control in production)

---

<a id="p2-7"></a>
#### 2.7 Prometheus + Grafana · **4 days**
*→ [catalog](#observability-stack-prometheus--grafana)*

**Anchor:** Expose `/metrics` endpoint from Symfony with custom counters and histograms.
Grafana dashboards: one per BC, one business dashboard showing today's revenue and lesson count.

**Key concepts:**
- Counter: `app_lessons_held_total` — monotonically increasing, use `rate()` in queries
- Gauge: `app_contracts_expiring_soon` — current value, can go up or down
- Histogram: `app_payment_processing_seconds` — distribution of latencies, p95/p99
- Alert: RabbitMQ queue depth > 100 for 5 minutes → Slack notification

---

<a id="p2-8"></a>
#### 2.8 k6 Load Testing · **3 days**
*→ [catalog](#k6-load-testing)*

**Anchor:** `GET /api/packages` endpoint — run k6 against it with Prometheus + Grafana already running from 2.7. Interpret p95 latency, RPS, and error rate on dashboards you just built.

**Why now:** Prometheus and Grafana are live. You have the metrics infrastructure to interpret results. Without it, load test numbers are meaningless — you cannot correlate VUs to queue depth, DB connection pool exhaustion, or worker lag.

**Key concepts:**
- Virtual users (VUs) vs requests per second — VUs model concurrency, RPS measures throughput
- p95/p99 latency: 95th percentile is the "worst normal" — the number you SLA against, not the average
- Ramp-up stages: `{ duration: "30s", target: 50 }` — find the breaking point incrementally, not all at once
- Thresholds as pass/fail: `http_req_duration: ["p(95)<500"]` — load test fails CI if p95 exceeds 500ms
- Correlate with Grafana: while k6 runs, watch `app_rabbitmq_queue_depth` and DB connection pool — the bottleneck is rarely where you expect

---

<a id="p2-9"></a>
#### 2.9 Scheduled Jobs · **3 days**
*→ [catalog](#scheduled-jobs)*

**Anchor:** `Billing` BC — `PaymentReminderJob`, `ExpiredPackageJob`.
`Scheduling` BC — `OverdueLessonJob`. All via Symfony Scheduler `#[AsSchedule]`.

**Key concepts:**
- Scheduler dispatches a Messenger message → worker processes it asynchronously
- Every job must be idempotent: safe to run twice without side effects
- Job execution logged with duration and outcome for Grafana visibility
- `ExpiredPackageJob` publishes `ContractExpired` domain event — Saga picks it up

---

<a id="p2-10"></a>
#### 2.10 Saga / Process Manager (Enrollment + Renewal) · **10 days**
*→ [catalog](#saga--process-manager-enrollment-flow)*

**Anchor:** New `EnrollmentSaga` class spanning `Student`, `Scheduling`, and `Billing` BCs.
Saga state persisted in `sagas` table. Compensating actions on failure.

**Key concepts:**
- Saga = state machine that reacts to events and issues commands
- Compensating action: if `ContractCreated` fails after student was added to engagement →
  `RemoveStudentFromEngagement` command is issued automatically
- Timeout: if `StudentCreated` event not received within 30 seconds → mark enrollment as failed
- Saga state is stored in DB — survives process restarts

---

<a id="p2-11"></a>
#### 2.11 Strangler Fig (Mock → Real API migration) · **ongoing**
*→ [catalog](#strangler-fig-pattern)*

**Anchor:** `next.config.mjs` rewrites already exist.
Migration order: `POST /api/packages` (done) → students → engagements → contracts → schedule.

**Key concepts:**
- One endpoint at a time, controlled by feature flags
- Smoke tests run against both mock and real backend simultaneously during transition
- Canary mode: real backend in shadow, responses compared to mock — discrepancies caught before switch

---

<a id="p2-12"></a>
#### 2.12 Feature Flags · **2 days**
*→ [catalog](#feature-flags-proper-backend)*

**Anchor:** Replace hardcoded `FEATURES` object in Next.js with `GET /api/feature-flags` from Symfony.
`FeatureFlagService` backed by DB, editable at runtime without deploy.

**Key concepts:**
- Kill switch: disable a broken feature instantly without a deploy
- Flags stored in DB with audit log: who toggled what, when
- Frontend fetches flags on boot and caches them

---

<a id="p2-13"></a>
#### 2.13 AWS SES + Bounce Handling · **2 days**
*→ [catalog](#aws-ses-transactional-email)*

**Anchor:** `Billing` BC — payment confirmation emails. Bounce webhook → `StudentEmailInvalidated` event.

**Key concepts:**
- SES verified domain + DKIM/SPF/DMARC — deliverability requires DNS records, not just code
- Hard bounce → mark `Student.email` as `invalid` → no future emails sent
- Complaint → unsubscribe immediately (GDPR + reputation)
- Bounce handling is not optional: a single bounce loop can blacklist your domain permanently

---

<a id="p2-14"></a>
#### 2.14 Consumer-Driven Contract Testing (Pact) · **4 days**
*→ [catalog](#consumer-driven-contract-testing-pact)*

**Anchor:** `Billing` BC defines Pact consumer contract for `LessonHeld` event.
`Scheduling` BC CI verifies the contract on every PR.

**Key concepts:**
- Consumer defines the minimum shape it needs from the event
- Provider verifies it has not broken any consumer contract — CI fails if it has
- Without this: renaming `heldAt` to `occurredAt` in Scheduling breaks Billing silently in production

---

<a id="p2-15"></a>
#### 2.15 Architecture Testing (Deptrac) · **2 days**
*→ [catalog](#architecture-testing-deptrac)*

**Anchor:** `deptrac.yaml` in project root. CI step in `test.yml`.
Rules: no cross-BC direct imports, no domain importing infrastructure.

**Key concepts:**
- Deptrac enforces BC boundaries at the namespace level automatically
- A junior importing a `Billing` entity into a `Scheduling` handler fails the CI build
- Architectural rules become executable, not just documented

---

<a id="p2-16"></a>
#### 2.16 DevSecOps / Snyk · **2 days**
*→ [catalog](#devsecops--snyk)*

**Anchor:** `.github/workflows/test.yml` — add a Snyk scan step after the existing `deptrac` step. Snyk checks `composer.lock` for CVEs and scans the `Dockerfile` for image vulnerabilities.

**Why now:** CI pipeline is mature (Deptrac, Pact, PHPStan all run). Security scanning slots in as one more gate before deploy. Adding it here completes the CI/CD story before the infra complexity of K8s begins.

**Key concepts:**
- `snyk test` scans `composer.lock` for known CVEs in dependencies — fails CI on high-severity findings
- `snyk container test` scans the built Docker image — catches vulnerable base image layers
- `snyk iac test` scans Dockerfiles and compose files for misconfigurations (e.g. running as root, `latest` tag)
- Snyk PR checks: opens automatic PRs to bump vulnerable packages — you merge, not chase CVEs manually
- SBOM (Software Bill of Materials): Snyk generates a machine-readable inventory of all dependencies — required for enterprise contracts

---

<a id="p2-17"></a>
#### 2.17 Cloudflare · **1 day**
*→ [catalog](#cloudflare-dns-ddos-waf)*

**Anchor:** DNS + WAF in front of the admin panel.
Rate limit: `POST /api/lessons/import/preview` — max 5 requests/minute per IP.

**Key concepts:**
- WAF rule: block `/api/*` from geographic regions not relevant to the professor's students
- Rate limiting at the edge — before the request reaches Symfony, before it costs CPU
- Bot Fight Mode: automatic challenge for suspicious traffic patterns
- Free tier covers all of this for a project this size

---

<a id="p2-18"></a>
#### 2.18 Kubernetes (K8s) · **10 days**
*→ [catalog](#kubernetes-k8s)*

**Anchor:** Deploy the full system — Symfony PHP-FPM, nginx, RabbitMQ workers, OutboxRelay, Symfony Scheduler — as a K8s cluster. Start with a local `kind` or `minikube` cluster, then move to a managed provider (DigitalOcean DOKS or AWS EKS).

**Why now:** By this point the system has multiple async services running simultaneously: RabbitMQ consumers, OutboxRelay, Scheduler, and the HTTP app. Docker Compose works on one machine but cannot restart crashed workers, scale consumers under load, or roll out new versions without downtime. K8s solves all three.

**Key concepts:**
- Pod vs Deployment vs StatefulSet: PHP-FPM workers are Deployments (stateless, scalable); Postgres and RabbitMQ are StatefulSets (need stable network identity and persistent storage)
- Service discovery: `billing-worker.default.svc.cluster.local` — services find each other by name, not IP
- HorizontalPodAutoscaler: scale RabbitMQ consumers automatically when queue depth exceeds a threshold (integrates with Prometheus via KEDA)
- ConfigMap + Secret: replace `.env` files — config injected at runtime, not baked into the image
- Liveness vs readiness probes: liveness restarts a crashed container; readiness removes it from the load balancer until it is ready — both are mandatory for zero-downtime deploys
- Rolling update strategy: `maxSurge: 1, maxUnavailable: 0` — new pod starts, passes readiness check, then old pod terminates. Zero HTTP downtime.

---

<a id="p2-19"></a>
#### 2.19 Terraform · **5 days**
*→ [catalog](#terraform)*

**Anchor:** IaC definition for the infrastructure K8s runs on: managed K8s cluster, Postgres (RDS or DigitalOcean Managed DB), Redis (ElastiCache or managed), S3 bucket with lifecycle rules, DNS records, Cloudflare WAF rules.

**Why now:** K8s cluster was created manually. That means you cannot reproduce it. Terraform turns the infra into code: version-controlled, reviewable, reproducible. Disaster recovery goes from "remember what you clicked" to `terraform apply`.

**Key concepts:**
- Declarative IaC: describe desired state, Terraform computes the diff and applies only changes — `terraform plan` shows what will change before it happens
- State file: Terraform tracks what it created in `terraform.tfstate` — store it remotely (S3 + DynamoDB lock) so it is not lost on a laptop
- Modules: reusable infrastructure components — a `k8s-cluster` module used across staging and production with different variable values
- `terraform destroy` for ephemeral environments: spin up a full clone of production for a load test, destroy it after. Pays for itself on the first performance regression hunt.
- Provider ecosystem: one tool manages AWS, DigitalOcean, Cloudflare, GitHub, and Kubernetes resources — no separate CLI per service

---

<a id="p2-20"></a>
#### 2.20 ArgoCD / GitOps · **4 days**
*→ [catalog](#argocd--gitops)*

**Anchor:** Git repository as the single source of truth for K8s manifests. ArgoCD watches the repo and syncs the cluster state to match. A merged PR to `main` is the deploy — no SSH, no `kubectl apply`, no CI deploy step.

**Why now:** Terraform manages infra. ArgoCD manages what runs on it. Together they mean the entire system state — infra and application — is defined in git. Roll back = revert a commit.

**Key concepts:**
- GitOps principle: the cluster state is always a reflection of what is in git — drift is detected and flagged automatically
- App of Apps pattern: one ArgoCD `Application` pointing to a directory of other `Application` manifests — each BC or service has its own ArgoCD app, all managed from one root
- Sync policy: `automated: { prune: true, selfHeal: true }` — ArgoCD applies changes on merge and corrects manual `kubectl` changes automatically
- Environment promotion: `staging` branch → staging cluster; PR merge to `main` → production cluster. Same manifests, different values via Helm or Kustomize overlays.
- Audit log: every deploy is a git commit with author, timestamp, and diff — better audit trail than any deploy log

---

<a id="p2-21"></a>
#### 2.21 API Gateway (Kong) · **4 days**
*→ [catalog](#api-gateway-kong)*

**Anchor:** Kong sits in front of all services in the K8s cluster. Route `/api/scheduling/*` to the Scheduling service, `/api/billing/*` to the Billing service, `/api/packages/*` to the Package service. Symfony no longer needs to route between BCs internally.

**Why now:** Multiple services are running in K8s. Each currently exposes its own port and auth logic. Kong centralizes: rate limiting, JWT validation, request logging, and routing — once, at the edge, not duplicated in every service.

**Key concepts:**
- Declarative config via `KongIngress` CRD — Kong config lives in K8s manifests, managed by ArgoCD like everything else
- Rate limiting plugin: `rate-limiting` per consumer per route — replaces the Cloudflare rate limit for API-level granularity
- JWT plugin: Kong validates the JWT signature before the request reaches Symfony — invalid tokens never hit application code
- Request transformation: strip internal headers, add `X-Consumer-ID` so Symfony knows who is calling without re-validating the token
- Plugin chain: authentication → rate limiting → logging → proxy. Order matters and is explicit.

---

<a id="p2-22"></a>
#### 2.22 Keycloak / OIDC · **6 days**
*→ [catalog](#keycloak--oidc)*

**Anchor:** Replace the manual `lexik/jwt-authentication-bundle` setup from Phase 1.5 with Keycloak as the identity provider. Kong validates tokens against Keycloak's JWKS endpoint. Symfony trusts the claims in the token — no auth logic in application code.

**Why now:** K8s runs multiple services. Each currently validates JWTs independently with a shared secret. When you add a second service (Go microservice, MCP server), you duplicate the auth logic again. Keycloak centralizes identity: one issuer, all services trust its tokens, Kong enforces it at the gateway.

**Key concepts:**
- OIDC vs OAuth2: OAuth2 is about authorization (access tokens); OIDC adds identity (ID tokens with user claims). Keycloak implements both.
- Keycloak realm: isolated auth domain — `language-school` realm with `admin`, `teacher`, `professor` roles. One Keycloak, multiple realms for future multi-tenancy.
- JWKS endpoint: Keycloak publishes public keys at `/.well-known/jwks.json`. Kong fetches these and validates token signatures without contacting Keycloak on every request.
- Client credentials flow: machine-to-machine auth (OutboxRelay calling Billing API, Go service calling PHP service) uses client credentials — no user involved
- Social login readiness: adding Google or GitHub login to a future student portal = one config toggle in Keycloak, zero code changes in Symfony

---

<a id="p2-23"></a>
#### 2.23 API Platform · **5 days**
*→ [catalog](#api-platform)*

**Anchor:** Replace manual controllers in `Student` BC with API Platform resources.
Use DTOs (not Doctrine entities directly) as the API surface — keeps domain clean.

**Why now:** Once the Strangler Fig migration begins, you need real Symfony endpoints fast.
API Platform generates serialization, validation, OpenAPI docs, filtering, and pagination
automatically — the same work that takes a week manually takes a day with API Platform.

**Key concepts:**
- `#[ApiResource]` on a DTO class, not on the aggregate — the aggregate stays clean
- State providers and processors: `ProviderInterface` fetches data, `ProcessorInterface` handles commands
  This maps exactly to your CQRS Query/Command split — providers = queries, processors = commands
- OpenAPI spec auto-generated from attributes — frontend (AI or human) always has accurate docs
- JSON-LD + Hydra: machine-readable API description, useful if you ever add a smart client
- Filters: `SearchFilter`, `DateFilter`, `OrderFilter` — add to DTO, pagination is free
- **Trap to avoid:** do not put `#[ApiResource]` on your domain aggregates. The moment you do,
  Doctrine's entity graph bleeds into the API response and BC isolation is gone.

---

### Phase 3 — 9 to 18 Months
**Goal:** Specialization. Topics that differentiate at the senior/tech-lead level.
Introduce second language (Go). Build for scale and AI integration.

---

<a id="p3-1"></a>
#### 3.1 Kafka + Reporting Service · **8 days**
*→ [catalog](#kafka--event-log-revenue-reporting)*

**Anchor:** Each BC appends events to Kafka topics. Standalone `ReportingService` consumes
all topics and builds a denormalized analytics DB (Postgres or ClickHouse).

**Key concepts:**
- Kafka is a log, not a queue — messages are retained and replayable
- Consumer group: multiple consumers read the same topic independently at their own offset
- Reporting service can be rebuilt from scratch by replaying all events from offset 0
- Compacted topics: retain only the latest event per key (useful for student profile snapshots)

---

<a id="p3-2"></a>
#### 3.2 Schema Registry + Avro · **4 days**
*→ [catalog](#schema-registry--avro)*

**Anchor:** Confluent Schema Registry (or Apicurio) running alongside Kafka in `compose.yaml`. All Kafka producers serialize events as Avro using the registry. `LessonHeld`, `PaymentRecorded`, `ContractCreated` all have registered schemas with version history.

**Why now:** You cannot do Kafka seriously without Schema Registry. Without it, a producer changing a field name silently breaks every consumer — the same problem Pact solves for RabbitMQ events, but at Kafka scale where there may be many consumers replaying from offset 0. Schema Registry makes breaking changes impossible to deploy.

**Key concepts:**
- Avro binary encoding: schema is stored once in the registry, not in each message — messages are compact and schema-versioned
- Schema evolution rules: `BACKWARD` compatibility means new consumers can read old messages; `FORWARD` means old consumers can read new messages — pick the compatibility mode per topic intentionally
- Schema ID in message header: every Avro message carries a 4-byte schema ID — consumer fetches schema from registry on first message, caches it — zero config per consumer
- `avro-serde` for PHP: serialize/deserialize Avro in Symfony Messenger transport — same message class, different wire format
- Breaking vs non-breaking changes: adding an optional field = compatible; renaming a field = breaking. CI can enforce this with `schema-registry-cli compatibility check` before merge.

---

<a id="p3-3"></a>
#### 3.3 Elasticsearch (Progress Log full-text search) · **7 days**
*→ [catalog](#elasticsearch-full-text-search--analytics)*

**Anchor:** `Pedagogy` BC — `ProgressEntry` indexed in Elasticsearch.
Custom analyzer for Serbian text. Queries: `match`, `highlight`, `aggregations`.

**Key concepts:**
- Inverted index: how full-text search works — the difference from a B-tree index
- `text` (analyzed, tokenized, relevance-ranked) vs `keyword` (exact match, filterable)
- BM25 relevance scoring — why term frequency and field length affect ranking
- Index aliases: `progress_entries_v1` → `progress_entries` alias — swap without downtime on reindex
- Eventual consistency: Postgres is the write source of truth; Elasticsearch is the read projection

---

<a id="p3-4"></a>
#### 3.4 Mercure / Server-Sent Events · **4 days**
*→ [catalog](#mercure--server-sent-events-real-time-dashboard)*

**Anchor:** Dashboard in Next.js — `LessonHeld` event triggers an immediate counter update
without page refresh. Import job completion sends a progress notification.

**Key concepts:**
- SSE vs WebSockets: SSE is unidirectional, HTTP/1.1 compatible, auto-reconnects, Cloudflare-safe
- Mercure Hub: topic-based pub/sub over SSE — professor subscribes to `billing/professor-1`
- JWT-signed subscription tokens — professor can only subscribe to their own topics
- Backpressure: Mercure buffers; if the client is slow, events queue server-side

---

<a id="p3-5"></a>
#### 3.5 gRPC · **7 days**
*→ [catalog](#grpc-internal-microservice-communication)*

**Anchor:** When `Scheduling` is extracted as a microservice, `Billing` calls it via gRPC
to check slot availability synchronously: `CheckSlotAvailability(date, time) → bool`.

**Key concepts:**
- Protobuf: binary encoding, 5-10x smaller than JSON, strongly typed
- Code generation: `.proto` is the contract — both sides generated from it
- HTTP/2 multiplexing: multiple calls over one connection, no head-of-line blocking
- Streaming RPCs: server streams upcoming lessons as they load instead of batching all
- When to use gRPC vs REST: internal sync between services you control vs public-facing APIs

---

<a id="p3-6"></a>
#### 3.6 Temporal.io · **7 days**
*→ [catalog](#temporalio)*

**Anchor:** Replace `EnrollmentSaga` (Phase 2.10) with a Temporal workflow. The saga's state machine, timeout handling, and compensating actions are rewritten as a durable Temporal workflow function. Run Temporal server in `compose.yaml`.

**Why now:** You built `EnrollmentSaga` by hand — DB state table, timeout job, compensating action dispatch, failure recovery. You felt every pain point. Temporal is the enterprise-grade answer to exactly those pain points. Understanding what it replaces requires having built the alternative first.

**Key concepts:**
- Durable execution: Temporal persists the entire workflow execution history. The worker process can crash mid-workflow and resume from exactly where it stopped when it restarts — no recovery code to write.
- Activity vs Workflow: Workflow = the coordination logic (durable, replayed on failure); Activity = the side effects (HTTP calls, DB writes, email sends) — activities are retried independently without replaying the whole workflow
- Saga compensation with Temporal: `workflow.ExecuteActivity(CreateContract)` fails → `workflow.ExecuteActivity(RemoveStudentFromEngagement)` runs automatically via deferred compensation — same pattern as your hand-rolled saga, zero boilerplate
- Timers are durable: `workflow.Sleep(30 * time.Day)` survives server restarts. The enrollment timeout that required a scheduled job now lives inside the workflow as one line.
- Temporal UI: visualize every workflow execution, its history, current state, and failure reason — debugging distributed flows goes from log archaeology to a visual timeline

---

<a id="p3-7"></a>
#### 3.7 MCP — Model Context Protocol · **5 days**
*→ [catalog](#mcp--model-context-protocol-ai-integration)*

**Anchor:** New `src/MCP/` directory — Symfony HTTP endpoint (SSE transport) exposing tools.
Professor uses Claude Desktop to query and mutate the system via natural language.

**Key concepts:**
- Tools: `get_unpaid_lessons`, `check_slot_availability`, `record_payment`, `create_lesson`
- Resources: `student://stu_123` — Claude can load a student's full context
- Human-in-the-loop: write tools require confirmation before executing
- Security: every MCP call is validated as if it came from an untrusted client
- This is a genuinely rare skill in 2025 — most PHP developers have not touched it

---

<a id="p3-8"></a>
#### 3.8 OTel Collector · **3 days**
*→ [catalog](#opentelemetry-collector-observability-pipeline)*

**Anchor:** Add `otelcol` to `compose.yaml`. Reconfigure Symfony to send to Collector instead of Jaeger directly.
Add tail sampling and health check trace filtering.

**Key concepts:**
- Collector as a buffer: if Jaeger is down, traces queue in the Collector — app is unaffected
- Tail-based sampling requires the Collector to see the full trace before deciding to keep it
- Single pipeline: one SDK in Symfony, four backends (Jaeger, Prometheus, Loki, Sentry) via Collector

---

<a id="p3-9"></a>
#### 3.9 ELK / OpenSearch (Log Aggregation) · **5 days**
*→ [catalog](#elk--opensearch-log-aggregation)*

**Anchor:** Filebeat tails `var/log/*.json`, ships to OpenSearch.
Dashboard: error rate per hour, consumer lag, slow queries over time.

**Key concepts:**
- Log aggregation pipeline: app → Filebeat → OpenSearch (no Logstash needed if logs are already JSON)
- Index lifecycle: hot (7 days) → warm (30 days) → delete — logs are time-series, old data is cheap to move
- Alert: `level:error` count > 10 in 5 minutes → Slack (via OpenSearch Alerting plugin)
- `traceId` in every log line → one click from a log to the Jaeger trace

---

<a id="p3-10"></a>
#### 3.10 GDPR + Crypto-shredding · **5 days**
*→ [catalog](#gdpr--crypto-shredding)*

**Anchor:** `Student` BC — `AnonymizeStudentCommand` deletes the encryption key for all PII fields.
Event store retains encrypted blobs; replay returns `[redacted]` for deleted keys.

**Key concepts:**
- Per-student encryption key stored in a separate keystore (not the event store)
- Fields encrypted: `Student.firstName/lastName/email/phone`, `Payment.payer`, `Inquiry.firstMessage`
- Key deletion = permanent PII removal without touching the event log
- Test: after anonymization, replay contract events → PII returns `[redacted]`

---

<a id="p3-11"></a>
#### 3.11 Zero-Downtime Deployment · **4 days**
*→ [catalog](#zero-downtime-deployment)*

**Anchor:** Deployment pipeline — blue/green swap.
DB migration discipline: additive-only, deploy migration before code.

**Key concepts:**
- Blue/green: two identical environments, load balancer switches atomically
- Additive migrations only in a single deploy: add column with default, backfill, then remove old column in a later deploy
- Messenger workers catch `SIGTERM`, finish current message, then exit — no in-flight message loss
- Health check: `GET /health` returns 200 only when Postgres + Redis + RabbitMQ are reachable

---

<a id="p3-12"></a>
#### 3.12 Service Mesh (Istio) · **7 days**
*→ [catalog](#service-mesh-istio)*

**Anchor:** Install Istio into the K8s cluster from Phase 2.18. Enable mTLS between the Scheduling service, Billing service, and the Go microservice. Add traffic splitting to gradually shift 10% of `CheckSlotAvailability` calls to the new Go implementation before cutting over fully.

**Why now:** K8s is mature (Phase 2.18), multiple services are running, and you have seen the operational gaps: no encryption between services inside the cluster, no traffic splitting for canary deploys, no service-level metrics without code changes. Istio fills those gaps at the infrastructure level — no application code changes required.

**Key concepts:**
- mTLS everywhere: Istio injects a sidecar proxy (Envoy) into every pod. All pod-to-pod traffic is automatically encrypted and mutually authenticated — no per-service TLS config, no shared secrets between services
- Traffic splitting: `VirtualService` routes 90% of traffic to `v1`, 10% to `v2`. Roll out the Go Scheduling service incrementally without a hard cutover.
- Observability for free: Istio emits RED metrics (Rate, Errors, Duration) per service pair automatically — Grafana shows service topology and latency heatmap with zero instrumentation code
- Circuit breaker: `DestinationRule` with `outlierDetection` — if the Billing service starts returning 503s, Istio ejects it from the load balancer pool automatically and stops routing until it recovers
- Authorization policy: `AuthorizationPolicy` denies direct pod-to-pod calls that bypass Kong — the Billing service can only be called by the API Gateway or other authorized services, never directly from outside

---

<a id="p3-13"></a>
#### 3.13 Vault / Secrets Manager · **3 days**
*→ [catalog](#vault--aws-secrets-manager-secret-management)*

**Anchor:** Replace `.env` credentials with Vault integration.
Symfony reads `DATABASE_URL` from `vault://secret/language-school/database_url` at boot.

**Key concepts:**
- Secret vs environment variable: secrets are rotatable, auditable, revocable; env vars are not
- Secret rotation: DB password rotated every 90 days without redeployment (Vault agent handles it)
- Audit log: who accessed which secret and when — required for SOC 2 / ISO 27001

---

<a id="p3-14"></a>
#### 3.14 GraphQL · **5 days**
*→ [catalog](#graphql-when-the-second-client-arrives)*

**Anchor:** When a second client arrives (student self-service portal, mobile app).
Use API Platform's built-in GraphQL mode — you already have API Platform from Phase 2.23,
enabling GraphQL is a config flag + `composer require api-platform/graphql`.

**Why not earlier:** GraphQL adds complexity that only pays off with multiple autonomous clients.
For a single admin panel with known query patterns, REST is simpler.
When the student portal needs different data shapes than the admin, GraphQL earns its place.

**Key concepts:**
- API Platform GraphQL mode: your existing `#[ApiResource]` DTOs become GraphQL types automatically
  No new schema to write — the same DTO serves both REST and GraphQL
- N+1 problem: `lessonList` returns 100 lessons, each with a `student` field → 100 Student queries.
  DataLoader batches these into one `SELECT WHERE id IN (...)` — mandatory, not optional
- Authorization at field level: student can query `contract.remainingLessons` but not
  `contract.totalPaid` — different security model than REST endpoint-level auth
- Subscriptions (via Mercure): `onLessonStatusChanged` — ties directly into Phase 3.3
- When GraphQL beats REST: frontend team (or AI) constructs its own queries without needing new endpoints

---

<a id="p3-15"></a>
#### 3.15 MongoDB (Pedagogy BC) · **5 days**
*→ [catalog](#mongodb-pedagogy-bc--progress-entries)*

**Anchor:** `Pedagogy` BC — `ProgressEntry` stored in MongoDB instead of Postgres.
Lesson notes are semi-structured: rich text, tag arrays, nested vocabulary lists, grammar correction logs.
The document model is a natural fit — the structure evolves per lesson type without schema migrations.

**Why not earlier:** MongoDB makes sense only when the data is genuinely document-oriented.
Forcing relational data (contracts, payments) into MongoDB is an antipattern.
`ProgressEntry` is the right fit: variable structure, nested arrays, schema that evolves per lesson type.

**Key concepts:**
- Document model vs relational: embed related data (`tags`, `grammarPoints[]`) in the document — no JOIN
- Aggregation pipeline: MongoDB's GROUP BY equivalent — tag frequency per student, progress arc over time
- Schema flexibility: new entries can have a `vocabularyList` field; old entries simply don't — no migration
- Doctrine ODM (vs ORM): same repository pattern, different driver — domain layer stays identical
- When MongoDB is wrong: billing, contracts, payments — anything with ACID requirements stays in Postgres
- Eventual read consistency: write to Postgres for the `lessonId` reference, write to MongoDB for the note content — acceptable for a teaching journal

---

<a id="p3-16"></a>
#### 3.16 ClickHouse (Analytics DB) · **5 days**
*→ [catalog](#clickhouse-analytics-read-store)*

**Anchor:** Replace the Postgres analytics DB in the Reporting Service (Phase 3.1) with ClickHouse.
Revenue reports, cohort analysis, package utilization — aggregations over millions of events.

**Why not earlier:** Depends on Kafka (Phase 3.1) producing real event volume.
Until you have continuous event ingestion, Postgres materialized views are sufficient.
ClickHouse pays off when analytics queries start blocking the OLTP database or take seconds to complete.

**Key concepts:**
- Columnar storage: `SUM(amount)` reads only the `amount` column across all rows — 10-100x faster
  than row-oriented Postgres for analytics. Inserts are slower; that is the trade-off.
- MergeTree engine: ClickHouse's primary storage engine — rows sorted by primary key, deduplicated on merge.
  `ReplicatedMergeTree` for HA; `AggregatingMergeTree` for pre-aggregated summary tables.
- Native Kafka consumer: `CREATE TABLE payments_queue ENGINE = Kafka(...)` — ClickHouse consumes from
  `billing.payments` topic directly. No intermediate service, no ETL pipeline.
- Materialized views: `CREATE MATERIALIZED VIEW revenue_by_month AS SELECT ...` — computed incrementally
  on every INSERT, not in a nightly batch. Dashboard query hits the view, never raw events.
- When ClickHouse is wrong: point lookups by PK, frequent UPDATEs (mutations are expensive),
  transactional writes — all of this stays in Postgres.

---

## Dependency Graph

Topics that require other topics to be meaningful first.
Do not start a topic until its dependencies are in place.

```
Docker + Docker Compose
└── CI/CD
    ├── Deptrac (needs CI to enforce)
    ├── Pact (needs CI to run verification)
    └── DevSecOps / Snyk (security scan step added to same pipeline)

Structured Logging
└── Distributed Tracing (traceId links logs to traces)
    └── OTel Collector (aggregates all signals)
        └── ELK / OpenSearch (receives logs from Collector)

Prometheus + Grafana
└── k6 Load Testing (metrics infra needed to interpret load test results)

Domain Events (in-process)
├── RabbitMQ + Messenger (events become async)
│   ├── Dead Letter Queue (reliability for async)
│   └── Outbox Pattern (guaranteed delivery)
│       └── Kafka (high-throughput event log)
│           └── Schema Registry + Avro (schema contracts for Kafka producers/consumers)
├── Event Sourcing (events become the state)
│   ├── CQRS + Redis Read Models (read side of ES)
│   ├── Financial Forecasting (projection from event stream)
│   ├── GDPR + Crypto-shredding (PII in event store)
│   └── Cohort Analytics (replay events for reporting)
└── Saga / Process Manager (coordinates events across BCs)
    ├── Contract Renewal Flow (extends EnrollmentSaga)
    └── Temporal.io (enterprise durable execution — replaces hand-rolled Saga)

Idempotency
└── Stripe integration (idempotency is mandatory for payment webhooks)

JWT + RBAC
├── MCP (MCP server validates tokens the same way)
└── Keycloak / OIDC (centralizes identity — replaces manual JWT at scale)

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

Strangler Fig (mock → real API endpoints)
└── API Platform (generates the real endpoints fast)
    └── GraphQL (API Platform GraphQL mode, when second client arrives)
        └── Mercure Subscriptions (GraphQL subscriptions via Mercure)

Kubernetes (K8s)
├── Terraform (IaC for the infra K8s runs on)
│   └── ArgoCD / GitOps (GitOps deployment pipeline on top of K8s)
│       └── API Gateway (Kong) (sits in front of all services in K8s)
│           └── Keycloak / OIDC (enterprise IdP behind the gateway)
└── Service Mesh / Istio (mTLS + traffic splitting — requires mature K8s)

Pedagogy BC (Progress Log)
└── MongoDB (primary document store for ProgressEntry — variable schema, nested data)
    └── Elasticsearch (full-text search index built from MongoDB write events)

Kafka + Reporting Service
└── ClickHouse (replaces Postgres analytics DB at real event volume)
    └── Package Utilization Analytics (cohort tables built in ClickHouse from Kafka stream)
```

---

## Next.js — Enough to Direct AI

> **You do not write TypeScript, React, or Next.js. AI does.**
> This section is not a learning curriculum. It gives you the mental models needed to:
> - Write accurate prompts that produce correct frontend code
> - Spot when AI output has an architectural mistake that will cause problems
> - Debug integration failures between the Next.js frontend and your Symfony API
> - Know which Next.js concept maps to which Symfony concept
>
> Time estimates = days to reach "can review AI output and catch mistakes" level.

---

### App Router Architecture · **1 day**

**Symfony analogy:**
`app/page.tsx` = controller action. `app/layout.tsx` = `base.html.twig`. Route groups `(admin)/` = route prefix with no path effect.

**What to tell AI:**
- "Use the App Router, not Pages Router"
- "Use `loading.tsx` for suspense boundaries, `error.tsx` for error pages"
- Every `page.tsx` is a server component by default — it runs on the server

**When AI output is wrong:**
- AI puts `"use client"` on the page file when only one button needs interactivity → wasteful
- AI uses `getServerSideProps` (old Pages Router pattern) in the App Router → wrong API entirely

---

### Server Components vs Client Components · **1 day**

**The rule AI must follow:** push `"use client"` as far down the component tree as possible.

**Symfony analogy:**
- Server Component = Twig template. Runs on server. Zero JS in browser.
- Client Component = a React island. Has state, event handlers, browser APIs.

**When AI output is wrong:**
- AI marks the whole page `"use client"` to use one `useState` call → defeats the purpose of App Router
- AI uses `useEffect` to fetch data in a server component → impossible, no browser in server context

---

### Data Fetching Patterns · **1 day**

| Pattern | Use when |
|---|---|
| `async` Server Component | Initial HTML needs data — billing dashboard, schedule |
| Server Action (`"use server"`) | Form submissions, mutations — record payment, create lesson |
| `fetch` in Client Component | Real-time data, client-side filtering |

**What to tell AI:**
- "Use a Server Action for form submissions — no fetch to our own API"
- "Call `revalidatePath('/contracts')` after the mutation so the page re-fetches"
- "Use `cache: 'no-store'` if this data must always be fresh"

---

### Optimistic UI · **1 day**

**What to tell AI:**
- "Use `useOptimistic` — update the counter immediately, revert if the server action fails"
- "Use `useTransition` + `startTransition` around the server action call"

**Symfony analogy:** There is none. This is purely a browser concern — you make the UI feel instant
by showing the expected result before the server confirms it.

---

### Form Handling · **1 day**

**What to tell AI:**
- "Use a `<form action={serverAction}>` with a Server Action — no Formik, no React Hook Form"
- "Return `{ error: '...' }` from the action for validation errors"
- "Use `useActionState` (React 19) to capture the action's return value in state"

**When AI output is wrong:**
- AI introduces Zod or Formik for a simple internal form → unnecessary complexity
- AI uses `onSubmit` + `fetch` to call the API instead of a Server Action → extra round trip

---

### Integration with Symfony API · **2 days**

**This is the most important section — it's about your architecture, not React.**

**Anchor:** `next.config.mjs` rewrites — already configured.

**Key concepts:**
- All `/api/*` requests rewritten to `${SYMFONY_API_URL}/api/*` — Next.js is a transparent proxy
- JWT stored in an `httpOnly` cookie (set by Next.js middleware on login, inaccessible to JavaScript)
- On each proxy request, Next.js reads the cookie and adds `Authorization: Bearer {token}` header
- Typed responses: a thin `api.ts` wrapper around `fetch` that throws `ApiError` on non-2xx
  and returns typed data — no `response.json() as any` anywhere
- Error normalization: Symfony returns API Problem format (`{ title, detail, violations }`).
  Next.js maps this to `{ message, fieldErrors }` before it reaches components.
- **This is where your Symfony decisions directly affect the frontend.** API Platform (Phase 2.16)
  generates the exact response shapes the frontend needs — prompt AI to use those shapes.

---

### Middleware (Auth Guard) · **0.5 days**

**What to tell AI:**
- "Add `middleware.ts` at the project root. Redirect to `/login` if no valid JWT cookie."
- "Use the matcher to only run on `/(admin)/*` routes, skip `/login` and `/api/*`"
- "Middleware runs in the Edge Runtime — no Node.js APIs, only Web APIs"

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
*← [Phase 1.6](#p1-6) · [Phase 2.1](#p2-1)*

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
*← [Phase 2.2](#p2-2)*

**What:** Billing consumer tries to process `LessonHeld` but the DB is down. What happens to the message?

Without DLQ: message is re-queued forever, blocks the queue, or is silently dropped depending on config.

With DLQ: after N retries the message moves to a `*.dead` queue. Alerting fires. You inspect, fix, and replay manually or automatically.

**What you build:**
- `x-dead-letter-exchange` config per queue in RabbitMQ
- Retry policy with exponential backoff in Messenger
- Admin command: `app:replay-dead-letters --queue=billing`

---

### Outbox Pattern
*← [Phase 2.3](#p2-3)*

**What:** When recording a payment you do two things: save `Payment` to DB and publish `PaymentRecorded` to RabbitMQ. If the service crashes between the two — the DB has the record but the event is lost. Billing projection is now stale forever.

**Solution:** Write the event into an `outbox` table **in the same DB transaction** as the aggregate. A separate process (`OutboxRelay`) polls the table and publishes to the broker, then marks the row as sent.

**What you build:**
- `outbox` table with `(id, event_type, payload, published_at)`
- Doctrine event subscriber that writes to outbox on flush
- `OutboxRelayCommand` — runs every few seconds via Supervisor
- Exactly-once delivery guarantee for all financial events

---

### Kafka + Event Log (Revenue Reporting)
*← [Phase 3.1](#p3-1)*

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
*← [Phase 2.4](#p2-4)*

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
*← [Phase 1.7](#p1-7)*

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
*← [Phase 2.10](#p2-10)*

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
*← [Phase 1.9](#p1-9)*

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
*← [Phase 2.6](#p2-6)*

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
*← [Phase 1.3](#p1-3)*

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
*← [Phase 2.14](#p2-14)*

**What:** `Scheduling` publishes `LessonHeld { lessonId, engagementId, heldAt }`. `Billing` consumes it. Someone on the Scheduling team renames `heldAt` to `occurredAt`. Billing breaks in production.

Pact = the **consumer** (Billing) defines what it expects from the event schema. The **provider** (Scheduling) runs these expectations as part of its CI pipeline. If the contract is broken, the provider's build fails — before deployment.

**What you build:**
- `pact-foundation/pact-php` in both services
- Billing defines: `LessonHeld must have lessonId (uuid), engagementId (uuid), heldAt (ISO8601)`
- Scheduling CI runs: `pact:verify` — fails if event shape changed

---

### Architecture Testing (Deptrac)
*← [Phase 2.15](#p2-15)*

**What:** A junior dev imports a Billing entity directly into a Scheduling command handler. BC boundary violated. You don't notice until the codebase is a mess.

Deptrac = define rules like "Scheduling namespace must never import from Billing namespace". Runs in CI. Fails the build on violation.

**What you build:**
- `deptrac.yaml` with BC layer definitions
- CI step: `vendor/bin/deptrac analyse`
- Rules enforced: no cross-BC direct imports, no domain importing infrastructure

---

## Group 5 — Performance

### Read Model with Redis Cache
*← [Phase 2.5](#p2-5)*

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
*← [Phase 3.10](#p3-10)*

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
*← [Phase 1.5](#p1-5)*

**What:** Right now the app assumes a single admin user. Real scenario: school has an owner, two teachers, and a receptionist. Teachers should see only their own schedule. Receptionist can record payments but cannot delete students. Owner sees everything.

**What you build:**
- `lexik/jwt-authentication-bundle`
- Roles: `ROLE_OWNER`, `ROLE_TEACHER`, `ROLE_RECEPTIONIST`
- Voter per aggregate: `TeacherVoter` — teacher can only view/update lessons where `teacherId = jwt.sub`
- Row-level security test: teacher A cannot fetch teacher B's lessons

---

## Group 7 — Migration & Deployment

### Strangler Fig Pattern
*← [Phase 2.11](#p2-11)*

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
*← [Phase 2.12](#p2-12)*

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

### API Platform
*← [Phase 2.23](#p2-23)*

**What:** Symfony's standard framework for building REST (and GraphQL) APIs.
In a DDD project, API Platform sits at the boundary between the Application layer and the HTTP layer.
It handles what you would otherwise write manually: serialization, deserialization, validation,
OpenAPI documentation, filtering, pagination, error formatting.

**Why it matters for this project:** The Strangler Fig migration (Phase 2.10) requires real
Symfony endpoints to replace the mock API one by one. Writing each endpoint manually (controller +
serializer config + OpenAPI annotation + filter logic) is slow. API Platform does all of that
from a single `#[ApiResource]` attribute on a DTO class.

**DDD-correct usage:**

```php
// ✓ Correct — DTO as API surface, aggregate stays hidden
#[ApiResource(
    operations: [
        new Get(provider: GetStudentProvider::class),
        new Post(processor: CreateStudentProcessor::class),
    ]
)]
class StudentResponse
{
    public string $id;
    public string $firstName;
    public string $lastName;
}

// ✗ Wrong — aggregate exposed directly, domain logic leaks into API
#[ApiResource]
class Student extends AggregateRoot { ... }
```

**Key concepts:**
- State providers (`ProviderInterface`): map to your CQRS Query handlers — fetch data, return DTOs
- State processors (`ProcessorInterface`): map to your CQRS Command handlers — dispatch commands, return nothing or a DTO
- Filters (`SearchFilter`, `DateFilter`, `OrderFilter`): add as attributes on DTO fields — pagination is automatic
- OpenAPI: every endpoint is documented automatically. AI can read the spec to write correct frontend code.
- JSON-LD + Hydra: optional, but useful if you want machine-readable API descriptions for smart clients
- Validation: Symfony Validator constraints on the DTO are automatically enforced by API Platform before the processor runs

**What you build:**
- `StudentResponse` DTO + `GetStudentProvider` + `CreateStudentProcessor`
- Replace one manual controller per sprint until all endpoints use API Platform
- CI check: `bin/console api:openapi:export` produces no errors

---

## Group 8 — Background Processing

### Scheduled Jobs
*← [Phase 2.9](#p2-9)*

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
*← [Phase 1.8](#p1-8)*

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
*← [Phase 1.1](#p1-1)*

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
*← [Phase 1.2](#p1-2)*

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
*← [Phase 1.10](#p1-10)*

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
*← [Phase 2.13](#p2-13)*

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
*← [Phase 1.4](#p1-4)*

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
*← [Phase 2.17](#p2-17)*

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
*← [Phase 1.11](#p1-11)*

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
*← [Phase 2.7](#p2-7)*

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
*← [Phase 3.13](#p3-13)*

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
*← [Phase 3.11](#p3-11)*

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
*← [Phase 3.3](#p3-3)*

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
*← [Phase 3.4](#p3-4)*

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
*← [Phase 3.14](#p3-14)*

**When:** Student self-service portal (mobile app or separate web app) needs different
data shapes than the admin panel. Admin needs full contract details; student needs only
"remaining lessons" and "next payment date".

**With API Platform** (already set up in Phase 2.23), enabling GraphQL is one line:
`composer require api-platform/graphql` + one config flag.
Your existing `#[ApiResource]` DTOs become GraphQL types automatically.

**What you build:**
- API Platform GraphQL mode enabled
- Custom resolvers only where auto-generated queries don't fit the domain shape
- DataLoader for N+1 prevention: batch-load students for N lessons in one query
- Mutations: `recordPayment`, `cancelLesson`, `createLesson`
- Subscriptions (via Mercure): `onLessonStatusChanged`
- Authorization at field level — student can query `contract.remainingLessons` but not
  `contract.totalPaid`

**What you learn:**
- N+1 problem — GraphQL makes it worse than REST if you don't handle it. `lessonList` returns
  100 lessons, each with a `student` field → 100 separate Student queries. DataLoader batches
  these into one `SELECT WHERE id IN (...)`
- Schema-first vs code-first design — API Platform uses code-first (attributes), generates schema
- The resolver chain — how a GraphQL query maps to domain queries
- Authorization at field level — different security model than REST endpoint-level auth
- Why GraphQL is **not always better than REST** — for a single client with known query patterns,
  REST is simpler. GraphQL pays off when clients are autonomous.

---

### gRPC (Internal Microservice Communication)
*← [Phase 3.5](#p3-5)*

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
*← [Phase 3.7](#p3-7)*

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
*← [Phase 3.8](#p3-8)*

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
*← [Phase 3.9](#p3-9)*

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

## Group 13 — NoSQL

---

### MongoDB (Pedagogy BC — Progress Entries)
*← [Phase 3.15](#p3-15)*

**Where it lives:** `Pedagogy` BC. `ProgressEntry` = what the professor wrote after a lesson.
These are documents, not rows. A lesson about pronunciation has a `soundClips[]` field;
a grammar lesson has a `correctionLog[]` field; a vocabulary lesson has a `wordList[]`.
The schema varies per lesson type. MongoDB stores this naturally; Postgres needs nullable columns
for every possible field or a `JSONB` blob that loses type safety.

**What you build:**
- `compose.yaml`: add `mongodb` service alongside existing `postgres` and `redis`
- Doctrine ODM installed alongside Doctrine ORM — different driver, same repository pattern
- `ProgressEntry` document class with typed embedded documents (`GrammarCorrection`, `VocabularyItem`)
- `ProgressEntryRepository` — `findByStudent(studentId)`, `findByTag(tag, studentId)`, `progressArc(studentId)` (ordered by lessonDate)
- Aggregation pipeline for tag frequency: `db.progress_entries.aggregate([{ $unwind: "$tags" }, { $group: { _id: "$tags", count: { $sum: 1 } } }])`
- `ProgressEntryCreated` domain event → Elasticsearch indexer (Phase 3.2) for full-text search

**What you learn:**
- Document model: when embedding is correct (tags, corrections belong to the entry) vs referencing
  (lessonId is a reference — you never copy the lesson into the entry)
- Aggregation pipeline — MongoDB's equivalent of SQL window functions. More powerful than `GROUP BY`
  for nested array data; more awkward for cross-collection joins (use sparingly)
- Schema evolution: adding `vocabularyList` to new documents without migrating 10,000 old ones
- Doctrine ODM vs ORM: same `@Repository`, same `findBy()`, different annotations.
  `@Document` instead of `@Entity`. Your application layer sees the same interface.
- The boundary: MongoDB owns `Pedagogy` BC data. Billing and Scheduling stay in Postgres.
  Cross-BC queries are done on the read side (application layer assembles the view), never via cross-DB joins.

---

### ClickHouse (Analytics Read Store)
*← [Phase 3.16](#p3-16)*

**Where it lives:** Reporting Service (standalone app consuming Kafka topics from all BCs).
The reporting DB starts as Postgres. Once you have real data volume and aggregation queries
take > 100ms, ClickHouse replaces the analytics tables (not the operational ones).

**What you build:**
- `compose.yaml`: add `clickhouse` service (port 8123 HTTP, 9000 native)
- Kafka consumer tables via ClickHouse's native engine:
  ```sql
  CREATE TABLE payments_queue (
    contractId UUID, studentId UUID, amount UInt32, currency LowCardinality(String), paidAt DateTime
  ) ENGINE = Kafka('kafka:9092', 'billing.payments', 'clickhouse-consumer', 'JSONEachRow');
  ```
- Materialized view that moves rows from the queue into the analytics table on every batch:
  ```sql
  CREATE MATERIALIZED VIEW payments_mv TO payments AS
  SELECT contractId, studentId, amount, currency, toDate(paidAt) AS day FROM payments_queue;
  ```
- `revenue_by_month` summary table using `AggregatingMergeTree` — dashboard query is O(months), not O(all payments)
- Cohort table: `CREATE TABLE enrollment_cohorts ... ENGINE = MergeTree() ORDER BY (cohortMonth, studentId)`
- Grafana data source: ClickHouse plugin — SQL queries directly in dashboards, no intermediate API

**What you learn:**
- Columnar vs row-oriented storage: why `SELECT SUM(amount) FROM payments` reads 1/10th the data vs Postgres
- MergeTree family: `MergeTree` (raw facts), `AggregatingMergeTree` (pre-aggregate on merge),
  `ReplacingMergeTree` (deduplication by key on merge) — each solves a different read pattern
- Native Kafka integration: ClickHouse consumes directly from Kafka topics — no ETL service needed.
  The materialized view is the transform step. This is simpler than the Kafka → Flink → DB pattern.
- Mutations are expensive: `UPDATE` and `DELETE` in ClickHouse trigger a full file rewrite.
  Analytics data should be append-only. If you need to correct a record, append a correction event.
- When to stay on Postgres: counts and sums over < 1M rows, anything that needs transactions or frequent updates.
  ClickHouse earns its place at real data volume — don't introduce it prematurely.

---

## Group 14 — Load Testing & Security

---

### k6 Load Testing
*← [Phase 2.8](#p2-8)*

**Problem it solves:** You don't know how many concurrent users the system handles before p95 latency degrades or errors appear. You find out in production when the professor's students all log in on Monday morning.

**What you build:**
- `k6` script targeting `GET /api/packages`, `POST /api/contracts/:id/payments`, `GET /api/schedule`
- Ramp-up stages: 0 → 10 → 50 → 100 VUs over 3 minutes — find the knee of the curve
- Thresholds as CI gates: `http_req_duration: ["p(95)<500", "p(99)<1000"]`, `http_req_failed: ["rate<0.01"]`
- Grafana dashboard reading k6 output in real time via `K6_OUT=influxdb` — correlate VUs against RabbitMQ queue depth and DB connection pool saturation
- Smoke test (1 VU, 30s) runs in CI on every merge to `main` — catches regressions that only appear under minimal load

**What you learn:**
- The difference between latency (how long one request takes) and throughput (how many per second) — they degrade differently under load
- Connection pool exhaustion: the most common PHP-FPM bottleneck. Grafana shows DB connections maxed while k6 shows p99 spike — root cause in 30 seconds, not 3 hours
- Coordinated omission: naive load tests measure queue depth, not real latency — k6's `--discard-response-bodies` and arrival-rate executors avoid this
- What to fix vs what to accept: p95 at 200ms is acceptable for an admin panel; p95 at 4s for `POST /payments` is not

---

### DevSecOps / Snyk
*← [Phase 2.16](#p2-16)*

**Problem it solves:** A dependency you installed 6 months ago has a critical CVE. You find out when someone exploits it, not when it was published.

**What you build:**
- `.github/workflows/test.yml` — add `snyk/actions/php@master` step after Deptrac, before deploy
- `snyk test` checks `composer.lock` against the Snyk vulnerability DB — fails CI on `high` or `critical` severity
- `snyk container test ghcr.io/your-org/language-school-api:$SHA` — scans the built image after Docker build step
- `snyk iac test` on `Dockerfile`, `compose.yaml`, K8s manifests — catches `runAsRoot`, `privileged: true`, `latest` tags
- Snyk PR bot: opens automated dependency upgrade PRs when a CVE fix is published — you review and merge, not hunt for it manually
- SBOM export: `snyk sbom --format=cyclonedx-json` generates a dependency inventory (required for enterprise procurement)

**What you learn:**
- CVE triage: not every `high` severity CVE is exploitable in your context — Snyk shows the attack path, you decide the risk
- Supply chain attacks: a compromised transitive dependency (a package your package uses) is the actual threat vector — `composer.lock` pins exact versions, Snyk checks all of them
- Shift-left security: catching a CVE in CI costs minutes; catching it in production costs days and reputation
- The difference between SAST (static analysis of your code — PHPStan already does this), SCA (dependency scanning — Snyk), and DAST (dynamic analysis against running app — out of scope for now)

---

## Group 15 — Cloud-Native Infrastructure

---

### Kubernetes (K8s)
*← [Phase 2.18](#p2-18)*

**Problem it solves:** The system has grown to multiple concurrent processes: PHP-FPM, nginx, RabbitMQ consumer for Billing, RabbitMQ consumer for Scheduling, OutboxRelay, Symfony Scheduler. Docker Compose on one server cannot restart a crashed worker, cannot scale consumers when the queue grows, and cannot deploy a new version without downtime.

**What you build:**
- `Deployment` for PHP-FPM + nginx (stateless, rolling update)
- `Deployment` for each RabbitMQ consumer worker (Billing, Scheduling) — `HorizontalPodAutoscaler` scales based on queue depth via KEDA
- `CronJob` for Symfony Scheduler (replaces Supervisor-managed scheduler process)
- `StatefulSet` for Postgres (persistent volume, stable network identity)
- `ConfigMap` for non-secret config; `Secret` for database credentials (sealed with Sealed Secrets or ESO + Vault)
- `Ingress` with nginx ingress controller — replaces the manual nginx config
- `PodDisruptionBudget`: `minAvailable: 1` on the PHP-FPM deployment — K8s cannot evict all pods simultaneously during node maintenance
- Local cluster with `kind` for development; DigitalOcean DOKS or AWS EKS for production

**What you learn:**
- The K8s control loop: you declare desired state, the control plane makes it so — `kubectl apply` is not an imperative command, it is a desired-state update
- Pod scheduling: resource `requests` vs `limits` — requests determine placement (node must have this much free), limits enforce runtime caps. Setting only limits = unpredictable scheduling.
- Why stateless matters: if a PHP-FPM pod is killed mid-request, K8s starts a new one. Sessions in DB, idempotency keys in Redis, files in S3 — nothing local to the pod.
- `kubectl debug`, `kubectl exec`, `kubectl port-forward` — the debugging toolkit. You will use these more than any other K8s commands.

---

### Terraform
*← [Phase 2.19](#p2-19)*

**Problem it solves:** The K8s cluster, managed Postgres, Redis, S3 bucket, DNS records, and Cloudflare WAF rules were all created manually via web consoles. You cannot reproduce them. Disaster recovery is "hope you remember what you clicked."

**What you build:**
- `main.tf` provisioning: DigitalOcean K8s cluster (or EKS), managed Postgres, managed Redis, S3 bucket with lifecycle policy, Cloudflare DNS + WAF rules
- `variables.tf` + `terraform.tfvars` per environment (staging vs production) — same modules, different sizes and costs
- Remote state: `backend "s3"` with DynamoDB lock — state file never lives on a laptop
- `terraform plan` in CI on PR — the diff is reviewed before `terraform apply` runs
- Modules: `module "k8s-cluster"`, `module "database"` — reusable, parameterized, composable
- Ephemeral environments: `make env-up ENV=loadtest` spins up a full staging clone for a load test; `make env-down` destroys it — pay only for the test duration

**What you learn:**
- Idempotency: `terraform apply` is safe to run repeatedly — it only changes what differs from desired state
- Import: `terraform import aws_s3_bucket.materials my-bucket-name` — adopt manually created resources into Terraform management without recreating them
- `terraform state mv` for refactoring: move a resource from one module to another without destroying and recreating it — the most dangerous command if you get it wrong, the most essential for maintenance
- Provider version locking: `required_providers` with exact version constraints — Terraform providers change APIs; pin them or a `terraform init` on a new machine breaks everything

---

### ArgoCD / GitOps
*← [Phase 2.20](#p2-20)*

**Problem it solves:** Deploying requires SSH access to the server and running `kubectl apply` manually. The current state of the cluster is whatever the last person ran. Rollback means remembering which image tag was running before.

**What you build:**
- ArgoCD installed in the K8s cluster (via Terraform + Helm)
- Git repo structure: `k8s/base/` (Kustomize base manifests) + `k8s/overlays/staging/` and `k8s/overlays/production/` (environment-specific patches)
- `Application` CRD pointing ArgoCD at `k8s/overlays/production/` on the `main` branch — sync on every commit
- App of Apps: one root `Application` manages all per-BC `Application` resources — add a new service by adding a directory, not by running a command
- Image updater: ArgoCD Image Updater watches the container registry and opens a PR to bump the image tag when a new image is pushed — merge the PR = deploy
- Slack notifications: ArgoCD posts to `#deploys` on sync success or failure — no one needs to watch the terminal

**What you learn:**
- Pull vs push deployment: CI/CD traditionally pushes (pipeline SSHes to server and runs deploy). GitOps pulls (cluster watches git and pulls changes). Pull is safer: the cluster never needs inbound access, credentials stay inside the cluster.
- Drift detection: if someone runs `kubectl edit deployment php-fpm` manually to hotfix a crash, ArgoCD detects drift and flags it (or auto-reverts if `selfHeal: true`). The cluster state is always auditable.
- Rollback = `git revert`: revert the commit that bumped the image tag, ArgoCD syncs, previous image is running. No special rollback command, no deploy script knowledge required.

---

### API Gateway (Kong)
*← [Phase 2.21](#p2-21)*

**Problem it solves:** Each service in K8s implements its own JWT validation, rate limiting, and CORS handling. A new service means duplicating this logic again. The API surface has no single entry point — debugging "which service handled this request?" requires looking at three logs.

**What you build:**
- Kong installed via `KongIngress` CRD (managed by ArgoCD) — replaces the nginx Ingress controller
- Route definitions: `GET /api/packages/*` → Package service, `POST /api/billing/*` → Billing service, all declared as `KongIngress` manifests in git
- Plugins applied globally: `correlation-id` (injects `X-Request-ID` header into every request and response), `request-size-limiting` (rejects payloads > 10MB before they reach Symfony)
- Plugins applied per route: `rate-limiting` on `/api/lessons/import/*`, `jwt` plugin validates token against Keycloak JWKS on all `/api/admin/*` routes
- Consumer: `professor-admin` consumer with credentials — Kong associates the validated JWT subject with the consumer for per-consumer rate limiting
- Kong Manager (admin UI) available at `http://kong-admin.internal` — inspect routes, plugins, and traffic without `kubectl exec`

**What you learn:**
- The plugin chain execution order: authentication runs before rate limiting, rate limiting before logging, logging before proxy — if authentication fails, nothing else runs. Debugging a 401 means checking the auth plugin first, not the application logs.
- Declarative config via `deck`: export Kong config as YAML, version it in git, apply with `deck sync` — Kong config is code, not state you click into existence
- Upstream load balancing: Kong's `Upstream` object load-balances across multiple PHP-FPM pod IPs automatically — Kubernetes Service does this too, but Kong's upstream adds health checks and circuit breaking at the gateway layer
- When Kong is wrong: internal service-to-service calls inside K8s should not go through Kong — they go direct (or via Istio mTLS). Kong is for north-south traffic (external → cluster), not east-west (service → service).

---

### Keycloak / OIDC
*← [Phase 2.22](#p2-22)*

**Problem it solves:** JWT secrets are shared across multiple services. Adding a new service (Go microservice, MCP server) requires distributing the secret. Rotating the secret requires redeploying everything simultaneously. There is no audit log of who logged in when. Adding a second factor requires custom code.

**What you build:**
- Keycloak deployed in K8s (StatefulSet, Postgres backend — the same managed Postgres already provisioned)
- `language-school` realm with clients: `admin-panel` (Next.js, authorization code flow + PKCE), `symfony-api` (resource server — validates tokens), `outbox-relay` (client credentials — machine-to-machine)
- Roles defined in Keycloak: `professor`, `teacher`, `receptionist` — mapped to JWT claims, read by Symfony Voters
- Kong JWT plugin configured with Keycloak's JWKS URL (`/realms/language-school/protocol/openid-connect/certs`) — token validation at the gateway, zero auth code in Symfony
- Symfony updated: `lexik/jwt-authentication-bundle` removed, replaced with Symfony's built-in OIDC token validation reading claims from the Keycloak-issued JWT
- Token introspection endpoint available for services that need to validate token revocation (e.g. logout before expiry)

**What you learn:**
- Authorization Code flow + PKCE: the correct flow for browser clients. No client secret in the browser. `code_verifier` + `code_challenge` prevent authorization code interception.
- Token types: `access_token` (short-lived, sent on every API call), `refresh_token` (long-lived, used to get new access tokens), `id_token` (user identity claims, not for API auth). Each has a different audience and different handling.
- Realm vs client: the realm is the auth domain (one per product); clients are the apps within it (admin panel, API, mobile). Multi-tenancy later = multiple realms, shared Keycloak instance.
- Why not roll your own: the attack surface of an auth system is enormous. Session fixation, PKCE bypass, token replay, timing attacks on signature validation — Keycloak has been audited for all of these. `lexik/jwt-authentication-bundle` has not.

---

## Group 16 — Workflow Orchestration & Service Mesh

---

### Schema Registry + Avro
*← [Phase 3.2](#p3-2)*

**Problem it solves:** `Billing` consumer reads `LessonHeld` from a Kafka topic. `Scheduling` team renames `heldAt` to `occurredAt` and deploys. Billing crashes on every message until someone diagnoses the schema mismatch hours later. With Schema Registry, the breaking change is rejected at publish time — before deployment.

**What you build:**
- Confluent Schema Registry (or Apicurio) in `compose.yaml` — port 8081
- Avro schema for `LessonHeld`: `{ lessonId: string, engagementId: string, occurredAt: long (timestamp-millis) }`
- Registered under subject `scheduling.lessons-value` with `BACKWARD` compatibility mode
- Symfony Messenger transport configured with Avro serializer — `AvroSerializer::serialize($event)` encodes with schema ID prefix
- Consumer side: `AvroDeserializer` fetches schema from registry by ID (cached in Redis) — no schema config per consumer
- CI check: `schema-registry-cli compatibility check --registry http://localhost:8081 --subject scheduling.lessons-value --schema avro/LessonHeld.avsc` — fails the Scheduling PR if the new schema breaks consumers

**What you learn:**
- Schema evolution compatibility modes: `BACKWARD` (new schema can read old messages), `FORWARD` (old schema can read new messages), `FULL` (both) — choose per topic based on consumer upgrade order
- The Avro wire format: `[0x00][4-byte schema ID][avro binary payload]` — compact, self-describing at the ID level, not at the byte level. The ID is the lookup key, not the schema itself.
- Why JSON schema in Kafka is wrong for production: JSON is self-describing but large; it has no formal schema evolution semantics; a `null` where `string` was expected causes a silent type coercion in some consumers. Avro fails loudly on incompatible data.
- Schema as a contract artifact: the `.avsc` file lives in the producer's repository, is reviewed on PR, and its compatibility is checked in CI. The schema is as much a contract as the Pact consumer test — they solve different layers of the same problem.

---

### Temporal.io
*← [Phase 3.6](#p3-6)*

**Problem it solves:** `EnrollmentSaga` — the hand-rolled state machine from Phase 2.10 — has accumulated recovery code for every failure mode: what if the DB is down when compensating? What if the timeout job misses a saga that was stuck in a transient state? What if a worker crashes between the compensation command and the DB write that marks it complete? Every answer is more code, more edge cases, more untestable paths.

**What you build:**
- Temporal server in `compose.yaml` (or Temporal Cloud for production)
- `EnrollmentWorkflow` rewritten as a Temporal workflow function: activities are `CreateStudentActivity`, `AddToEngagementActivity`, `CreateContractActivity` — each retried independently with `RetryPolicy`
- Saga compensation via `defer workflow.ExecuteActivity(RemoveStudentFromEngagement)` — registered at workflow start, executes automatically on failure, survives worker restarts
- `workflow.Sleep(30 * time.Second)` replaces the timeout job — durable timer, no cron, no missed timeouts
- `ContractRenewalWorkflow` as a second workflow — long-running (weeks), with a `workflow.Sleep(contract.DaysUntilExpiry)` timer and a `SendRenewalReminderActivity` at the end
- Temporal UI accessible at `http://localhost:8088` — shows every workflow run, its history, current state, and any failure with full stack trace

**What you learn:**
- Durable execution model: the workflow function is replayed from its event history on every worker restart. Non-deterministic code in workflows (current time, random numbers, direct DB calls) breaks replay — all side effects go in Activities, not in the Workflow function.
- Activity vs Workflow isolation: Activities are where failures happen (network down, DB unavailable). Workflows are where coordination happens (pure deterministic logic). Keep them separate or you cannot replay.
- Temporal vs Saga trade-off: Temporal requires running a Temporal server (ops overhead). Hand-rolled Saga requires no new infra but requires you to implement durable execution yourself. Temporal is the right trade-off once you have K8s to run it on.
- The query API: `temporal workflow query --query-type getEnrollmentStatus --workflow-id enrollment-stu_123` — query the current state of any running workflow without touching the DB. Essential for debugging stuck enrollments.

---

### Service Mesh (Istio)
*← [Phase 3.12](#p3-12)*

**Problem it solves:** Traffic between pods inside K8s is plaintext. If a pod is compromised, it can read all inter-service traffic. There is no way to enforce "only the API Gateway can call the Billing service" at the network level — a misconfigured service can call any other. Canary deploys require manual traffic manipulation.

**What you build:**
- Istio installed via `istioctl install --set profile=default` (managed by Terraform/ArgoCD)
- `PeerAuthentication` set to `STRICT` in the `language-school` namespace — all pod-to-pod traffic is mTLS automatically. No certificates to manage, no per-service config.
- `AuthorizationPolicy` for Billing: only `principal: cluster.local/ns/default/sa/kong-gateway` can call `billing.default.svc` — pods without that service account get a 403 at the network layer, before PHP code runs
- `VirtualService` for the Go Scheduling service canary: 90% → `scheduling-v1`, 10% → `scheduling-v2` (Go rewrite). Traffic split controlled by a manifest update in git, not a `kubectl` command.
- Kiali dashboard: live service topology map — see which services call which, latency per pair, error rate per pair. The graph updates in real time as traffic flows.
- Prometheus metrics from Istio: `istio_requests_total`, `istio_request_duration_milliseconds` — service-level RED metrics with zero application instrumentation. These complement (not replace) the application-level OTel metrics from Phase 2.6.

**What you learn:**
- Sidecar proxy model: Istio injects an Envoy sidecar into every pod. All traffic in and out of the pod goes through Envoy. The application does not know mTLS exists — it still calls `http://`, Envoy upgrades to mTLS transparently.
- East-west vs north-south: Kong handles north-south (external → cluster). Istio handles east-west (service → service inside the cluster). They are complementary, not competing.
- `DestinationRule` outlier detection: if a pod returns 5 consecutive 503s, Envoy ejects it from the load balancer pool for 30 seconds. The application gets zero traffic to the bad pod — no circuit breaker code to write.
- When Istio is too much: a single-service monolith does not need a service mesh. Istio earns its operational overhead (increased memory per pod, increased latency per call ~1ms, steep learning curve) only when you have multiple services that need mutual authentication and fine-grained traffic control.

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
| REST API with auto-docs + filters | API Platform + DTOs |
| Multiple autonomous API clients | GraphQL (via API Platform) + DataLoader |
| Log aggregation and alerting | OpenSearch + Filebeat |
| Second backend language | Go (chi + sqlc) |
| Document-oriented data (lesson notes, variable schema) | MongoDB + Doctrine ODM |
| High-volume analytics / OLAP (revenue, cohort) | ClickHouse + native Kafka consumer |
| Load testing + performance baseline | k6 + Grafana |
| Dependency CVE scanning in CI | Snyk (composer.lock + Docker image) |
| Multi-service container orchestration | Kubernetes (K8s) |
| Infrastructure as code | Terraform |
| GitOps deployment pipeline | ArgoCD |
| API edge: rate limiting, auth, routing | Kong API Gateway |
| Centralized identity / SSO | Keycloak / OIDC |
| Kafka event schema contracts | Schema Registry + Avro |
| Durable workflow orchestration | Temporal.io |
| mTLS between services + traffic splitting | Istio service mesh |

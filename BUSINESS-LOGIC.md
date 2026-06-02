# Business Logic — Shared Concepts

> Shared domain concepts used across all Bounded Contexts.
> BC-specific logic lives in `docs/bc-{name}.md`.

---

## Bounded Contexts

| BC | Responsibility |
|----|----------------|
| `Student` | Student identity — creation, import, lookup |
| `Package` | Package templates — pricing, lesson count, installment plan |
| `Scheduling` | Lessons — scheduling, status, payment |

Rule: **no BC may directly reference an entity from another BC.** Communication happens through IDs or Domain Events only.

---

## Shared domain concepts

### Money

Every monetary amount in the system is represented as a Value Object combining an integer amount and a currency. Never use raw `float` or `int` for prices — always use this type.

### Currency

A backed enum. Currently only `RSD` is in use. New currencies are added here when needed.

### Aggregate

All aggregates extend a shared base that provides the internal event recording mechanism. Events are collected during a transaction and flushed by the UnitOfWork after a successful commit.

### Domain Event

All domain events are serializable POPOs. No injected services, no closures. They are raised by the aggregate — never by a handler or service.

### Clock

Current time is always obtained through an injected port interface, never instantiated directly. This makes time-dependent logic fully testable.

### UnitOfWork

Each BC has its own UnitOfWork port (in Domain) and Doctrine implementation (in Infrastructure). The handler calls `commit()` after all domain operations succeed. If anything throws before commit, nothing is persisted.

### Repository

Repository interfaces live in Domain and accept `Criteria` objects for querying. Implementations live in Infrastructure. Handlers never reference Doctrine directly.

---

## Preview → Confirm pattern

All bulk import flows follow the same two-phase pattern:

**Why two phases:**
- Preview is read-only — the administrator can abandon without side effects or orphan records.
- The frontend is not trusted — Confirm always re-validates; it does not rely on what Preview returned.
- Confirm is all-or-nothing — if any row fails, nothing is persisted.

**Rules:**
1. Preview must not write to the database under any circumstances.
2. Confirm must independently re-verify all identities received from the frontend.
3. If Confirm fails on any row, the entire operation is rolled back.

---

## System invariants

1. Cross-context reference: ID only, never an entity object.
2. Every monetary amount is a `Money` value object, never a primitive.
3. Domain Events are raised by aggregates, not by handlers or services.
4. Repository interfaces belong to Domain; implementations belong to Infrastructure.
5. Current time is always injected via the `Clock` port, never instantiated directly.
6. Preview phase never writes to the database.
7. Confirm phase is atomic — all or nothing.

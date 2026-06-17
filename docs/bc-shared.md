# BC: Shared

Cross-cutting infrastructure and abstractions used by all bounded contexts. Nothing in this package belongs to any single BC — it contains ports, base classes, and value objects that multiple BCs depend on.

No domain logic lives here. If something starts having business rules, it belongs in a real BC.

---

## Domain concepts

### Money

Immutable value object representing a monetary amount. Always stored as an integer (cents/smallest unit) plus a currency enum.

```php
new Money(2000, Currency::RSD)  // 2000 RSD
```

Never store raw integers for money — always use `Money`. Never do arithmetic on it outside the domain (no discounts, splits, etc. here — that's Package/Contract BC territory).

---

## Application ports

### TransactionManager

```php
interface TransactionManager
{
    public function run(callable $operation): void;
}
```

Use this when **multiple commands must succeed or fail together** as a single atomic operation.

**When NOT to use it:** a single command dispatched through the bus is already wrapped in a transaction by `DoctrineTransactionalMiddleware`. You only need `TransactionManager` when you have two or more commands that must share one transaction.

**How it interacts with the middleware:** `DoctrineTransactionalMiddleware` checks `isTransactionActive()` before opening its own transaction. When `TransactionManager` has already opened one, the middleware detects it and skips its own begin/flush/commit — acting as a pure pass-through. `TransactionManager` owns the flush and commit for the entire batch.

**Current usages:**
- `ImportLessonsCommand` — imports students (phase 1) and lessons (phase 2) atomically. If lesson import fails, student creation is rolled back.

---

## Infrastructure

### DoctrineTransactionalMiddleware

Symfony Messenger middleware registered on `messenger.command_bus`. Wraps every command in a Doctrine transaction automatically:

```
dispatch(Command) → beginTransaction → handler → flush → commit
                                              ↘ rollback on exception
```

Skips its own transaction management when one is already active (set by `TransactionManager`).

### MessageQueueMiddleware

Routes commands to their transport (sync or async) based on messenger routing config. Sits before `DoctrineTransactionalMiddleware` in the stack.

### SystemClock

Implements `Clock` port. Returns `new DateTimeImmutable()`. In tests, replaced with `FixedClock` (returns a hardcoded timestamp) so domain events have deterministic timestamps.

---

## Base classes

### AggregateRoot

All aggregate roots extend this. Provides:
- `recordEvent(DomainEvent)` — appends a domain event to the internal list
- `fireEvents(): array` — returns and clears the pending event list

Events are dispatched by handlers after `repository.save()`, not by the aggregate itself.

### DomainEvent

Base class for all domain events. Holds `occurredAt` (from `Clock`) and a unique event ID. `eventType()` and `payload()` are abstract — each event defines its own.

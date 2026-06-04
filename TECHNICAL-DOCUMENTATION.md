# Technical Documentation — language-school-api

> Architecture, coding standards, and patterns. Read before writing any code. Update when architecture changes.

---

## Stack

| Layer | Technology |
|-------|------------|
| Framework | Symfony 8.0 |
| Language | PHP 8.4 (strict_types, property hooks) |
| ORM | Doctrine ORM (Infrastructure layer only) |
| Messaging | Symfony Messenger (wrapped by a custom CommandBus) |
| Database | PostgreSQL |

---

## Folder structure

Every Bounded Context follows the same internal layout:

```
src/
  Shared/               ← cross-cutting building blocks (no business logic)
    Domain/             ← base classes, value objects, interfaces shared by all BCs
    Application/        ← shared application contracts (CommandBus, marker interfaces)
    Infrastructure/     ← shared adapters (clock, Doctrine types, bus implementation)

  {BoundedContext}/
    Domain/             ← entities, value objects, repository interfaces, domain events
    Application/
      Command/          ← one subfolder per use case (command + handler together)
      Query/            ← one subfolder per query (query + handler together)
      Port/             ← interfaces the Application layer depends on (not Doctrine)
    Infrastructure/
      Doctrine/         ← repository implementations, custom types
      Http/             ← controllers, request objects
      Parser/           ← file parsers, serializers, external adapters
```

---

## Architecture — Hexagonal (Ports & Adapters)

```
HTTP Request
    │
    ▼
Infrastructure / Controller    ← incoming adapter
    │
    ▼
Application / Command or Query ← use case (orchestrates domain)
    │
    ├─► Domain/                ← pure PHP, no framework dependencies
    │
    └─► Domain / Repository    ← outgoing port (interface)
            ▲
            │
        Infrastructure / Doctrine  ← outgoing adapter (implements the port)
```

**Layer rules:**
- Domain imports nothing outside its own namespace except `Shared\Domain`.
- Application imports Domain and `Shared\Application` — never Infrastructure.
- Infrastructure imports everything it needs, but is never imported by Domain or Application.
- Doctrine ORM attributes on Domain entities are an accepted compromise — they do not count as a layer violation.

---

## CQRS

### Commands

A command represents an intent to change state. Rules:
- POPO — data holder only, no logic.
- Implements `SyncCommand` or `AsyncCommand` marker interface to declare dispatch behavior.
- Dispatched through the `CommandBus` port — never call a handler directly from a controller.
- Handler returns `void`.
- Command and its handler live in the same subfolder under `Application/Command/`.

### Queries

A query reads state without side effects. Rules:
- POPO — data holder only.
- Handler returns a DTO or a `Generator` (for streaming responses).
- No Query Bus — handler is injected directly into the controller.
- Query and its handler live in the same subfolder under `Application/Query/`.

### CommandBus

The `CommandBus` is a port interface in `Shared\Application`. Controllers depend on this interface — never on Symfony Messenger directly.

The Infrastructure implementation wraps Messenger. Transport routing is automatic: the middleware reads the command's namespace (`App\{Context}\...`) and whether it implements `AsyncCommand` or `SyncCommand`, then selects the matching transport (`{context}_async` or `{context}_sync`).

`sync://` transports execute inline. Doctrine queue transports are processed by workers (`messenger:consume`).

When Messenger raises an exception, the bus wraps it in a framework-agnostic exception from `Shared\Application`. Callers must catch this exception — never Messenger's own exception types.

---

## Transaction management

All database writes for sync commands are wrapped automatically by `DoctrineTransactionalMiddleware` (`Shared\Infrastructure\Command\Middleware`). It runs on the CommandBus after `MessageQueueMiddleware` and only activates when a `ReceivedStamp` is present — meaning the command is actually being handled, not just routed.

```
DoctrineTransactionalMiddleware.handle():
  if no ReceivedStamp → pass through (routing dispatch, not handling)
  else:
    em->beginTransaction()   → START TRANSACTION
    stack->next()->handle()  → handler runs (repository->save() calls)
    em->flush()              → Doctrine writes everything (SAVEPOINT pattern*)
    em->commit()             → COMMIT
    on exception → rollback + rethrow
```

`*` During `flush()`, Doctrine ORM internally calls `connection->beginTransaction()` again. Because an outer transaction is already open (depth > 0), Doctrine uses a savepoint (`SAVEPOINT DOCTRINE_N`) instead of a nested `START TRANSACTION`. This is expected behavior — the savepoint releases on flush success, and the outer `COMMIT` finalises everything. If the handler throws before `flush()`, the outer `rollback()` fires and all pending persists are discarded.

**Command handlers must not flush or commit themselves.** Call `repository->save()` only — the middleware handles everything else.

**Why an explicit outer transaction matters:** Without it, the SELECT (deduplication check) would run outside the transaction. Two concurrent imports could both see "no existing record" and both insert, producing duplicates. Wrapping SELECT + INSERTs in one transaction prevents this.

Async commands processed by queue workers use Doctrine Messenger's own transaction management — the middleware correctly skips them (no `ReceivedStamp` on first dispatch).

---

## Domain Events

Aggregates record events internally. The handler calls `aggregate->fireEvents()` after `repository->save()` — the middleware flushes and commits. Events are serializable POPOs — no injected services, no closures.

Side effects (notifications, projections, cross-context reactions) must always be triggered by Domain Events, never hardcoded inside command handlers.

---

## Specification / Criteria pattern

Repository queries are expressed as `Criteria` objects, not raw query parameters or query builder calls. This keeps the Domain layer independent of the query technology.

`Shared\Domain` provides the base criteria types (field, composite, negation). Each BC defines its own domain-specific specifications on top of these.

The Doctrine adapter resolves criteria objects into DQL/query builder calls — this translation lives entirely in Infrastructure.

---

## Two-phase import (Preview → Confirm)

Bulk imports follow a mandatory two-step flow:

1. **Preview** — parse the file, resolve identities against the database, return enriched data as a streaming JSON response. **Nothing is written to the database.**
2. **Confirm** — receive the (possibly edited) enriched payload, re-validate all identities, create aggregates, atomically persist.

**Why two phases:**
- Preview is read-only — the administrator can abandon without side effects or orphan records.
- The frontend is not trusted — Confirm always re-validates; it does not rely on what Preview returned.
- Confirm is all-or-nothing — if any row fails, nothing is persisted.

Full details in the BC-specific documents.

---

## Error handling

### Domain exception hierarchy

All domain exceptions implement `DomainExceptionInterface` (declared in `Shared\Domain\Exception`). The interface carries two readable properties: `translationKey` (dot-notation key into the `exceptions` translation catalogue) and `parameters` (interpolation values).

Three base types cover the full error space:

| Class | Extends (PHP built-in) | HTTP meaning |
|-------|------------------------|--------------|
| `DomainException` | `\DomainException` | Business rule violation → **409 Conflict** |
| `InvalidArgumentException` | `\InvalidArgumentException` | Invalid input → **422 Unprocessable Entity** |
| `NotFoundException` | `RuntimeException` | Aggregate not found → **404 Not Found** |

Each Bounded Context subclasses the appropriate base. Example: `PackageNameAlreadyExistsException extends DomainException`.

**Why not a shared base class?** Each exception preserves the semantically correct PHP built-in type. A `NotFoundException` (resource absent at runtime) is not a `\DomainException` (logic/invariant violation). The interface provides the common contract without forcing an artificial class hierarchy.

### HTTP responses — Problem Details (RFC 7807)

The `Http\ExceptionListener` in `Shared\Infrastructure` catches all `DomainExceptionInterface` exceptions — including ones wrapped inside framework exceptions — by traversing the `getPrevious()` chain. Non-domain exceptions are left unhandled and surface as 500 errors.

Successful matching produces a response with `Content-Type: application/problem+json`:

```json
{
  "type":   "/errors/422",
  "title":  "Unprocessable Entity",
  "status": 422,
  "detail": "Package name cannot be empty"
}
```

The `detail` field is the translated message from the `exceptions` catalogue.

### Console errors

The `Console\ExceptionListener` mirrors the same logic for CLI commands: it catches `DomainExceptionInterface`, writes a translated `<error>` line, and sets a process exit code (2 for invalid argument, 3 for not found, 4 for other domain errors).

### Adding a new domain exception

1. Subclass the appropriate base in the relevant BC's `Domain/Exception/` folder.
2. Pass the translation key and optional parameters to `parent::__construct()`.
3. Add the key to all three `translations/exceptions.{locale}.yaml` files.

No changes to the listener are needed — it handles any `DomainExceptionInterface` automatically.

### Infrastructure boundary rule

Infrastructure adapters must never let framework-specific exceptions propagate to the Application or Domain layer. Wrap them in domain-agnostic exceptions defined in `Shared\Application` before they cross the boundary.

---

## Conventions

### PHP

- No raw `enum` for domain concepts — use backed enums.
- `null` for optional values — never absent keys or `undefined`-style patterns.
- `readonly` on command and DTO properties.
- Property hooks (`get`/`set`) instead of getter/setter methods on domain entities.

### Naming

| What | Convention | Example |
|------|-----------|---------|
| Controller | `{Action}Controller` | `CreateStudentController` |
| Command | noun describing the intent | `CreateStudent`, `ConfirmStudentsImport` |
| Handler | `{Command}Handler` | `CreateStudentHandler` |
| Repository interface | in Domain, plain name | `StudentRepository` |
| Repository implementation | `Doctrine{Name}` | `DoctrineStudentRepository` |
| Value Object | PascalCase | `StudentId`, `Money` |
| Domain Event | past tense | `StudentCreated`, `LessonImported` |

### What NOT to do

- Do not call handlers directly from controllers — always go through `CommandBus`.
- Do not reference cross-context entities — pass IDs only.
- Do not put business logic in DTOs, requests, or controllers.
- Do not use `mixed` or untyped parameters — always a concrete type.
- Do not use null-safe operator (`?->`) on properties that are guaranteed to be non-null — it masks bugs.
- Do not write comments that describe what the code does — only write comments explaining why, when it is non-obvious.
- Do not use `new \DateTimeImmutable()` directly — inject the `Clock` port.
- Do not call `em->flush()` or `em->commit()` inside command handlers — the `DoctrineTransactionalMiddleware` handles this automatically.

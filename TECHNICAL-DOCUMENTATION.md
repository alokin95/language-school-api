# Technical Documentation — language-school-api

> Architecture, coding standards, and patterns. Read before writing any code. Update when architecture changes.

---

## Stack

| Layer | Technology |
|-------|------------|
| Framework | Symfony 8.0 |
| Language | PHP 8.4 (`strict_types`, property hooks) |
| ORM | Doctrine ORM — Infrastructure layer only |
| Messaging | Symfony Messenger — wrapped behind a `CommandBus` port |
| Database | MySQL |

---

## Folder structure

```
src/
  Shared/                   ← cross-cutting building blocks, no business logic
    Domain/                 ← base classes, interfaces, value objects shared by all BCs
    Application/            ← shared application contracts (CommandBus, marker interfaces)
    Infrastructure/         ← shared adapters (Clock, Doctrine types, bus implementation)

  {BoundedContext}/
    Domain/                 ← aggregates, value objects, domain events, repository interfaces
    Application/
      Command/              ← one subfolder per command use case (command + handler)
      Query/                ← one subfolder per query use case (query + handler + read models)
      Port/                 ← outgoing ports the Application layer depends on (non-Doctrine)
    Infrastructure/
      Doctrine/             ← repository implementations, custom Doctrine types, spec resolvers
      Http/                 ← controllers, HTTP request objects
      Parser/               ← file parsers, external format adapters
      Projection/           ← event subscribers that maintain read model tables
      Query/                ← DBAL-based read model query implementations
```

---

## Architecture — Hexagonal (Ports & Adapters)

```
HTTP Request
    │
    ▼
Infrastructure / Controller       ← incoming adapter
    │
    ▼
Application / Command or Query    ← use case (orchestrates domain)
    │
    ├─► Domain/                   ← pure PHP, no framework dependencies
    │
    └─► Domain / Repository       ← outgoing port (interface)
             ▲
             │
         Infrastructure / Doctrine ← outgoing adapter (implements the port)
```

### Layer rules

- `Domain` imports nothing outside its own namespace except `Shared\Domain`.
- `Application` imports `Domain` and `Shared\Application` — never `Infrastructure`.
- `Infrastructure` imports anything it needs, but is never imported by `Domain` or `Application`.
- Doctrine ORM mapping attributes on domain entities are an accepted compromise and do not count as a layer violation.

---

## CQRS

### Commands

A command expresses an intent to change state.

- POPO — data holder only, no logic.
- Implements `SyncCommand` or `AsyncCommand` to declare dispatch behavior.
- Always dispatched through `CommandBus` — never call a handler directly.
- Handler returns `void`.
- Command and handler live together in the same subfolder under `Application/Command/`.

### Queries

A query reads state and produces no side effects.

- POPO — data holder only, no logic.
- Handler returns a DTO or `Generator<DTO>` for streaming responses.
- No query bus — handler is injected directly into the controller.
- Query handlers read exclusively from read model tables via DBAL — never from domain repositories.
- Query and handler live together in the same subfolder under `Application/Query/`.

### CommandBus

`CommandBus` is a port interface in `Shared\Application`. Controllers depend on this interface, never on Symfony Messenger directly. Transport routing is derived automatically from the command's namespace and `SyncCommand`/`AsyncCommand` marker.

---

## Domain Events

Aggregates record events internally via `recordEvent()`. The command handler calls `fireEvents()` after `repository->save()` and dispatches each event through `EventDispatcherInterface`.

All side effects — projections, cross-context reactions — must be triggered by domain events. They must never be hardcoded inside command handlers.

Events are serializable POPOs. No injected services, no closures.

---

## Read Models and Projections

The write side and the read side are fully separated.

**Projections** are `EventSubscriberInterface` implementations that listen to domain events and write to dedicated read model tables using DBAL. They live in `Infrastructure/Projection/`.

**Read model tables** are separate database tables shaped for reading — one per use case or screen. Query handlers read exclusively from these tables.

```
Command Handler → Domain Event → Projection → read model table
Query Handler                             → read model table → DTO
```

---

## Specification / Criteria pattern

`Shared\Domain\Specification` provides composable, technology-agnostic criteria: `FieldCriteria`, `CompositeCriteria` (AND/OR), `NegationCriteria` (NOT).

Each Bounded Context defines named domain specifications on top of these (e.g. `StudentFirstNameEquals`).

**Adapters** translate a `Criteria` tree into a query:
- **Write side** — `DoctrineSpecificationResolver` in `Infrastructure/Doctrine/` translates to Doctrine DQL. Used by domain repositories for consistency checks (e.g. deduplication before bulk import).
- **Read side** — a DBAL adapter in `Infrastructure/Query/` translates to parameterised SQL for filtered list endpoints.

---

## Transaction management

All database writes in sync command handlers are wrapped automatically in a transaction by `DoctrineTransactionalMiddleware`. The middleware opens a transaction before the handler runs, flushes all pending Doctrine writes on success, and rolls back on any exception.

Command handlers must only call `repository->save()`. Never call `em->flush()` or `em->commit()` inside a handler.

---

## Two-phase import (Preview → Confirm)

Bulk imports follow a mandatory two-step flow:

1. **Preview** — parse the file, resolve identities, return enriched rows as a streaming response. Nothing is written to the database.
2. **Confirm** — receive the payload, re-validate every row, persist all-or-nothing.

The frontend is never trusted — Confirm always re-validates independently of Preview.

---

## Error handling

### Domain exception hierarchy

All domain exceptions implement `DomainExceptionInterface` (`Shared\Domain\Exception`), which carries a `translationKey` and `parameters` for the `exceptions` translation catalogue.

| Class | PHP built-in | HTTP status |
|-------|-------------|-------------|
| `DomainException` | `\DomainException` | 409 Conflict |
| `InvalidArgumentException` | `\InvalidArgumentException` | 422 Unprocessable Entity |
| `NotFoundException` | `\RuntimeException` | 404 Not Found |

Each Bounded Context subclasses the appropriate base in its own `Domain/Exception/` folder.

### HTTP error responses

All `DomainExceptionInterface` exceptions are caught by `Shared\Infrastructure\Http\ExceptionListener` and returned as Problem Details (RFC 7807) with `Content-Type: application/problem+json`.

### Adding a new domain exception

1. Subclass the appropriate base in `{BoundedContext}/Domain/Exception/`.
2. Pass the translation key and parameters to `parent::__construct()`.
3. Add the key to all locale files under `translations/exceptions.{locale}.yaml`.

### Infrastructure boundary rule

Infrastructure adapters must never let framework-specific exceptions propagate to Application or Domain. Wrap them in exceptions from `Shared\Application` before they cross the boundary.

---

## Conventions

### PHP

- `strict_types=1` in every file.
- `readonly` on commands, queries, and DTOs.
- Property hooks (`get`/`set`) on domain entities — no getter/setter methods.
- Backed enums for all domain concepts — never raw strings.
- `null` for optional values — no absent keys or sentinel values.

### Naming

| What | Convention | Example |
|------|-----------|---------|
| Command | intent as noun phrase | `CreateStudent`, `ConfirmStudentsImport` |
| Command handler | `{Command}Handler` | `CreateStudentHandler` |
| Domain event | past tense | `StudentCreated`, `LessonImported` |
| Projection | `{Aggregate}Projection` | `StudentProjection` |
| Read model | `{Purpose}ReadModel` | `StudentListReadModel` |
| Repository interface | plain name in Domain | `StudentRepository` |
| Repository implementation | `Doctrine{Name}` | `DoctrineStudentRepository` |
| Value object | PascalCase | `StudentId`, `Money` |
| Controller | `{Action}Controller` | `CreateStudentController` |

### What NOT to do

- Never call a command handler directly from a controller — always go through `CommandBus`.
- Never reference cross-context entities — pass IDs only.
- Never put business logic in controllers, request objects, or DTOs.
- Never use `mixed` or untyped parameters.
- Never use `new \DateTimeImmutable()` directly — inject the `Clock` port.
- Never inject a concrete infrastructure class when a port interface exists — inject the port (`Clock`, not `SystemClock`).
- Never put infrastructure concerns (file extension routing, protocol detection) on application-layer port interfaces.
- Never call `em->flush()` or `em->commit()` inside a command handler.
- Never call domain repository interfaces from query handlers — use read model tables.
- Never hardcode side effects in command handlers — use domain events.
- Never write comments that describe what the code does — only write comments explaining a non-obvious constraint or invariant.

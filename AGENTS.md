# Agent Instructions — language-school-api

## Language

All code, comments, documentation, commit messages, and variable names must be written in **English**.
No Serbian anywhere in the codebase.

---

## This is NOT the Symfony you know

This project uses **Symfony 8.0** and **PHP 8.4**. Both have breaking changes compared to your training data.

- PHP 8.4 introduces **property hooks** (`get`/`set` blocks on properties) — used throughout domain entities. This is not a bug, this is the language.
- Symfony 8 changes conventions around DI, Messenger routing, and attributes. Before writing code, read the relevant `vendor/symfony/*/CHANGELOG.md`.

---

## Before writing any code

1. Read `TECHNICAL-DOCUMENTATION.md` — understand the layer rules, CQRS conventions, and patterns.
2. Read `BUSINESS-LOGIC.md` — understand the shared domain concepts.
3. Read the relevant `docs/bc-{name}.md` — understand the specific rules for the BC you are working in.

---

## Code review checklist

### Layer purity (Hexagonal)
- Does the Domain layer import anything other than `Shared\Domain` and PHP stdlib? If yes — violation.
- Does the Application layer import Infrastructure? If yes — violation.
- Is any Symfony, Doctrine, or HTTP concern present in Domain or Application (except ORM attributes on entities)? If yes — violation.

### CQRS
- Commands mutate state and return `void`. Queries are read-only. No mixing.
- DTOs and commands are immutable — `readonly` properties.
- Handlers are never called directly — always dispatched through the bus.

### DDD
- All state mutation goes through aggregate methods, never via direct property assignment from outside.
- Domain Events are raised by the aggregate, not by the handler.
- Cross-context communication uses IDs only — never entity objects.
- No anemic aggregates (data bags with no behavior).

### Async/microservice readiness
- Commands and Events are serializable — no closures, no injected services inside them.
- Each BC can be extracted into a separate deployable with only an event bus as the interface.

---

## Issue tracker

GitLab Issues: `parliamo-platform/language-school-api`. See `docs/agents/issue-tracker.md`.

## Triage labels

`needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

# BC: Package

Responsible for **package templates** — reusable definitions that describe the terms of a student engagement. A package is a template, not a billing record. Billing terms are snapshotted into a Contract at the moment an Engagement is created and become immutable from that point on.

---

## Domain concepts

### Package

A package template defines:

- **Name** — unique, human-readable label.
- **Pricing model** — either a flat total price for the entire package, or a per-lesson price multiplied by the number of held lessons.
- **Price** — monetary amount (always a `Money` value object).
- **Weekly frequency** — how many times per week (1–7). Informational — used to estimate duration, not enforced at lesson scheduling time.
- **Number of lessons** — optional lesson cap. `null` means no limit.
- **Duration in days** — optional time-based expiry window. `null` means no deadline.
- **Installment plan** — optional payment schedule (see below). `null` means full upfront payment.
- **Description** — optional notes visible to administrators.

### Expiry model

A package expires when **either** limit is reached, whichever comes first:

```
expired = (held lessons >= numberOfLessons)  OR  (today > startDate + durationInDays)
```

Unused lessons never carry over to a new package.

### Installment plan

Describes how payments are split over time:

- **Every N** — payment frequency (e.g. every 4 lessons, or every 30 days).
- **Unit** — `lessons` or `days`.
- **Amount** — monetary amount per installment.

When no installment plan is set, the full price is due upfront.

### Calculating total installments

When creating an Engagement, the total number of payments is computed from the package template:

```
if unit = "lessons":
    totalInstallments = ceil(numberOfLessons / everyN)

if unit = "days":
    effectiveDays = durationInDays ?? ceil(numberOfLessons / weeklyFrequency) × 7
    totalInstallments = max(1, round(effectiveDays / everyN))
```

This value is snapshotted into the Contract and never recalculated.

---

## Routes

| Method | Route | Description |
|--------|-------|-------------|
| `POST` | `/api/packages` | Create a package template |

---

## Editing rules

Package fields fall into two categories with different rules:

**Display fields** (`name`, `description`) — can be edited freely at any time. Changes are reflected everywhere the template appears in the UI immediately.

**Billing fields** (`pricingModel`, `price`, `numberOfLessons`, `durationInDays`, `weeklyFrequency`, `installmentPlan`) — can be changed on the template, but **changes never affect existing Contracts**. Each Contract holds an immutable snapshot of the billing terms agreed at enrollment. When billing fields are edited on a template with active engagements, the UI must warn the administrator that the change applies to future engagements only.

There is no bulk-update mechanism for existing Contracts. To change billing terms for a student, end the current engagement and create a new one with the updated package.

---

## HTTP error responses

All domain errors follow RFC 7807 (`application/problem+json`). The `type` field is derived from the translation key:

| Scenario | Status | `type` |
|----------|--------|--------|
| `name` empty | 422 | `/errors/package/name-empty` |
| `weeklyFrequency` out of range | 422 | `/errors/package/weekly-frequency-out-of-range` |
| `numberOfLessons` invalid | 422 | `/errors/package/number-of-lessons-invalid` |
| `durationInDays` invalid | 422 | `/errors/package/duration-in-days-invalid` |
| `numberOfLessons` exceeds `durationInDays` | 422 | `/errors/package/lessons-exceed-duration` |
| Name already in use | 409 | `/errors/package/name-already-exists` |

---

## Invariants

1. `name` must not be empty.
2. `name` must be unique across all package templates.
3. `weeklyFrequency` must be between 1 and 7 inclusive.
4. `numberOfLessons`, when set, must be at least 1.
5. `durationInDays`, when set, must be at least 1.
6. `numberOfLessons` must not exceed `durationInDays` when both are set.
7. Editing billing fields never propagates to existing Contracts — the snapshot is immutable.

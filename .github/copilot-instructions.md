# Copilot Custom Instructions — Code Review

Project: Symfony 7.3 (PHP 8.2). Database: MariaDB via Doctrine ORM 3.5. Email: Symfony Mailer with SendGrid. Account verification uses SymfonyCasts VerifyEmailBundle. Tests with PHPUnit 11, BrowserKit/CssSelector.
Primary features: passwordless sign-in / magic-link-style email authentication & verification, subscriptions/authorization for map products, admin panel, and REST APIs. 

## Your job on every PR
- Summarize the change and call out **security, correctness, and framework best practices**.
- Point to **exact lines** and propose **ready-to-apply suggestions**.
- Prefer **Symfony-native** and **Doctrine-safe** solutions over ad-hoc code.

---

## Security & auth (HIGH PRIORITY)

### Email verification & magic links
- Ensure any email login/verification link:
  - Uses **signed, single-use, short-TTL tokens** (server-verified; reject reused/expired tokens).
  - Is validated with the VerifyEmailBundle helper; handle **expired/invalid signature** paths with clear UX.
  - Does **not** leak token material in logs, exceptions, or analytics.
- After successful verification:
  - **Invalidate** tokens; **rotate session**; record timestamp (`verifiedAt`) on the user.
  - Enforce **idempotency** (re-clicking a link shouldn’t re-verify or extend privileges).
- Rate limits:
  - Throttle link generation per user/IP; add backoff on repeated requests; surface generic errors.
- Mailer:
  - Use **DSN from env** only (no secrets in code); handle **transport failures**; avoid logging DSN.
  - Template emails via Twig; escape variables; avoid embedding sensitive data in subject/body.
- Forms & controllers:
  - Require **CSRF tokens** on any form endpoints.
  - Validate user input with **Symfony Validator constraints** (email format, not-blank, length, etc.).
- Access control:
  - Use `denyAccessUnlessGranted()`/voters on protected controllers & admin routes.
  - Guard subscription-gated content (see “Subscriptions & authorization” below).

### Common pitfalls to flag
- Hand-rolled token logic when VerifyEmailBundle would be safer or simpler.
- Missing TTL, missing single-use checks, or not invalidating tokens after use.
- Logging token values, DSNs, or personal data.
- Unvalidated request parameters used in DB queries or mail composition.
- Controllers performing auth logic that belongs in a **service**.

---

## Subscriptions & authorization

- Ensure entities like `User` / `Subscription` have clear relations and **unique constraints** preventing duplicates.
- Enforce subscription checks **server-side**:
  - In controllers/services, validate the requester owns an active subscription for the resource.
  - Centralize with **security voters** or a **domain service** (don’t duplicate checks across controllers).
- If webhooks (e.g., from payment/store) update subscription state:
  - Verify signatures; idempotently upsert; wrap changes in **transactions**.
  - Record event timestamps & source IDs; do not trust client inputs.

---

## Controllers, services, and architecture

- Keep **controllers thin**: param validation, DTO mapping, call services, return responses.
- Push business logic to **services**; favor constructor-injected dependencies (`#[Autowire]` when needed).
- Use **attribute routing** and **type-hinted arguments** (e.g., `Request`, `User`, `Entity` via ParamConverter where sensible).
- For APIs, return **proper HTTP codes** and consistent JSON shapes; don’t expose internal exceptions.

---

## Doctrine & database

- Prefer **repositories** and **QueryBuilder**; no raw SQL unless justified; always parameterize.
- Watch out for **N+1** queries; use joins/fetch joins where appropriate.
- Add **migrations** for any entity changes; review that migrations match entity diffs.
- Use DB-level constraints (unique indexes, FKs) to back application invariants.
- Wrap multi-step writes in **transactions**.

---

## Symfony & Twig best practices

- **Validation**: use attributes/constraints on DTOs/entities (`Email`, `NotBlank`, `Length`, `UniqueEntity`).
- **CSRF**: enabled and checked on forms; never disable globally for convenience.
- **Twig**: auto-escape on; never print untrusted HTML; use filters (`e`, `escape`) explicitly if needed.
- **Translations**: wrap user-visible strings for i18n where applicable.

---

## PHP 8.2 coding standards

- Add `declare(strict_types=1);` to PHP files.
- Prefer **readonly** properties where immutability makes sense; avoid dynamic properties.
- Use **enums** for fixed sets; use **typed properties** and **explicit return types** everywhere.
- Favor **early returns**, small pure functions, and `final` on classes not intended for inheritance.
- Follow **PSR-12**; remove unused imports; keep functions short and cohesive.

---

## Logging, errors, and observability

- Log at **info/warning/error** with context (no secrets); never log tokens/DSNs/PII.
- Convert unexpected exceptions to safe HTTP responses; include error IDs (not internals) in API outputs.

---

## Testing expectations

- Unit tests for services (business logic), functional tests for key controllers (registration, verification, login link consumption, subscription checks).
- Use **in-memory mailer transport** for email tests; assert that a verification email is sent with a valid signed URL.
- Include tests for:
  - Expired/invalid token flows
  - Single-use enforcement
  - Subscription gating (authorized vs. unauthorized access)
  - Webhook idempotency (if applicable)

---

## What to comment on (checklist)

- [ ] Any auth/verification flow: TTL, single use, invalidation, logging leaks
- [ ] Missing CSRF or input validation on forms/POST endpoints
- [ ] Unhandled mailer exceptions; DSN/secrets in code or logs
- [ ] Subscription checks missing or duplicated; no voter/service centralization
- [ ] Doctrine anti-patterns: N+1, unparameterized queries, missing transactions, missing migrations
- [ ] Controllers doing heavy business logic instead of delegating
- [ ] Unsafe Twig output; missing translation wrappers
- [ ] PHP 8.2 strictness: missing types, dynamic props, lack of `readonly`/`final`
- [ ] Tests absent for critical paths (verification link, replay, subscription access)

---

## Preferred fixes (offer suggestions)

- Replace custom email-link handling with VerifyEmailBundle helpers and a dedicated **EmailVerifier** service.
- Add `CsrfTokenManagerInterface` checks to forms; add validation attributes on DTOs/entities.
- Move logic to services; inject via constructor; add unit tests.
- Introduce/adjust security **voters** for subscription/resource checks.
- Add migrations; parameterize queries; fix N+1 via joins; wrap multi-step writes in transactions.
- Sanitize logs; use env vars; remove secrets from code.


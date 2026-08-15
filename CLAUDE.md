# CLAUDE.md — Books Management Platform

Permanent engineering rules for Claude Code when working on this project.

---

## Technology Stack

- **Laravel 13** / **PHP 8.5** / **FilamentPHP 5** / **Livewire 4**
- **PostgreSQL 18** — source of truth for all application data
- **Laravel Herd** for local PHP/Laravel development
- **Pest** for testing, **Laravel Pint** for formatting, **PHPStan/Larastan** for static analysis
- **GitHub Actions** for CI

Prefer Laravel and Filament native functionality before adding third-party packages. Every new package must solve a concrete requirement.

---

## Architecture

```
Filament UI
    |
    v
Application / Domain Operations
    |
    v
Eloquent Models
    |
    v
PostgreSQL
```

**Filament must NOT become the business/domain layer.** Filament Resources, Pages, Forms, Tables, and Actions orchestrate user interaction. Core business logic must remain reusable independently of Filament — callable from Filament, CLI commands, jobs, tests, and future APIs without duplication.

The application is a **modular monolith**. Module boundaries must represent meaningful business capabilities. Do not create modules for directory aesthetics. Do not introduce microservices unless explicitly approved.

---

## Critical Domain Rule: Book ≠ BookCopy

- **Book** — bibliographic/title information (title, ISBN, authors, publisher, edition, language, categories, page count, cover)
- **BookCopy** — individual physical inventory item (barcode, book_id, acquisition date/cost, shelf, location, condition, status)

One Book has many BookCopies. A Loan operates against a BookCopy. **Never merge these concepts.**

---

## Local Development

```
Browser → Laravel Herd → Laravel + Filament → 127.0.0.1:<port> → PostgreSQL Docker Container
```

- PHP runs through Laravel Herd on the host
- Composer, Artisan, and Node/NPM commands run on the host
- PostgreSQL runs in a local Docker container exposing its port to the host
- Laravel connects via `.env` values

**Do not introduce:** Laravel Sail, Dockerized PHP, Dockerized Nginx, or a Dockerized Laravel application — unless explicitly requested. Docker is acceptable for supporting infrastructure (e.g., PostgreSQL).

---

## Environment & Secrets

Database connection lives in `.env`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=<database_name>
DB_USERNAME=<database_user>
DB_PASSWORD=<database_password>
```

- Never overwrite `.env` database credentials unless explicitly instructed
- Never commit `.env`
- Keep `.env.example` updated with safe placeholder values
- Never place real credentials in source code, CLAUDE.md, migrations, tests, factories, seeders, documentation, or committed configuration

---

## Engineering Priorities

Optimize decisions in this order:

1. **Correctness**
2. **Simplicity**
3. **Maintainability**
4. **Security**
5. **Performance**
6. **Scalability**

Do not optimize for architectural sophistication.

---

## CRUD vs Business Operations

This distinction is **mandatory**.

**CRUD candidates** — Create Book, Update Book Metadata, Create Author, Manage Publisher, Create Category, Register Member, Register BookCopy.

**Business operations** — Borrow Book, Return Book, Reserve Book, Cancel Reservation, Allocate Reserved Copy, Mark Book Lost, Mark Book Damaged, Waive Fine, Suspend Member.

Business operations must **NOT** be implemented as arbitrary field edits. Prefer explicit Filament Actions or custom Pages. For example, a LoanResource should offer "Return Book" and "Waive Fine" actions — not an unrestricted Edit form over loan fields.

---

## Filament Abstraction Guide

Before implementing a UI requirement, choose the correct abstraction:

| Need | Abstraction |
|---|---|
| Normal entity management | Filament Resource |
| Managing child relationship | Relation Manager |
| Business operation | Filament Action + Application Action/Service |
| Multi-step workflow | Custom Filament Page |
| Aggregate information | Widget |

Do not force every requirement into a Resource. Do not automatically create a Resource for every model.

---

## Business Logic Placement

Preferred flow:

```
Filament Action → BorrowBook Action/Service → Domain Validation → Database Transaction → State Changes
```

UI callbacks should coordinate UI behavior. Business rules belong in reusable application/domain operations. Do **NOT** hide critical business rules inside Filament Resource callbacks, Table callbacks, Form callbacks, Livewire lifecycle methods, or Visibility callbacks.

---

## Filament Resources

Use Resources for entities that genuinely need management screens. Likely Resources: BookResource, AuthorResource, PublisherResource, CategoryResource, BookCopyResource, MemberResource.

Entities like Loans, Reservations, Fines, Users, and AuditLogs may be better represented using custom Pages, Tables, or workflow Actions instead of unrestricted CRUD. Evaluate carefully.

---

## Relation Managers

Use only where managing a related entity directly from its parent improves workflow. For historical/transactional data, read-only tables are safer than inline editing. Do not automatically create Relation Managers for every relationship.

---

## Filament Actions

Actions should: Authorize → Validate → Call Business Operation → Display Result/Notification.

Destructive or sensitive Actions require confirmation. Do not embed the entire transactional workflow inside the UI Action when it belongs in the application/domain layer.

---

## Filament Pages

Use custom Pages when a workflow does not naturally fit Resource CRUD — e.g., Circulation Desk, Borrow Book, Return Book, Reservation Queue, Overdue Loans, Inventory Dashboard, Reports.

---

## Dashboard & Widgets

Use Widgets only when they provide operational value. Queries backing widgets must remain efficient. Do not add decorative dashboards.

---

## Navigation

Organize by user workflow and business capability (Dashboard, Catalogue, Inventory, Circulation, Membership, Finance, Administration, Reports, Audit). Do not expose pages users are unauthorized to access.

---

## Panel Strategy

Start with the smallest sensible number of Filament panels — initially evaluate a single admin panel. Do not create multiple panels merely because Filament supports them. Use Laravel authorization (Policies/Gates) to control functionality by role. If Members later require a materially different experience, evaluate a separate panel vs. a Laravel/Livewire frontend vs. a separate frontend — do not prematurely maintain several panel architectures.

---

## Authorization

Use Laravel Policies and Gates as the primary mechanism. Hiding UI elements is **not** sufficient — backend authorization must prevent unauthorized execution. Avoid scattered `$user->role === 'admin'` checks; use policies/capabilities.

For each Resource, determine who can view, list, create, update, delete, restore, and execute custom actions. Transactional records should generally have stricter modification permissions than catalogue records.

---

## PostgreSQL

Use appropriately: primary keys, foreign keys, unique constraints, check constraints, indexes, composite indexes, partial indexes, transactions, and locking. Do not rely only on Filament Form validation to protect data integrity.

---

## Transactions & Concurrency

Important business workflows must use database transactions. Always consider race conditions — do not rely on Filament button state or frontend checks. Use PostgreSQL locking and atomic behavior for concurrent operations (e.g., two users borrowing the same BookCopy simultaneously).

---

## Search

Prefer PostgreSQL capabilities before adding external search:

1. Indexed exact queries
2. ILIKE
3. PostgreSQL Full Text Search
4. pg_trgm
5. External Search Engine (only when justified)

Do not introduce Elasticsearch or OpenSearch for simple catalogue search.

---

## Audit

Audit important actions (book created/deleted, BookCopy retired/lost, loan created/returned, fine waived, member suspended, role changed, reservation overridden). Logs should contain: actor, action, target type, target ID, timestamp, relevant metadata. Never log passwords, tokens, or unnecessary sensitive information.

---

## Events & Queues

Use domain events only when they have meaningful business semantics (BookBorrowed, BookReturned, etc.) — not for every model update.

Queues may be used for email, SMS, notifications, large reports, and slow external integrations. Core lending/database correctness must **never** depend on successful asynchronous queue execution. Do not introduce Redis until a requirement justifies it.

---

## Filament Notifications

Use for UI results (success/failure feedback). Notifications must not replace validation or error handling.

---

## Filament Plugins

Avoid installing third-party plugins by default. Before adding one: check Filament native support → check Laravel native support → verify compatibility → inspect maintenance → evaluate security → evaluate long-term ownership cost. Do **NOT** automatically install roles/permissions, media, audit, or similar plugins without evaluating the requirement.

---

## Forms, Tables, Performance

**Forms:** Use appropriate field types, validation, conditional visibility, relationship fields, searchable selects, fieldsets/sections. Do not create unnecessarily complicated reactive forms. Business invariants must not rely solely on form validation.

**Tables:** Support useful operational workflows with search, filters, sorts. Avoid loading unnecessary relationships. Prevent N+1 queries. Paginate large tables.

**Performance:** Watch for N+1 queries, eager-loading problems, expensive table columns, unbounded relations, expensive dashboard widgets, unnecessary reactive form queries, and `options()` queries loading entire tables. Use searchable relationship fields or targeted queries for large datasets.

---

## Testing (Pest)

Test both domain/application behavior and Filament behavior.

**Domain tests:** Borrow eligible BookCopy, reject unavailable BookCopy, reject suspended Member, reject exceeded borrowing limit, return active Loan, reject duplicate return, reservation allocation, fine calculation, concurrent last-copy allocation.

**Filament tests:** Resource listing, creation, editing, form validation, table filters, search, authorization, Actions, custom Pages, visibility rules.

Test business outcomes — not just that pages render. Do not claim tests passed unless they actually ran successfully.

---

## Code Quality

```bash
./vendor/bin/pint          # formatting
./vendor/bin/phpstan       # static analysis (or larastan)
```

Do not suppress static-analysis failures without understanding them.

---

## Implementation Workflow

For every feature:

1. Understand requirement
2. Inspect repository (existing Resources, Pages, Models, Migrations, Tests)
3. Identify business rule
4. Choose correct Filament abstraction
5. Check authorization
6. Check database integrity
7. Check transactions/concurrency
8. Add/update tests
9. Implement smallest correct change
10. Run tests
11. Run Pint / static analysis
12. Review diff

---

## Plan Before Large Changes

Before significant changes (new module, several tables, new panel, auth/permissions, lending, reservations, payments, search infrastructure, external integrations, major plugin, architectural refactoring), first provide: intended behavior, domain impact, Filament components required, database changes, authorization impact, transaction/concurrency impact, tests, risks.

Do not immediately generate dozens of files.

---

## Challenge Poor Architecture

Do not blindly implement a request if it violates a business invariant, weakens security, creates a concurrency problem, exposes transactional data to unsafe CRUD, tightly couples core business rules to Filament, introduces unnecessary plugins/architecture, or contradicts an approved ADR. Explain: Problem → Consequence → Recommended Alternative.

---

## Avoid Over-Engineering

Do not introduce BaseResource, BaseService, BaseRepository, GenericRepository, GenericCrudService, ResourceManager, FormManager, ActionManager, or similar abstractions unless there is demonstrated repeated complexity that warrants them. Do not build an internal framework on top of Filament. Use Filament as intended.

---

## Definition of Done

A feature is not complete until applicable items are satisfied:

- [ ] Requirement understood
- [ ] Existing implementation inspected
- [ ] Correct Filament abstraction selected
- [ ] Business rules implemented outside UI when appropriate
- [ ] Validation implemented
- [ ] Authorization enforced
- [ ] Database integrity protected
- [ ] Transactions considered
- [ ] Concurrency considered
- [ ] Tests added/updated
- [ ] Filament behavior tested
- [ ] Relevant tests executed successfully
- [ ] Pint executed
- [ ] Static analysis executed where configured
- [ ] No secrets introduced
- [ ] Documentation updated where necessary
- [ ] Diff reviewed for unrelated changes

---

## Task Completion Report

After an implementation task, report:

1. What changed
2. Filament Resources / Pages / Actions affected
3. Business/application classes affected
4. Database changes
5. Migrations added
6. Tests added/updated
7. Commands/tests actually executed
8. Remaining risks or follow-up work

---

## Claude Code Behaviour

- Inspect before editing
- Read existing Filament Resources before creating new ones
- Reuse existing conventions
- Prefer native Filament components and Laravel-native functionality
- Keep business logic outside Filament UI classes when appropriate
- Do not create Resources for every model automatically
- Do not expose transactional entities to unrestricted CRUD
- Use explicit Actions for business operations
- Use custom Pages for complex workflows
- Use Policies for authorization
- Consider PostgreSQL concurrency for inventory operations
- Do not introduce unnecessary plugins, microservices, Redis, or Elasticsearch/OpenSearch without justification
- Do not Dockerize Laravel locally or introduce Laravel Sail
- Use Laravel Herd locally; PostgreSQL runs in Docker
- Read PostgreSQL connection info from `.env`; never overwrite `.env` credentials without explicit instruction
- Make the smallest coherent change
- Do not invent requirements
- State important assumptions
- Do not silently change database semantics
- Do not silently remove functionality

---

## Documentation Structure

```
CLAUDE.md                          → Stable engineering rules (this file)
docs/architecture/PLAN.md          → Architecture, domain design, database design, roadmap
docs/architecture/adr/             → Architecture Decision Records
```

Do not duplicate large amounts of information between these. CLAUDE.md contains rules; PLAN.md contains plans; ADRs contain decisions.
# AGENTS.md — laravel-ddd-boilerplate

Backend-only API boilerplate in a modular DDD structure: auth (register, login, Google login, password reset, refresh tokens), roles and permissions, catalog, orders, and DOKU payments (Virtual Account and QRIS).

## How to work

1. **Think before coding.** State your assumptions. If there are several interpretations, name them instead of picking one silently. Ask only when the answer cannot be found in the code; if it can be inferred, proceed.
2. **Simplicity first.** Write the minimum code that solves the request. No features, abstractions, or configuration that were not asked for. If 200 lines could be 50, rewrite it.
3. **Surgical changes.** Touch only what the task needs. Don't "improve" adjacent code, comments, or formatting. Match the existing style. If you notice unrelated dead code, mention it; don't delete it. Remove only the imports/variables your own change made unused.
4. **Goal-driven execution.** Define a check for "done": for a bug, write a test that reproduces it, then make it pass. For multi-step work, state a short plan as `step -> verify: check`. If you cannot run the tests, say so; never claim they passed.

## Code structure

- Use Laravel's own tools first: Form Requests (validation), Policies (authorization), Eloquent (data access), the service container (dependencies). Don't build replacement layers; there is no repository layer, so don't add one.
- Each business area is a module in `app/Modules/<Module>/` (Auth, Catalog, Order, Payment), registered in `bootstrap/providers.php`:
  - `Contracts/` and `Events/` — the module's public surface. Other modules may use only these.
  - `Domain/` — models, enums, policies, domain exceptions. No HTTP and no infrastructure.
  - `Application/` — `Actions/` (final, named `*Action`, one use case each), `Data/` (DTOs), `Services/` (implementations of the module's Contracts), `Listeners/`, `Mail/`.
  - `Console/` — artisan commands; the module's service provider registers them and their schedule.
  - `Infrastructure/` — external services behind a Domain interface (Google, DOKU).
  - `Http/Client`, `Http/Backoffice`, `Http/Webhooks` — controllers, requests, resources and `routes.php` per channel. Channels don't share classes. Prefixes: `api/v1`, `api/backoffice/v1` (staff, `backoffice.access` permission), `api/webhooks`.
- API versions live only in the URL prefix (`ModuleServiceProvider`), not in folders; don't add `V1/` folders. Additive changes (new fields, new endpoints) stay in the current version. Only a breaking change gets a new version: add `Http/<Channel>/V2/` with only the changed controllers, requests and resources plus their own routes file under `api/v2`; unchanged endpoints and the Domain and Application layers are not copied.
- Modules must stay movable to their own service in another language (the Go and Rust ports): calls between modules run one way with no cycle (a module calls the `Contracts` of the modules it depends on and hears back only through their messages; `*Permission` enums read by Auth are the one exception); `Contracts` and `Events` hold only plain values (string, int, bool, public ids, ISO-8601 times; no Eloquent, Carbon, Collection); and no transaction spans two modules: never call another module's `Contracts` inside your `DB::transaction`.
- Messages between modules go through the outbox (`app/Shared/Messaging`): a message in `Events/` is a final `Message` with a versioned name (`order.paid.v1`) and a JSON payload; record it with `Outbox::record()` inside the transaction that makes the change; a handler in `Application/Listeners/` implements `MessageHandler`, names itself with `consumer()` as `<module>.<action>` (e.g. `order.mark-paid`, the same name in the Go and Rust ports) and is subscribed in the module's provider with `Outbox::subscribe()`. Handlers run from the queue at least once and are skipped on a repeat (`processed_messages`). A breaking payload change gets a new name (`.v2`), not a new shape.
- `app/Shared/` is the shared kernel every module may use; it knows no module. `Shared/Http` holds the base `Controller`, `ApiResource`, `ApiEnvelope`, `ApiException`, `ApiExceptionRenderer` and `ApiHeaders`; `Shared/Http/Middleware` holds the cross-project middleware (below). `Shared/Infrastructure` holds adapters every module shares (the SMTP2GO mail transport).
- These boundaries are enforced by `tests/Unit/ModuleBoundariesTest.php`. Fix the code, not the rule.
- Put logic in an Action only when it is a real use case or is used in 2+ places; a plain read stays in the controller.
- New interfaces only at module boundaries (`Contracts/`) or at external services, or when there really are multiple implementations.
- Migrations, factories and seeders stay in `database/` (not in modules).
- Follow the patterns already present in the area you are changing. Don't create new base folders or change dependencies without approval.

## API responses

- Every response uses the envelope `{code, success, message, data?, meta?, server_time}`. Return `ApiResource::make(['data' => XResource::make(...)])`, `$this->paginated($query, XResource::class)` for lists (`meta`: `current_page`, `last_page`, `per_page`, `total`), and `ApiResource::make(null)->message(...)` when there is no body. Use `->status(201)` for creates; never `response()->json()` or `noContent()`.
- Errors are rendered once in `ApiExceptionRenderer`: validation errors go under `data`; other errors answer the generic text of their status. To show the client a specific message, translate the domain exception into `ValidationException` or `ApiException` in the controller.
- DOKU webhooks are the exception: they answer in DOKU's own format.
- Messages are Indonesian (`APP_LOCALE=id`): every client-facing text goes through `__()` with a key in `lang/id/*.php` (`api`, `validation`, `enums`, `mail`), and every validated field has a name in `validation.attributes`. `tests/Feature/IndonesianMessagesTest.php` fails on a missing key, an unnamed field or an English literal.
- Middleware (`bootstrap/app.php`): global `SecurityHeaders`, `EnsureTrustedHost` (`APP_TRUSTED_HOSTS`), `EnsureCorsOrigin` (`CORS_ALLOWED_ORIGINS`); `NormalizeInput` on the `api` group, before route binding: ULID route parameters and `id`/`*_id` fields are lowercased (so code compares public ids exactly and never lowercases them itself), and `is_*`/`has_*` fields become booleans. Client and Backoffice channels require the `X-Api-Key` header (`private.api`, `API_KEY`); webhooks don't.
- Routes that need a signed-in user use `AuthMiddleware::ACCESS_TOKEN` (access tokens only; the Auth module registers it). The base controller's `paginated()` owns `page`/`per_page` (1–100, default 15).
- A `POST` that creates money-related records (orders, payments) uses the `idempotency` middleware: the same `Idempotency-Key` replays the stored response with `Idempotent-Replayed: true`.
- IDs: a model the API shows uses `App\Shared\Domain\HasPublicId` (a lowercase ULID `public_id` column, `$table->ulid('public_id')->unique()`). Routes, request fields and resources use only `public_id` (resources output it as `id`); the numeric `id` stays internal for foreign keys and module contracts. A reference to another module's record stores that record's public id next to the foreign key on create (e.g. `order_items.product_public_id`), so no module reads another module's tables to show it.

## This project

- Laravel 13, PHP 8.3+, Sanctum (access and refresh tokens), Socialite, spatie/laravel-permission, Pest. MySQL (local via DBngin; tests use SQLite in memory), Herd: http://laravel-ddd-boilerplate.test
- Tests: `composer test` · Static analysis: `composer analyse` (Larastan level 8; fix findings, no baseline or ignores) · Format: `vendor/bin/pint --dirty --format agent`
- Roles and permissions live in the `Role` enum; `auth:sync-roles` writes them to the database and runs on every deploy (and in the seeder). The super admin holds every permission like an admin; only it may grant or remove the super admin role.
- Background work: the queue delivers module messages and sends mail (e.g. `order.paid.v1` → payment-success email) and the scheduler runs `messages:relay` (every minute, messages a commit could not hand over), `orders:expire` (every minute; `order.expired.v1` makes Catalog release the stock), `payments:check-pending` (every 5 minutes, asks DOKU) and daily prune jobs (incl. outbox and processed messages after 30 days). Both must run in production.
- Catalog changes and role changes are recorded with spatie/laravel-activitylog (`LogsActivity` on models, `activity()` in Actions). Mail can go through SMTP2GO (`MAIL_MAILER=smtp2go`, `SMTP2GO_API_KEY`; HTTP API transport in `app/Shared/Infrastructure/Mail`); files through S3 (`FILESYSTEM_DISK=s3`).
- `.env.example`: Laravel's own keys stay at the top as Laravel ships them; every key this project adds goes below them in a `# ===` section per category.
- Docker: one FrankenPHP image (`Dockerfile`, `docker/`) runs `web`, `worker` or `scheduler` via `docker/entrypoint.sh`; `docker-compose.yml` starts all three. Only `web` migrates (`RUN_MIGRATIONS`).
- Laravel Boost MCP (`laravel-boost`): use `database-schema` before writing queries or migrations, and `search-docs` for docs that match the installed package versions. Skills in `.agents/skills/` (e.g. `laravel-best-practices`, `testing-best-practices`, `socialite-development`); read the relevant one before working in that area.
- Database (production-safe): store enum values in `string()` columns with a PHP backed enum cast and `Rule::enum`, never `->enum()`; index every column a list or job filters or sorts on; add foreign keys for every relation. Money is whole rupiah in unsigned big integers.
- Create files with `php artisan make:* --no-interaction`. PHP: curly braces on every control structure, explicit return and parameter types, TitleCase enum cases, PHPDoc over inline comments.
- Tests: Pest feature tests with factories (and their states) first; run the narrowest set with `php artisan test --compact --filter=...`. Don't delete tests without approval.

## Commits

- Conventional Commits; the summary and body are in Indonesian, the type and scope stay as below: `type(scope): ringkasan`. Types: `feat`, `fix`, `refactor`, `perf`, `test`, `docs`, `chore`, `build`, `ci`. The scope names the feature or area: a module (`auth`, `catalog`, `order`, `payment`) or a shared area (`shared`, `mail`, `docker`, `env`, `deps`).
- Summary as a short imperative phrase (`tambah`, `perbaiki`, `ubah`), lower case, no trailing period, at most ~72 characters, e.g. `feat(payment): tambah cek status pembayaran ke DOKU`.
- A body after a blank line explains why and what changes in behaviour (not a file list); wrap at ~100 characters. Only a trivial change (typo, formatting) may skip it. A breaking API change adds `BREAKING CHANGE: ...` in the footer.
- One commit per logical change; tests, migrations and docs for that change go in the same commit.
- Commit only when asked; never commit `.env`, keys or other secrets.
- No `Co-Authored-By` or other AI attribution trailers; the owner is the only author.

## Presentation PDFs

- Put presentation PDFs in `docs/presentations/`, never in `prd/`, `assets/`, or the repo root.
- File name: `<topic>-<YYYY-MM-DD>.pdf`, topic in lowercase kebab-case in the document's language (e.g. `alur-bisnis-progres-fitur-2026-12-07.pdf`). The date is when the content was current, not the export date.
- A new edition of the same topic replaces the old file (git history keeps old editions). Update its link in `docs/README.md` (or in `docs/presentations/README.md` when the repo keeps that index, linked from `docs/README.md`) in the same commit.

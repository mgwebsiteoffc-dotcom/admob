# QcomOS — Growth OS for Quick-Commerce Brands

A multi-tenant SaaS for Indian D2C / consumer brands selling on quick-commerce — **Blinkit-first** — plus a **superadmin control panel** to run the whole platform, and a **Nakad-style managed reconciliation service** alongside the software.

- **AdPilot** — retail-media automation on Blinkit (official Ads API v1, 25 endpoints, write-safety rules enforced).
- **ReconPilot** — settlement reconciliation, exception triage, claims lifecycle, audit packs.
- **Managed reconciliation service** — our ops pod runs recon for brands (zero-leakage playbook).
- **Superadmin panel** — client lifecycle, plans & entitlements, seats/users, workspaces, invoicing, impersonation with audit, support desk, announcements, jobs/webhooks, feature flags.

## Stack

**Laravel 11 + MySQL 8**, Blade views, Sanctum (tenant API), database queue/session/cache. No build step: views share one hand-rolled design system (`public/css/qcomos.css`).

## Quick start

```bash
composer install
composer dump-autoload --optimize
cp .env.example .env
php artisan key:generate
# configure DB_* for MySQL in .env
php artisan migrate --seed
php artisan serve
```

Seeded logins:

| Role | Email | Password |
|---|---|---|
| Superadmin | `admin@qcomos.in` | value of `QCOMOS_SUPERADMIN_PASSWORD` (default `change-me-now`) |
| Demo client owner (Asha Foods) | `asha@ashafoods.in` | `DemoPass123` |

- Tenant app: `/app` — dashboard, campaigns, automation, reconciliation, reports, team, settings/billing, support.
- Superadmin: `/superadmin` — all-client management.
- API: `/api/v1/campaigns` (Sanctum token, Scale plan+).

## Shared-host deployment notes

- Set the domain's document root to this project's **`public/` directory**, not the repository root. The public marketing homepage is `/`; `/login` is only the sign-in page.
- Deploy the current application files (including `routes/web.php`, `app/Http/Controllers/SiteController.php`, and `resources/views/site/`). After deploying, refresh Composer's generated class map and Laravel's cached routes/config:

```bash
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
php artisan route:list --path=/
```

- If `/` still redirects to `/login`, the hosting account is serving an older release or a different checkout. Confirm its `routes/web.php` maps `/` to `SiteController::home`, and that the domain's document root points to that release's `public/` folder.
- `Database\\Seeders\\DatabaseSeeder` is explicitly registered in Composer's production autoload map. Run `composer dump-autoload --optimize` after pulling this change if the server already has a generated `vendor/composer` map.
- `php artisan migrate --seed` runs the demo seeder as well as creating records; on a real customer database, review `DatabaseSeeder` and `QCOMOS_SUPERADMIN_PASSWORD` before seeding. The normal production migration command is `php artisan migrate --force`.

## Operations

```bash
php artisan queue:work              # jobs: Blinkit sync, metrics, webhooks
php artisan schedule:work           # sync every 15m, metrics 05:30 IST, automation 5m, billing daily
php artisan qcomos:sync-blinkit     # manual full campaign sync
php artisan test                    # feature + unit suite (SQLite in-memory)
```

## Layout

| Path | What it is |
|---|---|
| `app/Http/Controllers/App` | Tenant app controllers |
| `app/Http/Controllers/SuperAdmin` | Client lifecycle, operations, governance |
| `app/Services/Blinkit` | API client with rate limiter, write-safety, per-row errors |
| `app/Services/Tenancy` | TenantManager (context, onboarding transaction, platform stats) |
| `app/Services/Automation` | Shared rule evaluator (manual run + scheduler) |
| `app/Traits/BelongsToOrganization.php` | Global tenant scope on every tenant model |
| `database/migrations` | 5 grouped migrations (tenancy, billing, ads, recon, superadmin) |
| `docs/POD.md` | Product & Opportunity Document |
| `public/prototype/index.html` | The earlier clickable HTML prototype (reference) |
| `reference/` | Blinkit API doc + original console |

## Tenancy & security model

- Every tenant row carries `organization_id`; a global scope constrains all queries.
- `EnsureTenantContext` runs **before** route-model binding, so cross-tenant IDs return 404.
- Superadmins hold no `organization_id`; they bypass scopes explicitly (`withoutGlobalScopes`) and every privileged action writes an `audit_logs` row.
- Impersonation creates an `impersonation_sessions` row (reason, IP, started/ended) and shows a banner with one-click return.
- Blinkit API keys are `Crypt`-encrypted at rest; only last-4 is stored in plain text.
- Each brand supplies its own Blinkit live API address during connection setup. Live addresses are stored on that brand's connection and restricted to HTTPS Blinkit domains; test accounts continue to use the configured sandbox address.

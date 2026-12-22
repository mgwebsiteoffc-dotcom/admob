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
- SalesPilot sales imports are stored in `sales_records`; inventory CSV snapshots are stored in `inventory_snapshots`. Both are scoped by `organization_id` and written transactionally. Run migrations on the same durable MySQL database configured for the app (`php artisan migrate --force`); do not use an ephemeral container filesystem or browser storage for production records. Back up the database using the hosting provider's regular database backup process. Sales “Refresh matching dates” only replaces dates in the uploaded file; destructive full replacement requires owner/admin permission and confirmation. Inventory refresh only replaces snapshot dates present in the uploaded CSV.
- WhatsApp uses Meta's official WhatsApp Business Platform Cloud API directly. In **App → Settings**, a brand admin stores an encrypted Meta system-user access token, WABA ID, phone-number ID, approved utility template name/language, and selected active team recipients. The app verifies that the phone is on the WABA, verifies the approved four-placeholder template, then subscribes the Meta app to the WABA's `messages` webhooks. The daily command sends saved sales and latest inventory using `POST /{PHONE_NUMBER_ID}/messages` at 08:00 in each organization's timezone. Set `META_GRAPH_API_VERSION` to a currently supported Graph API version in the deployment environment; this is intentionally not guessed or hard-coded. Set `META_WHATSAPP_APP_SECRET` and `META_WHATSAPP_VERIFY_TOKEN` there as well. Configure the Meta app webhook callback as `https://YOUR_DOMAIN/api/webhooks/meta/whatsapp`, use the same verify token, and subscribe to the `messages` field. Incoming webhooks are checked with Meta's `X-Hub-Signature-256`; replies are limited to selected active team-member phone numbers and answer saved sales/inventory queries. Ensure Laravel's scheduler is running (the `schedule:work` command above, or the standard cron invoking `php artisan schedule:run` every minute).

## Guided onboarding

Each tenant user and platform superadmin gets the interactive quick tour on first visit after the tour-state migration. The `Guided tour` button in the top bar can replay a page-aware walkthrough at any time. Completion/skip state is stored per user, not in browser local storage.

## Enterprise production-readiness backlog

The core product and tenant-isolation flows are present, but these items still need completion and production validation before positioning the service as fully enterprise-ready:

- **Identity:** add real email verification and password reset flows, replace manually assigned temporary passwords with secure invitations, and evaluate MFA/SSO (SAML/OIDC) and session/device policies. Current registration/team flows mark email as verified without a verification round trip.
- **Billing:** Razorpay checkout, signed capture webhooks, encrypted Superadmin gateway credentials, and payment-backed plan activation are implemented. Live-mode end-to-end payment, refund handling, recurring renewal collection, and production webhook delivery still need verification.
- **Release assurance:** run the full Laravel test/migration suite in CI against supported PHP/MySQL versions and add dependency/security scanning. This sandbox has no PHP runtime, so tests remain unexecuted here.
- **Operations:** configure durable production DB/storage backups with restore drills, queue/scheduler monitoring and alerting, log retention, incident response, and documented tenant data export/deletion procedures.
- **Meta WhatsApp:** set a currently supported Graph API version and app webhook secrets, register the callback, grant the required Meta permissions, and configure each tenant's WABA/token/approved template and opt-in recipients before enabling messages.

## Operations

```bash
php artisan queue:work              # jobs: Blinkit sync, metrics, webhooks
php artisan schedule:work           # sync every 15m, metrics 05:30 IST, automation 5m, billing daily
php artisan qcomos:sync-blinkit     # manual full campaign sync
php artisan qcomos:deploy-check     # migration/table/config health before enabling integrations
php artisan test                    # feature + unit suite (SQLite in-memory)
```

## Razorpay billing & WhatsApp flows

- Configure Razorpay in **Superadmin → Razorpay billing**. Key and webhook secrets are encrypted using the Laravel application key; leave a saved secret blank to retain it. Do not put live credentials in source control or chat.
- Register `https://<your-domain>/api/webhooks/razorpay` for `payment.captured`, `payment.failed`, `subscription.activated`, `subscription.charged`, `subscription.halted`, and `subscription.cancelled`; use the same webhook signing secret in Superadmin. One-time checkout verifies capture server-to-server. Automatic monthly renewal requires a Razorpay monthly plan for each paid QcomOS plan, with the GST-inclusive INR amount, mapped in Superadmin; the mapping is checked before subscription checkout. Unmapped plans retain one-time checkout.
- Apply the new migrations before enabling checkout. Test mode should be exercised with Razorpay test credentials before switching to live mode.
- Superadmins can configure the OpenAI model and API key under **AI assistant**. The key is encrypted at rest and is never displayed again. Customer message text is sent to OpenAI for intent, product, city, and language interpretation only; phone numbers and email addresses are redacted first. Enable the assistant only after reviewing the provider's data-processing terms.
- Tenant admins can build Meta WhatsApp flows from **SalesPilot → WhatsApp flows**, using message-keyword triggers, reply steps, and case-insensitive if/else phrase conditions with separate branch replies. The **Test a flow** panel evaluates a saved flow against sample text without contacting WhatsApp or changing live-run counts. Live run reports show sent, failed, and unanswered/handoff outcomes; daily counters are tenant-scoped. Otherwise, the AI interprets a customer request and QcomOS looks up verified catalog prices or the latest saved inventory availability, replying in English or Hindi. The model does not receive inventory or sales records and cannot invent stock figures. Sales totals and other internal metrics are not exposed to customer numbers. When AI is unavailable, deterministic product/SKU matching remains as a fallback. The tenant must already have an active Meta WhatsApp Cloud API connection.
- This flow builder uses Meta's official WhatsApp Business Platform and remains separate from the scheduled daily team summary and its selected recipients.

## Layout

| Path | What it is |
|---|---|
| `app/Http/Controllers/App` | Tenant app controllers |
| `app/Http/Controllers/SuperAdmin` | Client lifecycle, operations, governance |
| `app/Services/Blinkit` | API client with rate limiter, write-safety, per-row errors |
| `app/Services/Tenancy` | TenantManager (context, onboarding transaction, platform stats) |
| `app/Services/Automation` | Shared rule evaluator (manual run + scheduler) |
| `app/Traits/BelongsToOrganization.php` | Global tenant scope on every tenant model |
| `database/migrations` | Application schema migrations, including tenant billing and WhatsApp automation |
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

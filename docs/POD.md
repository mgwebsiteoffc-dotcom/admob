# POD — QuickCom Growth OS (working name: **AdMob for Q-Com**)
**Product & Opportunity Document · v1.0 · 02 Dec 2026**
**Author:** Founding team · **Status:** For review → then HTML build

> Working names in this doc: **Platform** = the multi-tenant SaaS; **AdPilot** = first product (retail-media / ads automation, starting with Blinkit); **ReconPilot** = the Nakad-style service line (Reconciliation-as-a-Service for Q-com). Final brand TBD.

---

## 0. One-page summary

We are building a **vertical SaaS + managed-service platform for D2C / consumer brands selling on Indian quick-commerce** (Blinkit, Zepto, Instamart, BigBasket Now). We start where we already have an unfair advantage: a working **Blinkit Ads API integration** (Baelish External API v1.0.0, 25 endpoints, 9 groups) and a functional single-brand ads console (`reference/adloop-reference.html`).

The wedge is **AdPilot for Blinkit** — turn a 30-minute, error-prone, multi-screen Blinkit Brand Central workflow into a 30-second, safe, auditable action. Then we expand on two axes:

1. **Horizontally (platforms):** Blinkit → Zepto → Instamart → BigBasket Now (each new platform = new connector, same product surface).
2. **Vertically (products / "multiple product plan"):** AdPilot (ads automation) → ShelfPilot (availability & share-of-search) → PricePilot (pricing/discount) → ReconPilot (**Nakad-style Reconciliation-as-a-Service** for Q-com settlements) → ProfitPilot (ForceSight-style AI finance co-pilot).

The Nakad reference matters because **ad spend is only one line in the Q-com P&L**. Brands lose 2–6% of net revenue to settlement leakage, unreconciled deductions, and untracked promo/claim burn. A **managed reconciliation service** (human ops + software) is a high-trust, high-retention land-and-expand motion and is the single best cross-sell from AdPilot.

**Ask of this POD:** approve the phased plan, the product/packaging architecture, and the build order for the multi-tenant HTML prototype.

---

## 1. The reference models we are combining

| Reference | What they actually sell | What we take from it |
|---|---|---|
| **ForceSight AI** (`forcesight.ai`) | AI finance co-pilot: SKU-level profit, payment recovery, inventory forecasting, natural-language analytics | The **"ask a question → get exact answer + action"** UX, proactive alerts, and SKU-level profit truth across marketplaces + D2C + Q-com |
| **GobbleCube** (`gobblecube.ai`) | "Growth Agent for Brands": root-cause diagnostics across price/visibility/availability, one command centre, 600+ brands, SOC2/ISO positioning, incubator for emerging D2C | The **multi-platform command centre**, goal-driven automation ("set growth goal, agent delivers"), and the **free incubator** as a top-of-funnel for small brands |
| **Nakad** (`nakad.co`) | Reconciliation-as-a-Service + partner communication (MSME/balance confirmation, ledger requests, NDC/NOC) | The **managed-service + software hybrid**, audit-grade accuracy, finance-team buyer, and compliance/control/visibility messaging |
| **Our Blinkit console** (`adloop-reference.html`) | Single-brand Blinkit ads ops: overview, campaigns, 1-click city repeat, keyword/bid automation, watchlist, creatives, collections, reports, API settings | The **proven workflow + API contract knowledge** that becomes AdPilot's v1 feature set |

**Thesis:** Nobody owns the *operations layer* for Q-com brands end-to-end. GobbleCube/ForceSight are analytics/insights-first; Nakad is finance-ops-first; Blinkit's own console is single-platform and manual. We are **action-first and multi-platform**, with a managed-service fallback (Nakad model) for work brands don't want to do themselves.

---

## 2. Problem & opportunity

### 2.1 The Q-com brand's actual day

A brand doing ₹50L–₹50Cr/yr on Blinkit/Zepto/Instamart runs growth through 4–7 disconnected surfaces: each platform's ad console, each platform's seller/brand portal, Excel for reconciliation, WhatsApp/email with KAMs, and Tally/Zoho for accounting. The recurring pain:

1. **Ads are manual and fragile.** A city-level campaign that works must be rebuilt by hand for 15 more cities. Bids are guessed, not suggested. A wrong PATCH can wipe a dayparting schedule (a documented Blinkit API defect).
2. **Budget leaks silently.** Campaigns run out of budget at 2pm in top cities while under-spending in others; no cross-city pacing brain.
3. **Search demand is invisible.** Keyword search volumes, suggested bid bands, and competitor-ish position signals exist in the API but are not operationalised.
4. **Availability & share-of-search are unmeasured.** You can't run ads profitably on out-of-stock SKUs; nobody joins ad data to availability data.
5. **Money is never fully reconciled.** Net settlement = gross sales − commission − logistics − storage − ad deductions − promo funding − GST − penalties ± claims. Most brands reconcile at a summary level, not line-item, and leave 1–3% on the table.
6. **No single source of truth.** Founder asks "what's my true contribution margin per SKU on Blinkit after ads?" → 2-day analyst exercise.

### 2.2 Why now

- Q-commerce is the fastest-growing channel for Indian D2C; brands are shifting trade-marketing budgets from marketplaces to Blinkit/Zepto/Instamart.
- Retail media on these platforms is maturing: **Blinkit now exposes a real external ads API** (Nov 2026 doc) — the exact automation surface we already integrated.
- Incumbents are insight-first, not action-first, and none has a managed reconciliation arm for Q-com.
- AI agents make a natural-language operating layer feasible without a 50-person data team.

### 2.3 Market sizing (bottom-up, India, directional)

| Layer | Assumption | Value |
|---|---|---|
| **Active Q-com brands** | Brands spending ≥ ₹1L/mo on ads across Blinkit+Zepto+Instamart | ~6,000–9,000 today; ~15,000 by 2028 |
| **ICP for SaaS (mid-market D2C)** | ₹2Cr–₹200Cr GMV, 20+ SKUs, in-house growth person | ~1,800–2,500 brands |
| **ICP for managed ReconPilot** | Any brand > ₹50L/mo Q-com GMV needing audit-grade reconciliation | ~2,500–4,000 brands |
| **Blended SaaS ARPA** | ₹35k–₹1.2L/mo by tier (see §9) | — |
| **SAM (SaaS, annual)** | 2,200 × ₹6L avg | **~₹132 Cr ARR** |
| **Managed services SAM** | 1,200 clients × ₹4L avg | **~₹48 Cr/yr** |
| **SOM (36 months)** | 250 SaaS logos + 90 managed | **~₹18–22 Cr ARR** |

These are planning numbers, not claims. They are deliberately conservative and India-only; international Q-com (UAE, SEA) is optional upside.

---

## 3. Target customer & ICP

### 3.1 Beachhead ICP (first 20 customers)
- **Who:** Indian D2C / new-age consumer brands, ₹3–80 Cr annual GMV, 15–300 SKUs.
- **Channel mix:** ≥40% of revenue from Q-com; live on Blinkit, expanding to Zepto/Instamart.
- **Team:** 1 founder/CMO + 1–3 growth/performance people; no data engineering.
- **Trigger events:** new funding, new platform launch, festive season, agency firing, reconciliation dispute, CFO hire.
- **Buyer:** Founder/CMO for AdPilot; **CFO/Finance Controller** for ReconPilot (different buyer — important for packaging).

### 3.2 Personas

| Persona | Job-to-be-done | Product they buy |
|---|---|---|
| **Growth/Performance Marketer** | "Scale what works without 40 hours of console clicking" | AdPilot |
| **Founder / CMO** | "Show me blended ROAS and true margin, and don't let budget leak" | AdPilot + ProfitPilot |
| **Category / E-com Manager** | "Keep SKUs in stock, in the right cities, at the right price" | ShelfPilot / PricePilot |
| **Finance Controller / CFO** | "Close monthly books fast, with zero settlement leakage and audit-ready evidence" | ReconPilot (Nakad-style) |
| **Agency / Q-com enabler** | "Manage 20 brands from one login with guardrails" | Agency tier of every product |

---

## 4. Product architecture — the "multiple product plan"

A single platform, one tenant model, shared connectors, five product modules. A customer can buy **one module** (land) and expand.

```
┌──────────────────────────────────────────────────────────────────────┐
│                     QUICKCOM GROWTH OS (multi-tenant)                 │
│  Identity · Orgs · Workspaces · Roles · Billing · Audit log · API keys │
├──────────────────────────────────────────────────────────────────────┤
│  CONNECTORS  Blinkit(Ads+Seller) │ Zepto │ Instamart │ BigBasket │ Tally/Zoho │ Shopify │ Sheets │
├───────────────┬───────────────┬───────────────┬──────────────────────┤
│  AdPilot      │  ShelfPilot    │  ReconPilot    │  ProfitPilot         │
│  (Blinkit 1st)│  availability  │  (Nakad-style  │  (ForceSight-style   │
│  ads ops &    │  SoS, OOS loss │  managed recon │  AI finance co-pilot)│
│  automation   │  + price/promo │  + comms)      │  NL Q&A + actions    │
├───────────────┴───────────────┴───────────────┴──────────────────────┤
│  Shared intelligence: rules engine · anomaly detection · NL agent · alerting · benchmarks │
└──────────────────────────────────────────────────────────────────────┘
```

### 4.1 AdPilot (Product 1 — build now, Blinkit first)
**Promise:** "Run Blinkit ads in 30 seconds a day, safely."

Feature set derived from the real API and the existing console:

| Module | Capabilities | API surface (Blinkit) |
|---|---|---|
| **Command overview** | Spend/sales/ROAS MTD, live cities, needs-attention queue, pacing vs budget | `POST /campaigns/search`, `GET /campaigns/{id}` |
| **Campaigns** | List/filter/search all types & statuses; bulk stop; bulk re-budget; restart; per-row error surfacing | `/campaigns/search`, `/campaigns`, `/campaigns/stop` |
| **1-click Repeat** | Clone a winning campaign into N cities, budget scaling, bid strategy (suggested/min/keep), batched 10/request, dry-run payload, live run log, rate-limit aware | `POST /campaigns`, `GET /config`, suggestions endpoints |
| **Keywords & Bids** | Suggested keywords for products, bid bands (min/max/suggested/min_for_boost), search volume, exact vs smart match, one-click apply, negative keywords | `GET/POST /targeting/suggestions/keywords`, `GET/POST /targeting/suggestions/categories`, `PATCH /campaigns` |
| **Keyword Watchlist** | Track target keywords, alert on band moves / lost coverage, export | suggestions + stored history |
| **Automation** | Rules: ROAS floor, budget pacing, OOS guard, dayparting, auto re-bid to suggested band, auto-pause dead spend; full write audit log | `PATCH /campaigns`, `/stop`, rules engine |
| **Recommendation Ads** | Slot-level bids (retargeting, repeat order, recommendation, next/similar product), brand impression context | `POST /recommendation/bids` |
| **Checkout Spotlight** | Keyterm browser (500/page), product-keyterm relevance check before launch | `GET /targeting/keyterms`, `POST /targeting/keyterms/relevance` |
| **Visual campaigns** | Banner, Shelf (text/image), Stories (product/collection), Brand Spotlight, Listing Spotlight; layout/cohort/base CPM picker; budget suggestion; creative reuse | `GET /targeting/visual/attributes`, `POST /targeting/suggestions/budget`, `GET /targeting/visual/retargeting-options` |
| **Creatives & Assets** | Upload, client-side compression/validation (5MB upload / 400KB field / 200KB story / aspect ratio), creative library, reuse approved creative IDs | `POST /assets` |
| **Collections** | List/create fixed or dynamic brand pages, attach to visual campaigns | `GET/POST /brand-pages`, `GET /brand-pages/{id}` |
| **Reports** | MTD Excel signed link, scheduled exports, in-app report builder | `GET /campaigns/mtd-report` |
| **API & Settings** | Sandbox/production, key vault, rate-limit meter (200 rpm/method+path), sync health, user/role management | auth envelope |

**Safety layer (a differentiator, not a footnote):** because the API has real footguns, AdPilot must enforce: de-duplicated IDs, max 10/batch, never auto-retry writes, verify-after-5xx, preserve `days_of_week`/`timeslots` on every checkout-spotlight PATCH, always send `badge` on LAYOUT story PATCH, surface per-row error maps in human language, and warn when a campaign is `UNDER_REVIEW` (unstoppable) or DRAFT.

### 4.2 ShelfPilot (Product 2 — Q3)
- Availability/OOS tracking per SKU × city; "OOS loss" = estimated lost sales from ads pointing at unavailable SKUs.
- Share-of-search / keyword rank tracking on each platform.
- **AdPilot link:** auto-pause ad groups when hero SKU goes OOS in a city; resume on restock.
- Price & promo monitoring, discount vs competitor, promo burn vs plan.

### 4.3 ReconPilot — the **Nakad-style service** (Product 3 — start selling in parallel, Q2)
**Promise:** "100% accurate, audit-ready Q-com reconciliation — as a service, not another dashboard."

This is a deliberate clone of Nakad's model applied to quick-commerce money flows:

| Nakad module | ReconPilot equivalent for Q-com |
|---|---|
| Reconciliation-as-a-Service | **Settlement reconciliation**: platform payout statements (Blinkit/Zepto/Instamart) vs order-level expected value vs bank credit, line-item matched |
| Partner Communication (MSME/balance confirmation) | **Claim & deduction desk**: auto-raise disputes for short payments, invalid deductions, missing promo funding, GST/TCS/TDS mismatches; ledger/statement requests to platform KAMs |
| Ledger Request | **Brand-side ledger sync**: pull brand's Tally/Zoho/Shopify ledger, match against platform ledger |
| NDC / NOC | **Audit evidence pack**: auditor-format confirmation letters, monthly close file, variance sign-off |
| Benefits (zero leakage, faster close, productivity, visibility) | Same messaging, Q-com flavoured: "recover 1–3% of net revenue", "close in 3 days not 15", "free your finance team" |

**Delivery model (Nakad's key insight):** software + trained human ops. The client sees a clean portal; our ops team does matching, exception handling, and claim follow-up. Pricing is retainer + optional % of recovered leakage. This creates sticky, high-trust, CFO-level relationships and a natural cross-sell path into AdPilot/ProfitPilot.

**Data inputs:** platform settlement/payout reports, ad invoices & deduction reports (Blinkit MTD report + ad billing), order/returns data, brand ledger (Tally/Zoho/CSV), bank statement. **Output:** matched ledger, exception queue, claim tracker, recovery ledger, monthly audit pack.

### 4.4 ProfitPilot (Product 4 — Q4, ForceSight-style)
- **AI finance co-pilot:** "Why did Blinkit contribution margin drop in week 3?" → SKU-level bridge (price, discount, commission, ad spend, returns, OOS, penalties).
- **Payment recovery:** auto-detect overcharges/leakage (shares ReconPilot's engine) and file claims.
- **Inventory planning:** demand forecast by SKU × city, restock recommendations, working-capital view.
- Natural-language → custom view → action (e.g., "pause all campaigns with ROAS < 1.2 and spend > ₹20k this week" → drafts the AdPilot action for approval).

### 4.5 Why this product order (feasibility-driven)
1. **AdPilot** — integration already exists; fastest to revenue; daily-use product; creates the data exhaust (spend, SKU, city) that powers everything else.
2. **ReconPilot** — can be sold *now* with human ops before deep software; high willingness-to-pay; no platform API dependency for v1 (reports/CSV first); CFO buyer diversifies revenue.
3. **ShelfPilot** — needs scraping/availability data partnerships; builds on AdPilot's SKU/city model.
4. **ProfitPilot** — needs all upstream data; best as the AI layer once data is unified.

---

## 5. Competitive landscape & moat

| Player | Strength | Gap we exploit |
|---|---|---|
| GobbleCube | Multi-platform analytics, 600+ brands, AI agent, enterprise security | Insights-first; not a hands-on ads operator; no managed reconciliation |
| ForceSight | Deep finance AI, payment recovery, NL UX | Finance/accounting-first; not an ad-ops execution tool; no Q-com ad console |
| Nakad | Managed reconciliation, CFO trust, audit workflow | Not Q-com-specific; no commerce/ads data; no growth products |
| Platform-native consoles (Blinkit Brand Central etc.) | Source of truth, free | Single-platform, manual, no automation, no cross-platform truth |
| Agencies | Relationships, full service | Expensive, opaque, not software-scalable, no audit-grade recon |

**Moat (in order of defensibility):**
1. **Connector depth + safety layer** for each Q-com platform's ads/seller APIs (hard-won, documented footguns solved).
2. **Unified Q-com data model** (SKU × city × day × platform × spend × settlement) — compounds with every customer.
3. **Managed ops playbooks** for claims/reconciliation (Nakad-style operational know-how).
4. **Benchmarks** across brands (anonymised) — "your CPC is 22% above category median".
5. **Workflow lock-in** through automation rules, audit logs, and finance close calendar.

---

## 6. Feasibility assessment

### 6.1 Technical feasibility — HIGH

| Area | Assessment |
|---|---|
| Blinkit Ads integration | **De-risked.** 25 endpoints documented; reference console already models every write path, batching, and error envelope. Sandbox base URL available. |
| Multi-tenant SaaS | Standard: org → workspace → connected platform account → API key vault (KMS), RBAC, audit log, background job queue, per-tenant rate limiter. |
| Rate limits | 200 rpm per API key per method+path; design job queue with token buckets, `Retry-After` handling, read-retry-only policy. Manageable. |
| Async writes | Poll `GET /campaigns/{id}` until out of DRAFT/UNDER_REVIEW; store optimistic state. Documented. |
| Data pipeline | Pull campaign/analytics on schedule (15-min for live, nightly deep), normalise to our model, warehouse (Postgres + columnar later). |
| Creative handling | Client-side compress/validate then `POST /assets`; CDN URLs only. Straightforward. |
| AI/NL layer | LLM over a governed metrics/semantic layer with tool-calling into AdPilot actions (approval-gated). Feasible; cost controlled by caching + small models for routing. |
| Security | SOC 2 Type II / ISO 27001 roadmap (needed for GobbleCube-style enterprise trust); encrypt keys, per-tenant isolation, India data residency preferred. |

### 6.2 Platform / dependency feasibility — MEDIUM (main risk)
- **Blinkit production base URL + key** is issued at onboarding; we must complete partner onboarding. Sandbox is available.
- **Zepto/Instamart** do not (yet) offer equivalent public ads APIs. Mitigation: (a) start with reporting/CSV/email ingestion, (b) use approved partner/agency API access, (c) browser-assist with explicit user consent and strict ToS review, (d) prioritise Blinkit depth until others open. **Do not make the plan depend on scraping.**
- **Seller/settlement data** may be portal-download only initially; ReconPilot is designed to start from CSV/Excel, so it is not blocked.

### 6.3 Business feasibility — HIGH if sequenced
- AdPilot has clear ROI story: hours saved + budget leakage recovered > subscription.
- ReconPilot has CFO-grade ROI: fee < recovered leakage + audit-time saved. Nakad proves the model in India.
- Services-heavy ReconPilot gross margin (~55–65%) is lower than SaaS (~80%+) but creates expansion and data access; we cap services scope and automate matching aggressively.

### 6.4 Key risks & mitigations

| Risk | Severity | Mitigation |
|---|---|---|
| Platform API access revoked / changed | High | Multi-platform strategy; read-only/report ingestion fallback; never auto-retry writes; contract/partner status |
| Write errors cause client loss | High | Approval gates, dry-run, idempotency/verify-after-write, per-row error surfacing, full audit log, rollback playbooks |
| Long sales cycles for CFO product | Med | Sell AdPilot first, cross-sell recon; free "leakage audit" as wedge (like ForceSight's free audit) |
| Services margin drag | Med | Productise matching; tiered ops pods; % of recovery aligns incentives |
| Data security incident | High | KMS, least privilege, tenant isolation, audit, pen-test, SOC2 roadmap, no ad-creative PII |
| Incumbent copies | Med | Speed + connector depth + managed ops + benchmarks |

---

## 7. Go-to-market

### 7.1 Wedge offers
1. **Free Blinkit Ads Audit** (self-serve, read-only key): 7-day leakage/waste report — dead spend, OOS-targeted SKUs, missed suggested keywords, budget pacing gaps. (ForceSight's "free audit" + GobbleCube's "what's hurting my sales?")
2. **Free Q-com Leakage Audit** (ReconPilot): upload last 2 settlements + bank credit → we return a recovered-amount estimate in 72 hours. Land the CFO.
3. **GC-style Incubator:** free AdPilot Starter for early-stage D2C brands (<₹1Cr GMV) → pipeline + benchmarks + goodwill.

### 7.2 Channels
- Founder-led sales to 20 design partners (warm D2C network, Q-com enablers/agencies).
- Agency/enabler partnerships (they manage many brands → Agency tier).
- Content: "Q-com Growth Playbook" (GobbleCube does this well), teardown posts, benchmark reports.
- Communities: D2C Twitter/X, LinkedIn, Inc42/Indian Startup media, Q-com seller groups.
- Platform co-marketing once partner status achieved.

### 7.3 Sales motion
- **Land:** one module, one platform (Blinkit), one brand. 14-day trial / free audit → paid.
- **Expand:** add platforms → add modules → add brands/agency seats → managed ReconPilot retainer.
- **Retention:** automation rules + finance close calendar + monthly recovered-leakage report = high switching cost.

---

## 8. Packaging & pricing (hypothesis to test)

| Plan | For | Includes | Price (INR/mo) |
|---|---|---|---|
| **Incubator** | <₹1Cr GMV, early D2C | AdPilot Starter: 1 platform, 1 brand, 2 seats, read-only insights + manual actions | Free |
| **AdPilot Growth** | Scaling D2C | All AdPilot automation, 1 platform, 1 brand, 5 seats, alerts, reports | ₹24,999 |
| **AdPilot Scale** | Multi-platform brands | AdPilot + ShelfPilot, 3 platforms, 3 brands, 15 seats, rules, API, benchmarks | ₹59,999 |
| **Agency** | Enablers / agencies | Multi-brand workspaces, guardrails, white-label reports, unlimited seats | ₹99,999 + per brand |
| **ReconPilot Managed** | CFO / finance teams | Monthly reconciliation, claim desk, audit pack, 1 platform | ₹35,000–₹1,50,000 by GMV + optional 8–12% of recovery |
| **ProfitPilot AI** | Founder / CFO | NL co-pilot, profit bridge, forecasting, payment recovery | ₹39,999 add-on |
| **Enterprise** | Large consumer cos | SSO, custom DPA, dedicated ops, SLA, data residency | Custom |

Pricing metric guardrail: platform subscription + usage (ad spend under management, capped) + per-brand workspace. Keep it simple for v1: flat tiers.

---

## 9. Roadmap

| Phase | Timeline | Deliverables |
|---|---|---|
| **0. Prototype** | Now | POD + multi-tenant HTML prototype (this repo) covering auth/org, product switcher, AdPilot (Blinkit), ReconPilot portal, ProfitPilot teaser, billing/plans, settings |
| **1. Blinkit MVP** | Weeks 1–8 | Real sandbox integration, read-only audit, campaigns + repeat + keywords, key vault, 5 design partners |
| **2. AdPilot GA + ReconPilot pilot** | Weeks 9–16 | Automation rules, visual campaigns, reports; ReconPilot manual+CSV service for 3 paid pilots; billing |
| **3. Multi-tenant + Zepto ingestion** | Months 5–6 | Org/RBAC/agency tier, Zepto report ingestion, cross-platform overview, SOC2 kickoff |
| **4. ShelfPilot + ProfitPilot beta** | Months 7–9 | Availability/SoS, AI co-pilot over unified data, claim automation |
| **5. Scale** | Months 10–12 | Instamart/BigBasket connectors, benchmarks, enterprise tier, 100+ logos |

---

## 10. What we are building in this repo (prototype scope)

The HTML prototype is a **clickable, multi-tenant SaaS shell** (single self-contained file, no build step) that demonstrates the multiple-product plan:

1. **Marketing / pricing / login** entry (SaaS feel, not an internal tool).
2. **Org + workspace + product switcher** (AdPilot / ShelfPilot / ReconPilot / ProfitPilot).
3. **AdPilot — Blinkit** (deep, from the reference console): Overview, Campaigns, 1-click Repeat, Keywords & Bids, Watchlist, Automation, Creatives, Collections, Reports, API & Settings.
4. **ReconPilot** (Nakad-style): reconciliation dashboard, settlement matching, exceptions/claims, partner communication, audit pack, service plan.
5. **ShelfPilot & ProfitPilot**: credible preview screens using shared data.
6. **Platform admin**: plans/billing, team/roles, connected platforms, usage/rate limits, audit log.
7. **Feasibility/roadmap page** inside the product (so stakeholders see the plan).

It will use realistic seeded data (not a backend), but every action maps to a real Blinkit endpoint from the reference PDF so the prototype doubles as an engineering spec.

---

## 11. Decisions needed from you

1. **Brand/name** — keep "AdMob/AdLoop", or choose a new platform name (e.g., QuickCom Growth OS)?
2. **First product depth** — confirm AdPilot/Blinkit is the deep module; others as previews.
3. **ReconPilot timing** — sell manually in parallel now, or after AdPilot GA?
4. **Pricing** — validate the tier numbers above against 5 design partners.
5. **Platform access** — do you already have Blinkit production onboarding / a sandbox key, and any Zepto/Instamart partner contact?

---

### Appendix A — Blinkit API facts that shape the product
- 25 endpoints / 9 groups; `x-api-key`; 200 rpm per method+path; dates `MM/DD/YYYY` IST.
- 9 campaign types: PRODUCT_LISTING, PRODUCT_RECOMMENDATION, PRODUCT_INJECTION_DIY, BRAND_BOOSTER, BANNER_DIY, SHELF_DIY, STORY_DIY, BRAND_SPOTLIGHT_DIY, BANNER_LISTING.
- Lifecycle: DRAFT → SCHEDULED → ACTIVE; visual: UNDER_REVIEW → SCHEDULED → ACTIVE; terminal STOPPED/COMPLETED/INVALID; ON_HOLD for pacing/dayparting.
- Bulk writes 1–10; per-row errors in `data`; 409 with `Retry-After:5` during background work; never auto-retry writes; verify after 5xx/timeout.
- Images: upload ≤5MB, campaign field ≤400KB (200KB story, 1MB preview), only URLs from `POST /assets`.
- Known defects to engineer around: checkout-spotlight PATCH clears omitted schedules; LAYOUT story PATCH needs `badge`; recommendation product changes should be sent alone; `campaign_types: []` means all types; repeated IDs fail the request.

### Appendix B — Reference files in this repo
- `reference/Blinkit Ads API (Baelish External API v1.0.0) — Developer Reference.pdf` — source API doc (45 pages).
- `reference/blinkit-ads-api.txt` — extracted text of the above.
- `reference/adloop-reference.html` — the original single-brand Blinkit console (design + workflow reference).
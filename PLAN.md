# PLAN.md — NXP Laravel Developer Assignment (HSL Labs)

**Goal**  
Deliver a clear architecture and one end-to-end vertical slice demonstrating code quality and thinking. Chosen slice: **Option B – Monthly Renewal** (Create Invoice → mock Payment → decrement Inventory → update next renewal → email).

**Scope & Understanding**  
HSL manufactures supplements distributed via **Licensed Providers** (plastic surgeons). Providers manage stock, patients, and monthly renewals that start ~10 days pre-surgery and run 4–12 months post-surgery. Dashboard needs (now/minimal): inventory tracking, patient subscriptions, renewals, billing snapshot. Future: wholesale purchasing, richer analytics, staff workflows.

**Assumptions**  
- Single-tenant app for the demo (provider-scoped data).  
- Monetary fields stored as integer cents; enums for statuses.  
- Email is queued; payment is mocked.  
- Minimal UI (Blade, no Vite) is acceptable.

**What I’m Building**  
- **Data**: Providers, Patients, Products, Inventory (+ Movements), Subscriptions, Invoices, Payments.  
- **Renewal Slice**: `POST /api/v1/renewals` + protected demo UI `/demo` with “Renew” button.  
- **Architecture**: Thin Controllers + Form Request → DTO → **Action** (transactional) → Event/Job.  
- **Auth/Policy**: Provider owner or active staff can renew.  
- **Tests**: Happy path + failure (insufficient stock), policy checks, repo binding check.

**Questions I’d Ask**  
- Pricing/discount rules and tax regimes?  
- Multi-provider tenancy vs single-tenant per deployment?  
- Real payment gateway choice and reconcile needs?  
- Email templates + deliverability (SES/Sendgrid)?  
- Inventory at provider vs location granularity (fulfilled here as location aware)?

**Timeline (illustrative, 6–8 hours)**  
1) Setup (Docker, Laravel 12, PG)  
2) Migrations + Enums + Factories  
3) Seed demo data  
4) Renewal Action (transactional + inventory lock)  
5) Job/Event + Policy + Demo UI  
6) Tests + Docs (README, Architecture, Plan)

**Tooling**  
Laravel 12 (PHP 8.3), PostgreSQL 16, Redis (queues), Docker; Blade views (no Vite); PHPUnit tests.

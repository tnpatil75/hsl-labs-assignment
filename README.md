# HSL Labs — Provider Platform  
**Option B: Monthly Renewal (NXP Assignment)**  
Laravel 12 + PostgreSQL + Docker implementation for automated subscription renewals, including invoice creation, payment, inventory deduction, and renewal scheduling.

---

## Quick Start (for Reviewers)

> No local PHP or Composer setup required. Everything runs inside Docker.

### Environment Setup

Before running the containers for the first time, copy the example environment file:

```bash
docker compose exec app bash -lc "cp .env.example .env"
```

> The `.env.example` file already contains the correct configuration for Docker  
> (PostgreSQL, Redis, and default credentials). No manual edits are needed.

Then generate the Laravel application key:

```bash
docker compose exec app bash -lc "php artisan key:generate"
```

You can now proceed with migrations and seeding as described below.

```bash
# 1. Start all containers
docker compose up -d

# 2. Install dependencies (if needed)
docker compose exec app bash -lc "composer install -o"

# 3. Run migrations and seed demo data
docker compose exec app bash -lc "php artisan migrate:fresh --seed"

# 4. Access the app in browser
http://localhost/ or http://localhost/readme
```

---

## Demo Login

Use the following credentials to log in as a provider:

**Email:** `provider@example.com`  
**Password:** `password`

---

## Application URLs

- **Login:** `/login` — Authentication page  
- **Dashboard:** `/demo` — Provider dashboard with subscriptions, inventory, and invoices  
- **Renew Subscription:** `/demo/renew/{subscription}` — Trigger renewal manually  

---

## API Endpoint

```
POST /api/v1/renewals
Content-Type: application/json
{
  "subscription_id": "<uuid or numeric id>"
}
```

**Response:** JSON invoice summary  
**Authorization:** Only provider owner or assigned staff can renew.

---

## Running Tests

```bash
# 1. Recreate the testing database
docker compose exec pgsql bash -lc "psql -U db_master_hslLabs -d postgres -c 'DROP DATABASE IF EXISTS testing;'"
docker compose exec pgsql bash -lc "psql -U db_master_hslLabs -d postgres -c 'CREATE DATABASE testing;'"

# 2. Generate key for testing environment
docker compose exec app bash -lc "php artisan key:generate --env=testing --force"

# 3. Run all feature and unit tests
docker compose exec app bash -lc "php artisan test"
```

All critical tests (ProcessRenewalActionTest, SubscriptionRenewalTest, SubscriptionPolicyTest) pass successfully.

---

## Maintenance Commands

```bash
# Clear and optimize caches
docker compose exec app bash -lc "php artisan optimize:clear"

# Re-run only the demo seeder
docker compose exec app bash -lc "php artisan db:seed --class=DemoSeeder"

# Inspect provider or subscription data via Tinker
docker compose exec app bash -lc "php artisan tinker --execute='App\\Models\\Provider::all()'"
```

---

## Tech Stack

- Laravel 12 (PHP 8.3)
- PostgreSQL 16
- Redis (queues)
- Docker Compose (multi-container orchestration)
- PsySH + Tinker (runtime inspection)
- PHPUnit (feature and unit tests)

---

## Summary

This assignment demonstrates:

- Clean, layered architecture (Actions, DTOs, Policies, Repositories)
- Transaction-safe renewal flow (invoice, payment, inventory, notifications)
- Dockerized reproducibility without manual setup
- Passing unit and feature tests
- Proper seeding and environment isolation for review


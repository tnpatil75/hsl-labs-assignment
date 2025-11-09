# ARCHITECTURE.md — NXP Laravel Developer Assignment (HSL Labs)

## 1. Overview
This architecture follows Laravel 12 conventions with **Domain + Action + Policy** layering. It delivers Option B (Monthly Renewal) as a vertical slice, touching database, application, and UI layers end-to-end.

## 2. High-Level Components
- **Frontend/UI:** Blade templates for `/login` and `/demo` (dashboard + renew button).
- **Backend Core:**
  - Controllers (thin)
  - Form Requests (validation)
  - DTOs (data contracts)
  - Actions (business transactions)
  - Events + Jobs (async processing)
  - Policies (authorization)
- **Data Layer:** Eloquent models + PostgreSQL schemas with enums, UUIDs, soft deletes, and referential integrity.

## 3. Core Models and Relations
- **User**: can be provider, staff, or patient (role field).
- **Provider**: owns inventory, staff, patients, and subscriptions.
- **Patient**: belongs to user and provider.
- **StaffAssignment**: links users to providers (and optionally locations).
- **Product**: belongs to provider.
- **Inventory**: product stock with provider/location reference.
- **InventoryMovement**: audit trail for stock adjustments.
- **Subscription**: tracks patient’s product cycle (duration, cadence, next_renewal_at).
- **Invoice**: created per renewal (amounts, billing period, status).
- **Payment**: mock record for invoice payment.

## 4. ERD (Updated Schema)

```mermaid
erDiagram
    User ||--o{ Patient : hasOne
    User ||--o{ StaffAssignment : assigned
    Provider ||--o{ Patient : serves
    Provider ||--o{ StaffAssignment : employs
    Provider ||--o{ Product : offers
    Provider ||--o{ Subscription : manages
    Provider ||--o{ Invoice : bills
    Provider ||--o{ Payment : processes
    Provider ||--o{ Inventory : owns
    Product ||--o{ Inventory : stocked
    Patient ||--o{ Subscription : subscribes
    Subscription ||--o{ Invoice : billed
    Invoice ||--o{ Payment : paid
    Inventory ||--o{ InventoryMovement : records
    Location ||--o{ Inventory : stores
    Location ||--o{ StaffAssignment : hosts
```

## 5. Key Behaviors
- **ProcessRenewal Action**: orchestrates renewal transaction (invoice → payment → inventory → subscription).
- **SubscriptionPolicy**: only provider owner or assigned active staff can renew.
- **EloquentDashboardMetricsRepository**: read-side repository for dashboard aggregates.
- **DemoController**: minimal dashboard + renew UI.

## 6. Design Principles
- Transactional boundaries at **Action** level.
- **DTOs** decouple HTTP from domain logic.
- **Enums + integer cents** ensure type safety.
- **InventoryMovement** keeps audit trail.
- **HasUuid** trait guarantees UUID generation for all entities.

## 7. Thought Process & Future Slices
**Why Option B first:** It touches inventory, billing, auth, and async jobs, demonstrating cohesive transaction design.

**Next logical features:**
- **Provider onboarding:** capture KYC, tax profile, locations.
- **Patient onboarding:** identity + surgery date wizard.
- **Manufacturer flow:** inbound PO → inventory movement.
- **Payment gateway:** replace mock with actual gateway + webhooks.
- **Analytics:** low-stock alerts, renewal churn, MRR tracking.

**Scaling:** 
- PostgreSQL partitioning (invoices, movements).
- JSONB for flexible metadata.
- Horizon + outbox pattern for async reliability.

## 8. Directory Layout (simplified)
```
app/
 ├── Actions/Billing/ProcessRenewal.php
 ├── Contracts/Repositories/DashboardMetricsRepository.php
 ├── Repositories/Eloquent/EloquentDashboardMetricsRepository.php
 ├── Support/DTOs/RenewSubscriptionDto.php
 ├── Http/Controllers/DemoController.php
 ├── Policies/SubscriptionPolicy.php
 ├── Models/... (User, Provider, Patient, etc.)
database/
 ├── migrations/
 ├── seeders/DemoSeeder.php
 ├── factories/
tests/
 ├── Feature/
 ├── Unit/
```

## 9. Testing Coverage
- **SubscriptionPolicyTest** – auth paths.
- **ProcessRenewalActionTest** – transactional logic.
- **SubscriptionRenewalTest** – happy + failure paths.
- **DemoRenewEndpointTest** – end-to-end.
- **RepositoryBindingTest** – interface binding.

## 10. Summary
A clean, transactional, test-covered Laravel design built around extensibility and correctness.

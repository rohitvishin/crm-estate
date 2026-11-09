# Real Estate CRM

A Laravel-based CRM for managing real-estate projects, unit inventory, bookings, and payment schemes. The application uses organization-scoped records, permission-gated workflows, a project context selector, and a server-rendered Blade interface.

## Contents

- [Technology](#technology)
- [Implemented modules](#implemented-modules)
- [Core workflows and status rules](#core-workflows-and-status-rules)
- [Database overview](#database-overview)
- [Requirements](#requirements)
- [Local installation](#local-installation)
- [Configuration](#configuration)
- [Development commands](#development-commands)
- [HTTP and API routes](#http-and-api-routes)
- [Authorization](#authorization)
- [Implementation notes](#implementation-notes)
- [Tests](#tests)
- [Repository structure](#repository-structure)

## Technology

- PHP 8.3 or later
- Laravel 13
- MySQL or SQLite (the checked-in `.env.example` defaults to SQLite)
- Blade templates and JavaScript
- Tailwind CSS 4 and Vite for frontend assets
- PHPUnit 12 for automated tests

Composer manages PHP dependencies; npm manages the Vite/Tailwind frontend toolchain.

## Implemented modules

These modules have user-facing routes and workflows in the current application:

- **Authentication and authorization** — login/logout, organization context, seeded roles and permissions, and permission-gated routes.
- **Dashboard** — overview metrics, unit inventory breakdown, walk-in counts, and conversion summaries with period, project, and salesperson filters, subject to the viewer's permissions.
- **Walk-ins** — create, list, search/filter, view, edit, soft-delete, detect duplicate prospects, and convert prospects into customer records. Browser and JSON endpoints are available.
- **Projects** — search/list, create/edit, status management, details, towers, floors, unit types, project documents, and the current-project selector.
- **Inventory** — project-scoped unit listing, create/edit, configuration-derived defaults, status and pricing history, filters, and export.
- **Bookings** — create and edit bookings, view applicants and notes, reserve units, calculate pricing, and create installment schedules. Booking creation records the booking as confirmed; any initial payment entries remain pending.
- **Payment schemes** — search/list, create/edit, ordered milestones, active/default controls, project/global scope, and versioning when a scheme already used by a booking is edited.
- **Demand and payment collection** — create demands from eligible booking schedules, record payments against demands or as unallocated advances, issue receipts, update payment schedule status, and view/filter payment history.
- **Documents** — manage project documents and download customer documents subject to permission checks.

The database also contains foundations for broader lead activities, follow-ups, site visits, payment gateway transactions, payment adjustments/reconciliation, receipt lifecycle history, notifications, and generated documents. These areas do not all have complete user-facing workflows yet; use the route list and tests as the source for currently implemented behavior.

## Core workflows and status rules

### Booking and inventory

1. A booking is created against an available unit and an applicable current payment scheme.
2. The booking starts with `booking_status = confirmed`; the unit is set to `reserved`.
3. Optional booking-initial-payment entries are separate records and start as `pending`. Their status does not determine the booking's status.
4. The selected scheme is copied into booking payment schedule rows so later scheme version changes do not rewrite existing bookings.

### Demands, payments, and schedules

1. A demand can be created for an eligible schedule that does not already have a non-cancelled demand.
2. Manually recorded payments are immediately stored as `confirmed` and receive an issued receipt.
3. If the payment is allocated to a demand, its allocation is capped at the demand's remaining principal balance. Any excess remains unallocated.
4. A linked schedule displays `partially_paid` when confirmed allocations are greater than zero but below the demand principal, and `paid` when allocations reach the demand principal. Otherwise it remains `pending`.
5. An advance/unallocated payment has no schedule association and therefore does not change an installment's status.

The booking detail page derives displayed schedule status from confirmed allocations, including allocations created before this status calculation was added. The persisted schedule status is also refreshed when an allocated payment is recorded.

## Database overview

Database structure is maintained with Laravel migrations in `database/migrations`. The main table groups are:

| Area | Tables and purpose |
| --- | --- |
| Organization and authorization | `organizations`, `organization_user`, `roles`, `permissions`, `role_permissions`, `audit_logs` |
| Projects and configuration | `projects`, `user_project_assignments`, `towers`, `floors`, `unit_types`, `project_settings`, `construction_milestones`, `project_documents` |
| Inventory | `units`, `unit_pricing`, `unit_status_history`, `unit_holds`, `parking_spaces`, `unit_amenities` |
| Customers | `customers`, `customer_addresses`, `customer_documents`, `customer_contacts`, `customer_notes` |
| Bookings | `bookings`, `booking_applicants`, `booking_documents`, `booking_cancellations`, `booking_status_history`, `booking_charges`, `booking_payment_schedules`, `booking_initial_payments`, `booking_milestone_events` |
| Payment schemes | `payment_schemes`, `payment_scheme_milestones` |
| Walk-ins and lead foundation | `lead_sources`, `leads`, `lead_activities`, `lead_assignments`, `follow_ups`, `site_visits`, `lead_status_history` |
| Demand collection | `demands`, `demand_items`, `demand_documents`, `demand_status_history` |
| Payment and receipt collection | `payments`, `payment_allocations`, `receipts`, `receipt_documents`, `receipt_status_history` |
| Payment infrastructure foundation | `payment_transactions`, `payment_adjustments`, `payment_reconciliation_records` |
| Notifications and documents | `notification_templates`, `notification_logs`, `document_templates`, `generated_documents` |
| Laravel infrastructure | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |

Most CRM records carry an `organization_id` and are scoped through the application’s configured organization. The project selector stores the selected project in the user session. Database migrations are the source of truth for column definitions and foreign-key behavior.

### SQLite

For a local SQLite database, leave `DB_CONNECTION=sqlite` in `.env`. Laravel uses `database/database.sqlite`; create it if it does not exist:

```bash
touch database/database.sqlite
```

### MySQL

Create a database and user in MySQL, then set the connection in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_estate
DB_USERNAME=root
DB_PASSWORD=your-local-password
```

Use your local credentials and database name. Do not commit `.env` or credentials.

## Requirements

- PHP 8.3+ with the extensions required by Laravel and the selected database driver (including PDO and `pdo_mysql` for MySQL)
- Composer 2
- Node.js and npm
- SQLite or a reachable MySQL server

## Local installation

From the repository root:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure `.env` for SQLite or MySQL as described above. Then run migrations, optionally seed an administrator, and build frontend assets:

```bash
php artisan migrate
php artisan db:seed
npm install
npm run build
```

By default, the seeder creates the organization and the built-in roles and permissions, but **does not create a login user**. To create or prepare an internal user, set these values in `.env` before running `php artisan db:seed`:

```dotenv
CRM_SEED_USER_NAME="CRM Administrator"
CRM_SEED_USER_EMAIL="admin@example.test"
CRM_SEED_USER_PASSWORD="use-a-unique-password-of-at-least-12-characters"
CRM_SEED_USER_ROLE=administrator
```

Supported seed roles are `administrator`, `sales`, and `accounts`. Seeding an existing email updates its name, role, and active status but does not reset that user’s password. Keep the seed password private and do not use example credentials in a deployed environment.

Start the app:

```bash
php artisan serve
```

Open the URL printed by Artisan (typically `http://127.0.0.1:8000`). During frontend development, run Vite in a separate terminal:

```bash
npm run dev
```

## Configuration

Application configuration is provided through `.env`; `.env.example` documents common variables.

- `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_URL` — application identity and runtime.
- `DB_CONNECTION` and the corresponding driver values — database connection. The sample environment defaults to SQLite.
- `CRM_SEED_USER_NAME`, `CRM_SEED_USER_EMAIL`, `CRM_SEED_USER_PASSWORD`, `CRM_SEED_USER_ROLE` — optional internal-user seeding.
- `BOOKING_PAYMENT_TYPES`, `BOOKING_FUNDING_SOURCES`, `BOOKING_STAMP_DUTY_BASIS`, `BOOKING_DISPLAY_COMPONENTS`, `BOOKING_TDS_TREATMENT` — booking form options and pricing configuration.
- Walk-in form options and default lead sources are maintained in `config/walk_ins.php`.
- `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` — Laravel session, cache, and queue backends.
- `FILESYSTEM_DISK` — private/local, public, or configured S3 file storage.

For production, set `APP_DEBUG=false`, use a secret application key, configure secure storage and database credentials, and use deployment-appropriate session, queue, cache, and mail services. Run database migrations as part of deployment.

## Development commands

```bash
php artisan serve            # Start the PHP development server
php artisan migrate          # Apply pending database migrations
php artisan db:seed          # Seed organization, roles, permissions, and optional user
php artisan test             # Run the test suite
vendor/bin/pint --dirty      # Format modified PHP files
npm run dev                  # Run Vite in development mode
npm run build                # Build production frontend assets
```

For focused verification, pass a feature test file to Artisan, for example:

```bash
php artisan test --compact tests/Feature/NewBookingTest.php
php artisan test --compact tests/Feature/WalkInManagementTest.php
```

## HTTP and API routes

Primary browser routes include (`/login` is public; the CRM workflows require authentication):

- `/login` — sign in
- `/dashboard` — operational metrics and conversion overview
- `/walk-ins` — prospect capture and management
- `/projects` — project management and configuration
- `/inventory` — inventory list, filters, and export
- `/bookings` — booking list
- `/bookings/create` — create a booking
- `/bookings/{booking}` and `/bookings/{booking}/edit` — booking details and edits
- `/bookings/{booking}/create-demand` — create a demand for an eligible schedule
- `/bookings/{booking}/record-payment` — record a payment
- `/payments` — searchable/filterable payment history
- `/payment-schemes` — payment scheme management

Authenticated JSON endpoints are under `/api` and include dashboard metrics, walk-in CRUD/conversion, project and unit availability, payment scheme and milestone lookups, channel partners, PAN format verification, booking creation, and eligible-demand previews. Routes are declared in `routes/web.php`; route middleware and controller policies enforce access. Use `php artisan route:list` for the complete current route list.

## Authorization

The database seeder defines `administrator`, `sales`, and `accounts` roles:

- **Administrator** — all seeded permissions.
- **Sales** — dashboard and walk-in workflows (except delete/duplicate override), inventory and project viewing, booking view/create, and payment-scheme viewing.
- **Accounts** — dashboard, booking viewing, payment viewing/management, and payment-scheme viewing.

Important permissions include:

- `projects.view`, `projects.create`, `projects.edit`, `projects.deactivate`
- `projects.towers.manage`, `projects.unit-types.manage`, `projects.documents.manage`
- `inventory.view`, `inventory.manage`
- `bookings.view`, `bookings.create`
- `payment-schemes.view`, `payment-schemes.manage`
- `payments.view`, `payments.manage`
- `walk-ins.view`, `walk-ins.create`, `walk-ins.edit`, `walk-ins.delete`, `walk-ins.convert`, `walk-ins.duplicates.override`

Sensitive customer-document downloads require `customer-documents.view-sensitive`. Some project document actions also perform permission checks in the controller. Adjust role assignments for the organization's operational policy rather than granting permissions broadly.

## Implementation notes

- **Organization context:** `SingleOrganization` resolves the configured organization for the current CRM workflows; the schema includes organization membership relationships for future multi-organization workflows.
- **Project context:** `CurrentProject` reads the selected project from the session, validates it against the organization, and falls back to an active project when needed.
- **Project-scoped inventory:** unit records reference their project and configuration. Area values and default base pricing can come from the selected unit type.
- **Booking lifecycle:** creating a booking sets it to `confirmed` and reserves its unit; initial payment records remain independently `pending`. Booking edits update owner/customer and pricing data without changing that lifecycle status.
- **Booking pricing:** pricing, creation, and updates are handled in services to keep decimal calculations and persistence rules out of the views.
- **Payment scheme validation:** milestone percentages support up to four decimal places and must total exactly 100.0000%.
- **Payment scheme versioning:** editing a scheme already referenced by bookings creates a new current version. Existing bookings keep their original scheme and schedule snapshot.
- **Installment reconciliation:** percentage-based installments are allocated using cumulative rounded targets so the scheduled principal reconciles to the agreement value.
- **Demand and payment status:** demands are linked to individual schedule rows. Confirmed payment allocations determine whether a linked schedule is pending, partially paid, or paid; unallocated advances are not assigned to a schedule automatically.
- **Walk-in conversion:** walk-ins are stored in the lead domain, with duplicate detection, audit history, and conversion to a customer record. Booking creation remains a separate workflow.
- **File handling:** project and customer documents use Laravel filesystem storage and permission checks. Configure a suitable private or cloud disk for deployments.

## Tests

The test suite uses PHPUnit with the in-memory SQLite database configured in `phpunit.xml`, regardless of the developer's local database:

```bash
php artisan test
```

Feature tests cover booking create/edit/list, demands and payment collection, payment history, project and inventory management, payment scheme validation/versioning, walk-in management/conversion, dashboard metrics, authorization, and organization/project scoping. They do not need a local MySQL database.

## Repository structure

```text
app/
  Console/Commands/    Internal user management commands
  Contracts/           Integration contracts
  Http/Controllers/   Browser and API request handlers
  Http/Middleware/    Permission middleware
  Http/Requests/      Request validation and authorization
  Http/Resources/     API resources
  Models/             Eloquent models
  Policies/           Resource authorization policies
  Services/           Booking, demand, payment, dashboard, and scheme workflows
  Support/            Organization/project context and shared domain helpers
database/
  factories/          Model factories
  migrations/         Database schema and permission migrations
  seeders/             Organization, roles, permissions, and optional user
resources/
  css/                 Tailwind entry point and frontend styles
  js/                  Frontend JavaScript entry point
  views/               Blade pages, layouts, and reusable components
routes/
  web.php              Browser and authenticated JSON route definitions
tests/
  Feature/             Request-level and workflow tests
  Unit/                Isolated unit tests
```

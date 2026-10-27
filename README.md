# Real Estate CRM

A Laravel-based CRM for managing real-estate projects, unit inventory, bookings, and payment schemes. The application uses organization-scoped records, permission-gated workflows, a project context selector, and a server-rendered Blade interface.

## Contents

- [Technology](#technology)
- [Implemented modules](#implemented-modules)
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

- **Authentication and access control** — login/logout, organization membership, role-based permissions, and permission-gated routes.
- **Projects** — project listing, search, create/edit, status management, project details, towers, floors, unit configurations, documents, and the current-project selector.
- **Inventory** — project-scoped unit inventory, create/edit, configuration-derived area defaults, status and pricing history, filtering, and export.
- **Bookings** — booking creation and details, applicant/customer data, unit availability, pricing, initial payment, and installment schedule creation.
- **Payment schemes** — searchable and sortable scheme list, create/edit, ordered milestones, active/default controls, and project/global scope.

The schema also includes tables for leads, follow-ups, demands, payments, receipts, notifications, and document templates. These tables provide data foundations; they should not be mistaken for complete user-facing modules unless corresponding routes and workflows are added.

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
| Lead management foundation | `lead_sources`, `leads`, `lead_activities`, `lead_assignments`, `follow_ups`, `site_visits`, `lead_status_history` |
| Demand management foundation | `demands`, `demand_items`, `demand_documents`, `demand_status_history` |
| Payment and receipt foundations | `payments`, `payment_allocations`, `payment_transactions`, `payment_adjustments`, `payment_reconciliation_records`, `receipts`, `receipt_documents`, `receipt_status_history` |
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
- `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` — Laravel session, cache, and queue backends.
- `FILESYSTEM_DISK` — private/local, public, or configured S3 file storage.

For production, set `APP_DEBUG=false`, use a secret application key, configure secure storage and database credentials, and use deployment-appropriate session, queue, cache, and mail services. Run database migrations as part of deployment.

## Development commands

```bash
php artisan serve            # Start the PHP development server
php artisan migrate          # Apply pending database migrations
php artisan db:seed          # Seed organization, roles, permissions, and optional user
php artisan test             # Run the test suite
vendor/bin/pint              # Format PHP files
npm run dev                  # Run Vite in development mode
npm run build                # Build production frontend assets
```

## HTTP and API routes

The primary browser workflows include:

- `/login` — sign in
- `/projects` — project management
- `/inventory` — inventory list, filters, and export
- `/bookings/create` — create a booking
- `/bookings/{booking}` — booking details
- `/payment-schemes` — payment scheme management

Authenticated JSON endpoints are under `/api` and include project/unit availability, unit details, payment scheme and milestone lookups, channel partners, PAN format verification, and booking creation. Routes are declared in `routes/web.php`; permissions are enforced by route middleware. Use `php artisan route:list` for the complete current route list.

## Authorization

The database seeder defines the `administrator`, `sales`, and `accounts` roles and associates permissions with each. Administrators receive management permissions; sales and accounts roles receive narrower workflow access. Important permission groups include:

- `projects.view`, `projects.create`, `projects.edit`, `projects.deactivate`
- `projects.towers.manage`, `projects.unit-types.manage`, `projects.documents.manage`
- `inventory.view`, `inventory.manage`
- `bookings.view`, `bookings.create`
- `payment-schemes.view`, `payment-schemes.manage`
- `payments.view`, `payments.manage`

Sensitive customer-document downloads require the separate `customer-documents.view-sensitive` permission. Adjust role assignments for the organization’s operational policy rather than granting permissions broadly.

## Implementation notes

- **Organization context:** `SingleOrganization` resolves the configured organization for the current CRM workflows; the schema includes organization membership relationships for future multi-organization workflows.
- **Project context:** `CurrentProject` reads the selected project from the session, validates it against the organization, and falls back to an active project when needed.
- **Project-scoped inventory:** unit records reference their project and configuration. Area values and default base pricing can come from the selected unit type.
- **Booking pricing:** pricing and booking creation are handled in services to keep decimal calculations and persistence rules out of the views.
- **Payment scheme validation:** milestone percentages support up to four decimal places and must total exactly 100.0000%.
- **Payment scheme versioning:** editing a scheme already referenced by bookings creates a new current version. Existing bookings keep their original scheme and schedule snapshot.
- **Installment reconciliation:** percentage-based installments are allocated using cumulative rounded targets so the scheduled principal reconciles to the agreement value.
- **File handling:** project and customer documents use Laravel filesystem storage and permission checks. Configure a suitable private or cloud disk for deployments.

## Tests

The test suite uses PHPUnit with an in-memory SQLite database, regardless of the developer’s configured local database:

```bash
php artisan test
```

Feature tests cover booking creation and pricing, project and inventory management, payment scheme validation/versioning, authorization, project scoping, and related workflows. Tests use database refreshes and do not need a local MySQL database.

## Repository structure

```text
app/
  Http/Controllers/   Browser and API request handlers
  Http/Requests/      Request validation and authorization
  Models/             Eloquent models
  Services/           Booking and payment scheme workflows
  Support/            Organization/project context and shared domain helpers
database/
  factories/          Model factories
  migrations/         Database schema and permission migrations
  seeders/             Organization, roles, permissions, and optional user
resources/
  css/                 Tailwind entry point and frontend styles
  js/                  Frontend JavaScript entry point
  views/               Blade pages and shared layouts
routes/
  web.php              Browser and JSON route definitions
tests/
  Feature/             Request-level and workflow tests
  Unit/                Isolated unit tests
```

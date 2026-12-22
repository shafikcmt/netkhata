# NetKhata — ISP billing and line management SaaS

Bangladeshi ISP owners manage customers, bills, payments and line on/off.
The owner of this repo writes in Bengali; reply in Bengali. UI text is Bengali first.

## Stack
- Laravel 13, PHP 8.3+, MySQL 8, Redis (queue, cache), Scheduler
- Inertia + React + TypeScript + Tailwind + shadcn/ui
- RouterOS API over WireGuard; Docker Compose on a VPS
- Flutter app later (web first)

## Panels
1. Super admin: companies, subdomains, subscription plans and fees
2. ISP admin: customers, packages, zones, routers, billing, staff, income/expense reports, SMS
3. Collector: own zone's dues, cash collection, receipts, complaints
4. Customer: bills, online payment, history, package change request, complaints

## Rules that must hold
- Multi-tenant, one database. Every tenant table has `company_id`; every query is scoped by it.
- Money is an integer number of paisa. Never float.
- A line is suspended only when an invoice is unpaid after due date + grace days.
- A line is restored when no overdue invoice remains.
- Never trust a client-side payment "success"; verify with the gateway server-side.
- Gateway money goes to each ISP's own merchant account.
- Router modes: `mikrotik` (automatic), `manual` (staff task list). RADIUS later.
- Router passwords and gateway keys are encrypted at rest. No secrets in git.
- Reserved subdomains: see `app/Domain/Tenancy/Subdomain.php`.

## Data model
companies, users(role, company_id), zones, packages, routers, customers,
invoices (unique customer+period), payments (unique gateway+trx id), expenses,
line_tasks, complaints

## Workflow
One branch per module, tests pass, then merge into `main` and push.

## Progress
- [x] Plan
- [x] Core rules in plain PHP (billing, line control, RouterOS client, subdomain); not yet tried on a real router
- [ ] Laravel 13 + React scaffold (needs access to repo.packagist.org)
- [x] Database design (docs/database.md)
- [x] Line task retry, customer access rules, plan limit (plain PHP)
- [ ] Migrations, tenancy, auth and roles
- [ ] Super admin panel
- [ ] ISP admin panel
- [ ] Collector and customer panels
- [ ] Reports, payment gateway, SMS
- [ ] Docker Compose and deploy guide

## Tests
`php tests/run.php` (plain PHP, no packages). Move to Pest after the scaffold.

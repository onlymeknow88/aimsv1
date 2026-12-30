# AIMS: Asset Integrity Management System (Public Demo)

A modular enterprise web system for HSE and asset integrity operations in
mining: contractor safety management, incident and corrective action
tracking, document control, field leadership observations, audits, and an
operations dashboard portal.

> **Sanitized public demo.** This repository is a cleaned copy of a
> production system that remains private. Employer branding, internal
> hostnames, real user accounts, and operational data have been removed or
> replaced with fictional demo data. Nothing here connects to a live
> environment.

## Features by module

- **CSMS (Contractor Safety Management System):** contractor registration
  and prequalification, bidding checklists, PJO (person in charge)
  management, safety certificates with PDF generation.
- **Pica:** incident reporting with corrective actions tracked through to
  closure, email notifications, and follow-up monitoring.
- **Audit:** audit criteria masters, staged assessments (SMKP), scoring,
  and report vocabulary management.
- **DocumentSystem:** controlled document workflow with maker, reviewer,
  and approval stages, role based access control, and OTP email steps.
- **FieldLeadership:** field observation and leadership visit tracking,
  SAP attendance integration points, and dashboard parity reporting.
- **DashboardPortal:** operations portal with news, widgets, and
  cross-module summaries.
- **Coe:** center of excellence events and import tooling.
- **Ko:** knowledge and competency master data with dummy seeders.

Cross-cutting: Microsoft Azure SSO (Socialite), two-factor authentication,
role based menus, Excel import/export, QR codes, and PDF generation.

## Tech stack

Laravel 11, PHP 8.2, Inertia.js, React, Vite, Tailwind CSS, MySQL,
nwidart/laravel-modules, Laravel Sanctum, Socialite (Microsoft Azure),
maatwebsite/excel, barryvdh/laravel-dompdf.

## Architecture overview

The application is a modular monolith. Each business domain lives in
`Modules/<Name>` with its own routes, controllers, models, migrations,
seeders, and Inertia pages, registered through
`nwidart/laravel-modules`. The core `app/` layer provides authentication,
admin backoffice, user and employee sync services, and shared settings.
API controllers per module serve the React frontend and integrations.

## Getting started

Requirements: PHP 8.2+, Composer, Node.js 18+, MySQL 8 (or adjust
`DB_CONNECTION` in `.env`).

```bash
composer install
cp .env.example .env
php artisan key:generate
# set DB_* values in .env, then:
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

For frontend development, run `npm run dev` instead of `npm run build`.

## Demo account

After `php artisan migrate --seed`, sign in with the seeded super admin:

- Email: `admin@example.com`
- Password: `demo-password-change-me`

Both values come from `SUPERADMIN_EMAIL` and `SUPERADMIN_PASSWORD` in
`.env`. Change them before any real deployment. Dummy seeders for each
module create fictional companies, users, and records for evaluation.

## License

MIT. See [LICENSE](LICENSE).

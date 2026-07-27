# LogisTV Architecture — Always-On Workspace Rule

Before proposing, planning, or implementing any change in this workspace, read and follow @/AGENTS.md, especially the section `LogisTV Project Decisions`.

The following constraints are mandatory:

- Laravel is the central backend and MySQL `logis_db` is the source of truth.
- Laravel owns authentication, validation, authorization, business rules, audit history, database writes, and offline synchronization.
- Flutter owns the field interface, QR scanning, local SQLite cache, and local synchronization queue. Flutter must never connect directly to MySQL or contain administrative secrets.
- Keep the Laravel Blade backoffice for administrators and managers, even if Flutter Web is added.
- User and role administration belongs exclusively to the authenticated Laravel backoffice at `/users`.
- Do not create `/api/v1/users`, public registration, role-management API endpoints, or mobile user-administration endpoints unless the user explicitly reverses this decision.
- Mobile API routes remain under `/api/v1` and are limited to Sanctum authentication, equipment CRUD, movement history, workflow actions, and synchronization.
- Roles remain the fixed `admin`, `manager`, `agent`, and `viewer` values defined by `User::ROLES` and enforced through Laravel Policies and Gates.
- Never add a role package, roles table, dependency, base directory, or new architectural layer without explicit approval.
- Never run `migrate:fresh`, drop tables, or erase central data without explicit user approval.
- Equipment deletion remains soft deletion; movement history remains append-only.
- Borrow, return, failure reporting, and maintenance remain transactional and lock the equipment row.
- Synchronization pushes remain idempotent through `idempotency_key`.
- Keep Flutter compatibility: store `projet` in the database and expose `production` in mobile JSON.

Before changing code:

1. Determine whether the request belongs to the Flutter API or Laravel backoffice; do not broaden the boundary silently.
2. Inspect routes, Policies, sibling files, database schema, and relevant tests.
3. Search the installed-version Laravel documentation before Laravel ecosystem changes.
4. Ask for explicit confirmation when a request conflicts with these decisions.

After changing code:

1. Run the narrowest relevant Pest tests, then `php artisan test --compact`.
2. Run `vendor/bin/pint --dirty --format agent` after PHP changes.
3. Verify changed routes with `php artisan route:list` and `php artisan route:cache`.
4. Run `npm run build` after frontend asset changes.
5. Confirm that no user-management API was introduced unintentionally.

# MbunieTech Workspace

The internal, sign-in only system for running the company. It also manages the
public website (Angular, one folder up): see [docs/WEBSITE.md](docs/WEBSITE.md).

Read [docs/STATUS.md](docs/STATUS.md) first: it lists what works, what is partial
and what has not been built.

Stack: Laravel 13, PHP 8.3+, Blade pages with plain CSS and a little JavaScript
(no front-end build step), SQLite for development.

## Set up

```powershell
composer install
```
```powershell
copy .env.example .env
```
```powershell
php artisan key:generate
```
```powershell
if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite }
```
```powershell
php artisan migrate
```

### First administrator

There is no default account or password. This asks for a name, email and password
(12+ characters), and also loads the default roles, workflows and leave types.

```powershell
php artisan app:create-admin
```

That account holds *System Administrator* and *Employee*. By design it cannot see
HR or finance data, and nobody can change their own roles or edit a role they
hold. To get going:

1. Sign in, open **Users → Invite a user** and send the one-time link privately.
2. Open that user and give them roles, for example *HR Manager* or a second
   *System Administrator*.
3. A second administrator can then give you any business role you need.
4. HR adds departments, completes employee records and sets reporting lines
   (approvals go to the reporting manager).

### Run

Port 8010 is where the public website expects the system in development.

```powershell
php artisan serve --port=8010
```

Reminders, escalations and scheduled offboarding need the scheduler. In
development keep this running; on a server run `php artisan schedule:run` every
minute from cron or Windows Task Scheduler.

```powershell
php artisan schedule:work
```

## Demo data (development only)

Invented example data, in its **own database** so it never mixes with real data.
It refuses to run unless `APP_ENV` is `local` or `testing`.

```powershell
if (!(Test-Path database\demo.sqlite)) { New-Item -ItemType File database\demo.sqlite }
```
```powershell
$env:DB_DATABASE="$PWD\database\demo.sqlite"; php artisan migrate; php artisan db:seed --class=DemoSeeder
```

The password for every demo account is `DEMO_PASSWORD` from your local `.env`; if
that is empty, the seeder prints a random one once. On Windows,
`serve-demo.cmd` serves the demo database at http://localhost:8010.

| Sign in as | Try |
|---|---|
| `dev@demo.test` | My tasks, send a task to review, request leave, submit an expense |
| `lead@demo.test` | Review the task, approve the developer's requests, manage the project |
| `finance@demo.test` | Second step of an expense, record a payment, export |
| `md@demo.test` | Final step of an expense, company-wide view |
| `hr@demo.test` | People, leave entitlements, offboarding |
| `qa@demo.test` | A plain member: sees only their own projects and records |
| `admin@demo.test` | Users, roles, workflows, settings, audit log, website, clients |
| `client@demo.test` | Client portal: review a deliverable, read updates, send a message |

Staff and clients use the same sign-in page (`/login`).

## Tests

```powershell
php artisan test
```
```powershell
php vendor\bin\pint --test
```

## Production notes

- Set `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL` and
  `SESSION_SECURE_COOKIE=true`.
- For MySQL set `DB_CONNECTION=mysql` and the `DB_*` values. **MySQL has not been
  tested yet**; run the test suite against it before relying on it.
- Point the web server at `public/` only. Uploaded files live in
  `storage/app/private` and are served only after a permission check.
- Back up the database and `storage/app`. No backup job is included.
- Sessions expire after `SESSION_LIFETIME` minutes (default 120).

## Integrations that need credentials

| Integration | State |
|---|---|
| Email (`MAIL_*`) | Only password reset uses it. With `MAIL_MAILER=log` the screen says email is not configured. Invitations are shown as one-time links to hand over privately; notifications are in-app only. |
| Git provider, external calendar, cloud storage, payment provider | Not built. Shown as "Not configured". "Record payment" never moves money. |

## More

- [Managing the public website](docs/WEBSITE.md)
- [Roles and permissions](docs/ROLES-AND-PERMISSIONS.md)
- [Approval configuration](docs/APPROVALS.md)
- [Implementation status](docs/STATUS.md)

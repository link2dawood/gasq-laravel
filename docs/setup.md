# Setup

## Prerequisites

- PHP 8.2+
- Composer
- Node.js & npm (for front-end assets)
- SQLite (default) or MySQL/PostgreSQL

## Local setup (native)

1. Clone the repository and enter the Laravel project:

   ```bash
   cd gasq-laravel
   ```

2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Copy environment file and generate key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Configure `.env` (database, mail, optional Google OAuth). Default uses SQLite; ensure `database/database.sqlite` exists or run:

   ```bash
   touch database/database.sqlite
   ```

5. Run migrations:

   ```bash
   php artisan migrate
   ```

6. (Optional) Build front-end assets:

   ```bash
   npm install && npm run build
   ```

7. Start the dev server:

   ```bash
   php artisan serve
   ```

   Open `http://localhost:8000`.

## Docker (local only)

Docker is for **local development only**, not production.

### Quick start

1. From the project root (`gasq-laravel`):

   ```bash
   cp .env.docker.example .env
   php artisan key:generate
   ```

   Or copy your existing `.env` and set `DB_HOST=db`, `DB_DATABASE=gasq`, `DB_USERNAME=gasq`, `DB_PASSWORD=secret`, `APP_URL=http://localhost:8080`.

2. Build and start containers:

   ```bash
   docker compose up -d --build
   ```

3. On first run, the app container will run `composer install` automatically if `vendor` is missing. Generate key and run migrations:

   ```bash
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```

4. (Optional) Build assets:

   ```bash
   docker compose exec node npm install && docker compose exec node npm run build
   ```

   Or run `npm run build` on the host and ensure `public/build` is present.

5. Open the app at **http://localhost:8080**.

### Services

| Service | Purpose |
|---------|---------|
| `app` | PHP 8.2 + Laravel; serves the app (artisan serve or PHP-FPM) |
| `db` | MySQL 8 (or set DB_CONNECTION=sqlite and use a volume) |
| `node` | Optional; for running npm build inside the stack |

### Useful commands

```bash
# Run migrations
docker compose exec app php artisan migrate

# Run the queue worker for queued notifications and mail
docker compose exec app php artisan queue:work

# Run seeders
docker compose exec app php artisan db:seed

# Shell into app container
docker compose exec app bash

# View logs
docker compose logs -f app
```

## Environment variables

| Variable | Description |
|----------|-------------|
| `APP_URL` | Full URL of the app (e.g. `http://localhost:8080` in Docker) |
| `DB_CONNECTION` | `sqlite`, `mysql`, or `pgsql` |
| `DB_HOST` | For Docker: `db` |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | For Google OAuth (optional) |
| `REPORT_TIMEZONE` | Timezone every date and time printed on a report is rendered in. Defaults to `America/New_York` (Eastern). The app itself stays on UTC. |

See `.env.example` and `.env.docker.example` for full lists.

## Queue note

The app defaults to Laravel's `database` queue connection. A queue worker is required for queued bid notifications and credits-added emails to be delivered.

## Report timezone

The application stores and reasons in UTC, which is right for an audit trail and
wrong on anything a person reads: a report generated at 3:04 PM in New York
printed "8:04 PM", and a vendor reported invitation opens arriving "5 hours
ahead". Every date and time shown to a person now goes through
`App\Support\ReportClock`, which renders in `config('reports.timezone')` and
names the zone alongside the time, so nobody has to guess which clock they are
reading.

`America/New_York` is the Eastern zone, not a fixed offset, so it prints EST in
winter and EDT over daylight saving. A literal `EST` would be an hour wrong all
summer.

Use `ReportClock::recorded($instant)` for a stored timestamp and
`ReportClock::stamp()` for the current moment. They differ on null: `recorded()`
returns null, because a null `sent_at` means the event has not happened, while
`stamp()` with no argument deliberately means now.

The protected-PDF history pages are converted too. Earlier these were left in
UTC as "evidence, not reading material", which was wrong on both counts: the
stored record is still UTC regardless of how the page renders it, and vendors do
read these pages.

Three kinds of timestamp are deliberately left alone, and
`ReportTimezoneDisplayTest` enumerates them so they are not "fixed" into a
five-hour shift:

1. Appointment times that carry their own timezone column already convert
   through it, which is more accurate than a single site-wide zone.
2. Times a person types into a `datetime-local` field are stored as the digits
   typed and read back the same way, so the form and its list agree. Coupon
   expiry is one of these.
3. Interview times are the same wall-clock arrangement end to end, including the
   `.ics` export in `App\Support\InterviewCalendar`. Correcting these means
   storing true UTC on write, which is a data migration, not a display change.

## Scheduler note

Several features are not triggered by a request and only run if cron calls the
scheduler every minute:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

Without that entry, these silently never run:

| Command | What stops happening |
|---------|----------------------|
| `documents:expire` | Expired documents keep their `sent` status, so the dashboard and filters disagree with what a recipient experiences. Access is still refused at the door — expiry is checked on every request — so this is a reporting problem, not a security one. |
| `documents:purge-personal-data` | Viewer IP and user-agent data is kept past the 12-month retention window. |
| `vendor-opportunities:process` | Hourly opportunity processing. |
| `jobs:send-inactivity-survey` | The 14-day inactivity survey. |

Retention is set by `GASQ_DOCUMENT_RETENTION_MONTHS` (default 12). The sweep
clears the identifying columns and never deletes a row, so a document's
activity history stays auditable. Set it to `0` only as a deliberate decision:
it switches the sweep off entirely.

To check the sweep without changing anything:

```
php artisan documents:purge-personal-data --dry-run
```

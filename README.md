# VéloMétropole — electric bike-sharing fleet management

PHP / PostgreSQL web application (database course project, ENSEIRB-MATMECA) for managing stations, the bike fleet, members, loans and maintenance. The business rules (battery ≥ 20 %, station capacity, a single active loan per member and per bike, automatic switch to maintenance, …) are enforced **by the database** (constraints + triggers); the interface only presents them clearly.

## Architecture

```
free-sgbd-cgsz/
├── public/                     ← the only folder that needs to be exposed on the web
│   ├── index.php               single entry point (front controller)
│   ├── paths.example.php       copy to paths.php if app/ and config/ live outside the web root
│   └── assets/
│       ├── css/                tokens · base · layout · components · pages (light/dark themes)
│       └── js/                 app.js (sorting, filters, theme) · forms.js (linked lists) · map.js (Leaflet)
├── app/
│   ├── bootstrap.php           PSR-4 autoloader (namespace App\), configuration, helpers
│   ├── helpers.php             e(), url(), asset(), icon(), csrf_field()
│   ├── Core/                   minimal kernel: Application (routes), Controller, Request, Session (flash + CSRF),
│   │                           View, Config, Database (pg_query_params + transactions), DatabaseException
│   ├── Controllers/            one page = one controller (Dashboard, Station, Fleet, Search, Report, Entry, Operation)
│   ├── Repositories/           all of the application's SQL; no queries in controllers or views
│   ├── Catalog/                declarative data: ReportCatalog (queries), EntityCatalog (insert forms),
│   │                           OperationCatalog (business operations), Navigation (menu)
│   ├── Support/                Format (FR dates, badges), Validator (form validation), Charts (SVG)
│   └── Views/                  layouts/ · partials/ (form fields, sortable table) · pages/
├── config/
│   ├── app.php                 name, timezone, debug flag, map center
│   └── database.example.php    connection template → copy to database.php
├── database/
│   ├── create.sql  drop.sql  insert.sql  select.sql  update.sql
│   └── bin/migrate.php         CLI: create · seed · drop · reset · status
└── docs/                       report, design diagrams, screenshots
```

Request flow: `public/index.php` → `Application` (route `?page=…`) → `Controller` → `Repository` (SQL) → `View`. Routing through the `?page=` parameter works on any PHP host, with no URL rewriting.

### Adding a feature without touching page code

| Need | Where |
|---|---|
| New consultation / statistics query | one entry in `app/Catalog/ReportCatalog.php` (SQL, column labels, parameters) |
| New insert form for a table | one entry in `app/Catalog/EntityCatalog.php` |
| New business operation | `OperationCatalog.php` (fields) + one `case` in `OperationController::execute()` |
| New page | controller + view + a line in `Application::ROUTES` and `Navigation` |

## What changed compared with the previous version

**Interfaces**
- Side navigation (Network / Analysis / Management), light / dark theme, responsive layout (mobile menu).
- **Dashboard**: 6 key indicators, station map colored by availability, attention points (low batteries, empty / full stations, maintenance), fleet breakdown, loans per month, top stations, active loans with elapsed time.
- **Stations** (occupancy cards, filters) and **Fleet** (filter by state / station, battery gauge): two new pages.
- **Search**: tabs with counters, detail cards and links to loan history.
- **Consultations / Statistics**: query list on the left, self-submitting parameters, sortable and filterable tables, proportion bars, **CSV** export (Excel-friendly), display of the underlying SQL.
- **Data entry / Operations**: no more IDs to type by hand — dropdowns (members without an active loan, loanable bikes, stations with free slots, …), generated identifiers, per-field validation, pre-filled return distance, trigger error messages turned into plain sentences.

**Architecture and robustness**
- No more monolith: kernel / controllers / SQL repositories / views are separated, and SQL is never concatenated (parameterized queries everywhere).
- **CSRF** protection on every form, systematic output escaping, **Post/Redirect/Get** (no double submission on refresh).
- Identifiers (`MAX+1`) are computed under a table lock inside a transaction: no duplicates under concurrent access.
- `create_tables.php` (which anyone could run from a browser) is replaced by `database/bin/migrate.php`, **CLI only**.
- Only `public/` needs to be exposed; `config/`, `app/` and `database/` are protected by `.htaccess` if they stay inside the web root.

## Installation

Requirements: PHP ≥ 8.1 with the `pgsql` extension, and PostgreSQL.

```bash
cd free-sgbd-cgsz
cp config/database.example.php config/database.php   # then fill in login / password
php database/bin/migrate.php reset                    # creates the tables + sample data
php -S localhost:8080 -t public                       # http://localhost:8080
```

`migrate.php` loads only the *data* part of `insert.sql`; the "TESTS DES TRIGGERS" section that follows it is meant to be replayed by hand: `psql -f database/insert.sql`.

## Deployment on the ENSEIRB server

Connect to the web/PHP server:

```bash
sftp mylogin@zzz.bordeaux-inp.fr
```

In an sftp session the root is `/`, so the web root is `/data/www`.

**Option A — simple**: the whole project inside the web root (nothing to configure).
```
cd /data/www
put -r free-sgbd-cgsz
```
URL: `https://mylogin.zzz.bordeaux-inp.fr/free-sgbd-cgsz/public/index.php`. The `.htaccess` files block direct access to `app/`, `config/` and `database/`.

**Option B — recommended**: only `public/` is visible, the URL is `https://mylogin.zzz.bordeaux-inp.fr/index.php`.

First, on your machine, in the project folder:
```bash
cp public/paths.example.php public/paths.php
cp config/database.example.php config/database.php   # fill in login / password
```
Then in sftp:
```
mkdir /data/velometropole
put -r app /data/velometropole/app
put -r config /data/velometropole/config
put -r database /data/velometropole/database
put public/index.php /data/www/index.php
put public/paths.php /data/www/paths.php
put public/.htaccess /data/www/.htaccess
put -r public/assets /data/www/assets
```
`paths.php` tells `index.php` where `app/` and `config/` are (by default `dirname(__DIR__) . '/velometropole'`, i.e. the folder next to `www`).

Create the schema from a school machine: `php database/bin/migrate.php reset` (with `config/database.php` filled in), or `psql -f database/create.sql`.

### Troubleshooting

- **Apache "Internal Server Error" page**: delete `/data/www/.htaccess` (some servers reject its `Options` directive), and check that `paths.php` exists in `www` and that `/data/velometropole` contains `app`, `config` and `database`.
- **Blank or generic error**: set `'debug' => true` in `config/app.php` to see the message, then set it back to `false`.
- **"Configuration manquante" page**: `config/database.php` was not uploaded to `/data/velometropole/config/`.

> The map loads Leaflet and OpenStreetMap tiles from the Internet; without a connection, the rest of the application works normally.

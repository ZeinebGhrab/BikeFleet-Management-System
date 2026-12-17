<div align="center">

# 🚲 VéloMétropole — Electric Bike-Sharing Fleet Management

**A PHP / PostgreSQL web application to manage stations, the bike fleet, members, loans and maintenance —
with the business rules enforced by the database itself.**

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.1-777BB4?logo=php&logoColor=white)]()
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Constraints%20%2B%20Triggers-4169E1?logo=postgresql&logoColor=white)]()
[![PL/pgSQL](https://img.shields.io/badge/PL%2FpgSQL-7%20Triggers-336791)]()
[![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)]()
[![Leaflet](https://img.shields.io/badge/Leaflet-Station%20Map-199900?logo=leaflet&logoColor=white)]()
[![CSS](https://img.shields.io/badge/CSS-Light%20%2F%20Dark%20Theme-1572B6?logo=css3&logoColor=white)]()
[![Security](https://img.shields.io/badge/security-CSRF%20%2B%20Prepared%20Queries-brightgreen.svg)]()
[![ENSEIRB](https://img.shields.io/badge/ENSEIRB--MATMECA-Bordeaux%20INP-003A70)]()

<table>
  <tr>
    <td align="center"><b>7</b><br/>tables</td>
    <td align="center"><b>7</b><br/>triggers</td>
    <td align="center"><b>8</b><br/>pages</td>
    <td align="center"><b>10</b><br/>SQL reports</td>
    <td align="center"><b>10</b><br/>business operations</td>
  </tr>
</table>

</div>

---

> This README describes **only what is actually implemented and functional today**, with a clear
> explanation of how each piece works. The business rules (battery ≥ 20 %, station capacity, a single active loan
> per member and per bike, automatic switch to maintenance, …) are enforced **by the database**
> (constraints + triggers); the interface only presents them clearly.

## 📑 Table of contents

- [1. Overview](#1-overview)
  - [1.1 What this application does](#11-what-this-application-does)
  - [1.2 Request flow](#12-request-flow)
- [2. Features](#2-features)
  - [2.1 Pages](#21-pages)
  - [2.2 Business operations](#22-business-operations)
  - [2.3 Consultations and statistics](#23-consultations-and-statistics)
- [3. Database](#3-database)
  - [3.1 Data model](#31-data-model)
  - [3.2 Business rules and how they are enforced](#32-business-rules-and-how-they-are-enforced)
  - [3.3 Triggers](#33-triggers)
- [4. Architecture](#4-architecture)
  - [4.1 Folder layout](#41-folder-layout)
  - [4.2 Adding a feature without touching page code](#42-adding-a-feature-without-touching-page-code)
  - [4.3 Security and robustness](#43-security-and-robustness)
- [5. Quick start](#5-quick-start)
- [6. Further documentation](#6-further-documentation)
- [7. Academic context](#7-academic-context)

---

## 1. Overview

### 1.1 What this application does

VéloMétropole manages an electric bike-sharing network: stations and their occupancy, the bike fleet and battery levels, members, loans and maintenance interventions. It was built as a database course project at ENSEIRB-MATMECA.

The data integrity logic lives in PostgreSQL (constraints, unique indexes and triggers). The PHP application is a thin layer that reads data, submits operations and turns database errors into plain sentences.

### 1.2 Request flow

```text
 browser ──► public/index.php ──► Application ──► Controller ──► Repository ──► PostgreSQL
              front controller     route ?page=…   one page =      all SQL,        constraints
                                                   one controller  parameterized   + triggers
                                                        │
                                                        └──► View (HTML)
```

Routing through the `?page=` parameter works on any PHP host, with no URL rewriting.

---

## 2. Features

### 2.1 Pages

| Page | Route | What it offers |
|---|---|---|
| **Dashboard** | `dashboard` | 6 key indicators, station map colored by availability, attention points (low batteries, empty / full stations, maintenance), fleet breakdown, loans per month, top stations, active loans with elapsed time |
| **Stations** | `stations` | Occupancy cards, filters |
| **Fleet** | `velos` | Filter by state / station, battery gauge |
| **Search** | `recherche` | Tabs with counters, detail cards, links to loan history |
| **Consultations** | `consultations` | Query list, self-submitting parameters, sortable and filterable tables, **CSV** export (Excel-friendly), display of the underlying SQL |
| **Statistics** | `statistiques` | Same engine as consultations, with proportion bars |
| **Operations** | `operations` | Business operations grouped by theme, with dropdowns instead of typed IDs and per-field validation |
| **Data entry** | `ajout` | One insert form per table, generated identifiers |

Common to all pages: side navigation (Network / Analysis / Management), light / dark theme, and a responsive layout with a mobile menu.

> The map loads Leaflet and OpenStreetMap tiles from the Internet; without a connection, the rest of the application works normally.

### 2.2 Business operations

Dropdowns only offer valid choices (members without an active loan, loanable bikes, stations with free slots, …). The return distance is pre-filled, and trigger error messages are turned into plain sentences.

| Operation | Effect |
|---|---|
| **New loan** | Starts a loan for an available bike (battery ≥ 20 %) |
| **Bike return** | Returns a bike in use to a station |
| **Recharge a station** | Sets the battery to 100 % for every available bike of the station |
| **Move a bike** | Transfers an available bike to another station |
| **Add a bike** | Adds a new electric bike to a station |
| **Send to maintenance** | Declares an intervention: the bike goes into maintenance |
| **Close an intervention** | Marks an intervention as finished: the bike goes back into service |
| **Register a member** | Adds a user to the platform |
| **Delete a member** | Allowed only for a member who never borrowed a bike |
| **Create a station** | Opens a new pick-up point on the network |

### 2.3 Consultations and statistics

| Type | Report |
|---|---|
| Consultation | Stations of a municipality |
| Consultation | Available bikes of a station |
| Consultation | Well-stocked stations |
| Consultation | Bikes currently in circulation |
| Consultation | Loan history of a member |
| Consultation | Members with several bikes |
| Consultation | Bikes never borrowed |
| Consultation | Bikes in maintenance |
| Statistics | Bike usage over 30 days |
| Statistics | Distance per bike over a week |

---

## 3. Database

### 3.1 Data model

Seven tables with primary keys, foreign keys, `CHECK` constraints and indexes.

![Conceptual data model (MCD)](docs/img/conception/mcd.png)

```mermaid
erDiagram
    COMMUNES      ||--o{ ADHERENTS     : "reside"
    COMMUNES      ||--o{ STATIONS      : "located in"
    STATIONS      ||--o{ VELOS         : "holds"
    STATIONS      ||--o{ EMPRUNTS      : "departure / arrival"
    STATIONS      }o--o{ STATIONS      : "distances"
    ADHERENTS     ||--o{ EMPRUNTS      : "makes"
    VELOS         ||--o{ EMPRUNTS      : "concerned by"
    VELOS         ||--o{ INTERVENTIONS : "undergoes"
```

The conceptual model, the relational model and the relational schema are in [`docs/img/conception/`](docs/img/conception/).

### 3.2 Business rules and how they are enforced

| Rule | Enforced by |
|---|---|
| Bike state is one of `disponible`, `en_utilisation`, `en_maintenance`, `hors_service` | `CHECK` on `velos.etatVelo` |
| A bike is in a station if available, and in no station while in use | `CHECK` on `velos` (state / location consistency) |
| Battery level between 0 and 100 | `CHECK` on `velos.niveauBatterie` |
| Battery ≥ 20 % to start a loan | Trigger `trg_emprunt_depart` |
| One active loan per bike | Partial unique index `uq_velo_emprunt_actif` |
| One active loan per member | Partial unique index `uq_adherent_emprunt_actif` |
| Return date, return station and distance are set together | `CHECK` on `emprunts` |
| A station never exceeds its capacity | Triggers `trg_capacite_station`, `trg_modification_capacite` |
| Distances stored once per pair of stations, strictly positive | `CHECK` on `distances` |
| A bike goes into maintenance / comes back when its interventions change | Triggers `trg_intervention_debut`, `trg_intervention_fin` |

### 3.3 Triggers

| Trigger | Rule |
|---|---|
| `trg_capacite_station` / `trg_modification_capacite` | Station capacity is never exceeded or reduced below its occupancy |
| `trg_emprunt_depart` | Loan start checks (battery ≥ 20 %, one active loan per member and per bike) |
| `trg_verifier_modification_emprunt` | Protects loans from invalid modifications |
| `trg_emprunt_retour` | Loan end: puts the bike back in the arrival station, available, and adds the distance to its mileage |
| `trg_intervention_debut` / `trg_intervention_fin` | Maintenance start and end, with the automatic switch of the bike state (the bike becomes available again only when no other intervention is still active) |

Details of each script (order of execution, `select.sql` parameters, `psql` usage) are in [`database/README.md`](database/README.md).

---

## 4. Architecture

### 4.1 Folder layout

```text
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

### 4.2 Adding a feature without touching page code

| Need | Where |
|---|---|
| New consultation / statistics query | one entry in `app/Catalog/ReportCatalog.php` (SQL, column labels, parameters) |
| New insert form for a table | one entry in `app/Catalog/EntityCatalog.php` |
| New business operation | `OperationCatalog.php` (fields) + one `case` in `OperationController::execute()` |
| New page | controller + view + a line in `Application::ROUTES` and `Navigation` |

### 4.3 Security and robustness

- SQL is never concatenated: parameterized queries everywhere (`pg_query_params`).
- **CSRF** protection on every form, systematic output escaping.
- **Post/Redirect/Get**: no double submission on page refresh.
- Identifiers (`MAX+1`) are computed under a table lock inside a transaction: no duplicates under concurrent access.
- Schema management is **CLI only** (`database/bin/migrate.php`); nothing can recreate or drop tables from a browser.
- Only `public/` needs to be exposed; `config/`, `app/` and `database/` are protected by `.htaccess` if they stay inside the web root.

---

## 5. Quick start

### Requirements

- PHP ≥ 8.1 with the `pgsql` extension
- PostgreSQL

### Install and run

```bash
cd BikeFleet-Management-System
cp config/database.example.php config/database.php   # then fill in login / password
php database/bin/migrate.php reset                    # creates the tables + sample data
php -S localhost:8080 -t public                       # http://localhost:8080
```

### Database commands

| Command | Effect |
|---|---|
| `php database/bin/migrate.php reset` | Drop + create + seed |
| `php database/bin/migrate.php create` | Create the tables, indexes and triggers |
| `php database/bin/migrate.php seed` | Insert the sample data |
| `php database/bin/migrate.php drop` | Drop the tables |
| `php database/bin/migrate.php status` | Show the number of rows per table |

`migrate.php` loads only the *data* part of `insert.sql`; the "TESTS DES TRIGGERS" section that follows it is meant to be replayed by hand: `psql -f database/insert.sql`. The scripts can also be run directly with `psql -f database/create.sql`.

To see the exact error messages while developing, set `'debug' => true` in `config/app.php`.

---

## 6. Further documentation

| Resource | Content |
|---|---|
| [`database/README.md`](database/README.md) | SQL scripts, execution order, `psql` usage and `select.sql` parameters |
| [`docs/README.md`](docs/README.md) | Report, design diagrams (MCD, relational model) and interface screenshots |
| [`docs/rapport.pdf`](docs/rapport.pdf) | Final project report (in French) |

---

## 7. Academic context

- **Institution:** ENSEIRB-MATMECA – Bordeaux INP
- **Project:** Database course project – VéloMétropole fleet management application
<div align="center">

# 🚲 VéloMétropole — Electric Bike-Sharing Fleet Management

**A PHP / PostgreSQL web application to manage stations, the bike fleet, members, loans and maintenance —
with business rules enforced by the database itself.**

[![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.1-777BB4?logo=php&logoColor=white)]()
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Constraints%20%2B%20Triggers-4169E1?logo=postgresql&logoColor=white)]()
[![SQL](https://img.shields.io/badge/SQL-PL%2FpgSQL%20Triggers-336791)]()
[![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)]()
[![Leaflet](https://img.shields.io/badge/Leaflet-Station%20Map-199900?logo=leaflet&logoColor=white)]()
[![CSS](https://img.shields.io/badge/CSS-Light%20%2F%20Dark%20Theme-1572B6?logo=css3&logoColor=white)]()
[![Security](https://img.shields.io/badge/security-CSRF%20%2B%20Prepared%20Queries-brightgreen.svg)]()
[![ENSEIRB](https://img.shields.io/badge/ENSEIRB--MATMECA-Bordeaux%20INP-003A70)]()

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
- [3. Database](#3-database)
- [4. Architecture](#4-architecture)
  - [4.1 Adding a feature without touching page code](#41-adding-a-feature-without-touching-page-code)
- [5. Quick start](#5-quick-start)
- [6. Further documentation](#6-further-documentation)
- [7. Academic context](#7-academic-context)

---

## 1. Overview

### 1.1 What this application does

VéloMétropole manages an electric bike-sharing network: stations and their occupancy, the bike fleet and battery levels, members, loans and maintenance interventions. It was built as a database course project at ENSEIRB-MATMECA.

The data integrity logic lives in PostgreSQL (constraints and triggers). The PHP application is a thin layer that reads data, submits operations and turns database errors into plain sentences.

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

| Page | Route | What it offers |
|---|---|---|
| **Dashboard** | `dashboard` | 6 key indicators, station map colored by availability, attention points (low batteries, empty / full stations, maintenance), fleet breakdown, loans per month, top stations, active loans with elapsed time |
| **Stations** | `stations` | Occupancy cards, filters |
| **Fleet** | `velos` | Filter by state / station, battery gauge |
| **Search** | `recherche` | Tabs with counters, detail cards, links to loan history |
| **Consultations** | `consultations` | Query list, self-submitting parameters, sortable and filterable tables, **CSV** export (Excel-friendly), display of the underlying SQL |
| **Statistics** | `statistiques` | Same engine as consultations, with proportion bars |
| **Operations** | `operations` | Business operations (start / end a loan, maintenance, …) with dropdowns instead of typed IDs, per-field validation, pre-filled return distance |
| **Data entry** | `ajout` | Insert forms for each table, generated identifiers |

Common to all pages: side navigation (Network / Analysis / Management), light / dark theme, responsive layout with a mobile menu.

> The map loads Leaflet and OpenStreetMap tiles from the Internet; without a connection, the rest of the application works normally.

---

## 3. Database

Seven tables (`communes`, `adherents`, `stations`, `distances`, `velos`, `emprunts`, `interventions`) with primary keys, foreign keys, integrity constraints and indexes.

Seven business triggers enforce the rules at the database level:

| Trigger | Rule |
|---|---|
| `trg_capacite_station` / `trg_modification_capacite` | Station capacity is never exceeded or reduced below its occupancy |
| `trg_emprunt_depart` | Loan start checks (battery ≥ 20 %, one active loan per member and per bike) |
| `trg_verifier_modification_emprunt` | Protects loans from invalid modifications |
| `trg_emprunt_retour` | Loan end: puts the bike back in the arrival station, available, and adds the distance to its mileage |
| `trg_intervention_debut` / `trg_intervention_fin` | Maintenance start and end, with the automatic switch of the bike state |

Details of each script (order of execution, `select.sql` parameters, `psql` usage) are in [`database/README.md`](database/README.md).

---

## 4. Architecture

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

### 4.1 Adding a feature without touching page code

| Need | Where |
|---|---|
| New consultation / statistics query | one entry in `app/Catalog/ReportCatalog.php` (SQL, column labels, parameters) |
| New insert form for a table | one entry in `app/Catalog/EntityCatalog.php` |
| New business operation | `OperationCatalog.php` (fields) + one `case` in `OperationController::execute()` |
| New page | controller + view + a line in `Application::ROUTES` and `Navigation` |

---

## 5. Quick start

### Requirements

- PHP ≥ 8.1 with the `pgsql` extension
- PostgreSQL

### Install and run

```bash
cd free-sgbd-cgsz
cp config/database.example.php config/database.php   # then fill in login / password
php database/bin/migrate.php reset                    # creates the tables + sample data
php -S localhost:8080 -t public                       # http://localhost:8080
```

### Database commands

```bash
php database/bin/migrate.php reset                    # drop + create + seed
php database/bin/migrate.php create|seed|drop|status
```

`migrate.php` loads only the *data* part of `insert.sql`; the "TESTS DES TRIGGERS" section that follows it is meant to be replayed by hand: `psql -f database/insert.sql`.

You can also run the scripts directly with `psql -f database/create.sql`.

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
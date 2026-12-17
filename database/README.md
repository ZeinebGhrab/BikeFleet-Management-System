# SQL scripts — bike fleet management

This folder contains the SQL scripts of the bike fleet management project. They create the database structure, insert sample data and run queries or update operations.

## Folder contents

| File | Purpose |
|---|---|
| `drop.sql` | Drops the existing tables. Use it only to reset the database. |
| `create.sql` | Creates the tables and their constraints (primary keys, foreign keys, integrity constraints), plus indexes and triggers. |
| `insert.sql` | Inserts the sample data, followed by a "TESTS DES TRIGGERS" section (transactions that are rolled back). |
| `select.sql` | Consultation and analysis queries. |
| `update.sql` | Examples of inserting, modifying and deleting data. |
| `bin/migrate.php` | Command-line helper that runs the scripts above (see below). |

## Automated execution

```bash
php database/bin/migrate.php reset      # drop + create + seed
php database/bin/migrate.php create|seed|drop|status
```

The connection is read from `config/database.php` (see the root README). `seed` loads only the data part of `insert.sql`, not the trigger tests.

## Execution order

To create and fill the database, run the scripts in this order:

1. `drop.sql` *(optional: removes the tables that already exist)*;
2. `create.sql`;
3. `insert.sql`.

`select.sql` and `update.sql` can then be run as needed.

> **Warning:** `drop.sql` deletes the data in the tables.

## Running with PostgreSQL

From a terminal, connect to the database with `psql`, then run the files with the `\i` command:

```sql
\i database/drop.sql
\i database/create.sql
\i database/insert.sql
```

`\i` and `\set` are `psql` commands; they are not standard SQL statements.

## `select.sql` parameters

`select.sql` uses `psql` variables for some queries:

- `commune_id`: municipality identifier (default value: `1`);
- `station_id`: station identifier (default value: `1`);
- `adherent_id`: member identifier (default value: `1`).

The values can be set at launch:

```bash
psql -h database_host -v commune_id=3 -v station_id=2 -v adherent_id=1 -f database/select.sql
```

Replace `database_host` with the host of your PostgreSQL database (zzz.bordeaux-inp.fr).

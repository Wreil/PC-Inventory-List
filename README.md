# MDC IT Inventory Tracker

Simple PHP inventory system for tracking where company PCs and laptops are deployed across projects and sites.

## What it does

- Maintains an inventory of desktops, laptops, and other company devices.
- Stores project and site records for different MDC locations.
- Tracks active deployments so IT can see where a device is currently assigned.
- Keeps deployment history when a unit is returned or moved.
- Uses SQLite, so there is no separate database server to install.

## Requirements

- PHP 8.1 or later with PDO SQLite enabled.

## Run locally

From the project folder:

```powershell
php -S localhost:8000 -t public
```

Then open:

```text
http://localhost:8000
```

The database file is created automatically at `data/inventory.sqlite` on first run.

## Database code

Standalone SQL files are included here:

- `database/schema.sql` and `database/sample_data.sql` for SQLite
- `database/mysql_schema.sql` and `database/mysql_sample_data.sql` for MySQL or MariaDB

Use the MySQL files in phpMyAdmin. The SQLite files contain `PRAGMA` statements and SQLite-specific syntax, so they will fail if you import them into MySQL or MariaDB.

## Suggested process for your team

1. Create one asset tag per device, such as `MDC-PC-001` or `MDC-LT-015`.
2. Create a project entry for each construction project or office.
3. When a device is sent out, create a deployment record with the project, site, and assigned person.
4. When the device comes back, mark it as returned instead of deleting the history.

## Possible next upgrades

- Add login accounts for IT staff.
- Export inventory to Excel or CSV.
- Attach handover forms or photos.
- Add filters by project, device type, or status.
# Northstar Library Management System

A PHP 8 and MySQL library operations app designed for local XAMPP use. It uses procedural PHP with PHP-rendered HTML templates and vanilla JavaScript `fetch()` for form submissions and search/filter requests. No framework or class-based MVC layer is required.

## Source layout

- `index.php` loads the shared setup, request handling, exports, and page layout.
- Each feature folder contains its own PHP/HTML page. Book, member, category, issue, return, fine, staff, settings, notification, and profile folders also contain their own `actions.php` file.
- `auth/actions.php` handles sign in and sign out. `actions/handle-request.php` checks CSRF and role permissions, then includes the matching feature action file. `actions/delete-record.php` checks linked records before deleting.
- All form submissions, live searches, table filters, and pagination use vanilla JavaScript `fetch()`. List pages support 10, 25, 50, or 100 rows per page. Standard form submissions still work when JavaScript is disabled.
- `includes/` contains session/security setup, shared page data, and the HTML table helper.
- `config/database.php` creates the PDO database connection; `database.sql` defines and seeds the schema.
- `assets/css/style.css` and `assets/js/app.js` contain the interface styles and browser behavior.

## Start the local stack already configured for this workspace

PHP 8.4 and MariaDB 13.1 are installed on this Windows machine. The project has a local database on port 3307 and a local PHP server on port 8000.

1. From PowerShell, run:

   ```powershell
   $projectPath = Join-Path $env:USERPROFILE 'Desktop\VSCODE\labrary_mangament_system'
   Set-Location $projectPath
   powershell.exe -ExecutionPolicy Bypass -File .\start-local.ps1
   ```

2. Open `http://127.0.0.1:8000/`.
3. Sign in with the administrator username and password configured for your local database. The login accepts either username or email.
4. Stop the local PHP and MariaDB processes with:

   ```powershell
   powershell.exe -ExecutionPolicy Bypass -File .\stop-local.ps1
   ```

The local server binds to loopback only. `php.ini` and `database-data/` are machine-local files ignored by Git.

### Use the VS Code PHP Server extension

The project includes VS Code settings for the PHP Server root and port. PHP is resolved through Windows `PATH`; its runtime configuration enables PDO MySQL. Restart VS Code after PHP or PATH settings change. Start `start-local.ps1` first so MariaDB is running, then use **PHP Server: Serve project** from the project folder; the extension server uses `http://127.0.0.1:8001/`.

### Troubleshooting AJAX responses

If the browser reports `Unexpected token '<'` while parsing JSON, PHP returned an HTML error page to an AJAX request. The local server now hides PHP warnings from the response and logs them to `php-error.log` in this folder. Check that log for the PHP file and line that need attention, then restart the server with `start-local.ps1` after changing `php.ini`.

## Requirements

- XAMPP with PHP 8.1+ and MySQL/MariaDB
- PHP `pdo_mysql` and `fileinfo` extensions enabled

## Install locally

1. Copy this folder to `C:\xampp\htdocs\labrary_mangament_system`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin, import `database.sql`, and confirm the `library_management_system` database exists. It includes sample categories, books, and members for exercising the loan flow; remove these seed rows if you want an empty library.
   If you imported an earlier version of this project before image fields were added, import `database-upgrade-uploads.sql` once instead of recreating the database.
4. If your MySQL connection differs from the XAMPP defaults, set `LMS_DB_HOST`, `LMS_DB_NAME`, `LMS_DB_USER`, and `LMS_DB_PASS` in Apache's environment. Defaults are `127.0.0.1`, `library_management_system`, `root`, and an empty password.
5. In XAMPP's `php.ini`, confirm `extension=pdo_mysql` and `extension=fileinfo` are enabled. Set `upload_max_filesize=4M` and `post_max_size=8M`, then restart Apache if you changed the file.
6. Open PowerShell and create the initial administrator:

   ```powershell
   Set-Location C:\xampp\htdocs\labrary_mangament_system
   C:\xampp\php\php.exe setup-admin.php
   ```

   Enter the administrator name, email, and a password of at least 10 characters. The setup script stores a password hash and is CLI-only.
7. Open `http://localhost/labrary_mangament_system/` and sign in.

## Use

Create categories, add books, register members, then issue and return loans. Returns calculate late days and create an unpaid fine using the configured per-day rate. Fine records can be marked paid. Reports show current overdue loans and fine totals, and the report page exports books, members, issues, and fines as CSV. The notifications page creates and tracks overdue, due-soon, no-stock, unpaid-fine, and new-member alerts.

## Manual smoke test

1. Sign in with the setup administrator and sign out.
2. Add a category, a book with copies, and a member (leave Member ID empty to generate one). Try a duplicate ISBN or email and confirm the error is shown.
3. Issue a book and confirm available stock drops; attempt to issue when no copies remain.
4. Return a loan and confirm stock rises and a late return creates an unpaid fine. Mark that fine paid.
5. Edit a book quantity and verify the app rejects reducing stock below the number on loan.
6. Use member details to see borrowing history, and check dashboard, alerts, date range reports, CSV download, and browser print.
7. Add staff accounts for each role and confirm pages and write actions follow their role.

Run `php -l index.php`, `php -l setup-admin.php`, and `php -l config/database.php` from this directory before deployment.

## Notes

The initial implementation is intentionally organized around a small front controller (`index.php`), a PDO connection (`config/database.php`), and a normalized schema (`database.sql`). Keep this app behind a trusted local network until deployment hardening is complete. Configure HTTPS, a non-root database account, backups, and production PHP settings before public hosting.

The current interface still has gaps against the full brief: user-specific report permissions are not configurable, and the dashboard chart currently covers issue activity only. Book covers and member profile images accept JPG, PNG, and WebP files up to 3 MB. Reports support date ranges, browser printing (choose “Save as PDF” in the print dialog), and CSV export. Activity actions are logged. Roles are enforced in application actions with super-admin, librarian, and staff access tiers; review these tiers against local policy before deployment. Windows notification scheduling is documented below and runs through Task Scheduler.

## Schedule notifications on Windows

1. Open Task Scheduler and choose **Create Basic Task**.
2. Name it `Library notifications`, then choose a daily schedule and a time after MySQL starts.
3. For **Start a program**, set Program to `C:\xampp\php\php.exe`.
4. Set arguments to `C:\xampp\htdocs\labrary_mangament_system\notifications\generate.php`.
5. Set **Start in** to `C:\xampp\htdocs\labrary_mangament_system` and save the task.

The notification page also refreshes alerts during normal signed-in use, so local use works before Task Scheduler is configured.

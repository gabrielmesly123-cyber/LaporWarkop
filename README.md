# LaporWarkop

Native PHP complaint and feedback system for a warkop. This repository currently contains the project setup and database layer.

## Requirements

- XAMPP Apache and PHP with `PDO` and `pdo_mysql` enabled.
- MySQL server. The installed XAMPP package at `C:\xampp2` bundles MariaDB, so install/run MySQL separately if Oracle MySQL is required by the exam. Avoid a port conflict with MariaDB.
- VS Code and Git.

## Database installation

1. Start Apache in XAMPP and start the MySQL server.
2. Import `database/laporwarkop.sql` into MySQL using phpMyAdmin or the MySQL command-line client. The script creates `laporwarkop`, its four tables, and three sample categories.
   If upgrading an existing database, run pending SQL migrations once in numeric order (including complaint title and status migrations) instead of re-importing the base schema.
3. Set these environment variables for the PHP process:

   - `LAPORWARKOP_DB_HOST` (optional; defaults to `127.0.0.1`)
   - `LAPORWARKOP_DB_NAME` (optional; defaults to `laporwarkop`)
   - `LAPORWARKOP_DB_USER`
   - `LAPORWARKOP_DB_PASSWORD`

   Database credentials are loaded by `config/database.php`, which is outside the `public/` web root. Do not commit credentials. In PowerShell, variables set with `$env:NAME = 'value'` apply to processes started from that same shell.

4. Verify connection and schema from the project directory:

   ```powershell
   $env:LAPORWARKOP_DB_USER = 'your_mysql_user'
   $env:LAPORWARKOP_DB_PASSWORD = 'your_mysql_password'
   C:\xampp2\php\php.exe scripts\check_database.php
   ```

## Create the initial admin

After importing the schema, set `LAPORWARKOP_ADMIN_USERNAME` and `LAPORWARKOP_ADMIN_PASSWORD` in the same shell, then run:

```powershell
C:\xampp2\php\php.exe scripts\create_admin.php
```

The script validates the values, uses a PDO prepared statement, and stores only a `password_hash()` result. Use a unique password of at least 12 characters and clear the shell variables afterward. There is no default account or plaintext password in the repository.

## Project layout

- `app/` application layers (added in later modules)
- `config/database.php` reusable PDO connection
- `database/laporwarkop.sql` database, schema, indexes, and sample categories
- `public/` web root, including the customer `submit.php` route and assets
- `scripts/` CLI database verification and admin provisioning
- `docs/` approved requirements and design

## Customer submission URL

The public submission route is `submit.php` inside `public/`. Configure Apache's document root or a local virtual host to serve the `public/` directory. Use `http://localhost/submit.php` for the same computer; for a phone on the same Wi-Fi, use the development computer's LAN address instead of `localhost`. That full URL can be encoded into the table QR code.

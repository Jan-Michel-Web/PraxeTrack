# PraxeTrack

PraxeTrack is a student web application for recording and managing work placements. It was originally developed as a school project and later consolidated into a single, locally runnable version.

The application has a Czech-language interface. This repository documents the project and its setup in English.

## Features

- User registration, login, logout, and password changes.
- Secure password hashing with PHP `password_hash()` and verification with `password_verify()`.
- A personal dashboard with an overview of recorded placements.
- Create, view, edit, and delete placement records.
- Multiple workplace locations and company contacts for each placement.
- Daily working-time records and a calculated total of worked hours.
- Server-side input validation and prepared SQL statements.
- CSRF protection for state-changing forms.
- Responsive layout for desktop and mobile screens.

## Technology stack

- **Backend:** PHP 8.1+
- **Database:** MySQL 8.0+ (MariaDB 10.6+ should also work)
- **Database access:** MySQLi with prepared statements
- **Frontend:** HTML, CSS, JavaScript
- **Local development:** XAMPP or Docker Compose

## Requirements

For a local XAMPP setup:

- PHP 8.1 or newer
- PHP `mysqli` extension
- MySQL or MariaDB
- Apache

For Docker setup:

- Docker Desktop with Docker Compose

## Run locally with XAMPP

1. Install and start XAMPP.
2. Start the **Apache** and **MySQL** modules in the XAMPP Control Panel.
3. Copy the project directory into the XAMPP `htdocs` directory, for example:

   ```text
   C:\\xampp\\htdocs\\praxetrack
   ```

4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Select **Import** and import `schema.sql`. The script creates the `praxe_app` database and its tables.
6. Copy `config.example.php` to `config.local.php`.
7. Update `config.local.php` with your local MySQL connection settings. A default XAMPP installation commonly uses `root`, an empty password, and port `3306`.
8. Open `http://localhost/praxetrack` and create a new account.

`config.local.php` is intentionally excluded from Git. Do not commit local credentials.

## Run with Docker Compose

1. Copy `.env.example` to `.env` and change the local development passwords if needed.
2. In the project root, run:

   ```bash
   docker compose up --build
   ```

3. Wait until the database health check succeeds and the web container starts.
4. Open `http://localhost:8080` and create an account.

The database is initialized from `schema.sql` when the Docker volume is created for the first time. To remove the local database and all its data, run:

```bash
docker compose down -v
```

This command permanently deletes the Docker database volume.

## Database structure

The database contains five tables:

- `uzivatele` — user accounts;
- `praxe` — main placement records;
- `praxe_lokace` — workplace locations;
- `praxe_kontakty` — company contacts;
- `praxe_casy` — daily working-time entries.

Foreign keys maintain the relationships between records. Related locations, contacts, and working-time entries are deleted automatically when their parent placement is deleted.

## Notes

- The original school database and its credentials are not required.
- Original demo accounts and records are not included. Create a new account after importing the schema.
- The consolidated version uses `password_hash()` and `password_verify()` consistently; legacy password handling has been removed.
- Registration is not restricted to the original school's email domain.
- This project is intended as a student portfolio and local-development project. Before any public production deployment, add further operational protections such as HTTPS, email verification, login rate limiting, secure secret management, backups, and production-specific configuration.

## Legacy routes

A few legacy route names (`*_zak.php`, `praxe_add.php`, and `praxe_edit.php`) remain as redirects to the consolidated pages so that older links continue to work.


## Deploy a public demo with InfinityFree

The project can also run on a PHP/MySQL shared host. The following steps describe a free demo deployment using [InfinityFree](https://www.infinityfree.com/). Free hosting is useful for a student portfolio demo, but it is not a substitute for a production hosting service.

1. Create an InfinityFree account and a free subdomain. Create a hosting account for that subdomain.
2. In the hosting control panel, open **MySQL Databases** and create a database. The provider assigns a full database name with your account prefix. Record the database name, database username, MySQL hostname, and password shown for your hosting account.
3. Open the database's **phpMyAdmin** from the control panel. Select the newly created database, open **Import**, and import `schema-hosting.sql`. Do not import `schema.sql` here: that file is intended for local MySQL/Docker and includes database creation commands.
4. Create a file named `config.local.php` with the connection details from the hosting panel:

   ```php
   <?php
   return [
       'host' => 'YOUR_MYSQL_HOSTNAME',
       'port' => 3306,
       'database' => 'YOUR_FULL_DATABASE_NAME',
       'username' => 'YOUR_DATABASE_USERNAME',
       'password' => 'YOUR_DATABASE_PASSWORD',
   ];
   ```

   Never publish this file or commit it to Git.
5. Connect to the hosting account using its FTP details. Upload the runtime PHP files, `style.css`, JavaScript assets (if present), the `.htaccess` file, and `config.local.php` directly into the website's `htdocs` folder. Do not upload the `.git` folder, `.env` files, Docker files, README files, or SQL schema files.
6. Enable the free SSL certificate in the hosting control panel. Once it is active, open the site using its HTTPS address.
7. Test registration, login, creating a placement, editing it, and deleting it using fictional test data.

**Important hosting notes:**

- Do not use `localhost` as the MySQL hostname on InfinityFree. Use the exact MySQL hostname shown in the hosting control panel.
- Create the database in the hosting control panel first. The hosting provider assigns a prefixed name; do not try to create the database with `CREATE DATABASE` in the SQL import.
- The free-hosting database is accessible only to applications running on that hosting platform; it cannot be connected to directly from a local desktop app.
- Free InfinityFree accounts do not include automatic backups. Export the database from phpMyAdmin and download the website files regularly.
- Keep this public deployment as a demo with fictional records. Do not store sensitive or real student information on the free demo host.

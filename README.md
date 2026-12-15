# PraxeTrack

**PraxeTrack** is a web application for recording and managing student work placements. The project is built around a relational MySQL database and demonstrates database design, data integrity, SQL queries, and integration of a database with a PHP application.

- **Live demo:** [praxetrack-demo.freedev.app](https://praxetrack-demo.freedev.app)
- **Source code:** [GitHub repository](https://github.com/Jan-Michel-Web/PraxeTrack)
- **Interface:** Czech

## Database design

The database is designed as a set of five related tables. The structure separates user accounts, placement records, and the details belonging to each placement.

| Table | Purpose |
| --- | --- |
| `uzivatele` | User accounts and password hashes |
| `praxe` | Main placement records, linked to the user who created them |
| `praxe_lokace` | Workplace locations belonging to a placement |
| `praxe_kontakty` | Company contacts belonging to a placement |
| `praxe_casy` | Daily working-time records belonging to a placement |

### Entity relationships

```mermaid
erDiagram
    UZIVATELE ||--o{ PRAXE : creates
    PRAXE ||--o{ PRAXE_LOKACE : has
    PRAXE ||--o{ PRAXE_KONTAKTY : has
    PRAXE ||--o{ PRAXE_CASY : records
```

Each placement belongs to one user. A placement can have multiple locations, contacts, and daily working-time entries. This keeps repeating information in separate related tables instead of storing it all in a single record.

## Database concepts and implementation

The project uses the following database concepts and techniques:

- **Relational data modelling:** separate tables connected through one-to-many relationships.
- **Primary and foreign keys:** each table has a primary key; foreign keys connect placements to users and related detail records to placements.
- **Data integrity constraints:** `NOT NULL`, `UNIQUE`, and `CHECK` constraints validate required values, unique email addresses, one working-time entry per placement and date, and valid date/time ranges.
- **Referential integrity:** `ON DELETE CASCADE` removes dependent locations, contacts, and working-time entries when a placement is deleted.
- **Indexes:** indexes support lookups through user and placement relationships.
- **Generated columns:** `praxe_casy.celkem_min` stores the calculated duration of an individual working-time entry in minutes.
- **SQL and CRUD operations:** the application creates, reads, updates, and deletes records across the related tables.
- **Prepared statements:** PHP MySQLi prepared statements are used for database queries and user-supplied values.
- **Transactions:** saving a placement and its related locations, contacts, and working times is handled in a database transaction, with rollback if the operation fails.

The schema uses InnoDB and `utf8mb4` character encoding.

## Application features

- User registration, login, logout, and password changes.
- Personal dashboard with an overview of saved placements.
- Create, view, edit, and delete placement records.
- Multiple workplace locations and company contacts per placement.
- Daily working-time records and an overview of total hours.
- Server-side validation and CSRF protection.
- Password hashing with PHP `password_hash()` and `password_verify()`.
- Responsive interface for desktop and mobile devices.

## Technology stack

| Area | Technology |
| --- | --- |
| Backend | PHP 8.1+ |
| Database | MySQL 8.0+ |
| Database connectivity | MySQLi, prepared statements |
| Frontend | HTML, CSS, JavaScript |
| Local development | XAMPP or Docker Compose |
| Hosting | InfinityFree (public demo) |

## Run locally

1. Set up PHP 8.1+ with the `mysqli` extension and MySQL 8.0+ (for example, using XAMPP).
2. Import `schema.sql` into MySQL. It creates the local `praxe_app` database and its tables.
3. Copy `config.example.php` to `config.local.php` and enter your local database connection details.
4. Place the project in the web server's document root and open it in your browser.

For Docker, copy `.env.example` to `.env` and run `docker compose up --build` from the project directory.

The hosting-specific schema, `schema-hosting.sql`, is intended for a database that has already been created by a shared-hosting provider. Never commit `config.local.php` or `.env`; they contain private configuration.

## Project notes

PraxeTrack is a student portfolio project and its public deployment is intended as a demo. Use fictional test data rather than sensitive or real student information.

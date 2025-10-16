<!-- // path: README.md -->
# SOCKET

SOCKET is a PHP 8.3 mobile-first EV charger finder tailored for Ethiopia. It features a dark UI with blue highlights, a Leaflet-powered charger map, authentication, and administration tools for stations, advertisers, and publishers.

## Features

- 📍 **Interactive map** with Leaflet + OpenStreetMap showing charger availability status.
- 🔐 **Session-based authentication** with login, logout, and protected dashboard.
- 🛠️ **Admin CRUD** for managing charging stations, including status, connectors, and hours.
- 💳 **Chapa sandbox stub** for initializing and verifying EV charging payments.
- 🗃️ Dual database connectivity: MySQL (PDO) and SQLite.
- 📱 Mobile-first dark theme with persistent bottom navigation.

## Getting started

### Requirements

- PHP 8.3 with PDO extensions (`pdo_mysql` and/or `pdo_sqlite`).
- Composer (for autoloading) and a web server such as Apache or Nginx.
- MySQL 8+ or SQLite 3 (optional for local testing).

### Installation

1. Clone the repository and install Composer dependencies:
   ```bash
   composer install
   ```
2. Copy `.env.example` to `.env` (if you maintain one) or export the required environment variables in your web server configuration:
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `SQLITE_PATH` (optional fallback database file path)
   - `CHAPA_PUBLIC_KEY`, `CHAPA_SECRET_KEY`
   - `ADMIN_PHONE`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` (override sandbox credentials)
3. Create the database schema:
   ```bash
   mysql -u root -p socket < sql/schema.sql
   ```
4. Point your document root to the `public/` directory.

### Switching databases

The app prefers MySQL by default through `app/db.php`. To use SQLite instead:

1. Set the environment variable `DB_DRIVER=sqlite` in your server configuration.
2. Update the bootstrap include to use the SQLite connection by replacing `Socket\\getPdo()` with `Socket\\getSqlitePdo()` in entry files or create a small bootstrap file that checks `DB_DRIVER` and returns either connection. Example:
   ```php
   $pdo = getenv('DB_DRIVER') === 'sqlite' ? Socket\\getSqlitePdo() : Socket\\getPdo();
   ```
3. Ensure `SQLITE_PATH` points to a writable location (defaults to `storage/socket.sqlite`).

You can also populate the SQLite database using the same schema:
```bash
sqlite3 storage/socket.sqlite < sql/schema.sql
```

### Default access

- **Admin:** `+251911000000` / `admin123` (email optional, provided in schema and sandbox fallback)
- Additional roles (`advertiser`, `publisher`) can be created via SQL or admin tooling.

### Development tips

- Modify station data through `public/admin/stations.php`; changes immediately reflect on the map via the `/api/stations.php` endpoint.
- Leaflet tiles are loaded from public OpenStreetMap servers; ensure outbound internet is permitted.
- The `app/chapa.php` stub mimics Chapa responses for sandbox testing without external requests.

### Testing the API

Fetch the station list in JSON:
```bash
curl http://localhost/api/stations.php | jq
```

### Folder structure

```
public/
  index.php
  login.php
  logout.php
  dashboard.php
  admin/stations.php
  assets/style.css
  api/stations.php
app/
  db.php
  db.sqlite.php
  auth.php
  helpers.php
  chapa.php
sql/
  schema.sql
composer.json
README.md
```

## License

Released under the MIT License. See `LICENSE` if provided, or adapt as needed for your deployment.

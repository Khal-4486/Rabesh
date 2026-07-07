# Rabesh — Run Guide (Windows-first)

Setup and run instructions for the **Rabesh** used-automotive-parts marketplace:
a Laravel 11 (PHP 8.2) + MySQL backend that serves the `/api/v1` REST API (Flutter mobile)
and the `/merchant` + `/admin` Blade portals, plus a Flutter (Dart 3) mobile client.

> Conventions in this guide:
> - Commands are written for **PowerShell** on Windows 11. Where a POSIX shell differs, a Git Bash line is noted.
> - The repo root is the folder that contains `backend/`, `mobile/`, and `docs/`. Adjust paths to where you cloned it.
> - The backend lives in `backend/`; the Flutter app lives in `mobile/`.

---

## 1. Backend (Laravel 11 + MySQL)

### 1.1 Prerequisites — install PHP 8.2, Composer, MySQL

Open **PowerShell as Administrator** and install the toolchain with `winget`:

```powershell
# PHP 8.2 CLI (ships the php.exe used by artisan/composer)
winget install --id PHP.PHP.8.2 -e --source winget

# Composer (PHP dependency manager)
winget install --id Composer.Composer -e --source winget

# MySQL 8 Community Server (the SRS-mandated database)
winget install --id Oracle.MySQL -e --source winget

# Git (if not already installed)
winget install --id Git.Git -e --source winget
```

Close and reopen PowerShell so the updated `PATH` is picked up, then verify:

```powershell
php --version          # expect PHP 8.2.x
composer --version     # expect Composer 2.x
mysql --version        # expect Ver 8.0.x
```

**Enable the required PHP extensions.** Locate your `php.ini`:

```powershell
php --ini              # shows "Loaded Configuration File"
```

Open that `php.ini` and make sure these lines are **uncommented** (remove any leading `;`):

```ini
extension=pdo_mysql
extension=mysqli
extension=mbstring
extension=openssl
extension=fileinfo
extension=curl
extension=gd
extension=zip
```

Save, then confirm they are active:

```powershell
php -m | Select-String -Pattern "pdo_mysql|mbstring|openssl|fileinfo|gd"
```

> The `pdo_mysql` extension is required for MySQL. `gd` is used for image handling of part
> photos. If `php -m` does not list one of these, re-check the exact path from `php --ini`.

### 1.2 Create the `rabesh` database

Start the MySQL service (it is usually set to auto-start after the winget install):

```powershell
# Service name is typically MySQL80; list services if unsure:
Get-Service *mysql*
Start-Service MySQL80
```

Create the database (this matches `DB_DATABASE=rabesh` in `.env.example`):

```powershell
# Enter the MySQL root password you set during installation when prompted.
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS rabesh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Confirm it exists:

```powershell
mysql -u root -p -e "SHOW DATABASES LIKE 'rabesh';"
```

### 1.3 Install dependencies and configure the app

From the repo root:

```powershell
cd backend

# 1. Install PHP dependencies
composer install

# If Composer refuses to install Laravel 11.x citing security advisories
# ("Your requirements could not be resolved ... affected by security advisories"),
# the pinned framework is intentional (the SRS mandates Laravel 11). composer.json
# already sets audit.block-insecure=false; if your Composer still blocks, run:
#   composer install --no-security-blocking

# 2. Create the local environment file from the template
Copy-Item .env.example .env
#   Git Bash equivalent: cp .env.example .env

# 3. Generate the APP_KEY
php artisan key:generate

# 4. Symlink storage/app/public -> public/storage (serves uploaded part photos, avatars)
php artisan storage:link
```

Open `backend/.env` and set your **MySQL credentials** (the defaults assume `root` with an
empty password — change `DB_PASSWORD` to match what you set during the MySQL install):

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rabesh
DB_USERNAME=root
DB_PASSWORD=your_mysql_root_password
```

### 1.4 Migrate and seed

Run the migrations and load the demo dataset (accounts, catalog, vehicles, sample VINs):

```powershell
php artisan migrate --seed
```

> `--seed` runs `Database\Seeders\DatabaseSeeder`, which creates the demo accounts,
> categories, vehicle makes/models, the localized VIN matrix, and sample part listings.
> To reset and re-seed a dirty database during development: `php artisan migrate:fresh --seed`.

### 1.5 Serve the application

```powershell
php artisan serve
```

The app is now available at **http://127.0.0.1:8000**:

- REST API base URL: `http://127.0.0.1:8000/api/v1`
- Web portals: see [section 2](#2-web-portal-urls).

Leave this terminal running. (Optional: in a second terminal, run `php artisan queue:work`
to process queued notifications, and `php artisan pail` to tail logs.)

---

### 1.6 SQLite quick-start fallback (dev verification only)

MySQL is the mandated database. If you only want to spin the backend up quickly to verify it
compiles and responds — without installing MySQL — you can use SQLite:

```powershell
cd backend

# Create the empty SQLite database file
New-Item -ItemType File database/database.sqlite
#   Git Bash equivalent: touch database/database.sqlite

# Point the app at SQLite (edit backend/.env):
#   DB_CONNECTION=sqlite
#   and remove/comment the DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD lines
```

In `backend/.env`, set:

```ini
DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=rabesh
# DB_USERNAME=root
# DB_PASSWORD=
```

Then migrate, seed, and serve exactly as before:

```powershell
php artisan migrate --seed
php artisan serve
```

> Use SQLite **only** for a fast smoke test. Some MySQL-specific behavior (JSON columns,
> concurrent writes, decimal semantics) differs, so do all real testing against MySQL.

---

### 1.7 Seeded demo accounts

Every seeded account uses the password **`password`**. Sign in on the API (`POST /api/v1/auth/login`)
or the web portal (`/login`) using the **email** (login also accepts the phone number).

| Role        | Email                     | Password   | Status  | Where to use it |
|-------------|---------------------------|------------|---------|-----------------|
| Admin       | `admin@rabesh.ly`         | `password` | active  | Web `/admin` + admin API |
| Merchant    | `merchant@rabesh.ly`      | `password` | active  | Web `/merchant` + merchant API |
| Merchant 2  | `merchant2@rabesh.ly`     | `password` | active  | Web `/merchant` (second shop, for bidding demos) |
| Merchant (pending) | `pending.merchant@rabesh.ly` | `password` | pending | Log in blocked until admin approves — demo of FR-1.4 / FR-16.1 |
| Driver      | `driver@rabesh.ly`        | `password` | active  | Mobile driver shell + driver API |
| Driver (pending) | `pending.driver@rabesh.ly` | `password` | pending | Approval-gated driver (FR-16.1) |
| Customer    | `customer@rabesh.ly`      | `password` | active  | Mobile customer shell + customer API |
| Customer 2  | `customer2@rabesh.ly`     | `password` | active  | Second buyer (for chat/reviews demos) |

> - **Customers** register as `active` immediately (FR-1.3).
> - **Merchants and Drivers** register as `pending` and cannot log in until an admin approves
>   them (FR-1.4, FR-2.4). The two `pending.*` accounts above exist so you can exercise the
>   approval flow from the admin panel and confirm login is rejected beforehand.

### 1.8 Sample VINs to try (Smart Matching, UC-03 / FR-3.*)

The `vin_matrix` table is seeded with a small localized decode set. Enter any of these 17-character
VINs into the mobile VIN search, or call `GET /api/v1/vin/{vin}` (auth required as a customer):

| VIN                 | Decodes to (make / model / year / engine) |
|---------------------|-------------------------------------------|
| `JT2BF22K1W0123456` | Toyota Camry 2018 — 2.5L |
| `1HGСM82633A004352`* | Honda Accord 2015 — 2.4L |
| `WVWZZZ1JZXW000001`  | Volkswagen Golf 2016 — 1.6L |
| `WDBUF56X48B123456`  | Mercedes-Benz E-Class 2019 — 3.0L |
| `KMHDU46D07U000001`  | Hyundai Elantra 2017 — 2.0L |

> \* Use the exact values printed by the seeder — run
> `php artisan tinker --execute="\App\Models\VinEntry::with('vehicle.make','vehicle.model')->get(['vin'])->each(fn(\$v)=>print_r([\$v->vin]));"`
> to list the authoritative seeded VINs on your machine. A VIN with no match returns
> a "vehicle not recognized" response, which is the correct UC-03 fallback behavior.

---

## 2. Web portal URLs

The Blade portals are server-rendered and use the session guard (not Bearer tokens).
With `php artisan serve` running on port 8000:

| URL | Who | Purpose |
|-----|-----|---------|
| `http://127.0.0.1:8000/login` | Merchant + Admin | Shared portal login page. |
| `http://127.0.0.1:8000/merchant` | Merchant (active) | Merchant dashboard: inventory, incoming part requests, orders, bids (UC-12..UC-14). |
| `http://127.0.0.1:8000/admin` | Admin | Admin panel: user/listing approvals, disputes, review & chat moderation, analytics (UC-16..UC-18). |

> Merchants and Admins are **web-only**. Customers and Drivers use the Flutter app and are
> routed away from the portal. Logging into `/login` with a `pending` merchant/driver account
> is rejected with a "pending approval" message.

---

## 3. Mobile (Flutter / Dart 3)

The Flutter client serves the **Customer** and **Driver** roles. Merchant/Admin are rejected
on mobile with a message pointing to the web portal.

### 3.1 Install the Flutter SDK

```powershell
# Easiest on Windows 11:
winget install --id Google.Flutter -e --source winget
```

(Or download the Flutter SDK zip from flutter.dev, extract to `C:\src\flutter`, and add
`C:\src\flutter\bin` to your `PATH`.)

Verify the toolchain and let Flutter tell you what is missing (Android SDK, cmdline-tools, an emulator, etc.):

```powershell
flutter --version      # expect Flutter 3.x / Dart 3.x
flutter doctor
```

Accept the Android SDK licenses when prompted:

```powershell
flutter doctor --android-licenses
```

> You need **Android Studio** (for the Android SDK + an emulator/AVD) to run the Customer/Driver
> app on the Android emulator. Install it via `winget install --id Google.AndroidStudio -e`
> if `flutter doctor` reports the Android toolchain as missing.

### 3.2 Get the project ready

From the repo root:

```powershell
cd mobile

# Generate the platform folders (android/, ios/, etc.) for this checked-in lib/ + pubspec.
# Safe to run in an existing project: it fills in missing platform scaffolding only.
flutter create .

# Fetch Dart package dependencies
flutter pub get
```

### 3.3 Point the app at the backend API

The app reads its API base URL from a compile-time define named `API_BASE_URL`
(see `mobile/lib/core/constants` / the Dio API client in `mobile/lib/core`). Pick the value
that matches where the app runs:

| Target | `API_BASE_URL` | Why |
|--------|----------------|-----|
| Android emulator (AVD) | `http://10.0.2.2:8000/api/v1` | `10.0.2.2` is the emulator's alias for the host machine's `127.0.0.1`. |
| iOS simulator (macOS) | `http://127.0.0.1:8000/api/v1` | The simulator shares the host loopback. |
| Physical device (same Wi-Fi) | `http://<your-PC-LAN-IP>:8000/api/v1` | e.g. `http://192.168.1.20:8000/api/v1`. See below. |

Pass it at run time with `--dart-define` so no source edit is needed:

```powershell
# Android emulator (default demo target)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

> The default value baked into the app is `http://10.0.2.2:8000/api/v1` (Android emulator),
> so a bare `flutter run` on an emulator works out of the box once the backend is serving.

### 3.4 Run on a physical device

1. On the phone, enable **Developer options → USB debugging** (Android) and connect via USB
   (or use `adb pair`/`adb connect` for wireless debugging).
2. Find your PC's LAN IP so the phone can reach the backend:

   ```powershell
   ipconfig    # note the IPv4 address of your active Wi-Fi/Ethernet adapter, e.g. 192.168.1.20
   ```

3. Make sure the backend is reachable from the LAN. `php artisan serve` binds to `127.0.0.1`
   by default; bind to all interfaces so the phone can connect:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Allow port 8000 through the Windows firewall if prompted (or add an inbound rule).
4. Confirm the device is visible and run against your LAN IP:

   ```powershell
   flutter devices
   flutter run --dart-define=API_BASE_URL=http://192.168.1.20:8000/api/v1
   ```

> The phone and PC must be on the **same network**. `10.0.2.2` and `127.0.0.1` do **not** work
> from a physical device — you must use the PC's LAN IP.

---

## 4. Troubleshooting

**Backend**

| Symptom | Fix |
|---------|-----|
| `could not find driver` / `PDOException` on `migrate` | The `pdo_mysql` extension is off. Uncomment `extension=pdo_mysql` in the `php.ini` shown by `php --ini`, then re-run. For SQLite fallback enable `extension=pdo_sqlite`. |
| `SQLSTATE[HY000] [2002]` connection refused | MySQL service is not running (`Start-Service MySQL80`) or `DB_HOST`/`DB_PORT` in `.env` are wrong. |
| `Access denied for user 'root'@'localhost'` | `DB_USERNAME`/`DB_PASSWORD` in `.env` don't match your MySQL install. |
| `No application encryption key has been specified` | Run `php artisan key:generate`. |
| Config changes in `.env` not taking effect | `php artisan config:clear` (and `php artisan optimize:clear`). |
| Uploaded part images 404 | Run `php artisan storage:link`; ensure `FILESYSTEM_DISK=public`. On Windows the symlink needs Developer Mode enabled or an elevated shell. |
| `Class ... not found` after adding files | `composer dump-autoload`. |
| Login rejected for a merchant/driver you created | That is by design (FR-2.4) — the account is `pending`; approve it via the admin panel (`/admin`) or the seeded `admin@rabesh.ly`. |
| Seeder ran but data looks stale | `php artisan migrate:fresh --seed` to rebuild from scratch. |
| Port 8000 already in use | `php artisan serve --port=8001` (and update the mobile `API_BASE_URL` port). |

**Mobile**

| Symptom | Fix |
|---------|-----|
| `Connection refused` / `SocketException` from the app | Wrong `API_BASE_URL`. Emulator → `10.0.2.2`, simulator → `127.0.0.1`, physical device → PC LAN IP. Backend must be running. |
| App can't reach a physical device backend | Start the backend with `--host=0.0.0.0`, open port 8000 in the firewall, confirm phone & PC share a network. |
| `flutter run` fails with "no platforms" / missing `android/` | Run `flutter create .` in `mobile/` to generate platform folders. |
| `flutter doctor` reports Android toolchain issues | Install Android Studio + SDK, then `flutter doctor --android-licenses`. |
| `Cleartext HTTP traffic ... not permitted` (Android) | Expected on release builds. Debug builds allow cleartext; for a physical-device demo use a debug build, or configure a network-security-config to allow your LAN IP. |
| Merchant/Admin can't log in on the app | Correct behavior — those roles are web-only; use the portal at `/login`. |
| `pub get` failures | `flutter clean` then `flutter pub get`; ensure Dart 3.x via `flutter --version`. |

**General**

- Always start the **backend first**, then the mobile app.
- If anything behaves oddly after pulling new code: `composer install` + `php artisan migrate`
  on the backend, and `flutter pub get` on the mobile side.

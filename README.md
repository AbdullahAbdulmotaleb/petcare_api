# PetCare API

Backend service for the PetCare mobile app. Implements authentication, user/profile management, pets CRUD, appointments, notifications, file uploads, and related business rules.

> NOTE: This README intentionally omits secrets and credentials. Configure environment variables in `.env` (do not commit `.env`).

## Tech Stack
- PHP 8.x
- Laravel (Eloquent, Jobs, Notifications, Queues)
- Database: MySQL / PostgreSQL (migrations provided)
- Storage: Local disk or S3 via Laravel Filesystem
- Auth: Laravel Sanctum / token-based
- Tests: Pest / PHPUnit
- Realtime/Broadcast: Pusher (configurable)

## Quick Links
- Routes: `routes/`
- Models: `app/Models/`
- Controllers: `app/Http/Controllers/`
- Notifications: `app/Notifications/`
- Tests: `tests/`

## Prerequisites
- PHP 8.1+
- Composer
- A database (MySQL/Postgres)
- Optional: Redis (queues), S3 credentials (production)

## Local Setup

1. Clone & install

```bash
git clone <repo-url>
cd petCareApi
composer install
```

2. Environment

```bash
cp .env.example .env
# Edit .env to set DB, mail, queue and storage settings (do NOT commit .env)
php artisan key:generate
```

Recommended minimal `.env` changes for local development:

- `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `FILESYSTEM_DRIVER=public` (or configure S3)
- `QUEUE_CONNECTION=sync` (run jobs synchronously for local testing)

3. Database & storage

```bash
php artisan migrate --seed
php artisan storage:link
```

4. Run the server

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

## Running Tests

Run all tests with Pest / PHPUnit:

```bash
php artisan test
# or
./vendor/bin/pest
```

For faster tests you can use an in-memory sqlite database in your `phpunit.xml` or by overriding env during tests:

```env
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
QUEUE_CONNECTION=sync
```

Use fakes in tests: `Notification::fake()`, `Mail::fake()`, `Storage::fake('public')`, `Queue::fake()`.

## API Overview

- Base URL (local, versioned): `http://localhost:8000/api/v1`

### API Versioning

This project exposes a versioned API under the `/api/v1` prefix. The primary routes are defined in `routes/api_v1.php` and are mounted with the prefix `api/v1` (see `bootstrap/app.php`).

There are a small number of legacy/unversioned routes defined in `routes/api.php` (for example lightweight `POST /api/login` and `POST /api/register`). Those routes remain available but the mobile client and new integrations should target the versioned endpoints under `/api/v1` to ensure consistent behavior and future compatibility.

### Authentication
- Register (v1): `POST /api/v1/auth/register` — `name`, `email`, `password`, `password_confirmation` → returns user + token.
- Login (v1): `POST /api/v1/auth/login` — `email`, `password` → returns token.

### User / Profile
- Get current user (v1): `GET /api/v1/user` (Auth required)
- Update profile (v1): `POST /api/v1/user/profile` (or `PUT /api/v1/user`)
  - Auth: Bearer token
  - Content-Type: `multipart/form-data` for avatar uploads
  - Fields: `name` (required), `phone` (optional), `city` (required), `address` (required), `avatar` (file, optional)

Example cURL for multipart upload (v1):

```bash
curl -X POST "http://localhost:8000/api/v1/user/profile" \
  -H "Authorization: Bearer <TOKEN>" \
  -F "name=Jane Doe" \
  -F "phone=01000000000" \
  -F "city=Cairo" \
  -F "address=123 Street" \
  -F "avatar=@/path/to/avatar.jpg"
```

Success response: `200 OK` with JSON `data` containing updated user fields and `avatar_url`.

### Typical Resource Endpoints

- Pets: `GET /api/pets`, `POST /api/pets`, `GET /api/pets/{id}`, `PUT /api/pets/{id}`, `DELETE /api/pets/{id}`
- Appointments: `POST /api/appointments`, `GET /api/appointments`, `PUT /api/appointments/{id}`, `DELETE /api/appointments/{id}`

Adjust exact endpoints and payloads by inspecting `routes/`.

## File Uploads & Storage

- Avatars and media use the configured filesystem driver. For local dev run `php artisan storage:link`.
- Server-side validation must enforce allowed mime types and max size (e.g. 2MB).

## Error Handling

- Validation errors → `422 Unprocessable Entity` with `errors` keyed by field.
- Unauthorized → `401`.
- Forbidden → `403`.

## Development Tips

- Use `php artisan tinker` and model factories for quick data creation.
- Use `php artisan queue:work` (or Horizon) to process queued jobs in non-sync environments.
- For local S3 testing consider MinIO or configure local disk.

## CI / Deployment Notes

- CI steps typically: `composer install`, `php artisan migrate --env=testing --force`, `php artisan test`.
- Production recommendations: use Redis for queues, S3 for media, HTTPS, and proper monitoring.

## Security Best Practices

- Always validate on server-side and sanitize inputs.
- Limit allowed file types and sizes for uploads.
- Do not commit `.env` or secrets to the repository — use CI/CD secrets management.
- Use rate limiting for public auth endpoints.

## Recommended Tests

- Feature tests: auth flows, profile update (with `Storage::fake()`), pets CRUD with policy checks, appointments and notification dispatch.
- Unit tests: services, helpers, model accessors/mutators.
- Integration: ensure queued jobs run or use `QUEUE_CONNECTION=sync` in tests to run jobs inline.

## Reverb (Realtime) Configuration

This project includes support for Laravel Reverb (a Pusher-compatible WebSocket server) to provide real-time broadcasting for notifications, conversations, and other live features. Reverb is installed via the `laravel/reverb` package and configured in `config/reverb.php`.

Key points:
- Reverb is Pusher-compatible — client libraries that speak the Pusher protocol (e.g., Laravel Echo with Pusher) can connect to a Reverb server.
- The server configuration lives in `config/reverb.php` and is driven by environment variables.

Important environment variables (add these to your `.env` for environments that run the Reverb server or clients):

```env
# Reverb server instance settings
REVERB_SERVER=reverb
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
REVERB_SERVER_PATH=
REVERB_HOST=your.reverb.host  # public hostname (used by clients)
REVERB_PORT=8080
REVERB_SCHEME=http

# Reverb app credentials (generated during install)
REVERB_APP_KEY=your_app_key
REVERB_APP_SECRET=your_app_secret
REVERB_APP_ID=your_app_id

# Optional tuning
REVERB_MAX_REQUEST_SIZE=10000
REVERB_PULSE_INGEST_INTERVAL=15
REVERB_TELESCOPE_INGEST_INTERVAL=15
```

Frontend integration:
- The web client uses `resources/js/echo.js` and Vite environment variables starting with `VITE_REVERB_*`. During Reverb install the package scaffolds these env entries (see `vendor/laravel/reverb/src/Console/Commands/InstallCommand.php`).
- Example Vite variables (in your `.env` or `.env.local` for frontend builds):

```env
VITE_REVERB_APP_KEY=${REVERB_APP_KEY}
VITE_REVERB_HOST=${REVERB_HOST}
VITE_REVERB_PORT=${REVERB_PORT}
VITE_REVERB_SCHEME=${REVERB_SCHEME}
```

Mobile client (Flutter):
- The Flutter client includes `lib/src/core/network/realtime_service.dart` which expects Reverb configuration such as `REVERB_APP_KEY`, `REVERB_HOST`, `REVERB_SERVER_PORT`, and `REVERB_SCHEME`. Ensure the mobile app uses the same public host/port as the backend `REVERB_HOST`/`REVERB_PORT` values.

Running Reverb:
- Follow the Reverb package documentation for installation and running the Reverb server. The package includes an `install` command that can populate env values and scaffold client config.
- For local development you can run the Reverb server on the host defined by `REVERB_SERVER_HOST`/`REVERB_SERVER_PORT` and ensure firewalls allow connections on that port.

Security & production notes:
- Use TLS (`REVERB_SCHEME=https`) and proper hostnames in production.
- Restrict `allowed_origins` in `config/reverb.php` instead of `['*']`.
- Keep `REVERB_APP_SECRET` safe and do not commit it to the repo.


## Contributing

- Follow PSR-12 coding standards.
- Run tests and include tests for new features.
- Open issues for major changes and use PRs with descriptive titles.

## Useful Commands

```bash
# Install
composer install

# Env setup
cp .env.example .env
php artisan key:generate

# Migrate & seed
php artisan migrate --seed

# Storage link
php artisan storage:link

# Run server
php artisan serve

# Run tests
php artisan test
```

## Contact

Project: `petCareApi` — for ownership or questions see repository metadata or contact the maintainers.

---

If you want, I can now:
- extract and insert a full list of API endpoints from `routes/` into this README, or
- scaffold example Pest tests for the profile endpoint.
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

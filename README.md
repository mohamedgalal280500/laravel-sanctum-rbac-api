# Laravel Sanctum RBAC API

[![tests](../../actions/workflows/tests.yml/badge.svg)](../../actions/workflows/tests.yml)

A versioned REST API with Sanctum tokens, roles and permissions, built with Laravel 9. The example domain is the internal knowledge base of a small company.

![screenshot](docs/screenshot.png)

## Why I built this

This is a portfolio project, not a product in use. Most role and permission demos stop at "admins can, users can't", so I built one that deals with what comes after: people who manage roles but must not promote themselves, tokens that can do less than their owner, and documentation that stays true. It targets Laravel 9 on purpose, because many APIs in production still run on it.

## Features

- **Token authentication:** login, logout, expiring tokens, and a password change that signs out every other device.
- **Limited tokens:** users can create tokens for scripts with only some of their own permissions, for example `articles.view`.
- **Roles and permissions:** 12 permissions and 4 starting roles. Roles can be created, changed and assigned through the API.
- **No way to promote yourself:** nobody can grant, assign or manage access that they do not have.
- **Editorial workflow:** `draft → in_review → published`. Nobody can review their own article.
- **Lists:** filters, search, sorting and pagination.
- **Rate limiting:** 60 requests per minute per user, and 5 password attempts per minute per account and address.
- **OpenAPI 3 documentation** with a page to try every endpoint. The tests check every API response against it.

| | Reader | Author | Editor | Admin |
|---|:---:|:---:|:---:|:---:|
| Read published articles | ✓ | ✓ | ✓ | ✓ |
| Write articles, edit own drafts | | ✓ | ✓ | ✓ |
| Read, edit and delete any article | | | ✓ | ✓ |
| Publish or reject other people's articles | | | ✓ | ✓ |
| Manage categories | | | ✓ | ✓ |
| Manage users and roles | | | | ✓ |

## Tech stack

| | |
|---|---|
| Framework | **Laravel 9.52** on **PHP 8.2** |
| Authentication | Laravel Sanctum 3 |
| Authorization | spatie/laravel-permission 6 with Laravel policies |
| Database | SQLite, or MySQL 8 |
| Documentation | OpenAPI 3.0, Swagger UI 5 |
| Quality | PHPUnit 9, league/openapi-psr7-validator, Laravel Pint, GitHub Actions |

## Architecture notes

```
app/
  Actions/             Work with rules of its own: issue tokens, change a status, assign roles
  Enums/               Permissions, starting roles, article statuses
  Http/
    Controllers/Api/V1/
    Requests/V1/       Validation
    Resources/V1/      The shape of every answer
  Policies/            Who may do what
docs/openapi.yaml      The contract that the tests enforce
routes/api/v1.php
```

- **One question decides access.** Every policy asks `User::isAllowedTo()`: do the user's roles allow this, *and* does the token? The permission package normally answers Laravel's gate checks by itself, based on roles alone. That is switched off, because it would let a limited token do everything its owner can.
- **Permissions are code, roles are data.** Permissions are an enum, since each one only means something to the code that checks it. Roles live in the database and can be changed at runtime.
- **Access cannot climb.** To assign a role, change a role or edit a user, you must hold every permission involved. Without that rule, anyone who manages users could reset the administrator's password. The `admin` role is fixed, and you cannot change your own account through the user endpoints, so the last administrator cannot lock themselves out.
- **Hidden means hidden.** A draft you may not see answers `404` with the same body as an article that does not exist. A `403` would confirm that it is there.
- **The workflow is strict.** `ChangeArticleStatus` checks the current status under a row lock, so two reviewers cannot both decide. A step that does not fit answers `409`.
- **The documentation is tested.** `ApiTestCase` validates each response against `docs/openapi.yaml` and fails on any undocumented field. Another test compares the routes with the documented paths in both directions.
- **Ready for a second version.** Routes, controllers, requests and resources are versioned. Models, policies and actions are shared.

**Out of scope:** public registration, password reset by email, and cookie login for single-page apps.

## Setup

You need PHP 8.2 with the `pdo_sqlite` extension, and Composer 2.

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve
```

To use MySQL instead, set the `DB_*` values in `.env` before you migrate.

Open http://localhost:8000 for the documentation. Run `POST /auth/login` there, then paste the token under **Authorize**. Every demo user has the password `password`:

| Role | Email |
|---|---|
| Admin | `admin@example.com` |
| Editor | `editor@example.com` |
| Author | `author@example.com` |
| Reader | `reader@example.com` |

The same from a terminal:

```bash
curl http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "editor@example.com", "password": "password", "device_name": "curl"}'

curl "http://localhost:8000/api/v1/articles?status=in_review&sort=title" \
  -H "Authorization: Bearer <token>"
```

For an installation without demo data, create the roles and the first administrator:

```bash
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan user:create "Your Name" you@example.com
```

Expired tokens are deleted by a daily scheduled task, which needs Laravel's scheduler: `php artisan schedule:work` locally, or a cron entry on a server.

## Running the tests

```bash
php artisan test
./vendor/bin/pint --test
```

The tests use an in-memory SQLite database. GitHub Actions also runs them on MySQL 8.

## Version note

This project targets Laravel 9 to show experience with legacy applications. **Laravel 9 no longer receives security fixes**, and PHP 8.2 reaches its end of life at the end of 2026. `composer audit` reports known advisories for this version, so do not deploy it to production as it is. One of them affected this API: very large numbers such as `1e999999999` exhausted the memory during validation. The code avoids that, and a test covers it.

Upgrading to Laravel 12 would involve:

- **Framework:** go through Laravel 10 and 11 one major version at a time, and move to a newer PHP version along the way.
- **Application structure:** the middleware aliases, the exception handler, the route setup and the schedule can move to `bootstrap/app.php` and `routes/console.php`. The old structure keeps working, so this is optional.
- **Controllers:** `authorizeResource()` is no longer part of the default base controller. Policies would be checked with `->can()` on the routes, as the workflow routes already do.
- **Policies:** `registerPolicies()` is called automatically from Laravel 10 on.
- **Sanctum 3 → 4:** its migration has to be in the application, which is already the case here.
- **Validation:** Laravel 11 has a `list` rule that replaces the `IsList` class.
- **Configuration:** `CACHE_DRIVER` becomes `CACHE_STORE` in new applications.
- **Tests:** PHPUnit 9 → 11, with static data providers.

`spatie/laravel-permission` 6 already supports Laravel 12.

# Deploying to Coolify with Railpack

## The build error

```
⚠ Package-lock.json detected, assuming npm
↳ Installing Node
↳ Pruning node dependencies
✖ No version available for php 8.1
Deployment failed
```

Railpack reads the PHP version **from `composer.json`** and only supports **8.2 and above**.
`composer.json` asked for `"php": "^8.1"`, so Railpack resolved 8.1 and stopped.

Fixed in the repo: `composer.json` now says `"php": ">=8.2 <8.4"`. The range matters —
Railpack picks the **newest** PHP that satisfies the constraint, and with a bare `>=8.2` it
resolved **8.6**, a not-yet-released PHP where `pecl` is missing and every extension has to
be compiled from source (that is why the rows and rows of `libtool: compile` scroll past).
The upper bound keeps it on 8.3.x, which Laravel 10 fully supports, while a local PHP 8.2
still satisfies `composer install`.

## Second error: `install-php-extensions ... redis` → `pecl: not found`

```
#28 104.2 ### INSTALLING REMOTE MODULE redis ###
#28 104.4 /usr/local/bin/install-php-extensions: 5779: pecl: not found
ERROR: process "install-php-extensions ... redis ..." did not complete successfully
```

Railpack adds the redis extension as soon as **any** of these is true:

- `REDIS_HOST` or `REDIS_URL` is set
- `CACHE_DRIVER`, `SESSION_DRIVER` or `QUEUE_CONNECTION` equals `redis`
- `composer.json` requires `redis` / `predis`

Your pasted `.env` still had `REDIS_HOST=127.0.0.1` from the stock Laravel file, so Railpack
tried to build the C extension. redis is not a bundled PHP module, so it needs PECL, which
the PHP 8.6 image does not ship.

**Delete `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `REDIS_URL` from Coolify.** The app
runs file cache, file sessions and the sync queue — nothing uses Redis.

`pdo_pgsql` in the same list means `DB_CONNECTION=pgsql` was visible at build time, so the
production database is PostgreSQL. If you actually created a MySQL service in Coolify, set
`DB_CONNECTION=mysql` / `DB_PORT=3306` and remove `ext-pdo_pgsql` from `composer.json`.

## Extensions are now declared in composer.json

`ext-bcmath`, `ext-gd`, `ext-intl`, `ext-pdo_pgsql`, `ext-zip` are required there, so
Railpack installs them from the build plan itself instead of relying on
`RAILPACK_PHP_EXTENSIONS` being ticked "available at build time".

## Application settings (Coolify → your app → General)

| Field | Value |
|---|---|
| Build strategy | **Railpack** |
| Site type | Dynamic |
| Base directory | `/` |
| Publish directory | `/` — Railpack/FrankenPHP already serves `/app/public` for Laravel, do not point it at `/public` |
| Port | `80` (FrankenPHP listens on `$PORT`, Coolify sets it) |

## Environment variables that matter for the build

| Variable | Value | Why |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_KEY` | `base64:…` | `php artisan key:generate --show` locally, paste the output |
| `APP_URL` | `https://your-domain` | |
| `APP_DEBUG` | `false` | |
| `DB_CONNECTION` / `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | from the Coolify database service | |
| `RAILPACK_PHP_EXTENSIONS` | `exif` (optional) | gd / zip / intl / bcmath / pdo_pgsql are now declared in `composer.json`; add anything extra here |
| `REDIS_HOST` | **do not set** | presence of this variable makes Railpack build the redis extension, which fails |
| `RAILPACK_SKIP_MIGRATIONS` | `true` **only if** you keep `php artisan migrate` in Coolify's post-deployment field — otherwise leave it unset and Railpack's Laravel starter runs the migrations for you |

## Frontend build

`package.json` is detected, so Railpack installs Node, runs the build script (`vite build`)
and prunes the dev dependencies. `public/build` must therefore exist in the image — that is
normal for a Laravel + Vite app; nothing to configure.

## After the first successful deploy

```
php artisan migrate --force
php artisan db:seed --class=PermissionsSeeder     # roles + the list/view back-fill
php artisan db:seed --class=PlatformDemoSeeder    # optional demo clients
php artisan storage:link
php artisan optimize:clear
```

(or put those in Coolify's **Post-deployment** field; the container already runs migrations
on start unless `RAILPACK_SKIP_MIGRATIONS=true`.)

## Leftovers you can ignore

`nixpacks.toml` in the repo root comes from an earlier Railway template (nginx + supervisor +
12 queue workers). Railpack ignores it. Delete it if you want a clean tree, or keep it in
case you ever switch the build strategy back to Nixpacks.

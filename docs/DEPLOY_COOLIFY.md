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

Fixed in the repo: `composer.json` now says `"php": ">=8.2"` and `composer.lock` was
re-hashed to match (nothing else in the lock changed). PHP 8.1 has been end-of-life since
November 2023, so this is the right floor anyway. Local PHP is 8.2, which still satisfies it.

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
| `RAILPACK_PHP_EXTENSIONS` | `gd,zip,intl,bcmath,exif` | the app needs GD (DomPDF/QR/Excel), Zip (Excel), intl and bcmath; the rest are installed by default |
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

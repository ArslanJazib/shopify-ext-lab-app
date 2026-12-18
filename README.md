# Shopify Ext Lab App

A practice Shopify embedded app built with **Laravel 13** and **[kyon147/laravel-shopify](https://github.com/Kyon147/laravel-shopify)**.

It's a learning lab and a starter template. Each practice project adds a module that mirrors a real app, covering authentication, expiring offline tokens, the GraphQL Admin API, webhooks, billing, theme app extensions and Shopify Functions.

---

## Stack

| Layer | Choice |
|---|---|
| Backend | Laravel 13, PHP 8.2+ (tested on 8.5) |
| Shopify package | `kyon147/laravel-shopify` v28 |
| Admin UI | Blade + Polaris web components + App Bridge 4 |
| Shopify API | GraphQL Admin API only (no REST) |
| Local tooling | Shopify CLI, WAMP (PHP and MySQL only) |
| Database | MySQL / MariaDB |
| Queue | `database` driver |

---

## Prerequisites

- A Shopify account with access to the team organization in the **Dev Dashboard**, and a **passkey or two-step authentication** turned on (the CLI requires it)
- A development store in that organization
- PHP 8.2+ on the command line (`php -v`)
- Composer
- Node.js LTS and Shopify CLI: `npm install -g @shopify/cli@latest`
- MySQL or MariaDB (WAMP is fine)

---

## Setup (Windows + WAMP)

You don't need WAMP's Apache for this project. The Shopify CLI runs Laravel with `php artisan serve` behind an HTTPS tunnel. Keep WAMP running for PHP and MySQL only.

### 1. Check the command-line PHP

```powershell
where php     # should point to C:\wamp64\bin\php\php8.x.x\php.exe
php -v
```

WAMP keeps **separate php.ini files** for Apache and the command line. Edit the command-line one, `C:\wamp64\bin\php\php8.x.x\php.ini`, and enable:

```ini
extension=openssl
extension=curl
extension=mbstring
extension=fileinfo
extension=pdo_mysql
extension=intl
```

To avoid `cURL error 60` when calling Shopify, download `cacert.pem` from https://curl.se/docs/caextract.html and add:

```ini
curl.cainfo = "C:\wamp64\cacert.pem"
openssl.cafile = "C:\wamp64\cacert.pem"
```

### 2. Install

```powershell
git clone <repo-url> shopify-ext-lab-app
cd shopify-ext-lab-app
composer install
copy .env.example .env
php artisan key:generate
```

Create an empty MySQL database (for example `shopify_ext_lab_app`), then:

```powershell
php artisan migrate
```

### 3. Configure `.env`

```dotenv
APP_NAME=Shopify-Ext-Lab-App
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopify_ext_lab_app
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

SHOPIFY_API_KEY=        # Client ID from the Dev Dashboard
SHOPIFY_API_SECRET=     # Client secret from the Dev Dashboard
SHOPIFY_API_SCOPES=read_products,write_products
SHOPIFY_EXPIRING_OFFLINE_TOKENS=true
```

> ⚠️ **Don't add an empty `SHOPIFY_APP_NAMESPACE=` line.** See [Troubleshooting](#shop-not-found-duplicate-entry-or-getdomain-on-null).
>
> ⚠️ **Don't change `APP_KEY` after shops have installed.** Refresh tokens are stored encrypted with it.

### 4. Link to Shopify

```powershell
shopify app config link
```

Choose the **team organization** (not a personal one) and create or select the app. This writes the `client_id` into `shopify.app.toml`.

Check that `shopify.app.toml` contains:

```toml
application_url = "https://example.com"   # replaced by the tunnel during dev
embedded = true

[build]
automatically_update_urls_on_dev = true

[access_scopes]
scopes = "read_products,write_products"   # must match SHOPIFY_API_SCOPES

[auth]
redirect_urls = [ "https://example.com/authenticate" ]
```

`shopify.web.toml` (already committed) tells the CLI how to run Laravel:

```toml
name = "ext-lab"
roles = ["frontend", "backend"]

[commands]
dev = "php artisan serve"
```

No port flag is needed: the CLI sets `SERVER_PORT`, and `php artisan serve` uses it.

### 5. Run

Open three PowerShell terminals in the project folder:

| Terminal | Command | Why |
|---|---|---|
| 1 | `shopify app dev` | Starts Laravel, the HTTPS tunnel and the dev preview |
| 2 | `php artisan queue:work` | Webhook jobs and token migration/refresh jobs |
| 3 | `php artisan schedule:work` | Daily offline token refresh |

When terminal 1 shows `✅ Ready`, press **`p`** to open the app in your dev store's admin.

> **Never open the tunnel URL directly** in the browser. kyon147 needs the context Shopify passes into the admin iframe. Opening it directly shows a login page or `MissingShopDomainException`. That's expected.

Press **`g`** in terminal 1 to open GraphiQL for testing Admin API queries.

---

## Required code changes (already in this repo)

If you start a new kyon147 project from scratch, these are the changes that made it work on Laravel 13 behind the Shopify CLI tunnel.

### Trust the tunnel's proxy headers (`bootstrap/app.php`)

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*');
})
```

Without this, Laravel sees `http://localhost` and generates URLs that the https Shopify admin blocks.

### Force https URLs (`app/Providers/AppServiceProvider.php`)

```php
public function boot(): void
{
    Schema::defaultStringLength(191);

    if (! $this->app->environment('testing')) {
        URL::forceScheme('https');
    }
}
```

### Allow the shop model in the cache (`config/cache.php`)

```php
'serializable_classes' => [
    App\Models\User::class,
],
```

Laravel 13 blocks unserializing cached objects by default, and kyon147's `IframeProtection` middleware caches the shop model.

### Schedule token refresh (`routes/console.php`)

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('shopify-app:refresh-expiring-offline-tokens')->daily();
```

---

## Troubleshooting

### Shop not found: duplicate entry, or `getDomain()` on null

**Symptoms:** `Duplicate entry 'shop@...' for key 'users_email_unique'`, or `Call to a member function getDomain() on null` in `InstallShop.php`.

**Cause:** an empty `SHOPIFY_APP_NAMESPACE=` line in `.env`. kyon147 then filters shops by `shopify_namespace = ''`, but rows are saved with `NULL`, so the package can't find the shop it just created.

**Fix:** delete that line from `.env`, run `php artisan optimize:clear`, and reload the app.

**Diagnose:**
```php
// php artisan tinker
\App\Models\User::where('name', 'your-store.myshopify.com')->toRawSql();
```

### "The script tried to access a property on an incomplete object"

**Cause:** Laravel 13's `serializable_classes` cache hardening.

**Fix:** add `App\Models\User::class` to `serializable_classes` in `config/cache.php`, then run `php artisan cache:clear`.

### 403: "Non-expiring access tokens are no longer accepted"

**Cause:** new apps must use expiring offline tokens.

**Fix:** set `SHOPIFY_EXPIRING_OFFLINE_TOKENS=true`, run `php artisan optimize:clear`, keep `queue:work` running, then either reinstall the dev shop (delete its row in `users`) or run:

```powershell
php artisan shopify-app:migrate-expiring-offline-tokens --shop=your-store.myshopify.com --dry-run
php artisan shopify-app:migrate-expiring-offline-tokens --shop=your-store.myshopify.com
```

### "Find this app in the pages where you work"

**Cause:** `shopify app dev` isn't running, or the dev preview was cleared.

**Fix:** start `shopify app dev` and open the app with **`p`**.

### Blank page or mixed content errors

Check that the `trustProxies` and `forceScheme` changes are in place, then run `php artisan optimize:clear`. Look in the browser console (F12) for `Mixed Content` or `frame-ancestors` errors.

### "This action requires you to log in with a secure method"

Turn on a passkey or two-step authentication on your Shopify account, then:

```powershell
shopify auth logout
shopify app dev
```

### Polaris components look unstyled

The page needs `https://cdn.shopify.com/shopifycloud/polaris.js`. Use `layouts/shopify.blade.php`, which loads it, instead of extending the package layout directly.

---

## Practice projects

| # | Project | Mirrors | Covers |
|---|---|---|---|
| 1 | Store inspector | — | Auth, GraphQL basics, Polaris layout, App Bridge |
| 2 | Bulk product manager | Show Variants, Swatches | Products, variants, collections, inventory, metafields, metaobjects, files |
| 3 | Order ops | WhatsApp Order, COD apps | Webhooks, GDPR, uninstall, lifecycle jobs, draft orders, fulfillment |
| 4 | Request a quote / hide price | Request a Quote Hide Price | Theme app extension, app embed, App Proxy, billing |
| 5 | Quantity limits + BOGO | Quantity Selector, B2B Bulk Order, BOGO | Shopify Functions, discounts, testing, deployment |

---

## Conventions

- **GraphQL only.** No `->rest()` calls.
- **Always check `$response['errors']`** before reading `$response['body']`.
- **Every query is scoped to the current shop.** Never query shop data without the shop.
- **Webhook jobs are queued and idempotent:** store the webhook ID with a unique index.
- **Scopes in `shopify.app.toml` match `SHOPIFY_API_SCOPES`.**
- **No ScriptTags or theme file edits.** Use theme app extensions.
- **Polaris web components** for all new admin screens.
- **Never commit or paste secrets:** `.env`, client secret, access tokens, or `id_token` values from URLs.

---

## Useful links

- [kyon147/laravel-shopify wiki](https://github.com/Kyon147/laravel-shopify/wiki)
- [Shopify GraphQL Admin API reference](https://shopify.dev/docs/api/admin-graphql)
- [Polaris web components](https://shopify.dev/docs/api/app-home/polaris-web-components)
- [Theme app extensions](https://shopify.dev/docs/apps/build/online-store/theme-app-extensions)
- [Shopify Functions](https://shopify.dev/docs/api/functions)
- [App requirements checklist](https://shopify.dev/docs/apps/launch/app-requirements-checklist)
- [Built for Shopify requirements](https://shopify.dev/docs/apps/launch/built-for-shopify/requirements)
- [GraphQL cookbook (Shopify App Development 2026)](https://github.com/fayyaz315/shopify-app-development-2026)
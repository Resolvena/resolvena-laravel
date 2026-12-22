<p align="center">
  <img src="https://raw.githubusercontent.com/Resolvena/.github/main/profile/resolvena-icon.svg" width="72" alt="">
</p>

<h1 align="center">Resolvena for Laravel</h1>

<p align="center">
  The <a href="https://resolvena.com">Resolvena</a> AI support messenger on a Laravel site: one Blade component puts it on the page, and the signed-in user is introduced with proof.
</p>

<p align="center">
  <a href="https://github.com/Resolvena/resolvena-laravel/actions/workflows/ci.yml"><img src="https://github.com/Resolvena/resolvena-laravel/actions/workflows/ci.yml/badge.svg" alt="CI"></a>
  <a href="https://packagist.org/packages/resolvena/laravel"><img src="https://img.shields.io/packagist/v/resolvena/laravel?label=resolvena%2Flaravel" alt="Packagist"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20" alt="Laravel 12, 13">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4" alt="PHP 8.2+">
  <a href="./LICENSE"><img src="https://img.shields.io/badge/license-MIT-0e7c86" alt="MIT"></a>
</p>

## Install

```sh
composer require resolvena/laravel
```

Put the key from **Settings → Install** in your Resolvena workspace in `.env`, and the identity secret from the same page beside it:

```dotenv
RESOLVENA_KEY=d24_pk_…
RESOLVENA_IDENTITY_SECRET=…
```

Then, once, in your layout before `</body>`:

```blade
<x-resolvena />
```

That's the whole setup. The messenger is in the corner of every page that uses the layout, in the app's language (Persian or English), and a signed-in user is greeted by name.

`@resolvena` does the same as the component in one line. `php artisan vendor:publish --tag=resolvena-config` copies the config file if you want to change the defaults.

## What it does

- **Prints the tag.** One `async` script from Resolvena; the messenger itself lives in a frame the script opens, so a fix on the service reaches your site without a Composer update.
- **Introduces the signed-in user, with proof.** When a secret is set, the server signs an HS256 JWT of the user's id and profile and puts it on the tag as `data-user-token`. Resolvena checks the signature before trusting any field inside it. Nobody can edit the page and claim to be another customer. Signing happens in Laravel, on the server. The secret never reaches the browser.
- **Follows the app.** `App::getLocale()` decides Persian or English; the config or the component's props fix a theme, a corner or a locale.

## Identity: JWT (recommended) and legacy HMAC

JWT is the default whenever `RESOLVENA_IDENTITY_SECRET` is set. The token carries `sub` (the user id), `iat`, `exp`, and any of `name`, `email`, `phone`, `plan` and `attributes` that the package has. Every field inside a valid token is stored as a verified fact.

The older HMAC handoff is still there. `Resolvena::sign($id)` is `hmac_sha256(secret, id)`, and `RESOLVENA_SIGNATURE=hmac` puts that hash on `data-user` the way earlier versions did. HMAC proves only the id; name, email, phone and plan beside it are unverified claims.

Without a secret the tag still sends unsigned `data-user`, as a claim.

**Keep the secret on the server.** Do not put `RESOLVENA_IDENTITY_SECRET` in Blade, JavaScript, a public env var, or a mobile app. A page gets a short-lived JWT that this package signed; it never gets the secret.

A JWT lasts one hour by default (`RESOLVENA_TOKEN_TTL=3600`) and never more than a day.

## Configuration

`config/resolvena.php`, every key with an environment variable:

| Key | Env | Default | |
| --- | --- | --- | --- |
| `enabled` | `RESOLVENA_ENABLED` | `true` | Off means no tag, whatever else is set. |
| `key` | `RESOLVENA_KEY` | — | The workspace's public key. No key, no tag. |
| `secret` | `RESOLVENA_IDENTITY_SECRET` | — | Signs the user. Without it users are sent as a claim. Never expose this to the browser. |
| `signature` | `RESOLVENA_SIGNATURE` | `jwt` | `jwt` (recommended) or `hmac` for the legacy id-only hash. |
| `token_ttl` | `RESOLVENA_TOKEN_TTL` | `3600` | JWT lifetime in seconds. Capped at `86400`. |
| `locale` | `RESOLVENA_LOCALE` | app locale | `fa` or `en`. |
| `theme` | `RESOLVENA_THEME` | match the page | `light` or `dark`. |
| `alignment` | `RESOLVENA_ALIGNMENT` | `right` | Which bottom corner. |
| `identify` | `RESOLVENA_IDENTIFY` | `true` | Tell the messenger who is signed in. |
| `guard` | `RESOLVENA_GUARD` | default guard | Which guard to ask. |
| `origin` | `RESOLVENA_ORIGIN` | `https://resolvena.com` | Only for a self-hosted Resolvena. |

Per page, the component's props win: `<x-resolvena theme="dark" alignment="left" locale="fa" />`.

## Deciding what is sent

In a service provider's `boot()`:

```php
use Resolvena\Laravel\Facades\Resolvena;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

// Introduce users by your CRM id instead of the primary key, with a plan,
// a phone number and a few traits. The id is signed after this runs, so it
// stays proven. Return null to keep the visitor anonymous.
Resolvena::identifyUsing(function (Authenticatable $user, array $data): ?array {
    $data['id'] = $user->crm_id;
    $data['phone'] = $user->phone;
    $data['plan'] = $user->subscription?->plan;
    $data['attributes'] = [
        'orders' => $user->orders()->count(),
        'city' => $user->city,
    ];

    return $data;
});

// Keep the messenger off some pages.
Resolvena::loadWhen(fn (Request $request): bool => ! $request->is('admin/*'));
```

`attributes` is a flat map of at most 50 keys. Values must be strings, numbers or booleans.

`Resolvena::user()` returns the identity fields the package resolved, `Resolvena::token()` the HS256 JWT, `Resolvena::sign($id)` the legacy HMAC on its own, and `Resolvena::tag()` the whole tag as an `HtmlString` — for a layout that is not Blade.

## Development

```sh
composer install
composer lint      # Laravel Pint
composer analyse   # Larastan, level 6
composer test      # PHPUnit on Orchestra Testbench
```

CI runs the tests on PHP 8.2–8.4 against Laravel 12 and 13. See [CONTRIBUTING.md](CONTRIBUTING.md) for how changes ship and [SECURITY.md](SECURITY.md) for reporting vulnerabilities.

## License

[MIT](LICENSE) © Resolvena. The JavaScript SDK lives in [resolvena-js](https://github.com/Resolvena/resolvena-js), the WordPress plugin in [resolvena-wordpress](https://github.com/Resolvena/resolvena-wordpress).

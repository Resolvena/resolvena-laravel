# Changelog

All notable changes to `resolvena/laravel`. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org).

## [Unreleased]

## [0.2.0] — 2026-12-22

### Added

- HS256 JWT identity handoff, signed on the server with the workspace secret. With a secret set, the tag carries `data-user-token` by default. Tokens include `sub`, `iat`, `exp`, and optional `name`, `email`, `phone`, `plan` and `attributes`. Default lifetime is 3600 seconds, capped at 86400. `Resolvena::token()` issues a token for the signed-in user or for a given identity.
- `phone` and `attributes` (a flat scalar map, at most 50 keys) in user extraction and `Resolvena::identifyUsing()`.
- `signature` (`jwt` or `hmac`) and `token_ttl` in `config/resolvena.php`.

### Changed

- JWT is the default proof when a secret is configured. Legacy HMAC (`Resolvena::sign()`, `data-user` with `hash`) remains available with `RESOLVENA_SIGNATURE=hmac`. Without a secret, unsigned `data-user` is unchanged.

### Fixed

- PHP sources and tests match Laravel Pint (`ordered_imports`), so `composer lint` succeeds.

## [0.1.0] — 2026-09-12

### Added

- `<x-resolvena />` and `@resolvena`: the messenger tag, loaded `async` from Resolvena, with the app's locale, and the configured theme and corner — overridable per page through the component's props.
- The signed-in user on the tag, id signed with the workspace secret (`hmac_sha256`), so Resolvena greets them by name and nobody can claim to be somebody else. `Resolvena::identifyUsing()` rewrites or vetoes what is sent; `Resolvena::loadWhen()` keeps the tag off some requests.
- `config/resolvena.php`, every key with an environment variable; `php artisan vendor:publish --tag=resolvena-config`.
- The `Resolvena` facade: `tag()`, `attributes()`, `user()`, `sign()`, `locale()`, `enabled()`.
- Tested on PHP 8.2–8.4 against Laravel 12 and 13. Laravel 11 is not supported: it carries unpatched security advisories that Composer refuses to install.

[Unreleased]: https://github.com/Resolvena/resolvena-laravel/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/Resolvena/resolvena-laravel/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/Resolvena/resolvena-laravel/releases/tag/v0.1.0

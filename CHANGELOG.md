# Changelog

All notable changes to `resolvena/laravel`. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org).

## [Unreleased]

## [0.1.1] — 2026-12-19

### Fixed

- PHP sources and tests match Laravel Pint (`ordered_imports`), so `composer lint` succeeds.

## [0.1.0] — 2026-09-12

### Added

- `<x-resolvena />` and `@resolvena`: the messenger tag, loaded `async` from Resolvena, with the app's locale, and the configured theme and corner — overridable per page through the component's props.
- The signed-in user on the tag, id signed with the workspace secret (`hmac_sha256`), so Resolvena greets them by name and nobody can claim to be somebody else. `Resolvena::identifyUsing()` rewrites or vetoes what is sent; `Resolvena::loadWhen()` keeps the tag off some requests.
- `config/resolvena.php`, every key with an environment variable; `php artisan vendor:publish --tag=resolvena-config`.
- The `Resolvena` facade: `tag()`, `attributes()`, `user()`, `sign()`, `locale()`, `enabled()`.
- Tested on PHP 8.2–8.4 against Laravel 12 and 13. Laravel 11 is not supported: it carries unpatched security advisories that Composer refuses to install.

[Unreleased]: https://github.com/Resolvena/resolvena-laravel/compare/v0.1.1...HEAD
[0.1.1]: https://github.com/Resolvena/resolvena-laravel/releases/tag/v0.1.1
[0.1.0]: https://github.com/Resolvena/resolvena-laravel/releases/tag/v0.1.0

# Contributing

Thanks for looking. This repo holds the Resolvena Laravel package — the messenger tag as a Blade component, and the signed identity of the signed-in user.

## Setup

- PHP 8.2 or newer and [Composer](https://getcomposer.org). `composer install` brings Testbench, Pint and Larastan.

## Working on it

- `composer test` — PHPUnit on [Orchestra Testbench](https://packages.tools/testbench), so the tests run inside a real Laravel application without one being set up.
- `composer lint` — Laravel's code style, with Pint. `composer lint:fix` fixes what it can.
- `composer analyse` — Larastan at level 6.
- To try it against a particular Laravel: `composer require "laravel/framework:^12.0" "orchestra/testbench:^10.0" --no-update && composer update`, which is what CI does for each supported version.

## What a change needs

1. **A test.** A bug fix comes with the test that would have caught it. A feature comes with tests for what it does and for what it refuses.
2. **A changelog line** under _Unreleased_ in `CHANGELOG.md`, for anything a user of the package would notice.
3. **The README.** If behaviour changed, the README describes the new behaviour.

## Releasing

Move the _Unreleased_ notes under a version in `CHANGELOG.md` and tag `vX.Y.Z`. The release workflow makes the GitHub release; Packagist picks the tag up on its own.

## Things that are already decided

- **The secret stays on the server.** It signs the user in PHP (an HS256 JWT by default, or the legacy HMAC of the id) and is never printed, never put on the page. A change that exposes it is a bug, not a feature.
- **The package carries no UI.** It prints one script tag; the messenger is served by Resolvena in its own frame. A change to how the messenger looks belongs in Resolvena, not here.
- **The loader's names do not change.** `widget.js` installs `window.dastyar24` and posts messages with `source: "dastyar24"`; those predate the Resolvena brand and are a contract with every site that embeds the script.
- **One tag, two spellings.** `<x-resolvena />` and `@resolvena` print the same thing through the same method. Anything the component can do, `Resolvena::tag()` can do without Blade.

## Reporting a bug

Open an issue with the Laravel and PHP versions, the config that matters, what you expected, and the tag that was printed instead.

## Code of conduct

Be kind and be specific. See [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md).

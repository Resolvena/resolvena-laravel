<?php

declare(strict_types=1);

namespace Resolvena\Laravel;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

/**
 * The messenger tag, and who it says is signed in.
 *
 * The tag is the same one the Install page hands out — `widget.js` from the
 * service with the workspace key and a few data attributes on it. The
 * messenger itself lives in a frame the script opens, so nothing here
 * carries a copy of the UI: a fix on the service reaches every site
 * without a Composer update.
 *
 * The part worth a package is the signed-in user. The site already knows
 * who is on the page; without this the agent meets every customer as a
 * stranger. The mechanism is the one every messenger uses: the workspace
 * has a secret, this server computes hmac_sha256(secret, user id) and puts
 * it on the page beside the user's details, and Resolvena recomputes and
 * compares before it trusts a word. The secret never reaches the browser;
 * a customer cannot forge a hash for somebody else.
 */
final class Resolvena
{
    public const DEFAULT_ORIGIN = 'https://resolvena.com';

    /** @var (Closure(Authenticatable, array<string, mixed>): mixed)|null */
    private ?Closure $identify = null;

    /** @var (Closure(Request): mixed)|null */
    private ?Closure $loadWhen = null;

    public function __construct(private readonly Application $app) {}

    /**
     * Decide what the messenger is told about the signed-in user.
     *
     * The callback gets the user and the fields the package would send —
     * `id`, `email`, `name` — and returns the fields to send instead; `id`,
     * `email`, `name` and `plan` are read. Return null to keep the visitor
     * anonymous. The id is signed after the callback runs, so a changed id
     * is still proven.
     *
     * @param  callable(Authenticatable, array<string, mixed>): mixed  $callback
     */
    public function identifyUsing(callable $callback): self
    {
        $this->identify = Closure::fromCallable($callback);

        return $this;
    }

    /**
     * Decide, per request, whether the tag is printed at all.
     *
     * `Resolvena::loadWhen(fn (Request $request) => ! $request->is('admin/*'));`
     *
     * @param  callable(Request): mixed  $callback
     */
    public function loadWhen(callable $callback): self
    {
        $this->loadWhen = Closure::fromCallable($callback);

        return $this;
    }

    /**
     * Whether this request gets the messenger: switched on, a key to load
     * it with, and nothing in `loadWhen` against it.
     */
    public function enabled(): bool
    {
        if (! $this->config()->get('resolvena.enabled', true) || $this->key() === '') {
            return false;
        }
        if ($this->loadWhen === null) {
            return true;
        }

        return (bool) ($this->loadWhen)($this->app->make('request'));
    }

    /** The workspace's public key. */
    public function key(): string
    {
        return trim((string) $this->config()->get('resolvena.key', ''));
    }

    /** The secret that signs user ids; empty when the site cannot prove who is signed in. */
    public function secret(): string
    {
        return trim((string) $this->config()->get('resolvena.secret', ''));
    }

    /** Where the messenger is loaded from, without a trailing slash. */
    public function origin(): string
    {
        $origin = rtrim(trim((string) $this->config()->get('resolvena.origin', '')), '/');

        return $origin !== '' ? $origin : self::DEFAULT_ORIGIN;
    }

    /**
     * The locale the messenger opens in: the configured one when it names
     * one, otherwise the app's. The messenger speaks Persian and English, so
     * an app in anything else gets English rather than a guess.
     */
    public function locale(): string
    {
        $configured = (string) $this->config()->get('resolvena.locale', '');
        if ($configured === 'fa' || $configured === 'en') {
            return $configured;
        }

        return str_starts_with($this->app->getLocale(), 'fa') ? 'fa' : 'en';
    }

    /** What the site's server is asked to compute. */
    public function sign(int|string $id): string
    {
        return hash_hmac('sha256', (string) $id, $this->secret());
    }

    /**
     * The signed-in user as the tag carries them, or null for a visitor.
     *
     * Signed when the secret is set; sent as a claim (which Resolvena marks as
     * one) when it is not.
     *
     * @return array<string, string>|null
     */
    public function user(): ?array
    {
        if (! $this->config()->get('resolvena.identify', true)) {
            return null;
        }

        $guard = $this->config()->get('resolvena.guard');
        $user = $this->app->make(Auth::class)->guard(is_string($guard) && $guard !== '' ? $guard : null)->user();
        if (! $user instanceof Authenticatable) {
            return null;
        }

        $data = [
            'id' => (string) $user->getAuthIdentifier(),
            'email' => $this->attribute($user, 'email'),
            'name' => $this->attribute($user, 'name'),
        ];

        if ($this->identify !== null) {
            $data = ($this->identify)($user, $data);
            if (! is_array($data) || ! isset($data['id']) || (string) $data['id'] === '') {
                return null;
            }
        }

        $out = [];
        foreach (['id', 'email', 'name', 'plan'] as $field) {
            if (isset($data[$field]) && is_scalar($data[$field]) && (string) $data[$field] !== '') {
                $out[$field] = (string) $data[$field];
            }
        }

        if ($this->secret() !== '') {
            $out['hash'] = $this->sign($out['id']);
        }

        return $out;
    }

    /**
     * The tag's data attributes: everything the loader reads.
     *
     * The loader knows `data-key`, `data-locale`, `data-theme`,
     * `data-alignment`, `data-horizontal-padding`, `data-vertical-padding`
     * and `data-user`. Overrides win; a null override removes one.
     *
     * @param  array<string, string|int|null>  $overrides
     * @return array<string, string>
     */
    public function attributes(array $overrides = []): array
    {
        $attributes = [
            'data-key' => $this->key(),
            'data-locale' => $this->locale(),
        ];

        $theme = $this->config()->get('resolvena.theme');
        if ($theme === 'light' || $theme === 'dark') {
            $attributes['data-theme'] = $theme;
        }
        if ($this->config()->get('resolvena.alignment') === 'left') {
            $attributes['data-alignment'] = 'left';
        }

        $user = $this->user();
        if ($user !== null) {
            $attributes['data-user'] = (string) json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        foreach ($overrides as $name => $value) {
            if ($value === null || $value === '') {
                unset($attributes[$name]);
            } else {
                $attributes[$name] = (string) $value;
            }
        }

        return $attributes;
    }

    /**
     * The tag, ready to print — or nothing, when the request gets no messenger.
     *
     * @param  array<string, string|int|null>  $overrides
     */
    public function tag(array $overrides = []): HtmlString
    {
        if (! $this->enabled()) {
            return new HtmlString('');
        }

        $html = '<script async src="'.self::escape($this->origin().'/widget.js').'"';
        foreach ($this->attributes($overrides) as $name => $value) {
            $html .= ' '.$name.'="'.self::escape($value).'"';
        }

        return new HtmlString($html.'></script>');
    }

    private function config(): Config
    {
        return $this->app->make(Config::class);
    }

    private function attribute(Authenticatable $user, string $name): ?string
    {
        $value = $user->{$name} ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

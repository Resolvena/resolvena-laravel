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
 * stranger. The workspace has a secret. By default this server signs an
 * HS256 JWT of the user's id and profile and puts the token on the page;
 * Resolvena verifies it before it trusts a word. The older HMAC of the id
 * alone is still available. The secret never reaches the browser; a
 * customer cannot forge a token or a hash for somebody else.
 */
final class Resolvena
{
    public const DEFAULT_ORIGIN = 'https://resolvena.com';

    /** Default JWT lifetime: one hour, matching the service. */
    public const DEFAULT_TOKEN_TTL = 3600;

    /** The service refuses a token that lives longer than a day. */
    public const MAX_TOKEN_TTL = 86400;

    /** The service refuses a token longer than this. */
    public const MAX_TOKEN_CHARS = 4096;

    private const MAX_SUB = 200;

    private const MAX_NAME = 200;

    private const MAX_EMAIL = 320;

    private const MAX_PLAN = 120;

    private const MAX_ATTRIBUTES = 50;

    private const MAX_ATTRIBUTE_KEY = 64;

    private const MAX_ATTRIBUTE_TEXT = 1000;

    /** @var (Closure(Authenticatable, array<string, mixed>): mixed)|null */
    private ?Closure $identify = null;

    /** @var (Closure(Request): mixed)|null */
    private ?Closure $loadWhen = null;

    public function __construct(private readonly Application $app) {}

    /**
     * Decide what the messenger is told about the signed-in user.
     *
     * The callback gets the user and the fields the package would send —
     * `id`, `email`, `name`, and `phone` when the user has one — and
     * returns the fields to send instead; `id`, `email`, `name`, `phone`,
     * `plan` and `attributes` are read. Return null to keep the visitor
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

    /**
     * How a signed-in user is proven: `jwt` (the default) or `hmac`.
     *
     * Anything other than `hmac` is treated as JWT, so a typo does not
     * silently drop back to the older, weaker handoff.
     */
    public function signature(): string
    {
        $mode = strtolower(trim((string) $this->config()->get('resolvena.signature', 'jwt')));

        return $mode === 'hmac' ? 'hmac' : 'jwt';
    }

    /**
     * How long a JWT is valid, in seconds. Default one hour; never more
     * than a day, which is the longest the service will accept.
     */
    public function tokenTtl(): int
    {
        $ttl = (int) $this->config()->get('resolvena.token_ttl', self::DEFAULT_TOKEN_TTL);
        if ($ttl < 1) {
            $ttl = self::DEFAULT_TOKEN_TTL;
        }

        return min($ttl, self::MAX_TOKEN_TTL);
    }

    /** What the site's server is asked to compute for the legacy HMAC handoff. */
    public function sign(int|string $id): string
    {
        return hash_hmac('sha256', (string) $id, $this->secret());
    }

    /**
     * An HS256 JWT for the signed-in user, or for the identity given.
     *
     * Null when there is no secret, no user, or no usable id. Signing
     * happens here, on the server; the secret is never part of the token.
     *
     * @param  array<string, mixed>|null  $user
     */
    public function token(?array $user = null, ?int $ttl = null): ?string
    {
        if ($this->secret() === '') {
            return null;
        }

        $identity = $user === null ? $this->user() : $this->normalize($user);
        if ($identity === null) {
            return null;
        }

        $lifetime = $ttl ?? $this->tokenTtl();
        if ($lifetime < 1) {
            $lifetime = self::DEFAULT_TOKEN_TTL;
        }
        $lifetime = min($lifetime, self::MAX_TOKEN_TTL);

        $now = time();
        $payload = [
            'sub' => $identity['id'],
            'iat' => $now,
            'exp' => $now + $lifetime,
        ];
        foreach (['name', 'email', 'phone', 'plan'] as $field) {
            if (isset($identity[$field]) && is_string($identity[$field]) && $identity[$field] !== '') {
                $payload[$field] = $identity[$field];
            }
        }
        if (isset($identity['attributes']) && is_array($identity['attributes']) && $identity['attributes'] !== []) {
            $payload['attributes'] = $identity['attributes'];
        }

        $token = $this->encodeJwt($payload);
        if (strlen($token) <= self::MAX_TOKEN_CHARS) {
            return $token;
        }

        unset($payload['attributes']);
        $token = $this->encodeJwt($payload);

        return strlen($token) <= self::MAX_TOKEN_CHARS ? $token : null;
    }

    /**
     * The signed-in user as the package knows them, or null for a visitor.
     *
     * In HMAC mode, signed when the secret is set (`hash` is the HMAC of
     * the id). In JWT mode the proof is `token()`, not a field here. Sent
     * as a claim (which Resolvena marks as one) when there is no secret.
     *
     * @return array<string, mixed>|null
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
            'phone' => $this->attribute($user, 'phone'),
        ];

        if ($this->identify !== null) {
            $data = ($this->identify)($user, $data);
            if (! is_array($data) || ! isset($data['id']) || is_bool($data['id']) || (string) $data['id'] === '') {
                return null;
            }
        }

        $out = $this->normalize($data);
        if ($out === null) {
            return null;
        }

        if ($this->secret() !== '' && $this->signature() === 'hmac') {
            $out['hash'] = $this->sign($out['id']);
        }

        return $out;
    }

    /**
     * The tag's data attributes: everything the loader reads.
     *
     * The loader knows `data-key`, `data-locale`, `data-theme`,
     * `data-alignment`, `data-horizontal-padding`, `data-vertical-padding`,
     * `data-user` and `data-user-token`. Overrides win; a null override
     * removes one.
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
            if ($this->secret() !== '' && $this->signature() === 'jwt') {
                $token = $this->token($user);
                if ($token !== null) {
                    $attributes['data-user-token'] = $token;
                }
            } else {
                $attributes['data-user'] = (string) json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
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

        return is_scalar($value) && ! is_bool($value) ? (string) $value : null;
    }

    /**
     * The identity fields the messenger will accept, cleaned to the
     * service's limits. Null when there is no usable id.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function normalize(array $data): ?array
    {
        if (! isset($data['id']) || is_bool($data['id']) || ! is_scalar($data['id'])) {
            return null;
        }

        $id = trim((string) $data['id']);
        if ($id === '' || mb_strlen($id) > self::MAX_SUB) {
            return null;
        }

        $out = ['id' => $id];
        foreach (['email' => self::MAX_EMAIL, 'name' => self::MAX_NAME, 'phone' => self::MAX_EMAIL, 'plan' => self::MAX_PLAN] as $field => $max) {
            $value = $this->text($data[$field] ?? null, $max);
            if ($value !== null) {
                $out[$field] = $value;
            }
        }

        $attributes = $this->traits($data['attributes'] ?? null);
        if ($attributes !== []) {
            $out['attributes'] = $attributes;
        }

        return $out;
    }

    /**
     * A flat map of scalar traits, at most fifty keys.
     *
     * @return array<string, bool|int|float|string>
     */
    private function traits(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $key => $value) {
            if (count($out) >= self::MAX_ATTRIBUTES) {
                break;
            }
            $name = trim((string) $key);
            if ($name === '' || mb_strlen($name) > self::MAX_ATTRIBUTE_KEY) {
                continue;
            }
            if (is_bool($value) || is_int($value)) {
                $out[$name] = $value;

                continue;
            }
            if (is_float($value)) {
                if (is_finite($value)) {
                    $out[$name] = $value;
                }

                continue;
            }
            if (! is_string($value)) {
                continue;
            }
            $text = $this->text($value, self::MAX_ATTRIBUTE_TEXT, keepEmpty: true);
            if ($text !== null) {
                $out[$name] = $text;
            }
        }

        return $out;
    }

    private function text(mixed $value, int $max, bool $keepEmpty = false): ?string
    {
        if (! is_scalar($value) || is_bool($value)) {
            return null;
        }

        $text = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', (string) $value));
        if ($text === '') {
            return $keepEmpty ? '' : null;
        }
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, $max);
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encodeJwt(array $payload): string
    {
        $header = self::base64Url((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
        $body = self::base64Url((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $signingInput = $header.'.'.$body;
        $signature = self::base64Url(hash_hmac('sha256', $signingInput, $this->secret(), true));

        return $signingInput.'.'.$signature;
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

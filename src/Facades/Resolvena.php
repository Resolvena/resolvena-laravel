<?php

declare(strict_types=1);

namespace Resolvena\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Resolvena\Laravel\Resolvena identifyUsing(callable $callback)
 * @method static \Resolvena\Laravel\Resolvena loadWhen(callable $callback)
 * @method static bool enabled()
 * @method static string key()
 * @method static string secret()
 * @method static string origin()
 * @method static string locale()
 * @method static string signature()
 * @method static int tokenTtl()
 * @method static string sign(int|string $id)
 * @method static string|null token(array<string, mixed>|null $user = null, int|null $ttl = null)
 * @method static array<string, mixed>|null user()
 * @method static array<string, string> attributes(array<string, string|int|null> $overrides = [])
 * @method static \Illuminate\Support\HtmlString tag(array<string, string|int|null> $overrides = [])
 *
 * @see \Resolvena\Laravel\Resolvena
 */
final class Resolvena extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Resolvena\Laravel\Resolvena::class;
    }
}

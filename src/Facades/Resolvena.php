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
 * @method static string sign(int|string $id)
 * @method static array<string, string>|null user()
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

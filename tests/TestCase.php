<?php

declare(strict_types=1);

namespace Resolvena\Laravel\Tests;

use Illuminate\Auth\GenericUser;
use Orchestra\Testbench\TestCase as Orchestra;
use Resolvena\Laravel\ResolvenaServiceProvider;

abstract class TestCase extends Orchestra
{
    public const KEY = 'd24_pk_oPJYZVIIFNlTucNtha4LLFdh';

    public const SECRET = 'd951a306786d19b30bd5b1c8aa6902183cbb38d0df87a670fd338b09cdc942ee';

    /** @return array<int, class-string> */
    protected function getPackageProviders($app): array
    {
        return [ResolvenaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('resolvena.key', self::KEY);
        $app['config']->set('app.locale', 'en');
    }

    /** A signed-in customer, the way any guard would hand one over. */
    protected function signIn(array $attributes = []): GenericUser
    {
        $user = new GenericUser($attributes + [
            'id' => 42,
            'email' => 'sara@example.com',
            'name' => 'سارا محمدی',
        ]);
        $this->actingAs($user);

        return $user;
    }

    /** The data-user JSON out of a rendered tag. */
    protected function userOn(string $html): ?array
    {
        if (! preg_match('/data-user="([^"]*)"/', $html, $m)) {
            return null;
        }

        return json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5), true);
    }
}

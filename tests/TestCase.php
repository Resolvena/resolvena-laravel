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

    /** The data-user-token JWT out of a rendered tag. */
    protected function tokenOn(string $html): ?string
    {
        if (! preg_match('/data-user-token="([^"]*)"/', $html, $m)) {
            return null;
        }

        return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
    }

    /**
     * Header and payload of an HS256 JWT, after checking the signature.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected function decodeJwt(string $token, string $secret = self::SECRET): array
    {
        $parts = explode('.', $token);
        $this->assertCount(3, $parts, 'a JWT has three segments');

        [$headerPart, $payloadPart, $signaturePart] = $parts;
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $headerPart.'.'.$payloadPart, $secret, true)), '+/', '-_'), '=');
        $this->assertSame($expected, $signaturePart);

        $header = json_decode($this->base64UrlDecode($headerPart), true);
        $payload = json_decode($this->base64UrlDecode($payloadPart), true);
        $this->assertIsArray($header);
        $this->assertIsArray($payload);

        return [$header, $payload];
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}

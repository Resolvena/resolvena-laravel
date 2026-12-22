<?php

declare(strict_types=1);

namespace Resolvena\Laravel\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Resolvena\Laravel\Facades\Resolvena;

/** Who the tag says is signed in, and the proof beside it. */
final class IdentityTest extends TestCase
{
    public function test_sign_is_hmac_sha256_of_the_id_with_the_secret(): void
    {
        config()->set('resolvena.secret', self::SECRET);

        $this->assertSame(hash_hmac('sha256', '42', self::SECRET), Resolvena::sign(42));
        $this->assertSame(Resolvena::sign('42'), Resolvena::sign(42));
    }

    public function test_a_signed_in_user_with_a_secret_is_proven_with_a_jwt(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        $html = Resolvena::tag()->toHtml();
        $this->assertStringNotContainsString('data-user=', $html);
        $this->assertStringNotContainsString(self::SECRET, $html);

        $token = $this->tokenOn($html);
        $this->assertNotNull($token);
        $this->assertSame($token, Resolvena::token());

        [$header, $payload] = $this->decodeJwt($token);
        $this->assertSame('HS256', $header['alg']);
        $this->assertSame('JWT', $header['typ']);
        $this->assertSame('42', $payload['sub']);
        $this->assertSame('sara@example.com', $payload['email']);
        $this->assertSame('سارا محمدی', $payload['name']);
        $this->assertSame(3600, $payload['exp'] - $payload['iat']);
        $this->assertEqualsWithDelta(time(), $payload['iat'], 2);

        $user = Resolvena::user();
        $this->assertSame('42', $user['id']);
        $this->assertArrayNotHasKey('hash', $user);
    }

    public function test_hmac_mode_still_puts_the_hash_on_data_user(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        config()->set('resolvena.signature', 'hmac');
        $this->signIn();

        $html = Resolvena::tag()->toHtml();
        $this->assertStringNotContainsString('data-user-token', $html);

        $user = $this->userOn($html);
        $this->assertSame('42', $user['id']);
        $this->assertSame('sara@example.com', $user['email']);
        $this->assertSame('سارا محمدی', $user['name']);
        $this->assertSame(Resolvena::sign(42), $user['hash']);
    }

    public function test_without_a_secret_the_user_is_a_claim(): void
    {
        $this->signIn();

        $user = Resolvena::user();

        $this->assertSame('42', $user['id']);
        $this->assertArrayNotHasKey('hash', $user);
        $this->assertNull(Resolvena::token());

        $html = Resolvena::tag()->toHtml();
        $this->assertStringContainsString('data-user=', $html);
        $this->assertStringNotContainsString('data-user-token', $html);
        $this->assertSame('42', $this->userOn($html)['id']);
    }

    public function test_the_switch_turns_it_off(): void
    {
        config()->set('resolvena.identify', false);
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        $this->assertNull(Resolvena::user());
        $this->assertNull(Resolvena::token());
        $html = Resolvena::tag()->toHtml();
        $this->assertStringNotContainsString('data-user', $html);
        $this->assertStringNotContainsString('data-user-token', $html);
    }

    public function test_a_user_without_email_or_name_sends_only_what_it_has(): void
    {
        $this->signIn(['email' => null, 'name' => '']);

        $this->assertSame(['id' => '42'], Resolvena::user());
    }

    public function test_phone_and_attributes_are_read_from_the_user_and_the_callback(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn(['phone' => '09123456789']);

        $this->assertSame('09123456789', Resolvena::user()['phone']);

        Resolvena::identifyUsing(static function (Authenticatable $user, array $data): array {
            $data['plan'] = 'gold';
            $data['attributes'] = [
                'orders' => 12,
                'vip' => true,
                'score' => 1.5,
                'city' => 'Tehran',
                'nested' => ['nope' => true],
                'empty' => null,
            ];
            $data['junk'] = 'ignored';

            return $data;
        });

        $user = Resolvena::user();
        $this->assertSame('gold', $user['plan']);
        $this->assertSame('09123456789', $user['phone']);
        $this->assertSame(
            ['orders' => 12, 'vip' => true, 'score' => 1.5, 'city' => 'Tehran'],
            $user['attributes'],
        );
        $this->assertArrayNotHasKey('junk', $user);

        [, $payload] = $this->decodeJwt((string) Resolvena::token());
        $this->assertSame('09123456789', $payload['phone']);
        $this->assertSame('gold', $payload['plan']);
        $this->assertSame(12, $payload['attributes']['orders']);
        $this->assertTrue($payload['attributes']['vip']);
        $this->assertSame(1.5, $payload['attributes']['score']);
        $this->assertSame('Tehran', $payload['attributes']['city']);
        $this->assertArrayNotHasKey('nested', $payload['attributes']);
    }

    public function test_identify_using_can_rewrite_and_the_id_is_signed_afterwards(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        Resolvena::identifyUsing(static function (Authenticatable $user, array $data): array {
            $data['id'] = 'crm_'.$data['id'];
            $data['plan'] = 'gold';
            $data['junk'] = 'ignored';

            return $data;
        });

        $user = Resolvena::user();

        $this->assertSame('crm_42', $user['id']);
        $this->assertSame('gold', $user['plan']);
        $this->assertArrayNotHasKey('junk', $user);
        $this->assertArrayNotHasKey('hash', $user);

        [, $payload] = $this->decodeJwt((string) Resolvena::token());
        $this->assertSame('crm_42', $payload['sub']);
        $this->assertSame('gold', $payload['plan']);
    }

    public function test_identify_using_still_signs_the_rewritten_id_in_hmac_mode(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        config()->set('resolvena.signature', 'hmac');
        $this->signIn();

        Resolvena::identifyUsing(static function (Authenticatable $user, array $data): array {
            $data['id'] = 'crm_'.$data['id'];
            $data['plan'] = 'gold';

            return $data;
        });

        $user = Resolvena::user();

        $this->assertSame('crm_42', $user['id']);
        $this->assertSame(Resolvena::sign('crm_42'), $user['hash']);
    }

    public function test_identify_using_can_veto(): void
    {
        $this->signIn();
        Resolvena::identifyUsing(static fn (): null => null);

        $this->assertNull(Resolvena::user());
    }

    public function test_the_guard_can_be_chosen(): void
    {
        config()->set('resolvena.guard', 'no-such-guard');
        $this->signIn();

        $this->expectException(\InvalidArgumentException::class);
        Resolvena::user();
    }

    public function test_token_ttl_defaults_to_an_hour_and_is_capped_at_a_day(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        $this->assertSame(3600, Resolvena::tokenTtl());

        config()->set('resolvena.token_ttl', 120);
        [, $payload] = $this->decodeJwt((string) Resolvena::token());
        $this->assertSame(120, $payload['exp'] - $payload['iat']);

        config()->set('resolvena.token_ttl', 100000);
        $this->assertSame(86400, Resolvena::tokenTtl());
        [, $payload] = $this->decodeJwt((string) Resolvena::token());
        $this->assertSame(86400, $payload['exp'] - $payload['iat']);

        [, $payload] = $this->decodeJwt((string) Resolvena::token(null, 90));
        $this->assertSame(90, $payload['exp'] - $payload['iat']);
    }

    public function test_token_can_be_issued_for_a_given_identity(): void
    {
        config()->set('resolvena.secret', self::SECRET);

        $token = Resolvena::token([
            'id' => 'u_1024',
            'email' => 'sara@example.com',
            'name' => 'Sara',
        ]);

        $this->assertNotNull($token);
        [, $payload] = $this->decodeJwt($token);
        $this->assertSame('u_1024', $payload['sub']);
        $this->assertSame('sara@example.com', $payload['email']);
        $this->assertSame('Sara', $payload['name']);
    }

    public function test_attributes_stop_at_fifty_keys_and_drop_oversized_keys(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        $traits = [];
        for ($i = 0; $i < 55; $i++) {
            $traits['k'.$i] = $i;
        }
        $traits[str_repeat('x', 65)] = 'too-long';

        Resolvena::identifyUsing(static function (Authenticatable $user, array $data) use ($traits): array {
            $data['attributes'] = $traits;

            return $data;
        });

        $attributes = Resolvena::user()['attributes'];
        $this->assertCount(50, $attributes);
        $this->assertArrayHasKey('k0', $attributes);
        $this->assertArrayHasKey('k49', $attributes);
        $this->assertArrayNotHasKey('k50', $attributes);
        $this->assertArrayNotHasKey(str_repeat('x', 65), $attributes);
    }

    public function test_profile_fields_are_trimmed_and_control_characters_stripped(): void
    {
        $this->signIn(['name' => "  Sara\x00  ", 'email' => " sara@example.com\n"]);

        $user = Resolvena::user();
        $this->assertSame('Sara', $user['name']);
        $this->assertSame('sara@example.com', $user['email']);
    }

    public function test_a_boolean_id_is_refused(): void
    {
        $this->signIn();
        Resolvena::identifyUsing(static function (Authenticatable $user, array $data): array {
            $data['id'] = true;

            return $data;
        });

        $this->assertNull(Resolvena::user());
    }
}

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

    public function test_a_signed_in_user_with_a_secret_is_proven(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        $user = $this->userOn(Resolvena::tag()->toHtml());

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
    }

    public function test_the_switch_turns_it_off(): void
    {
        config()->set('resolvena.identify', false);
        $this->signIn();

        $this->assertNull(Resolvena::user());
        $this->assertStringNotContainsString('data-user', Resolvena::tag()->toHtml());
    }

    public function test_a_user_without_email_or_name_sends_only_what_it_has(): void
    {
        $this->signIn(['email' => null, 'name' => '']);

        $this->assertSame(['id' => '42'], Resolvena::user());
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
}

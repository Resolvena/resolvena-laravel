<?php

declare(strict_types=1);

namespace Resolvena\Laravel\Tests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Resolvena\Laravel\Facades\Resolvena;

/** The tag on the page: when it appears, and what it carries. */
final class TagTest extends TestCase
{
    public function test_the_tag_loads_the_messenger_async_from_the_service(): void
    {
        $html = Resolvena::tag()->toHtml();

        $this->assertStringStartsWith('<script async src="https://resolvena.com/widget.js"', $html);
        $this->assertStringContainsString('data-key="'.self::KEY.'"', $html);
        $this->assertStringContainsString('data-locale="en"', $html);
        $this->assertStringEndsWith('></script>', $html);
        $this->assertStringNotContainsString('data-user', $html, 'a visitor is nobody');
        $this->assertStringNotContainsString('data-user-token', $html);
    }

    public function test_nothing_is_printed_without_a_key(): void
    {
        config()->set('resolvena.key', '');

        $this->assertSame('', Resolvena::tag()->toHtml());
        $this->assertFalse(Resolvena::enabled());
    }

    public function test_the_switch_turns_it_off(): void
    {
        config()->set('resolvena.enabled', false);

        $this->assertSame('', Resolvena::tag()->toHtml());
    }

    public function test_load_when_decides_per_request(): void
    {
        Resolvena::loadWhen(static fn (Request $request): bool => ! $request->is('admin/*'));

        $this->get('/admin/orders');
        $this->assertSame('', Resolvena::tag()->toHtml());

        $this->get('/shop');
        $this->assertStringContainsString('data-key', Resolvena::tag()->toHtml());
    }

    public function test_the_locale_follows_the_app_unless_told_otherwise(): void
    {
        $this->assertSame('en', Resolvena::locale());

        app()->setLocale('fa');
        $this->assertSame('fa', Resolvena::locale());

        app()->setLocale('de');
        $this->assertSame('en', Resolvena::locale(), 'a language the messenger does not speak gets English');

        config()->set('resolvena.locale', 'fa');
        $this->assertSame('fa', Resolvena::locale());
    }

    public function test_theme_and_corner_ride_only_when_set(): void
    {
        $this->assertSame(['data-key' => self::KEY, 'data-locale' => 'en'], Resolvena::attributes());

        config()->set('resolvena.theme', 'dark');
        config()->set('resolvena.alignment', 'left');

        $attributes = Resolvena::attributes();
        $this->assertSame('dark', $attributes['data-theme']);
        $this->assertSame('left', $attributes['data-alignment']);
    }

    public function test_overrides_win_and_null_removes(): void
    {
        config()->set('resolvena.theme', 'dark');

        $attributes = Resolvena::attributes(['data-theme' => null, 'data-vertical-padding' => 32]);

        $this->assertArrayNotHasKey('data-theme', $attributes);
        $this->assertSame('32', $attributes['data-vertical-padding']);
    }

    public function test_a_self_hosted_origin_loses_its_slash(): void
    {
        config()->set('resolvena.origin', 'https://staging.example.com/');

        $this->assertStringContainsString('src="https://staging.example.com/widget.js"', Resolvena::tag()->toHtml());
    }

    public function test_the_blade_component_prints_the_same_tag(): void
    {
        $this->assertSame(Resolvena::tag()->toHtml(), trim(Blade::render('<x-resolvena />')));

        $html = Blade::render('<x-resolvena theme="dark" alignment="left" locale="fa" />');
        $this->assertStringContainsString('data-theme="dark"', $html);
        $this->assertStringContainsString('data-alignment="left"', $html);
        $this->assertStringContainsString('data-locale="fa"', $html);
    }

    public function test_the_directive_prints_the_same_tag(): void
    {
        $this->assertSame(Resolvena::tag()->toHtml(), trim(Blade::render('@resolvena')));
        $this->assertStringContainsString(
            'data-theme="light"',
            Blade::render("@resolvena(['data-theme' => 'light'])"),
        );
    }

    public function test_attribute_values_are_escaped(): void
    {
        $this->signIn(['name' => 'Sara "<script>" O\'Neil']);

        $html = Resolvena::tag()->toHtml();

        $this->assertStringNotContainsString('<script>"', $html);
        $this->assertStringNotContainsString('</script>"', $html);
        $this->assertSame('Sara "<script>" O\'Neil', $this->userOn($html)['name'], 'and the browser reads it back intact');
    }

    public function test_a_jwt_rides_on_the_tag_when_the_secret_is_set(): void
    {
        config()->set('resolvena.secret', self::SECRET);
        $this->signIn();

        $html = Resolvena::tag()->toHtml();

        $this->assertStringContainsString('data-user-token="', $html);
        $this->assertStringNotContainsString('data-user=', $html);
        $this->assertStringNotContainsString(self::SECRET, $html);
        $this->assertNotNull($this->tokenOn($html));
        $this->assertSame(Resolvena::attributes()['data-user-token'], $this->tokenOn($html));
    }
}

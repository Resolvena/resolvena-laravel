<?php

declare(strict_types=1);

namespace Resolvena\Laravel\View\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;
use Resolvena\Laravel\Resolvena;

/**
 * `<x-resolvena />` — the messenger tag as a Blade component.
 *
 * Put it once, in the layout, before `</body>`. The props override the
 * config for that one page: `<x-resolvena theme="dark" alignment="left" />`.
 */
final class Messenger extends Component
{
    public function __construct(
        private readonly Resolvena $resolvena,
        public ?string $locale = null,
        public ?string $theme = null,
        public ?string $alignment = null,
    ) {}

    public function render(): HtmlString
    {
        return $this->resolvena->tag(array_filter([
            'data-locale' => $this->locale,
            'data-theme' => $this->theme,
            'data-alignment' => $this->alignment,
        ], static fn (?string $value): bool => $value !== null && $value !== ''));
    }
}

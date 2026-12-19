<?php

declare(strict_types=1);

namespace Resolvena\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Resolvena\Laravel\View\Components\Messenger;

/**
 * Wires the package in: the config, one singleton, a Blade component and a
 * directive that both print the same tag.
 */
final class ResolvenaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/resolvena.php', 'resolvena');

        $this->app->singleton(Resolvena::class, static fn (Application $app): Resolvena => new Resolvena($app));
        $this->app->alias(Resolvena::class, 'resolvena');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/resolvena.php' => $this->app->configPath('resolvena.php'),
            ], 'resolvena-config');
        }

        // <x-resolvena /> in a layout, before </body>.
        Blade::component(Messenger::class, 'resolvena');

        // @resolvena does the same in one line, with optional overrides:
        // @resolvena(['data-theme' => 'dark']).
        Blade::directive('resolvena', static function (?string $expression): string {
            $arguments = trim((string) $expression) === '' ? '' : $expression;

            return "<?php echo app(\\Resolvena\\Laravel\\Resolvena::class)->tag({$arguments}); ?>";
        });
    }
}

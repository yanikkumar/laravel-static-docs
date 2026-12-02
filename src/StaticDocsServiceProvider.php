<?php

namespace YanikKumar\StaticDocs;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use YanikKumar\StaticDocs\Console\Commands\SeedDummyDocsCommand;
use YanikKumar\StaticDocs\Services\DocsManager;

class StaticDocsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/static-docs.php', 'static-docs');

        $this->app->singleton(DocsManager::class, function () {
            return new DocsManager(config('static-docs'));
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'static-docs');

        Blade::component('static-docs::components.help-button', 'static-docs-help-button');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SeedDummyDocsCommand::class,
            ]);

            $this->publishes([
                __DIR__ . '/../config/static-docs.php' => config_path('static-docs.php'),
            ], 'static-docs-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/static-docs'),
            ], 'static-docs-views');
        }
    }
}

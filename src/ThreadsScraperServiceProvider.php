<?php

namespace Threads\Scraper;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use Threads\Scraper\Commands\ScrapeThreadsCommand;
use Threads\Scraper\Services\Exporter;
use Threads\Scraper\Services\ThreadsParser;
use Threads\Scraper\Services\ThreadsScraper;
use Threads\Scraper\Support\ProxyManager;

class ThreadsScraperServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/threads-scraper.php', 'threads-scraper');

        $this->app->singleton(ThreadsScraper::class, function ($app) {
            $config = $app['config']->get('threads-scraper');
            $proxyManager = new ProxyManager($config);

            return new ThreadsScraper(
                http: $app->make(HttpFactory::class),
                config: $config,
                proxyManager: $proxyManager
            );
        });

        $this->app->singleton(ThreadsParser::class, fn () => new ThreadsParser());

        $this->app->singleton(Exporter::class, function ($app) {
            /** @var FilesystemFactory $filesystem */
            $filesystem = $app['filesystem'];

            return new Exporter(
                filesystem: $filesystem,
                disk: $app['config']->get('threads-scraper.storage_disk'),
                basePath: $app['config']->get('threads-scraper.storage_path')
            );
        });
    }

    public function boot(): void
    {
        $configDestination = function_exists('config_path')
            ? config_path('threads-scraper.php')
            : __DIR__.'/../config/threads-scraper.php';

        $this->publishes([
            __DIR__.'/../config/threads-scraper.php' => $configDestination,
        ], 'threads-scraper-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ScrapeThreadsCommand::class,
            ]);
        }
    }
}

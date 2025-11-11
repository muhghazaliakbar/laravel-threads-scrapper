<?php

namespace Threads\Scraper\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Threads\Scraper\ThreadsScraperServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string<\Illuminate\Support\ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ThreadsScraperServiceProvider::class,
        ];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $dumpPath = realpath(__DIR__.'/../resources/sample-data/sample_threads.json')
            ?: __DIR__.'/../resources/sample-data/sample_threads.json';

        $app['config']->set('threads-scraper.use_offline', true);
        $app['config']->set('threads-scraper.offline_dump', $dumpPath);
        $app['config']->set('threads-scraper.storage_disk', 'local');
        $app['config']->set('threads-scraper.storage_path', 'threads-tests');
    }
}


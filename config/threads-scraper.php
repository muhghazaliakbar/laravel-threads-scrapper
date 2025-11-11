<?php

return [
    'base_url' => env('THREADS_SCRAPER_BASE_URL', 'https://www.threads.net'),
    'timeout' => (int) env('THREADS_SCRAPER_TIMEOUT', 15),
    'use_offline' => (bool) env('THREADS_SCRAPER_USE_OFFLINE', true),
    'use_proxies' => (bool) env('THREADS_SCRAPER_USE_PROXIES', false),
    'limit' => (int) env('THREADS_SCRAPER_LIMIT', 50),
    'usernames' => array_filter(
        explode(',', env('THREADS_SCRAPER_USERNAMES', 'zuck,mosseri'))
    ),
    'cookie' => env('THREADS_SCRAPER_COOKIE', ''),
    'storage_disk' => env('THREADS_SCRAPER_STORAGE_DISK', 'local'),
    'storage_path' => env('THREADS_SCRAPER_STORAGE_PATH', 'threads-scraper'),
    'offline_dump' => env('THREADS_SCRAPER_OFFLINE_DUMP', __DIR__.'/../resources/sample-data/sample_threads.json'),
    'proxies_path' => env('THREADS_SCRAPER_PROXIES_PATH', __DIR__.'/../resources/sample-data/proxies.json'),
];

<?php

use Illuminate\Support\Facades\Storage;
use Threads\Scraper\Services\Exporter;
use Threads\Scraper\Services\ThreadsParser;
use Threads\Scraper\Services\ThreadsScraper;

it('fetches offline sample data', function () {
    /** @var ThreadsScraper $scraper */
    $scraper = $this->app->make(ThreadsScraper::class);
    $results = $scraper->fetchUserThreads('tech_insights', 10, forceOffline: true);

    expect($results)->not->toBeEmpty()
        ->and($results[0]['username'] ?? null)->toBe('tech_insights');
});

it('normalizes thread items', function () {
    $parser = $this->app->make(ThreadsParser::class);

    $normalized = $parser->parseItem([
        'id' => '123',
        'text' => 'Hello world',
        'username' => 'tester',
        'created_at' => '2024-01-01T00:00:00Z',
    ]);

    expect($normalized)->not->toBeNull()
        ->and($normalized)->toMatchArray([
            'id' => '123',
            'username' => 'tester',
        ]);
});

it('exports results to storage', function () {
    Storage::fake('local');

    /** @var Exporter $exporter */
    $exporter = $this->app->make(Exporter::class);

    $items = [[
        'id' => '1',
        'username' => 'tech_insights',
        'text' => 'Sample',
        'like_count' => 1,
        'reply_count' => 0,
        'repost_count' => 0,
        'created_at' => '2024-01-01T00:00:00Z',
        'url' => 'https://example.com',
    ]];

    $jsonPath = $exporter->toJson($items, 'results.json');
    $csvPath = $exporter->toCsv($items, 'results.csv');

    Storage::disk('local')->assertExists($jsonPath);
    Storage::disk('local')->assertExists($csvPath);
});

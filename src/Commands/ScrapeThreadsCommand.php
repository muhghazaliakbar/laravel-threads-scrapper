<?php

namespace Threads\Scraper\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Threads\Scraper\Services\Exporter;
use Threads\Scraper\Services\ThreadsParser;
use Threads\Scraper\Services\ThreadsScraper;

class ScrapeThreadsCommand extends Command
{
    protected $signature = 'threads:scrape
        {usernames?* : Threads usernames without the @ symbol}
        {--offline : Force offline mode}
        {--limit= : Max number of threads per user}
        {--no-export : Skip writing JSON/CSV files}
        {--path= : Override storage subdirectory for exports}
    ';

    protected $description = 'Scrape Threads data for the provided usernames and export the results.';

    public function __construct(
        protected ThreadsScraper $scraper,
        protected ThreadsParser $parser,
        protected Exporter $exporter
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $config = config('threads-scraper');

        $usernames = array_filter(array_map(fn ($item) => ltrim((string) $item, '@'), (array) $this->argument('usernames')));

        if (empty($usernames)) {
            $usernames = (array) ($config['usernames'] ?? []);
        }

        if (empty($usernames)) {
            $this->error('No usernames provided via arguments or configuration.');

            return self::FAILURE;
        }

        $limit = $this->option('limit');
        $limit = is_null($limit) ? (int) ($config['limit'] ?? 50) : (int) $limit;
        $forceOffline = (bool) $this->option('offline');
        $useOffline = $forceOffline ?: (bool) ($config['use_offline'] ?? false);
        $storageSubdir = $this->option('path') ?: null;

        $this->info(sprintf(
            'Collecting up to %d threads for %d %s (offline=%s)...',
            $limit,
            count($usernames),
            Str::plural('user', count($usernames)),
            $useOffline ? 'yes' : 'no'
        ));

        $allResults = [];

        foreach ($usernames as $username) {
            $this->line(sprintf('→ Fetching @%s', $username));

            try {
                $rawItems = $this->scraper->fetchUserThreads(
                    username: $username,
                    limit: $limit,
                    forceOffline: $forceOffline
                );
            } catch (\Throwable $e) {
                $this->error(sprintf('Failed to fetch @%s: %s', $username, $e->getMessage()));
                $this->newLine();

                continue;
            }

            $parsed = [];

            foreach ($rawItems as $item) {
                $normalized = $this->parser->parseItem($item, $username);

                if ($normalized !== null) {
                    $parsed[] = $normalized;
                }
            }

            $count = count($parsed);
            $allResults = array_merge($allResults, $parsed);

            $this->info(sprintf('   Parsed %d item%s for @%s', $count, $count !== 1 ? 's' : '', $username));
        }

        if (empty($allResults)) {
            $this->warn('No results collected. Nothing to export.');

            return self::SUCCESS;
        }

        if ($this->option('no-export')) {
            $this->warn('Skipping export because of --no-export flag.');

            return self::SUCCESS;
        }

        $jsonPath = $this->exporter->toJson($allResults, 'threads_results.json', $storageSubdir);
        $csvPath = $this->exporter->toCsv($allResults, 'threads_results.csv', $storageSubdir);
        $processedPath = $this->exporter->toCsv($allResults, 'clean_threads.csv', $storageSubdir ? rtrim($storageSubdir, '/').'/processed' : 'processed');

        $this->info('Export complete:');
        $this->line('  JSON: '.$jsonPath);
        $this->line('  CSV: '.$csvPath);
        $this->line('  Processed CSV: '.$processedPath);

        $this->table(
            ['Users', 'Total Items', 'Offline Mode'],
            [[implode(', ', array_unique(array_column($allResults, 'username'))), count($allResults), $useOffline ? 'yes' : 'no']]
        );

        return self::SUCCESS;
    }
}

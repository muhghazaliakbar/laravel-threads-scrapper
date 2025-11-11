# Laravel Threads Scraper Package

This package converts the original Python-based Threads Scraper into a reusable Laravel component. It ships with a console command, configurable services, offline sample data, and helpers for exporting results to JSON and CSV.

## Installation

1. **Install via Composer (from VCS)**

   ```bash
   composer require threads/laravel-scraper:dev-main
   ```

   > When developing locally, you can add the repository to your application's `composer.json` using a path or VCS repository definition.

2. **Publish the configuration (optional)**

   ```bash
   php artisan vendor:publish --tag=threads-scraper-config
   ```

## Configuration

The package reads its defaults from `config/threads-scraper.php`. Key options include:

- `base_url`: Threads base URL used for live scraping attempts.
- `use_offline`: Enables offline mode (reads from a bundled JSON sample).
- `offline_dump`: Path to the offline JSON dump.
- `use_proxies` & `proxies_path`: Enables round-robin proxies from a JSON file.
- `limit`: Default number of threads to fetch per user.
- `storage_disk` & `storage_path`: Target filesystem disk/path for exports.

All settings may be overridden via environment variables:

```bash
THREADS_SCRAPER_USERNAMES=zuck,mosseri
THREADS_SCRAPER_USE_OFFLINE=true
THREADS_SCRAPER_STORAGE_PATH=threads-scraper
```

## Usage

Run the bundled Artisan command:

```bash
php artisan threads:scrape @zuck @mosseri --limit=25
```

Options:

- `usernames`: Accepts one or more usernames (with or without `@`). Falls back to config defaults.
- `--offline`: Forces offline mode regardless of configuration.
- `--limit=`: Overrides the configured limit.
- `--no-export`: Skips writing JSON/CSV files; still prints a summary.
- `--path=`: Overrides the export sub-directory (relative to the configured storage path).

Exports are written to the configured filesystem disk (default: `local`). By default you will find:

- `threads_results.json`
- `threads_results.csv`
- `processed/clean_threads.csv`

## Extending

- Replace the offline dump with your own dataset by updating `offline_dump`.
- Implement environment-specific proxy rotation by adjusting `proxies.json` or pointing `THREADS_SCRAPER_PROXIES_PATH` to a custom file.
- Wrap the `ThreadsScraper` service to integrate additional HTTP headers or persistence strategies.

## Testing

The package ships with PHPUnit tests powered by Orchestra Testbench.

```bash
composer install
composer test
```

## Folder Overview

```
laravel-threads-scraper/
├── config/
│   └── threads-scraper.php
├── resources/
│   └── sample-data/
│       ├── sample_threads.json
│       └── proxies.json
├── src/
│   ├── Commands/
│   │   └── ScrapeThreadsCommand.php
│   ├── Services/
│   │   ├── Exporter.php
│   │   ├── ThreadsParser.php
│   │   └── ThreadsScraper.php
│   ├── Support/
│   │   └── ProxyManager.php
│   └── ThreadsScraperServiceProvider.php
└── tests/
    └── ThreadsScraperTest.php
```

## Notes

- Live scraping support uses a best-effort HTML extraction strategy and may require additional adjustments as Meta evolves Threads. The offline mode is fully supported out of the box.
- The package targets Laravel 10+ (PHP 8.1 or higher).

Enjoy building analytics and automation workflows on Threads data!

<?php

namespace Threads\Scraper\Services;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use League\Csv\Writer;

class Exporter
{
    public function __construct(
        protected FilesystemFactory $filesystem,
        protected string $disk,
        protected string $basePath
    ) {
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function toJson(array $items, string $filename = 'threads_results.json', ?string $subdir = null): string
    {
        $path = $this->resolvePath($filename, $subdir);

        $json = json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $this->filesystem->disk($this->disk)->put($path, $json);

        return $path;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function toCsv(array $items, string $filename = 'threads_results.csv', ?string $subdir = null): string
    {
        $path = $this->resolvePath($filename, $subdir);

        $columns = ['id', 'username', 'text', 'like_count', 'reply_count', 'repost_count', 'created_at', 'url'];

        $csv = Writer::createFromString('');
        $csv->insertOne($columns);

        foreach ($items as $item) {
            $row = [];

            foreach ($columns as $column) {
                $row[] = $item[$column] ?? null;
            }

            $csv->insertOne($row);
        }

        $this->filesystem->disk($this->disk)->put($path, $csv->toString());

        return $path;
    }

    private function resolvePath(string $filename, ?string $subdir = null): string
    {
        $segments = array_filter([
            trim($this->basePath, '/'),
            $subdir ? trim($subdir, '/') : null,
            $filename,
        ]);

        return implode('/', $segments);
    }
}

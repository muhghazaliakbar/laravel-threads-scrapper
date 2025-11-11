<?php

namespace Threads\Scraper\Services;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Threads\Scraper\Support\ProxyManager;

class ThreadsScraper
{
    public function __construct(
        protected HttpFactory $http,
        protected array $config,
        protected ProxyManager $proxyManager
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchUserThreads(string $username, int $limit = 50, bool $forceOffline = false): array
    {
        $username = ltrim($username, '@');

        if ($forceOffline) {
            return $this->loadOfflineDump($username, $limit);
        }

        $shouldUseOffline = (bool) ($this->config['use_offline'] ?? false);

        if (!$shouldUseOffline) {
            try {
                $online = $this->fetchOnlineThreads($username, $limit);

                if (!empty($online)) {
                    return array_slice($online, 0, $limit);
                }
            } catch (\Throwable $e) {
                Log::warning('Threads online fetch failed; falling back to offline dump.', [
                    'username' => $username,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($shouldUseOffline) {
            return $this->loadOfflineDump($username, $limit);
        }

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadOfflineDump(string $username, int $limit): array
    {
        $path = $this->config['offline_dump'] ?? null;

        if (!$path || !File::exists($path)) {
            throw new RuntimeException('Offline dump not found at '.$path);
        }

        $decoded = json_decode(File::get($path), true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Offline dump must be a JSON array of posts.');
        }

        $filtered = array_filter($decoded, function ($item) use ($username) {
            return !is_array($item)
                ? false
                : (!empty($item['username']) ? Str::lower($item['username']) === Str::lower($username) : true);
        });

        if (empty($filtered)) {
            $filtered = array_filter($decoded, fn ($item) => is_array($item));
        }

        return array_slice(array_values($filtered), 0, $limit);
    }

    /**
     * Attempt to fetch live data from Threads web endpoints.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchOnlineThreads(string $username, int $limit): array
    {
        $baseUrl = rtrim((string) ($this->config['base_url'] ?? ''), '/');

        if ($baseUrl === '') {
            throw new RuntimeException('Threads base URL is not configured.');
        }

        $endpoint = sprintf('%s/@%s', $baseUrl, $username);

        $request = $this->http
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->withHeaders([
                'User-Agent' => $this->userAgent(),
                'Accept' => 'text/html,application/xhtml+xml,application/json',
            ]);

        if (!empty($this->config['cookie'])) {
            $request = $request->withHeaders([
                'Cookie' => $this->config['cookie'],
            ]);
        }

        if ($proxy = $this->proxyManager->getGuzzleProxyOption()) {
            $request = $request->withOptions(['proxy' => $proxy]);
        }

        $response = $request->get($endpoint);

        if ($response->failed()) {
            throw new RuntimeException('Threads responded with status '.$response->status());
        }

        $items = $this->extractItemsFromHtml($response->body());

        return array_slice($items, 0, $limit);
    }

    /**
     * Extract raw thread items from the HTML payload.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractItemsFromHtml(string $html): array
    {
        // Threads embeds JSON within script tags. We attempt a best-effort extraction.
        $pattern = '/"items"\s*:\s*(\[.*?\])\s*,\s*"more_available"/s';

        if (!preg_match($pattern, $html, $matches)) {
            return [];
        }

        $json = $matches[1] ?? '';
        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, fn ($item) => is_array($item)));
    }

    private function userAgent(): string
    {
        return $this->config['user_agent']
            ?? 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) '
            .'AppleWebKit/537.36 (KHTML, like Gecko) '
            .'Chrome/120.0.0.0 Safari/537.36';
    }
}

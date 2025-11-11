<?php

namespace Threads\Scraper\Support;

use Illuminate\Support\Facades\File;

class ProxyManager
{
    /**
     * @var array<int, array<string, string>>
     */
    private array $proxies;

    private int $index = 0;

    public function __construct(private array $config)
    {
        $this->proxies = $this->loadProxies();
    }

    public function getProxy(): ?array
    {
        if (empty($this->proxies)) {
            return null;
        }

        $proxy = $this->proxies[$this->index % count($this->proxies)];
        $this->index++;

        return $proxy;
    }

    public function getGuzzleProxyOption(): array|string|null
    {
        $proxy = $this->getProxy();

        if ($proxy === null) {
            return null;
        }

        if (isset($proxy['http']) || isset($proxy['https'])) {
            return $proxy;
        }

        return $proxy['url'] ?? null;
    }

    private function loadProxies(): array
    {
        if (!($this->config['use_proxies'] ?? false)) {
            return [];
        }

        $path = $this->config['proxies_path'] ?? null;

        if (!$path || !File::exists($path)) {
            return [];
        }

        $decoded = json_decode(File::get($path), true);

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, fn ($item) => is_array($item)));
    }
}

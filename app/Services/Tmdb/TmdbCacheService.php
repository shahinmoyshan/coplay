<?php

namespace App\Services\Tmdb;

use Spark\Cache\Cache;
use Spark\Facades\Cache as CacheFacade;

class TmdbCacheService
{
    /** @var array<string, mixed> L1 in-request memoization map */
    private array $memory = [];

    private ?Cache $repository = null;

    public function __construct(
        private ?string $store = null,
        private string $namespace = 'tmdb',
    ) {
        $this->store = $this->store ?: (config('tmdb.cache.store') ?: null);
        $this->namespace = (string) config('tmdb.cache.namespace', $this->namespace);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->memory)) {
            return $this->memory[$key];
        }

        $found = $this->repository()->retrieve([$key], eraseExpired: true);
        if (!array_key_exists($key, $found)) {
            return $default;
        }

        return $this->memory[$key] = $found[$key];
    }

    /**
     * Batch-reads multiple keys in a single backend query, returning only hits.
     *
     * @param string[] $keys
     * @return array<string, mixed>
     */
    public function many(array $keys): array
    {
        $results = [];
        $missing = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $this->memory)) {
                $results[$key] = $this->memory[$key];
            } else {
                $missing[] = $key;
            }
        }

        if ($missing !== []) {
            $fetched = $this->repository()->retrieve($missing, eraseExpired: true);
            foreach ($fetched as $key => $value) {
                $this->memory[$key] = $value;
                $results[$key] = $value;
            }
        }

        return $results;
    }

    public function put(string $key, mixed $value, int|string|null $ttl = null): void
    {
        $this->memory[$key] = $value;
        $this->repository()->store($key, $value, $ttl);
    }

    /**
     * Batch-writes multiple key/value pairs with one shared expiration.
     *
     * @param array<string, mixed> $items
     */
    public function putMany(array $items, int|string|null $ttl = null): void
    {
        if ($items === []) {
            return;
        }

        foreach ($items as $key => $value) {
            $this->memory[$key] = $value;
        }

        $this->repository()->storeMany($items, $ttl);
    }

    /**
     * Resolves a key from L1/L2 cache or computes and caches non-empty results.
     */
    public function remember(string $key, callable $resolver, int|string|null $ttl = null): mixed
    {
        if (array_key_exists($key, $this->memory)) {
            return $this->memory[$key];
        }

        $found = $this->repository()->retrieve([$key], eraseExpired: true);
        if (array_key_exists($key, $found)) {
            return $this->memory[$key] = $found[$key];
        }

        $value = $resolver();
        if ($value !== null && $value !== []) {
            $this->put($key, $value, $ttl);
        }

        return $value;
    }

    public function ttl(string $tier, string $default = '+1 hour'): string
    {
        return (string) config("tmdb.cache.ttl.{$tier}", $default);
    }

    public function flushMemory(): void
    {
        $this->memory = [];
    }

    private function repository(): Cache
    {
        if ($this->repository !== null) {
            return $this->repository;
        }

        if ($this->store !== null && $this->store !== '') {
            return $this->repository = CacheFacade::store($this->store)->withNamespace($this->namespace);
        }

        return $this->repository = cache($this->namespace);
    }
}

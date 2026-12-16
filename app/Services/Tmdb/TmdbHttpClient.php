<?php

namespace App\Services\Tmdb;

use App\Exceptions\TmdbException;
use Spark\Facades\Http;
use Spark\Http\Client\HttpPool;
use Throwable;

class TmdbHttpClient
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;
    private int $retryTimes;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?int $timeout = null,
        ?int $retryTimes = null,
    ) {
        $this->baseUrl = rtrim($baseUrl ?? (string) config('tmdb.base_url', 'https://api.themoviedb.org/3'), '/');
        $this->apiKey = (string) ($apiKey ?? config('tmdb.api_key', ''));
        $this->timeout = $timeout ?? (int) config('tmdb.timeout', 10);
        $this->retryTimes = $retryTimes ?? (int) config('tmdb.retry_times', 1);
    }

    public function get(string $endpoint, array $params = []): array
    {
        $url = $this->buildUrl($endpoint);

        $response = Http::withToken($this->apiKey)
            ->withAccept('application/json')
            ->withContentType('application/json;charset=utf-8')
            ->withTimeout($this->timeout)
            ->withRetry($this->retryTimes, 150)
            ->get($url, $params);

        if ($response->failed()) {
            throw new TmdbException(
                'TMDB API Error: ' . $response->text(),
                $response->status()
            );
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Executes multiple independent TMDB GET requests concurrently via curl_multi.
     *
     * @param array<string, array{endpoint: string, params?: array}> $requests
     * @return array<string, array>
     */
    public function pool(array $requests): array
    {
        if ($requests === []) {
            return [];
        }

        if (count($requests) === 1) {
            $key = array_key_first($requests);
            $spec = $requests[$key];

            return [$key => $this->get($spec['endpoint'], $spec['params'] ?? [])];
        }

        try {
            $responses = Http::pool(function (HttpPool $pool) use ($requests): array {
                $pending = [];
                foreach ($requests as $key => $spec) {
                    $pending[] = $pool->as((string) $key)
                        ->get($this->buildUrl($spec['endpoint']), $spec['params'] ?? [])
                        ->withToken($this->apiKey)
                        ->withAccept('application/json')
                        ->withContentType('application/json;charset=utf-8')
                        ->withTimeout($this->timeout);
                }

                return $pending;
            });
        } catch (Throwable $e) {
            throw new TmdbException('TMDB Pool Transport Error: ' . $e->getMessage(), 0, $e);
        }

        $results = [];
        foreach ($responses as $key => $response) {
            if ($response->failed()) {
                throw new TmdbException(
                    "TMDB Pool Error ({$key}): " . $response->text(),
                    $response->status()
                );
            }

            $decoded = $response->json();
            $results[$key] = is_array($decoded) ? $decoded : [];
        }

        return $results;
    }

    private function buildUrl(string $endpoint): string
    {
        return $this->baseUrl . '/' . ltrim($endpoint, '/');
    }
}

<?php

namespace Tests\Unit;

use App\Services\Tmdb\TmdbCacheService;
use Tests\TestCase;

final class TmdbCacheServiceTest extends TestCase
{
    public function test_it_batches_reads_and_memoizes_in_memory(): void
    {
        $cache = new TmdbCacheService(store: 'file', namespace: 'tmdb_test_' . uniqid());

        $cache->putMany([
            'k1' => ['a' => 1],
            'k2' => ['b' => 2],
        ], '+1 hour');

        $batch = $cache->many(['k1', 'k2', 'k3']);

        $this->assertSame(['a' => 1], $batch['k1']);
        $this->assertSame(['b' => 2], $batch['k2']);
        $this->assertArrayNotHasKey('k3', $batch);

        $calls = 0;
        $val = $cache->remember('k1', function () use (&$calls) {
            $calls++;

            return ['should_not_run'];
        }, '+1 hour');

        $this->assertSame(0, $calls);
        $this->assertSame(['a' => 1], $val);
    }
}

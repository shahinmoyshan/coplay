<?php

namespace App\Services\Tmdb;

use App\DTOs\EpisodeDto;
use App\DTOs\HomeFeedDto;
use App\DTOs\MediaDetailDto;
use App\DTOs\MediaHubDto;
use App\DTOs\MediaSummaryDto;
use App\DTOs\PersonDto;
use Spark\Support\Str;

class TmdbService
{
    public function __construct(
        private TmdbHttpClient $client,
        private TmdbCacheService $cache,
        private EpisodeFilterService $episodeFilter,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function getGenreMap(string $type): array
    {
        $type = $type === 'tv' ? 'tv' : 'movie';
        $key = "genres.{$type}";

        return $this->cache->remember($key, function () use ($type): array {
            $response = $this->client->get("genre/{$type}/list");

            return $this->normalizeGenreMap($response['genres'] ?? []);
        }, $this->cache->ttl('genres', '+7 days')) ?? [];
    }

    public function getHomeFeed(): HomeFeedDto
    {
        $specs = [
            'genres.movie' => ['endpoint' => 'genre/movie/list', 'ttl' => $this->cache->ttl('genres', '+7 days')],
            'genres.tv' => ['endpoint' => 'genre/tv/list', 'ttl' => $this->cache->ttl('genres', '+7 days')],
            'home.trending.movie' => ['endpoint' => 'trending/movie/day', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'home.trending.tv' => ['endpoint' => 'trending/tv/day', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'home.trending.person' => ['endpoint' => 'trending/person/day', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
        ];

        $data = $this->fetchBatched($specs, function (string $key, array $raw): array {
            return str_starts_with($key, 'genres.')
                ? $this->normalizeGenreMap($raw['genres'] ?? [])
                : ($raw['results'] ?? []);
        });

        $movieGenres = $data['genres.movie'] ?? [];
        $tvGenres = $data['genres.tv'] ?? [];

        $trendingMovies = array_map(
            fn(array $item): MediaSummaryDto => MediaSummaryDto::fromTmdb($item, $movieGenres, 'movie'),
            $data['home.trending.movie'] ?? []
        );

        $trendingTv = array_map(
            fn(array $item): MediaSummaryDto => MediaSummaryDto::fromTmdb($item, $tvGenres, 'tv'),
            $data['home.trending.tv'] ?? []
        );

        $people = array_map(
            fn(array $person): PersonDto => PersonDto::fromTmdb($person),
            $data['home.trending.person'] ?? []
        );

        $sliderCandidates = array_merge(
            array_slice($trendingMovies, 0, 10),
            array_slice($trendingTv, 0, 10)
        );

        usort($sliderCandidates, static function (MediaSummaryDto $a, MediaSummaryDto $b): int {
            return [$b->voteAverage, $b->voteCount, $b->releaseTimestamp() ?? 0]
                <=> [$a->voteAverage, $a->voteCount, $a->releaseTimestamp() ?? 0];
        });

        return new HomeFeedDto(
            sliderItems: array_slice($sliderCandidates, 0, 10),
            collections: [
                'trending-movie' => $trendingMovies,
                'trending-tv-series' => $trendingTv,
            ],
            people: $people,
        );
    }

    public function getMovieHub(): MediaHubDto
    {
        $specs = [
            'genres.movie' => ['endpoint' => 'genre/movie/list', 'ttl' => $this->cache->ttl('genres', '+7 days')],
            'movie.popular' => ['endpoint' => 'movie/popular', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'movie.playing' => ['endpoint' => 'movie/now_playing', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'movie.toprated' => ['endpoint' => 'movie/top_rated', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
        ];

        $data = $this->fetchBatched($specs, function (string $key, array $raw): array {
            return $key === 'genres.movie'
                ? $this->normalizeGenreMap($raw['genres'] ?? [])
                : ($raw['results'] ?? []);
        });

        $genres = $data['genres.movie'] ?? [];
        $hydrate = fn(string $key): array => array_map(
            fn(array $item): MediaSummaryDto => MediaSummaryDto::fromTmdb($item, $genres, 'movie'),
            $data[$key] ?? []
        );

        return new MediaHubDto(
            collections: [
                'popular' => $hydrate('movie.popular'),
                'now-playing' => $hydrate('movie.playing'),
            ],
            topRated: $hydrate('movie.toprated'),
        );
    }

    public function getTvHub(): MediaHubDto
    {
        $specs = [
            'genres.tv' => ['endpoint' => 'genre/tv/list', 'ttl' => $this->cache->ttl('genres', '+7 days')],
            'tv.airingtoday' => ['endpoint' => 'tv/airing_today', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'tv.popular' => ['endpoint' => 'tv/popular', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'tv.ontheair' => ['endpoint' => 'tv/on_the_air', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
            'tv.toprated' => ['endpoint' => 'tv/top_rated', 'ttl' => $this->cache->ttl('lists', '+6 hours')],
        ];

        $data = $this->fetchBatched($specs, function (string $key, array $raw): array {
            return $key === 'genres.tv'
                ? $this->normalizeGenreMap($raw['genres'] ?? [])
                : ($raw['results'] ?? []);
        });

        $genres = $data['genres.tv'] ?? [];
        $hydrate = fn(string $key): array => array_map(
            fn(array $item): MediaSummaryDto => MediaSummaryDto::fromTmdb($item, $genres, 'tv'),
            $data[$key] ?? []
        );

        return new MediaHubDto(
            collections: [
                'airing-today' => $hydrate('tv.airingtoday'),
                'popular' => $hydrate('tv.popular'),
                'this-week' => $hydrate('tv.ontheair'),
            ],
            topRated: $hydrate('tv.toprated'),
        );
    }

    public function getMediaDetail(string $type, int $id): MediaDetailDto
    {
        $type = $type === 'tv' ? 'tv' : 'movie';
        $cacheKey = "detail.{$type}.{$id}";

        $raw = $this->cache->remember($cacheKey, function () use ($type, $id): array {
            return $this->client->get("{$type}/{$id}", [
                'append_to_response' => 'videos,images,credits,recommendations,external_ids,alternative_titles',
            ]);
        }, $this->cache->ttl('details', '+2 hours'));

        $filteredSeasons = [];
        if ($type === 'tv') {
            $filteredSeasons = $this->episodeFilter->filterSeasons(
                rawSeasons: $raw['seasons'] ?? [],
                lastEpisodeToAir: $raw['last_episode_to_air'] ?? null,
                status: $raw['status'] ?? null,
                firstAirDate: $raw['first_air_date'] ?? null,
            );
        }

        return MediaDetailDto::fromTmdb($raw, $type, $filteredSeasons);
    }

    /**
     * @return EpisodeDto[]
     */
    public function getSeasonEpisodes(MediaDetailDto $show, int $seasonNumber): array
    {
        $cacheKey = "episodes.{$show->id()}.{$seasonNumber}";
        $isEnded = in_array(strtolower((string) $show->status), ['ended', 'canceled'], true);
        $lastSeason = isset($show->lastEpisodeToAir['season_number'])
            ? (int) $show->lastEpisodeToAir['season_number']
            : null;
        $isPastSeason = $lastSeason !== null && $seasonNumber < $lastSeason;

        $ttl = ($isEnded || $isPastSeason)
            ? $this->cache->ttl('episodes_ended', '+12 hours')
            : $this->cache->ttl('episodes_active', '+30 minutes');

        $rawEpisodes = $this->cache->remember($cacheKey, function () use ($show, $seasonNumber): array {
            $response = $this->client->get("tv/{$show->id()}/season/{$seasonNumber}");

            return $response['episodes'] ?? [];
        }, $ttl);

        return $this->episodeFilter->filterEpisodes(
            rawEpisodes: $rawEpisodes ?? [],
            selectedSeason: $seasonNumber,
            lastEpisodeToAir: $show->lastEpisodeToAir,
            nextEpisodeToAir: $show->nextEpisodeToAir,
            status: $show->status,
        );
    }

    /**
     * @return array{items: MediaSummaryDto[], totalResults: int}
     */
    public function discover(string $type, array $filters, int $page = 1): array
    {
        $type = $type === 'tv' ? 'tv' : 'movie';
        $page = max(1, $page);
        $cleanFilters = array_filter($filters, fn($v): bool => $v !== null && $v !== '');
        $queryParams = array_merge($cleanFilters, ['page' => $page]);

        ksort($queryParams);
        $discoverKey = "discover.{$type}." . md5(json_encode($queryParams));
        $genreKey = "genres.{$type}";

        $data = $this->fetchBatched([
            $genreKey => ['endpoint' => "genre/{$type}/list", 'ttl' => $this->cache->ttl('genres', '+7 days')],
            $discoverKey => ['endpoint' => "discover/{$type}", 'params' => $queryParams, 'ttl' => $this->cache->ttl('discover', '+1 hour')],
        ], function (string $key, array $raw) use ($genreKey): array {
            return $key === $genreKey
                ? $this->normalizeGenreMap($raw['genres'] ?? [])
                : $raw;
        });

        $genreMap = $data[$genreKey] ?? [];
        $result = $data[$discoverKey] ?? [];

        $items = array_map(
            fn(array $item): MediaSummaryDto => MediaSummaryDto::fromTmdb($item, $genreMap, $type),
            $result['results'] ?? []
        );

        $totalResults = (int) ($result['total_results'] ?? 0);

        return [
            'items' => $items,
            'totalResults' => min($totalResults, 10000),
        ];
    }

    public function getPersonDetail(int $id): PersonDto
    {
        $personKey = "person.{$id}";

        $data = $this->fetchBatched([
            'genres.movie' => ['endpoint' => 'genre/movie/list', 'ttl' => $this->cache->ttl('genres', '+7 days')],
            'genres.tv' => ['endpoint' => 'genre/tv/list', 'ttl' => $this->cache->ttl('genres', '+7 days')],
            $personKey => [
                'endpoint' => "person/{$id}",
                'params' => ['append_to_response' => 'combined_credits'],
                'ttl' => $this->cache->ttl('person', '+6 hours'),
            ],
        ], function (string $key, array $raw): array {
            return str_starts_with($key, 'genres.')
                ? $this->normalizeGenreMap($raw['genres'] ?? [])
                : $raw;
        });

        return PersonDto::fromTmdb(
            raw: $data[$personKey] ?? [],
            movieGenres: $data['genres.movie'] ?? [],
            tvGenres: $data['genres.tv'] ?? [],
        );
    }

    /**
     * @return MediaSummaryDto[]
     */
    public function searchMulti(string $keyword): array
    {
        $keyword = trim($keyword);
        if (strlen($keyword) < 2) {
            return [];
        }

        $year = null;
        if (preg_match('/\b((?:19|20)\d{2})$/', $keyword, $match)) {
            $year = $match[1];
            $keyword = trim(preg_replace('/\b(?:19|20)\d{2}$/', '', $keyword));
        }

        if ($keyword === '') {
            return [];
        }

        $cacheKey = 'search.multi.' . md5(strtolower($keyword));
        $results = $this->cache->remember($cacheKey, function () use ($keyword): array {
            return $this->client->get('search/multi', ['query' => $keyword])['results'] ?? [];
        }, $this->cache->ttl('search', '+5 minutes')) ?? [];

        $now = time();
        $scored = [];

        foreach ($results as $item) {
            $mediaType = $item['media_type'] ?? null;
            if (!in_array($mediaType, ['movie', 'tv'], true)) {
                continue;
            }

            $dateStr = trim((string) ($item['release_date'] ?? $item['first_air_date'] ?? ''));
            if ($dateStr === '' || (int) ($item['vote_count'] ?? 0) <= 0) {
                continue;
            }

            $timestamp = strtotime($dateStr);
            if ($timestamp === false || $timestamp > $now) {
                continue;
            }

            $title = (string) ($item['title'] ?? $item['name'] ?? '');
            $priority = 0.0;

            if ($year !== null && date('Y', $timestamp) === $year) {
                $priority += 1000;
            }

            if (Str::slug($title) === Str::slug($keyword)) {
                $priority += 500;
            } elseif (stripos($title, $keyword) !== false) {
                $priority += 250;
            }

            $priority += (float) ($item['popularity'] ?? 0);

            foreach (['poster_path', 'backdrop_path', 'overview', 'genre_ids', 'origin_country', 'original_language'] as $field) {
                if (!empty($item[$field])) {
                    $priority += 10;
                }
            }

            $scored[] = [
                'priority' => $priority,
                'dto' => MediaSummaryDto::fromTmdb($item, [], $mediaType),
            ];
        }

        usort($scored, static fn(array $a, array $b): int => $b['priority'] <=> $a['priority']);

        return array_map(static fn(array $entry): MediaSummaryDto => $entry['dto'], $scored);
    }

    /**
     * Reads multiple cache keys in 1 batch, fetches all misses concurrently via Http::pool,
     * normalizes and stores misses, and returns the complete key => value map.
     *
     * @param array<string, array{endpoint: string, params?: array, ttl?: string}> $specs
     * @return array<string, array>
     */
    private function fetchBatched(array $specs, callable $normalizer): array
    {
        $keys = array_keys($specs);
        $cached = $this->cache->many($keys);

        $missingRequests = [];
        foreach ($specs as $key => $spec) {
            if (!array_key_exists($key, $cached)) {
                $missingRequests[$key] = [
                    'endpoint' => $spec['endpoint'],
                    'params' => $spec['params'] ?? [],
                ];
            }
        }

        if ($missingRequests !== []) {
            $responses = $this->client->pool($missingRequests);
            $byTtl = [];

            foreach ($responses as $key => $raw) {
                $normalized = $normalizer($key, $raw);
                $cached[$key] = $normalized;

                if ($normalized !== []) {
                    $ttl = $specs[$key]['ttl'] ?? '+1 hour';
                    $byTtl[$ttl][$key] = $normalized;
                }
            }

            foreach ($byTtl as $ttl => $items) {
                $this->cache->putMany($items, $ttl);
            }
        }

        return $cached;
    }

    /**
     * @return array<int, string>
     */
    private function normalizeGenreMap(array $genres): array
    {
        $map = [];
        foreach ($genres as $genre) {
            if (isset($genre['id'], $genre['name']) && (string) $genre['name'] !== '') {
                $map[(int) $genre['id']] = (string) $genre['name'];
            }
        }

        return $map;
    }
}

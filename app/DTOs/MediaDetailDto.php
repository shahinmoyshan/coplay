<?php

namespace App\DTOs;

use Spark\Support\Str;

readonly class MediaDetailDto
{
    /**
     * @param array<int, array{iso_639_1: string, name: string}> $spokenLanguages
     * @param array<int, array{iso_3166_1: string, name: string}> $productionCountries
     * @param array<int, array{id: int, name: string}> $productionCompanies
     * @param array<int, array{id: int, name: string}> $networks
     * @param PersonDto[] $createdBy
     * @param PersonDto[] $cast
     * @param PersonDto[] $crew
     * @param array<int, array{key: string, name: string}> $clips
     * @param string[] $backdrops
     * @param SeasonDto[] $seasons
     * @param MediaSummaryDto[] $recommendations
     * @param string[] $originCountries
     */
    public function __construct(
        public MediaSummaryDto $summary,
        public ?string $tagline,
        public ?string $status,
        public ?int $runtimeMinutes,
        public ?string $imdbId,
        public ?int $numberOfEpisodes,
        public int $numberOfSeasons,
        public array $spokenLanguages = [],
        public array $productionCountries = [],
        public array $productionCompanies = [],
        public array $networks = [],
        public array $createdBy = [],
        public array $cast = [],
        public array $crew = [],
        public array $clips = [],
        public array $backdrops = [],
        public array $seasons = [],
        public array $recommendations = [],
        public ?array $lastEpisodeToAir = null,
        public ?array $nextEpisodeToAir = null,
        public array $originCountries = [],
    ) {
    }

    /**
     * @param SeasonDto[] $filteredSeasons
     */
    public static function fromTmdb(array $raw, string $type, array $filteredSeasons = []): self
    {
        $summary = MediaSummaryDto::fromTmdb($raw, [], $type);

        $runtime = null;
        if ($type === 'tv' && !empty($raw['episode_run_time']) && is_array($raw['episode_run_time'])) {
            $runTimes = array_filter($raw['episode_run_time'], fn($v): bool => is_numeric($v) && $v > 0);
            if ($runTimes !== []) {
                $runtime = (int) round(array_sum($runTimes) / count($runTimes));
            }
        } elseif (!empty($raw['runtime']) && is_numeric($raw['runtime'])) {
            $runtime = (int) $raw['runtime'];
        }

        $imdbId = $raw['imdb_id'] ?? ($raw['external_ids']['imdb_id'] ?? null);
        $imdbId = is_string($imdbId) && trim($imdbId) !== '' ? trim($imdbId) : null;

        $clips = [];
        foreach (array_reverse($raw['videos']['results'] ?? []) as $video) {
            if (
                !empty($video['key'])
                && strtolower((string) ($video['site'] ?? '')) === 'youtube'
            ) {
                $clips[] = [
                    'key' => (string) $video['key'],
                    'name' => (string) ($video['name'] ?? ''),
                ];
            }
        }

        $backdrops = [];
        foreach (array_slice($raw['images']['backdrops'] ?? [], 0, 16) as $photo) {
            if (!empty($photo['file_path'])) {
                $backdrops[] = (string) $photo['file_path'];
            }
        }

        $createdBy = array_map(
            fn(array $person): PersonDto => PersonDto::fromTmdb($person),
            $raw['created_by'] ?? []
        );

        $cast = array_map(
            fn(array $person): PersonDto => PersonDto::fromTmdb($person),
            array_slice($raw['credits']['cast'] ?? [], 0, 21)
        );

        $crew = array_map(
            fn(array $person): PersonDto => PersonDto::fromTmdb($person),
            array_slice($raw['credits']['crew'] ?? [], 0, 14)
        );

        $recommendations = array_map(
            fn(array $item): MediaSummaryDto => MediaSummaryDto::fromTmdb($item, [], $type),
            array_slice($raw['recommendations']['results'] ?? [], 0, 20)
        );

        $originCountries = !empty($raw['origin_country']) && is_array($raw['origin_country'])
            ? array_values(array_map('strval', $raw['origin_country']))
            : array_values(array_filter(array_column($raw['production_countries'] ?? [], 'iso_3166_1')));

        $latestSeasonNumber = $filteredSeasons !== []
            ? max(array_map(fn(SeasonDto $s): int => $s->seasonNumber, $filteredSeasons))
            : (int) ($raw['number_of_seasons'] ?? 1);

        $tagline = trim((string) ($raw['tagline'] ?? ''));
        $status = trim((string) ($raw['status'] ?? ''));

        return new self(
            summary: $summary,
            tagline: $tagline !== '' ? $tagline : null,
            status: $status !== '' ? $status : null,
            runtimeMinutes: $runtime,
            imdbId: $imdbId,
            numberOfEpisodes: isset($raw['number_of_episodes']) ? (int) $raw['number_of_episodes'] : null,
            numberOfSeasons: max(1, $latestSeasonNumber),
            spokenLanguages: array_values(array_filter(
                $raw['spoken_languages'] ?? [],
                fn($l): bool => !empty($l['iso_639_1']) && !empty($l['name'])
            )),
            productionCountries: array_values(array_filter(
                $raw['production_countries'] ?? [],
                fn($c): bool => !empty($c['iso_3166_1']) && !empty($c['name'])
            )),
            productionCompanies: array_values(array_filter(
                $raw['production_companies'] ?? [],
                fn($c): bool => !empty($c['id']) && !empty($c['name'])
            )),
            networks: array_values(array_filter(
                $raw['networks'] ?? [],
                fn($n): bool => !empty($n['id']) && !empty($n['name'])
            )),
            createdBy: $createdBy,
            cast: $cast,
            crew: $crew,
            clips: $clips,
            backdrops: $backdrops,
            seasons: $filteredSeasons,
            recommendations: $recommendations,
            lastEpisodeToAir: is_array($raw['last_episode_to_air'] ?? null) ? $raw['last_episode_to_air'] : null,
            nextEpisodeToAir: is_array($raw['next_episode_to_air'] ?? null) ? $raw['next_episode_to_air'] : null,
            originCountries: $originCountries,
        );
    }

    public function id(): int
    {
        return $this->summary->id;
    }

    public function type(): string
    {
        return $this->summary->type;
    }

    public function isTv(): bool
    {
        return $this->summary->isTv();
    }

    public function title(): string
    {
        return $this->summary->title;
    }

    public function pageTitle(): string
    {
        return 'Watch ' . $this->summary->title . ' Free Online in ' . cms('title');
    }

    public function isUpcoming(): bool
    {
        $ts = $this->summary->releaseTimestamp();

        return $ts !== null && $ts > time();
    }

    public function hasDifferentOriginalTitle(): bool
    {
        return $this->summary->originalTitle !== ''
            && $this->summary->originalTitle !== $this->summary->title;
    }

    public function formattedRuntime(): ?string
    {
        if ($this->runtimeMinutes === null || $this->runtimeMinutes <= 0) {
            return null;
        }

        $hours = intdiv($this->runtimeMinutes, 60);
        $minutes = $this->runtimeMinutes % 60;

        return sprintf('%02d:%02d:', $hours, $minutes);
    }

    public function upcomingEpisode(): ?array
    {
        if (!$this->isTv() || empty($this->nextEpisodeToAir['air_date'])) {
            return null;
        }

        return [
            'name' => (string) ($this->nextEpisodeToAir['name'] ?? 'Episode'),
            'air_date' => (string) $this->nextEpisodeToAir['air_date'],
            'countdown' => countdown((string) $this->nextEpisodeToAir['air_date']),
        ];
    }

    public function genreUrl(array|GenreDto $genre): string
    {
        if ($genre instanceof GenreDto) {
            return $genre->url($this->type());
        }

        return route_url('genre', [
            'type' => $this->type(),
            'slug' => Str::slug((string) $genre['name']) . '-' . $genre['id'],
        ]);
    }
}

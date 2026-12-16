<?php

namespace App\DTOs;

use Spark\Support\Str;
use Throwable;

readonly class MediaSummaryDto
{
    /**
     * @param GenreDto[] $genres
     */
    public function __construct(
        public int $id,
        public string $type,
        public string $title,
        public string $originalTitle,
        public string $overview,
        public ?string $posterPath,
        public ?string $backdropPath,
        public ?string $releaseDate,
        public float $voteAverage,
        public int $voteCount,
        public float $popularity,
        public array $genres = [],
    ) {
    }

    /**
     * @param array<int, string> $genreMap
     */
    public static function fromTmdb(array $raw, array $genreMap = [], ?string $forcedType = null): self
    {
        $type = $forcedType
            ?? ($raw['media_type'] ?? null)
            ?? (isset($raw['name']) && !isset($raw['title']) ? 'tv' : 'movie');
        $type = $type === 'tv' ? 'tv' : 'movie';

        $title = (string) ($raw['title'] ?? $raw['name'] ?? '');
        $originalTitle = (string) ($raw['original_title'] ?? $raw['original_name'] ?? $title);

        $releaseDate = trim((string) ($raw['release_date'] ?? $raw['first_air_date'] ?? ''));
        $releaseDate = $releaseDate !== '' ? $releaseDate : null;

        $genres = [];
        if (!empty($raw['genres']) && is_array($raw['genres'])) {
            foreach ($raw['genres'] as $genre) {
                if (isset($genre['id'], $genre['name']) && (string) $genre['name'] !== '') {
                    $genres[] = GenreDto::fromArray($genre);
                }
            }
        } elseif (!empty($raw['genre_ids']) && is_array($raw['genre_ids'])) {
            foreach ($raw['genre_ids'] as $genreId) {
                $id = (int) $genreId;
                if (isset($genreMap[$id]) && $genreMap[$id] !== '') {
                    $genres[] = new GenreDto($id, $genreMap[$id]);
                }
            }
        }

        return new self(
            id: (int) ($raw['id'] ?? 0),
            type: $type,
            title: $title,
            originalTitle: $originalTitle,
            overview: (string) ($raw['overview'] ?? ''),
            posterPath: self::normalizePath($raw['poster_path'] ?? null),
            backdropPath: self::normalizePath($raw['backdrop_path'] ?? null),
            releaseDate: $releaseDate,
            voteAverage: (float) ($raw['vote_average'] ?? 0),
            voteCount: (int) ($raw['vote_count'] ?? 0),
            popularity: (float) ($raw['popularity'] ?? 0),
            genres: $genres,
        );
    }

    public function isTv(): bool
    {
        return $this->type === 'tv';
    }

    public function isMovie(): bool
    {
        return $this->type === 'movie';
    }

    public function slug(): string
    {
        $slug = Str::slug($this->title);

        return ($slug !== '' ? $slug : 'item') . '-' . $this->id;
    }

    public function url(): string
    {
        return home_url('/' . $this->type . '/' . $this->slug());
    }

    public function posterUrl(string $size = 'w185'): ?string
    {
        return tmdb_image($this->posterPath, $size);
    }

    public function backdropUrl(string $size = 'w1280'): ?string
    {
        return tmdb_image($this->backdropPath, $size);
    }

    public function releaseTimestamp(): ?int
    {
        if ($this->releaseDate === null) {
            return null;
        }

        $timestamp = strtotime($this->releaseDate);

        return $timestamp !== false ? $timestamp : null;
    }

    public function releaseYear(): ?string
    {
        return $this->formattedReleaseDate('Y');
    }

    public function formattedReleaseDate(string $format = 'd M, Y'): ?string
    {
        if ($this->releaseDate === null) {
            return null;
        }

        try {
            return carbon($this->releaseDate)->format($format);
        } catch (Throwable) {
            return null;
        }
    }

    public function ratingPercent(): int
    {
        return (int) ceil($this->voteAverage * 10);
    }

    public function shortOverview(int $words = 30): string
    {
        return Str::words($this->overview, $words);
    }

    public function toWatchlistPayload(): array
    {
        return [
            'title' => $this->title,
            'id' => $this->id,
            'type' => $this->type,
            'poster' => $this->posterPath,
        ];
    }

    private static function normalizePath(mixed $path): ?string
    {
        $path = trim((string) $path);

        return $path !== '' ? $path : null;
    }
}

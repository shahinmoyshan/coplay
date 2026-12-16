<?php

namespace App\DTOs;

use Throwable;

readonly class SeasonDto
{
    public function __construct(
        public int $seasonNumber,
        public string $name,
        public string $overview,
        public ?string $airDate,
        public ?string $posterPath,
        public int $episodeCount = 0,
    ) {
    }

    public static function fromTmdb(array $raw): self
    {
        $airDate = trim((string) ($raw['air_date'] ?? ''));
        $posterPath = trim((string) ($raw['poster_path'] ?? ''));

        return new self(
            seasonNumber: (int) ($raw['season_number'] ?? 0),
            name: (string) ($raw['name'] ?? ('Season ' . ($raw['season_number'] ?? ''))),
            overview: (string) ($raw['overview'] ?? ''),
            airDate: $airDate !== '' ? $airDate : null,
            posterPath: $posterPath !== '' ? $posterPath : null,
            episodeCount: (int) ($raw['episode_count'] ?? 0),
        );
    }

    public function posterUrl(string $size = 'w154'): ?string
    {
        return tmdb_image($this->posterPath, $size);
    }

    public function formattedAirDate(string $format = 'd M, Y'): ?string
    {
        if ($this->airDate === null) {
            return null;
        }

        try {
            return carbon($this->airDate)->format($format);
        } catch (Throwable) {
            return null;
        }
    }

    public function toEmbedArray(): array
    {
        return [
            'name' => $this->name,
            'air_date' => $this->airDate,
            'season_number' => $this->seasonNumber,
            'poster_path' => $this->posterPath,
        ];
    }
}

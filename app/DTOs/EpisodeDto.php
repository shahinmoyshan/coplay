<?php

namespace App\DTOs;

readonly class EpisodeDto
{
    /**
     * @param EmbedLinkDto[] $links
     */
    public function __construct(
        public int $id,
        public int $seasonNumber,
        public int $episodeNumber,
        public string $name,
        public string $overview,
        public ?string $airDate,
        public ?string $stillPath,
        public array $links = [],
    ) {
    }

    public static function fromTmdb(array $raw, array $links = []): self
    {
        $airDate = trim((string) ($raw['air_date'] ?? ''));
        $stillPath = trim((string) ($raw['still_path'] ?? ''));

        return new self(
            id: (int) ($raw['id'] ?? 0),
            seasonNumber: (int) ($raw['season_number'] ?? 0),
            episodeNumber: (int) ($raw['episode_number'] ?? 0),
            name: (string) ($raw['name'] ?? ('Episode ' . ($raw['episode_number'] ?? ''))),
            overview: (string) ($raw['overview'] ?? ''),
            airDate: $airDate !== '' ? $airDate : null,
            stillPath: $stillPath !== '' ? $stillPath : null,
            links: $links,
        );
    }

    public function withLinks(array $links): self
    {
        return new self(
            id: $this->id,
            seasonNumber: $this->seasonNumber,
            episodeNumber: $this->episodeNumber,
            name: $this->name,
            overview: $this->overview,
            airDate: $this->airDate,
            stillPath: $this->stillPath,
            links: $links,
        );
    }

    public function toEmbedArray(): array
    {
        return [
            'air_date' => $this->airDate,
            'episode_number' => $this->episodeNumber,
            'season_number' => $this->seasonNumber,
            'name' => $this->name,
            'still_path' => $this->stillPath,
            'links' => array_map(fn(EmbedLinkDto $link): array => $link->toArray(), $this->links),
        ];
    }
}

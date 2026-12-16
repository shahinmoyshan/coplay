<?php

namespace App\DTOs;

readonly class EmbedPayloadDto
{
    /**
     * @param EmbedLinkDto[] $links
     * @param SeasonDto[] $seasons
     * @param EpisodeDto[] $episodes
     */
    public function __construct(
        public MediaDetailDto $media,
        public array $links,
        public array $seasons = [],
        public array $episodes = [],
        public int $currentSeason = 0,
        public int $currentEpisode = 0,
        public bool $remember = false,
    ) {
    }

    public function pageTitle(): string
    {
        $year = $this->media->summary->releaseYear();

        return sprintf(
            'Watch %s%s Free Online in %s',
            $this->media->title(),
            $year !== null ? " ({$year})" : '',
            cms('title', 'CoPlay')
        );
    }

    public function toPlayerConfig(): array
    {
        $links = array_map(fn(EmbedLinkDto $link): array => $link->toArray(), $this->links);
        $defaultLink = $links[0] ?? ['id' => '', 'name' => '', 'quality' => '', 'priority' => 0, 'source' => ''];

        return [
            'isTv' => $this->media->isTv(),
            'mediaId' => $this->media->id(),
            'links' => $links,
            'seasons' => $this->media->isTv()
                ? array_map(fn(SeasonDto $season): array => $season->toEmbedArray(), $this->seasons)
                : [],
            'episodes' => $this->media->isTv()
                ? array_map(fn(EpisodeDto $episode): array => $episode->toEmbedArray(), $this->episodes)
                : [],
            'initialSeason' => $this->media->isTv() ? $this->currentSeason : 0,
            'initialEpisode' => $this->media->isTv() ? $this->currentEpisode : 0,
            'videoPoster' => $this->media->summary->posterPath ?? '',
            'videoBackdrop' => $this->media->summary->backdropPath ?? '',
            'defaultPlay' => $defaultLink,
            'embedUrl' => route_url('embed', [
                'type' => $this->media->type(),
                'id' => $this->media->id(),
            ]),
            'initialServerId' => $defaultLink['id'],
            'remember' => $this->remember,
            'title' => $this->media->title(),
            'year' => $this->media->summary->releaseYear() ?? '',
        ];
    }
}

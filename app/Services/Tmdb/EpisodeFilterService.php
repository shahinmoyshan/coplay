<?php

namespace App\Services\Tmdb;

use App\DTOs\EpisodeDto;
use App\DTOs\SeasonDto;
use DateTimeImmutable;
use Throwable;

class EpisodeFilterService
{
    /**
     * Filters TMDB seasons to those that are released or active.
     *
     * @return SeasonDto[]
     */
    public function filterSeasons(
        array $rawSeasons,
        ?array $lastEpisodeToAir = null,
        ?string $status = null,
        ?string $firstAirDate = null,
        ?DateTimeImmutable $now = null,
    ): array {
        $today = ($now ?? new DateTimeImmutable('now'))->setTime(23, 59, 59);
        $lastSeasonNumber = isset($lastEpisodeToAir['season_number']) ? (int) $lastEpisodeToAir['season_number'] : null;
        $showHasStarted = $this->isDateOnOrBefore($firstAirDate, $today);
        $isEnded = in_array(strtolower((string) $status), ['ended', 'canceled'], true);

        $seasons = [];
        foreach ($rawSeasons as $rawSeason) {
            $season = SeasonDto::fromTmdb($rawSeason);
            if ($season->seasonNumber <= 0) {
                continue;
            }

            $isAvailable = false;

            if ($season->airDate !== null) {
                $isAvailable = $this->isDateOnOrBefore($season->airDate, $today);
            } elseif ($lastSeasonNumber !== null && $season->seasonNumber <= $lastSeasonNumber) {
                $isAvailable = true;
            } elseif (($isEnded || $showHasStarted) && $season->episodeCount > 0 && $season->seasonNumber === 1) {
                $isAvailable = true;
            }

            if ($isAvailable) {
                $seasons[] = $season;
            }
        }

        return $seasons;
    }

    /**
     * Filters episodes within a specific season, handling unclear/null air_date values
     * without truncating earlier seasons by a later season's episode number.
     *
     * @return EpisodeDto[]
     */
    public function filterEpisodes(
        array $rawEpisodes,
        int $selectedSeason,
        ?array $lastEpisodeToAir = null,
        ?array $nextEpisodeToAir = null,
        ?string $status = null,
        ?DateTimeImmutable $now = null,
    ): array {
        $today = ($now ?? new DateTimeImmutable('now'))->setTime(23, 59, 59);
        $lastSeason = isset($lastEpisodeToAir['season_number']) ? (int) $lastEpisodeToAir['season_number'] : null;
        $lastEpisode = isset($lastEpisodeToAir['episode_number']) ? (int) $lastEpisodeToAir['episode_number'] : null;
        $nextSeason = isset($nextEpisodeToAir['season_number']) ? (int) $nextEpisodeToAir['season_number'] : null;
        $nextEpisode = isset($nextEpisodeToAir['episode_number']) ? (int) $nextEpisodeToAir['episode_number'] : null;
        $isEnded = in_array(strtolower((string) $status), ['ended', 'canceled'], true);

        $episodes = [];
        foreach ($rawEpisodes as $rawEpisode) {
            $episode = EpisodeDto::fromTmdb($rawEpisode);
            if ($episode->seasonNumber <= 0 || $episode->episodeNumber <= 0) {
                continue;
            }

            if (!$this->isEpisodeReleased(
                episode: $episode,
                selectedSeason: $selectedSeason,
                today: $today,
                lastSeason: $lastSeason,
                lastEpisode: $lastEpisode,
                nextSeason: $nextSeason,
                nextEpisode: $nextEpisode,
                isEnded: $isEnded,
            )) {
                continue;
            }

            $episodes[] = $episode;
        }

        return $episodes;
    }

    private function isEpisodeReleased(
        EpisodeDto $episode,
        int $selectedSeason,
        DateTimeImmutable $today,
        ?int $lastSeason,
        ?int $lastEpisode,
        ?int $nextSeason,
        ?int $nextEpisode,
        bool $isEnded,
    ): bool {
        // 1. Explicit air_date is authoritative when present
        if ($episode->airDate !== null) {
            return $this->isDateOnOrBefore($episode->airDate, $today);
        }

        // 2. Unclear/missing air_date: never leak episodes at or after a known upcoming episode
        if ($nextSeason !== null && $nextEpisode !== null) {
            if ($selectedSeason > $nextSeason) {
                return false;
            }
            if ($selectedSeason === $nextSeason && $episode->episodeNumber >= $nextEpisode) {
                return false;
            }
        }

        // 3. Past seasons relative to last_episode_to_air have already aired
        if ($lastSeason !== null) {
            if ($selectedSeason < $lastSeason) {
                return true;
            }
            if ($selectedSeason === $lastSeason && $lastEpisode !== null) {
                return $episode->episodeNumber <= $lastEpisode;
            }

            return false;
        }

        // 4. Ended/canceled shows with no last_episode_to_air metadata
        return $isEnded;
    }

    private function isDateOnOrBefore(?string $dateString, DateTimeImmutable $boundary): bool
    {
        $dateString = trim((string) $dateString);
        if ($dateString === '') {
            return false;
        }

        try {
            $date = new DateTimeImmutable($dateString);
        } catch (Throwable) {
            return false;
        }

        return $date <= $boundary;
    }
}

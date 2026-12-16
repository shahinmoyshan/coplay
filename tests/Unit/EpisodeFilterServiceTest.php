<?php

namespace Tests\Unit;

use App\Services\Tmdb\EpisodeFilterService;
use DateTimeImmutable;
use Spark\Testing\TestCase;

final class EpisodeFilterServiceTest extends TestCase
{
    private EpisodeFilterService $filter;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter = new EpisodeFilterService();
        $this->now = new DateTimeImmutable('2026-06-15 12:00:00');
    }

    public function test_it_keeps_all_episodes_of_earlier_season_even_when_latest_season_is_at_episode_two(): void
    {
        $seasonOneEpisodes = [
            ['id' => 1, 'season_number' => 1, 'episode_number' => 1, 'name' => 'Ep 1', 'air_date' => '2024-01-01'],
            ['id' => 2, 'season_number' => 1, 'episode_number' => 2, 'name' => 'Ep 2', 'air_date' => '2024-01-08'],
            ['id' => 3, 'season_number' => 1, 'episode_number' => 3, 'name' => 'Ep 3', 'air_date' => '2024-01-15'],
            ['id' => 4, 'season_number' => 1, 'episode_number' => 4, 'name' => 'Ep 4', 'air_date' => '2024-01-22'],
        ];

        $lastEpisodeToAir = ['season_number' => 3, 'episode_number' => 2];

        $result = $this->filter->filterEpisodes(
            rawEpisodes: $seasonOneEpisodes,
            selectedSeason: 1,
            lastEpisodeToAir: $lastEpisodeToAir,
            nextEpisodeToAir: null,
            status: 'Returning Series',
            now: $this->now,
        );

        $this->assertCount(4, $result);
        $this->assertSame(4, $result[3]->episodeNumber);
    }

    public function test_it_handles_unclear_air_dates_without_leaking_upcoming_episodes(): void
    {
        $seasonThreeEpisodes = [
            ['id' => 31, 'season_number' => 3, 'episode_number' => 1, 'name' => 'Ep 1', 'air_date' => null],
            ['id' => 32, 'season_number' => 3, 'episode_number' => 2, 'name' => 'Ep 2', 'air_date' => ''],
            ['id' => 33, 'season_number' => 3, 'episode_number' => 3, 'name' => 'Ep 3 (Upcoming)', 'air_date' => null],
            ['id' => 34, 'season_number' => 3, 'episode_number' => 4, 'name' => 'Ep 4 (Future)', 'air_date' => '2026-07-01'],
        ];

        $result = $this->filter->filterEpisodes(
            rawEpisodes: $seasonThreeEpisodes,
            selectedSeason: 3,
            lastEpisodeToAir: ['season_number' => 3, 'episode_number' => 2],
            nextEpisodeToAir: ['season_number' => 3, 'episode_number' => 3],
            status: 'Returning Series',
            now: $this->now,
        );

        $this->assertCount(2, $result);
        $this->assertSame([1, 2], array_map(fn($ep) => $ep->episodeNumber, $result));
    }

    public function test_it_keeps_past_season_episodes_with_missing_air_dates_and_ended_shows(): void
    {
        $pastSeasonEpisodes = [
            ['id' => 11, 'season_number' => 1, 'episode_number' => 1, 'name' => 'Ep 1', 'air_date' => null],
            ['id' => 12, 'season_number' => 1, 'episode_number' => 2, 'name' => 'Ep 2', 'air_date' => ''],
        ];

        $result = $this->filter->filterEpisodes(
            rawEpisodes: $pastSeasonEpisodes,
            selectedSeason: 1,
            lastEpisodeToAir: ['season_number' => 2, 'episode_number' => 5],
            nextEpisodeToAir: null,
            status: 'Returning Series',
            now: $this->now,
        );

        $this->assertCount(2, $result);

        $endedResult = $this->filter->filterEpisodes(
            rawEpisodes: $pastSeasonEpisodes,
            selectedSeason: 1,
            lastEpisodeToAir: null,
            nextEpisodeToAir: null,
            status: 'Ended',
            now: $this->now,
        );

        $this->assertCount(2, $endedResult);
    }

    public function test_it_filters_seasons_safely_when_season_air_date_is_missing(): void
    {
        $rawSeasons = [
            ['season_number' => 0, 'name' => 'Specials', 'air_date' => '2023-01-01', 'episode_count' => 2],
            ['season_number' => 1, 'name' => 'Season 1', 'air_date' => null, 'episode_count' => 10],
            ['season_number' => 2, 'name' => 'Season 2', 'air_date' => '2026-12-01', 'episode_count' => 8],
        ];

        $seasons = $this->filter->filterSeasons(
            rawSeasons: $rawSeasons,
            lastEpisodeToAir: ['season_number' => 1, 'episode_number' => 5],
            status: 'Returning Series',
            firstAirDate: '2024-01-01',
            now: $this->now,
        );

        $this->assertCount(1, $seasons);
        $this->assertSame(1, $seasons[0]->seasonNumber);
    }
}

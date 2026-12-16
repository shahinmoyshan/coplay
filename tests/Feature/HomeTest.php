<?php

namespace Tests\Feature;

use App\Services\Tmdb\TmdbHttpClient;
use Tests\TestCase;

final class HomeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $fakeClient = new class extends TmdbHttpClient {
            public function __construct()
            {
            }

            public function get(string $endpoint, array $params = []): array
            {
                return $this->fixtureFor($endpoint);
            }

            public function pool(array $requests): array
            {
                $results = [];
                foreach ($requests as $key => $spec) {
                    $results[$key] = $this->fixtureFor($spec['endpoint']);
                }

                return $results;
            }

            private function fixtureFor(string $endpoint): array
            {
                $endpoint = ltrim($endpoint, '/');

                if ($endpoint === 'genre/movie/list' || $endpoint === 'genre/tv/list') {
                    return ['genres' => [['id' => 28, 'name' => 'Action']]];
                }

                if (str_starts_with($endpoint, 'trending/person/')) {
                    return ['results' => [['id' => 10, 'name' => 'Keanu Reeves', 'profile_path' => '/p.jpg']]];
                }

                if (str_starts_with($endpoint, 'trending/movie/') || str_starts_with($endpoint, 'movie/popular') || str_starts_with($endpoint, 'movie/now_playing') || str_starts_with($endpoint, 'movie/top_rated') || str_starts_with($endpoint, 'discover/movie')) {
                    return [
                        'total_results' => 1,
                        'results' => [[
                            'id' => 550,
                            'title' => 'Fight Club',
                            'overview' => 'An insomniac office worker.',
                            'poster_path' => '/poster.jpg',
                            'backdrop_path' => '/back.jpg',
                            'release_date' => '1999-10-15',
                            'vote_average' => 8.4,
                            'vote_count' => 20000,
                            'popularity' => 90.5,
                            'genre_ids' => [28],
                        ]],
                    ];
                }

                if (str_starts_with($endpoint, 'trending/tv/') || str_starts_with($endpoint, 'tv/popular') || str_starts_with($endpoint, 'tv/airing_today') || str_starts_with($endpoint, 'tv/on_the_air') || str_starts_with($endpoint, 'tv/top_rated') || str_starts_with($endpoint, 'discover/tv')) {
                    return [
                        'total_results' => 1,
                        'results' => [[
                            'id' => 1399,
                            'name' => 'Game of Thrones',
                            'overview' => 'Seven noble families.',
                            'poster_path' => '/got.jpg',
                            'backdrop_path' => '/gotb.jpg',
                            'first_air_date' => '2011-04-17',
                            'vote_average' => 8.5,
                            'vote_count' => 22000,
                            'popularity' => 120.0,
                            'genre_ids' => [28],
                        ]],
                    ];
                }

                if ($endpoint === 'movie/550') {
                    return [
                        'id' => 550,
                        'title' => 'Fight Club',
                        'original_title' => 'Fight Club',
                        'overview' => 'An insomniac office worker.',
                        'release_date' => '1999-10-15',
                        'runtime' => 139,
                        'vote_average' => 8.4,
                        'status' => 'Released',
                        'genres' => [['id' => 28, 'name' => 'Action']],
                        'recommendations' => ['results' => []],
                    ];
                }

                if ($endpoint === 'tv/1399') {
                    return [
                        'id' => 1399,
                        'name' => 'Game of Thrones',
                        'original_name' => 'Game of Thrones',
                        'overview' => 'Seven noble families.',
                        'first_air_date' => '2011-04-17',
                        'vote_average' => 8.5,
                        'status' => 'Ended',
                        'number_of_seasons' => 2,
                        'number_of_episodes' => 20,
                        'last_episode_to_air' => ['season_number' => 2, 'episode_number' => 1],
                        'seasons' => [
                            ['season_number' => 1, 'name' => 'Season 1', 'air_date' => '2011-04-17', 'episode_count' => 10],
                            ['season_number' => 2, 'name' => 'Season 2', 'air_date' => '2012-04-01', 'episode_count' => 10],
                        ],
                        'genres' => [['id' => 28, 'name' => 'Action']],
                        'recommendations' => ['results' => []],
                    ];
                }

                if ($endpoint === 'tv/1399/season/1') {
                    return [
                        'episodes' => [
                            ['id' => 1, 'season_number' => 1, 'episode_number' => 1, 'name' => 'Winter Is Coming', 'air_date' => '2011-04-17'],
                            ['id' => 2, 'season_number' => 1, 'episode_number' => 2, 'name' => 'The Kingsroad', 'air_date' => '2011-04-24'],
                            ['id' => 3, 'season_number' => 1, 'episode_number' => 3, 'name' => 'Lord Snow', 'air_date' => '2011-05-01'],
                        ],
                    ];
                }

                if ($endpoint === 'search/multi') {
                    return [
                        'results' => [[
                            'id' => 550,
                            'media_type' => 'movie',
                            'title' => 'Fight Club',
                            'release_date' => '1999-10-15',
                            'vote_count' => 20000,
                            'popularity' => 90.5,
                        ]],
                    ];
                }

                return [];
            }
        };

        $this->app->bind(TmdbHttpClient::class, fn() => $fakeClient);
    }

    public function test_home_movie_and_tv_pages_are_available(): void
    {
        $this->get('/')->assertOk()->assertSee('CoPlay')->assertSee('Fight Club');
        $this->get('/movie')->assertOk()->assertSee('Fight Club');
        $this->get('/tv')->assertOk()->assertSee('Game of Thrones');
    }

    public function test_detail_and_embed_pages_render_correctly(): void
    {
        $this->get('/movie/fight-club-550')->assertOk()->assertSee('Fight Club');
        $this->get('/tv/game-of-thrones-1399')->assertOk()->assertSee('Game of Thrones');
        $this->get('/embed/tv/1399?season=1')->assertOk()->assertSee('Lord Snow');
    }

    public function test_explore_escapes_slug_xss_and_rejects_invalid_type(): void
    {
        $this->get('/movie/genre/' . rawurlencode('<img src=x onerror=alert(1)>-28'))
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->get('/invalid/genre/action-28')->assertStatus(404);
    }

    public function test_search_and_missing_pages(): void
    {
        $this->withSession(['csrf_token' => 'test-token'])
            ->post('/search', ['_token' => 'test-token', 'keyword' => 'Fight'])
            ->assertOk()
            ->assertSee('Fight Club');

        $this->getJson('/missing-page')->assertStatus(404);
    }
}

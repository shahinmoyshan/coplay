<?php

namespace App\Services\Embed;

use App\DTOs\EmbedPayloadDto;
use App\DTOs\EpisodeDto;
use App\DTOs\SeasonDto;
use App\Exceptions\TmdbException;
use App\Services\Tmdb\TmdbService;
use Spark\Http\Request;
use Spark\Http\Response;

class EmbedService
{
    public function __construct(
        private TmdbService $tmdb,
        private EmbedConfigService $configService,
        private EmbedResolverService $resolver,
    ) {
    }

    public function handle(Request $request, string $type, int $id): Response
    {
        $this->checkOrigin($request);

        if (!in_array($type, ['movie', 'tv'], true) || $id <= 0) {
            return $this->resolver->fallback();
        }

        try {
            $media = $this->tmdb->getMediaDetail($type, $id);
        } catch (TmdbException) {
            return $this->resolver->fallback();
        }

        $requestedSeason = $request->query('season') !== null ? (int) $request->query('season') : null;
        $requestedEpisode = $request->query('episode') !== null ? (int) $request->query('episode') : null;

        $context = $this->configService->buildContext($media, $requestedSeason, $requestedEpisode);

        $token = trim((string) $request->query('play', ''));
        if ($token !== '') {
            return $this->resolver->resolveToken($token, $context);
        }

        $payload = $media->isTv()
            ? $this->buildTvPayload($media, $request, $requestedSeason, $requestedEpisode)
            : $this->buildMoviePayload($media, $request, $context);

        if ($payload === null || $payload->links === []) {
            return $this->resolver->fallback();
        }

        return view('embed/index', ['payload' => $payload]);
    }

    private function checkOrigin(Request $request): void
    {
        if (!is_feature_enabled('api')) {
            return;
        }

        if ($request->header('sec-fetch-site') === 'cross-site' || $request->header('http-sec-fetch-site') === 'cross-site') {
            abort(404);
        }
    }

    private function buildMoviePayload($media, Request $request, array $context): ?EmbedPayloadDto
    {
        $links = is_feature_enabled('auto_embed')
            ? $this->configService->buildLinks($context, $request->getPath())
            : [];

        return new EmbedPayloadDto(
            media: $media,
            links: $links,
            remember: (string) $request->query('remember') === '1',
        );
    }

    private function buildTvPayload($media, Request $request, ?int $requestedSeason, ?int $requestedEpisode): ?EmbedPayloadDto
    {
        $seasons = $media->seasons;
        if ($seasons === []) {
            return null;
        }

        $availableSeasonNumbers = array_map(fn(SeasonDto $s): int => $s->seasonNumber, $seasons);
        $latestSeason = max($availableSeasonNumbers);
        $selectedSeason = ($requestedSeason !== null && in_array($requestedSeason, $availableSeasonNumbers, true))
            ? $requestedSeason
            : $latestSeason;

        try {
            $filteredEpisodes = $this->tmdb->getSeasonEpisodes($media, $selectedSeason);
        } catch (TmdbException) {
            return null;
        }

        // If the selected/latest season has no released episodes yet, fall back to the previous available season
        if ($filteredEpisodes === [] && $requestedSeason === null) {
            foreach (array_reverse($availableSeasonNumbers) as $candidateSeason) {
                if ($candidateSeason === $selectedSeason) {
                    continue;
                }
                try {
                    $candidateEpisodes = $this->tmdb->getSeasonEpisodes($media, $candidateSeason);
                    if ($candidateEpisodes !== []) {
                        $selectedSeason = $candidateSeason;
                        $filteredEpisodes = $candidateEpisodes;
                        break;
                    }
                } catch (TmdbException) {
                    continue;
                }
            }
        }

        if ($filteredEpisodes === []) {
            return null;
        }

        $episodesWithLinks = [];
        if (is_feature_enabled('auto_embed')) {
            foreach ($filteredEpisodes as $ep) {
                $context = $this->configService->buildContext($media, $ep->seasonNumber, $ep->episodeNumber);
                $links = $this->configService->buildLinks($context, $request->getPath());
                if ($links !== []) {
                    $episodesWithLinks[] = $ep->withLinks($links);
                }
            }
        }

        if ($episodesWithLinks === []) {
            return null;
        }

        $episodesDesc = array_reverse($episodesWithLinks);
        $selectedEpisode = $episodesDesc[0];

        if ($requestedEpisode !== null) {
            foreach ($episodesDesc as $ep) {
                if ($ep->episodeNumber === $requestedEpisode) {
                    $selectedEpisode = $ep;
                    break;
                }
            }
        }

        return new EmbedPayloadDto(
            media: $media,
            links: $selectedEpisode->links,
            seasons: array_reverse($seasons),
            episodes: $episodesDesc,
            currentSeason: $selectedSeason,
            currentEpisode: $selectedEpisode->episodeNumber,
            remember: (string) $request->query('remember') === '1',
        );
    }
}

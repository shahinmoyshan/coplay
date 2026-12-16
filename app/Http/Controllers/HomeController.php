<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbException;
use App\Services\Embed\EmbedService;
use App\Services\Tmdb\TmdbService;
use Spark\Http\Request;
use Spark\Http\Response;
use Spark\Support\Str;

class HomeController extends Controller
{
    public function __construct(
        private TmdbService $tmdb,
        private EmbedService $embed,
    ) {
    }

    public function index(): Response
    {
        $feed = $this->tmdb->getHomeFeed();

        return fire('videos', [
            'people' => $feed->people,
            'collection' => $feed->collections,
            'sliderItems' => $feed->sliderItems,
        ]);
    }

    public function movie(?string $slug = null): Response
    {
        if ($slug !== null) {
            return $this->showDetail('movie', $slug);
        }

        $hub = $this->tmdb->getMovieHub();

        return fire('videos', [
            'top' => $hub->topRated,
            'collection' => $hub->collections,
        ]);
    }

    public function tv(?string $slug = null): Response
    {
        if ($slug !== null) {
            return $this->showDetail('tv', $slug);
        }

        $hub = $this->tmdb->getTvHub();

        return fire('videos', [
            'top' => $hub->topRated,
            'collection' => $hub->collections,
        ]);
    }

    public function embed(Request $request, string $type, int $id): Response
    {
        return $this->embed->handle($request, $type, $id);
    }

    public function api(): Response
    {
        if (!is_feature_enabled('api')) {
            abort(Response::STATUS_NOT_FOUND);
        }

        return fire('api');
    }

    public function search(Request $request): Response
    {
        $keyword = trim((string) $request->input('keyword', ''));
        if (strlen($keyword) < 2) {
            return response('');
        }

        try {
            $results = $this->tmdb->searchMulti($keyword);
        } catch (TmdbException) {
            return response(
                'Internal Server Error, Please Try again later.',
                Response::STATUS_INTERNAL_SERVER_ERROR
            );
        }

        return view('search', [
            'results' => $results,
            'keyword' => $keyword,
        ]);
    }

    private function showDetail(string $type, string $slug): Response
    {
        $id = (int) Str::afterLast($slug, '-');
        if ($id <= 0) {
            abort(Response::STATUS_NOT_FOUND);
        }

        try {
            $media = $this->tmdb->getMediaDetail($type, $id);
        } catch (TmdbException $e) {
            if ($e->isNotFound()) {
                abort(Response::STATUS_NOT_FOUND);
            }
            throw $e;
        }

        return fire('video', [
            'video' => $media,
            'similar' => $media->recommendations,
        ]);
    }
}

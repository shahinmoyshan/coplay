<?php

namespace App\Http\Controllers;

use App\Exceptions\TmdbException;
use App\Services\Tmdb\TmdbService;
use Spark\Http\Request;
use Spark\Http\Response;
use Spark\Support\Str;
use Spark\Paginator\Paginator;

class ExploreController extends Controller
{
    public function __construct(private TmdbService $tmdb)
    {
    }

    public function genre(Request $request, string $type, string $slug): Response
    {
        $id = (int) Str::afterLast($slug, '-');
        if ($id <= 0) {
            abort(Response::STATUS_NOT_FOUND);
        }

        return $this->explore(
            $request,
            $type,
            ['with_genres' => $id],
            Str::headline(Str::beforeLast($slug, '-'))
        );
    }

    public function language(Request $request, string $type, string $language): Response
    {
        $code = strtolower(trim(Str::afterLast($language, '-')));
        if ($code === '') {
            abort(Response::STATUS_NOT_FOUND);
        }

        return $this->explore(
            $request,
            $type,
            ['with_original_language' => $code],
            Str::headline(Str::beforeLast($language, '-'))
        );
    }

    public function country(Request $request, string $type, string $country): Response
    {
        $code = strtoupper(trim(Str::afterLast($country, '-')));
        if ($code === '') {
            abort(Response::STATUS_NOT_FOUND);
        }

        return $this->explore(
            $request,
            $type,
            ['with_origin_country' => $code],
            Str::headline(Str::beforeLast($country, '-'))
        );
    }

    public function company(Request $request, string $type, string $slug): Response
    {
        $id = (int) Str::afterLast($slug, '-');
        if ($id <= 0) {
            abort(Response::STATUS_NOT_FOUND);
        }

        return $this->explore(
            $request,
            $type,
            ['with_companies' => $id],
            Str::headline(Str::beforeLast($slug, '-'))
        );
    }

    public function network(Request $request, string $type, string $slug): Response
    {
        $id = (int) Str::afterLast($slug, '-');
        if ($id <= 0) {
            abort(Response::STATUS_NOT_FOUND);
        }

        return $this->explore(
            $request,
            $type,
            ['with_networks' => $id],
            Str::headline(Str::beforeLast($slug, '-'))
        );
    }

    public function people(string $slug): Response
    {
        $id = (int) Str::afterLast($slug, '-');
        if ($id <= 0) {
            abort(Response::STATUS_NOT_FOUND);
        }

        try {
            $person = $this->tmdb->getPersonDetail($id);
        } catch (TmdbException $e) {
            if ($e->isNotFound()) {
                abort(Response::STATUS_NOT_FOUND);
            }
            throw $e;
        }

        return fire('people', [
            'person' => $person,
            'collection' => $person->creditCollections(),
        ]);
    }

    protected function explore(Request $request, string $type, array $filters, string $title): Response
    {
        if (!in_array($type, ['movie', 'tv'], true)) {
            abort(Response::STATUS_NOT_FOUND);
        }

        $page = max(1, (int) $request->query('page', 1));
        $result = $this->tmdb->discover($type, $filters, $page);

        $pagination = new Paginator($result['totalResults'], 20);
        $pagination->setData($result['items']);

        return fire('explore', [
            'filterTitle' => $title,
            'mediaLabel' => __($type === 'movie' ? 'Movies' : 'TV Series'),
            'paginator' => $pagination,
        ]);
    }
}

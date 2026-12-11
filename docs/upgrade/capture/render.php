<?php

// Documentation-only snapshot renderer. Never load the application bootstrap or .env.
// Run one scenario per process; generated files stay beside this script.
namespace App\Http\Controllers {
    function time(): int { return 1796990400; }
}
namespace App\Lib\Embed {
    function time(): int { return 1796990400; }
}
namespace {
    if (PHP_SAPI !== 'cli') {
        exit('CLI only');
    }

    // Whitelist synthetic environment values before Composer loads its helpers.
    function env(string $key, mixed $default = null): mixed
    {
        return match ($key) {
            'APP_ENV' => 'testing',
            'APP_NAME' => 'CoPlay',
            default => is_callable($default) ? $default() : $default,
        };
    }

    final class CaptureHttpRequest
    {
        public static array $inputs = [];

        public function __construct(
            public string $method,
            public string $url,
            public array $params = [],
        ) {}

        public function withHeader(string $name, string $value): self { return $this; }

        public function execute(): \Spark\Http\Client\HttpResponse
        {
            if (!str_starts_with($this->url, 'http://api.themoviedb.org/3/')) {
                throw new \RuntimeException('Unexpected outbound request blocked');
            }
            $endpoint = substr($this->url, strlen('http://api.themoviedb.org/3/'));
            $file = match (true) {
                $endpoint === 'movie/999999' => 'errors/not-found.json',
                $endpoint === 'movie/999998' => 'errors/unavailable.json',
                $endpoint === 'movie/900001' => 'movie-details.json',
                $endpoint === 'tv/900101' => 'tv-details.json',
                $endpoint === 'person/900201' => 'person-details.json',
                $endpoint === 'genre/movie/list' => 'genres-movie.json',
                $endpoint === 'genre/tv/list' => 'genres-tv.json',
                $endpoint === 'trending/person/day' => 'people.json',
                $endpoint === 'search/multi' => match ($this->params['query'] ?? '') {
                    'Nothing' => 'empty-results.json',
                    'Unavailable' => 'errors/unavailable.json',
                    default => 'search-multi.json',
                },
                $endpoint === 'discover/movie' => ($this->params['with_genres'] ?? '') === '999'
                    ? 'empty-results.json' : 'discovery-page-2.json',
                $endpoint === 'tv/900101/season/1' => 'season-1.json',
                $endpoint === 'tv/900101/season/2' => 'season-2.json',
                $endpoint === 'tv/900101/season/3' => 'season-empty.json',
                (bool) preg_match('~^(trending/movie/day|movie/(popular|now_playing|top_rated|900001/recommendations))$~', $endpoint) => 'movies.json',
                (bool) preg_match('~^(trending/tv/day|tv/(airing_today|popular|on_the_air|top_rated|900101/recommendations))$~', $endpoint) => 'tv.json',
                default => throw new \RuntimeException('Unmapped fixture endpoint: ' . $endpoint),
            };
            self::$inputs[] = ['endpoint' => $endpoint, 'parameters' => $this->params, 'fixture' => $file];
            $status = match ($file) {
                'errors/not-found.json' => 404,
                'errors/unavailable.json' => 503,
                default => 200,
            };
            return new \Spark\Http\Client\HttpResponse(
                body: file_get_contents(dirname(__DIR__, 3) . '/tests/fixtures/tmdb/' . $file),
                status: $status,
            );
        }
    }

    $root = dirname(__DIR__, 3);
    require $root . '/vendor/autoload.php';
    class_alias(CaptureHttpRequest::class, \Spark\Http\Client\HttpRequest::class);
    date_default_timezone_set('UTC');

    $scenario = $argv[1] ?? 'home';
    $paths = [
        'home' => '/', 'movies' => '/movie', 'tv' => '/tv',
        'movie-detail' => '/movie/harbor-900001',
        'tv-detail' => '/tv/northern-signals-900101',
        'discovery' => '/movie/genre/drama-18?page=2',
        'discovery-empty' => '/movie/genre/empty-999',
        'person' => '/people/alex-example-900201',
        'watchlist' => '/watchlist', 'api' => '/api',
        'embed-tv' => '/embed/tv/900101?season=1&episode=2',
        'embed-servers' => '/embed/movie/900001',
        'embed-fallback' => '/embed/movie/999998',
        'not-found' => '/movie/missing-999999',
        'upstream-detail' => '/movie/unavailable-999998',
        'search' => '/search', 'search-empty' => '/search', 'search-error' => '/search',
        'movies-fireline' => '/movie',
        'watchlist-fireline' => '/watchlist',
    ];
    if (!isset($paths[$scenario])) {
        throw new \InvalidArgumentException('Unknown capture scenario');
    }
    $generated = __DIR__ . '/.generated';
    if (!is_dir($generated)) {
        mkdir($generated, 0775, true);
    }
    $_GET = [];
    parse_str(parse_url($paths[$scenario], PHP_URL_QUERY) ?? '', $_GET);
    $_POST = str_starts_with($scenario, 'search') ? ['keyword' => match ($scenario) {
        'search-empty' => 'Nothing', 'search-error' => 'Unavailable', default => 'Harbor',
    }] : [];
    $_FILES = $_COOKIE = [];
    $_SERVER = [
        'REQUEST_METHOD' => $_POST ? 'POST' : 'GET',
        'REQUEST_URI' => $paths[$scenario],
        'HTTP_HOST' => 'coplay.test', 'SERVER_NAME' => 'coplay.test',
        'SERVER_PORT' => '80', 'SCRIPT_NAME' => '/index.php',
        'SCRIPT_FILENAME' => $root . '/public/index.php',
        'HTTP_ACCEPT' => 'text/html',
    ];
    if (str_ends_with($scenario, '-fireline')) {
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        $_SERVER['HTTP_X_FIRELINE_AGENT'] = 'baseline-capture';
    }

    $app = new \Spark\Foundation\Application($root);
    if (!$app->isTesting()) {
        throw new \RuntimeException('Capture must run in isolated testing mode');
    }
    $app->withApp(config: [
        'app' => [
            'debug' => false, 'lang' => 'en', 'url' => 'http://coplay.test',
            'views_dir' => $root . '/resources/views',
            'lang_dir' => $root . '/resources/languages',
            'storage_dir' => $generated, 'temp_dir' => $generated . '/temp',
        ],
        'cache' => ['driver' => 'sqlite', 'connections' => ['sqlite' => ['path' => $generated . '/cache-' . getmypid()]]],
        'cms' => require $root . '/config/cms.php',
        'embeds' => require $root . '/config/embeds.php',
    ], providers: [\App\Providers\AppServiceProvider::class]);
    $app->instance(\Spark\Utils\Vite::class, new class extends \Spark\Utils\Vite {
        public function isRunning(string $entry): bool { return false; }
    });
    // Preserve callback entries/ordering without generating or storing encrypted tokens.
    $app->instance(\Spark\Hash::class, new class extends \Spark\Hash {
        public function __construct() {}
        public function encrypt(string $value): string { return 'fixture-callback-not-playable'; }
    });
    require $root . '/routes/web.php';
    $home = new \App\Http\Controllers\HomeController();
    $explore = new \App\Http\Controllers\ExploreController();
    try {
        $response = match ($scenario) {
            'home' => $home->index(),
            'movies', 'movies-fireline' => $home->movie(),
            'tv' => $home->tv(),
            'movie-detail' => $home->movie('harbor-900001'),
            'tv-detail' => $home->tv('northern-signals-900101'),
            'discovery' => $explore->genre('movie', 'drama-18'),
            'discovery-empty' => $explore->genre('movie', 'empty-999'),
            'person' => $explore->people('alex-example-900201'),
            'watchlist', 'watchlist-fireline' => fireline('watchlater'),
            'api' => $home->api(),
            'embed-tv' => $home->embed(request(), 'tv', 900101),
            'embed-servers' => $home->embed(request(), 'movie', 900001),
            'embed-fallback' => $home->embed(request(), 'movie', 999998),
            'not-found' => $home->movie('missing-999999'),
            'upstream-detail' => $home->movie('unavailable-999998'),
            'search', 'search-empty', 'search-error' => $home->search(),
        };
    } catch (\Spark\Testing\ResponseException $error) {
        $response = $error->response;
    }
    $extension = str_ends_with($scenario, '-fireline') ? 'json' : 'html';
    file_put_contents("$generated/$scenario.$extension", str_replace('http://coplay.test', '', $response->getContent()));
    file_put_contents("$generated/$scenario.metadata.json", json_encode([
        'scenario' => $scenario, 'route' => $paths[$scenario],
        'status' => $response->getStatusCode(), 'inputs' => CaptureHttpRequest::$inputs,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    echo "$scenario rendered\n";
}

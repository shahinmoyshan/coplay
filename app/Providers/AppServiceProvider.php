<?php

namespace App\Providers;

use App\Services\Embed\EmbedConfigService;
use App\Services\Embed\EmbedResolverService;
use App\Services\Embed\EmbedService;
use App\Services\Tmdb\EpisodeFilterService;
use App\Services\Tmdb\TmdbCacheService;
use App\Services\Tmdb\TmdbHttpClient;
use App\Services\Tmdb\TmdbService;
use Spark\Foundation\Providers\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TmdbHttpClient::class);
        $this->app->singleton(TmdbCacheService::class);
        $this->app->singleton(EpisodeFilterService::class);
        $this->app->singleton(TmdbService::class);

        $this->app->singleton(EmbedConfigService::class);
        $this->app->singleton(EmbedResolverService::class);
        $this->app->singleton(EmbedService::class);
    }

    public function boot(): void
    {
    }
}

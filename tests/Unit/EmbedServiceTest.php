<?php

namespace Tests\Unit;

use App\DTOs\MediaDetailDto;
use App\Services\Embed\EmbedConfigService;
use App\Services\Embed\EmbedResolverService;
use Spark\Http\Response;
use Tests\TestCase;

final class EmbedServiceTest extends TestCase
{
    public function test_embed_config_service_builds_links_with_clean_php8_suffixes_and_placeholders(): void
    {
        $config = new EmbedConfigService();
        $media = MediaDetailDto::fromTmdb([
            'id' => 999,
            'name' => 'Demo Show',
            'first_air_date' => '2025-02-01',
            'external_ids' => ['imdb_id' => 'tt1234567'],
        ], 'tv');

        $context = $config->buildContext($media, season: 2, episode: 5);
        $links = $config->buildLinks($context, '/embed/tv/999');

        $this->assertNotEmpty($links);
        $this->assertSame('2025', $context['year']);
        $this->assertStringContainsString('999', $links[0]->source);
    }

    public function test_embed_resolver_handles_registered_callback_without_eval(): void
    {
        $config = new EmbedConfigService();
        $resolver = new EmbedResolverService($config);

        $resolver->registerHandler('superembed', function (string $url): Response {
            return response('resolved:' . $url);
        });

        $encrypted = hasher()->encrypt(json_encode([
            'id' => 'mirroralt',
            'type' => 'callback',
            'segment' => 'https://getsuperembed.link/?video_id={tmdb}&tmdb=1',
        ]));

        $response = $resolver->resolveToken($encrypted, ['tmdb' => 550]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('https://getsuperembed.link/?video_id=550&tmdb=1', $response->getContent());
    }
}

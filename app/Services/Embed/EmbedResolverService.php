<?php

namespace App\Services\Embed;

use App\Exceptions\EmbedException;
use Spark\Facades\Http;
use Spark\Http\Response;

class EmbedResolverService
{
    /** @var array<string, callable> */
    private array $handlers = [];

    public function __construct(private EmbedConfigService $configService)
    {
        $this->registerDefaultHandlers();
    }

    public function registerHandler(string $name, callable $handler): void
    {
        $this->handlers[$name] = $handler;
    }

    public function resolveToken(string $encryptedToken, array $context): Response
    {
        $decoded = json_decode((string) hasher()->decrypt($encryptedToken), true);

        if (!is_array($decoded) || empty($decoded['id']) || empty($decoded['type']) || empty($decoded['segment'])) {
            if (config('app.debug')) {
                throw new EmbedException('Invalid Playback Token');
            }

            return $this->fallback();
        }

        $embedConfig = $this->configService->getEmbedConfig((string) $decoded['id']);
        $callbackKey = (string) $decoded['type'];
        $handlerName = $embedConfig[$callbackKey] ?? null;

        if (!is_string($handlerName) || !isset($this->handlers[$handlerName])) {
            return $this->fallback();
        }

        $resolvedUrl = $this->configService->replacePlaceholders((string) $decoded['segment'], $context);
        $response = ($this->handlers[$handlerName])($resolvedUrl, $context, $embedConfig);

        return $response instanceof Response ? $response : $this->fallback();
    }

    public function fallback(?string $redirectUrl = null): Response
    {
        if ($redirectUrl !== null && $redirectUrl !== '') {
            return redirect($redirectUrl);
        }

        return view('embed/fallback');
    }

    private function registerDefaultHandlers(): void
    {
        $this->registerHandler('superembed', function (string $url): ?Response {
            $resp = Http::timeout(8)->withRetry(1, 100)->get($url);
            if ($resp->ok()) {
                $target = trim($resp->body());
                if (filter_var($target, FILTER_VALIDATE_URL)) {
                    return redirect($target);
                }
            }

            return null;
        });
    }
}

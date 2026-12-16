<?php

namespace App\Services\Embed;

use App\DTOs\EmbedLinkDto;
use App\DTOs\MediaDetailDto;
use App\Exceptions\EmbedException;
use Spark\Support\Str;

class EmbedConfigService
{
    /** @var array<string, array>|null */
    private ?array $schema = null;

    public function buildContext(MediaDetailDto $media, ?int $season = null, ?int $episode = null): array
    {
        $title = $media->title();
        $originalTitle = $media->summary->originalTitle;

        return [
            'tmdb' => $media->id(),
            'imdb' => $media->imdbId,
            'type' => $media->type(),
            'title' => $title,
            'slug' => Str::slug($title),
            'original_title' => $originalTitle,
            'original_slug' => Str::slug($originalTitle),
            'year' => $media->summary->releaseYear() ?? '',
            'date' => $media->summary->releaseDate ?? '',
            'season' => max(0, (int) ($season ?? 0)),
            'episode' => max(0, (int) ($episode ?? 0)),
            'genres' => array_map(fn($g): int => $g->id, $media->summary->genres),
            'countries' => $media->originCountries,
        ];
    }

    /**
     * @return EmbedLinkDto[]
     */
    public function buildLinks(array $context, string $callbackPath): array
    {
        $type = (string) ($context['type'] ?? '');
        if (!in_array($type, ['movie', 'tv', 'anime', 'drama'], true)) {
            throw new EmbedException("Invalid embed type: {$type}");
        }

        $placeholders = $this->placeholders($context);
        $links = [];

        foreach ($this->getSchema() as $id => $embed) {
            if (!empty($embed['when']) && !$this->matchesCondition($embed['when'], $context)) {
                continue;
            }

            $frames = $this->buildFrames($id, $embed['source'], $type, $placeholders, $callbackPath);
            foreach ($frames as $index => $sourceUrl) {
                $links[] = new EmbedLinkDto(
                    id: $index > 0 ? $id . '-' . ($index + 1) : (string) $id,
                    name: $index > 0 ? $embed['name'] . ' (' . ($index + 1) . ')' : (string) $embed['name'],
                    quality: (string) ($embed['quality'] ?? ''),
                    priority: (int) ($embed['priority'] ?? 0),
                    source: $sourceUrl,
                );
            }
        }

        usort($links, static fn(EmbedLinkDto $a, EmbedLinkDto $b): int => $b->priority <=> $a->priority);

        return $links;
    }

    /**
     * @return array<string, array>
     */
    public function getSchema(): array
    {
        if ($this->schema !== null) {
            return $this->schema;
        }

        $filtered = [];
        foreach (config('embeds', []) as $key => $embed) {
            if (
                ($embed['disabled'] ?? false) !== true
                && !empty($embed['id'])
                && !empty($embed['source'])
                && !empty($embed['name'])
            ) {
                $filtered[(string) $key] = $embed;
            }
        }

        return $this->schema = $filtered;
    }

    public function getEmbedConfig(string $id): array
    {
        return $this->getSchema()[$id] ?? [];
    }

    public function replacePlaceholders(string $url, array $context): string
    {
        $placeholders = $this->placeholders($context);
        $resolved = str_ireplace(array_keys($placeholders), array_values($placeholders), $url);

        return (string) preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\(\)\}/', '', $resolved);
    }

    private function buildFrames(string $id, mixed $source, string $type, array $placeholders, string $callbackPath): array
    {
        if (is_array($source)) {
            $segment = $source[$type]
                ?? (in_array($type, ['drama', 'anime'], true) ? ($source['tv'] ?? null) : null);
            $baseUrl = (string) ($source['url'] ?? '');
        } else {
            $segment = $source;
            $baseUrl = '';
        }

        if (empty($segment)) {
            return [];
        }

        $frames = [];
        foreach ((array) $segment as $frame) {
            $rawUrl = $baseUrl . $frame;

            if (preg_match('/\{([a-zA-Z_][a-zA-Z0-9_]*)\(\)\}/', $rawUrl, $matches)) {
                $encrypted = hasher()->encrypt(json_encode([
                    'id' => $id,
                    'type' => $matches[1],
                    'segment' => $rawUrl,
                ]));
                $frames[] = "{$callbackPath}?play={$encrypted}";
            } else {
                $resolved = str_ireplace(array_keys($placeholders), array_values($placeholders), $rawUrl);
                $frames[] = (string) preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\(\)\}/', '', $resolved);
            }
        }

        return $frames;
    }

    private function placeholders(array $context): array
    {
        $season = (int) ($context['season'] ?? 0);
        $episode = (int) ($context['episode'] ?? 0);

        return [
            '{tmdb}' => (string) ($context['tmdb'] ?? ''),
            '{imdb}' => (string) ($context['imdb'] ?? ''),
            '{type}' => (string) ($context['type'] ?? ''),
            '{id}' => (string) ($context['id'] ?? ''),
            '{key}' => (string) ($context['key'] ?? ''),
            '{query}' => (string) ($context['query'] ?? ''),
            '{season}' => (string) $season,
            '{episode}' => (string) $episode,
            '{title}' => (string) ($context['title'] ?? ''),
            '{slug}' => (string) ($context['slug'] ?? ''),
            '{original_title}' => (string) ($context['original_title'] ?? ''),
            '{original_slug}' => (string) ($context['original_slug'] ?? ''),
            '{year}' => (string) ($context['year'] ?? ''),
            '{date}' => (string) ($context['date'] ?? ''),
            '{zero|season}' => sprintf('%02d', $season),
            '{zero|episode}' => sprintf('%02d', $episode),
            '{-if|season}' => $season > 1 ? sprintf('-season-%d', $season) : '',
            '{-if|episode}' => $episode > 1 ? sprintf('-episode-%d', $episode) : '',
            '{crawler()}' => (string) ($context['crawler'] ?? ''),
        ];
    }

    private function matchesCondition(array $condition, array $context): bool
    {
        $type = (string) ($context['type'] ?? '');
        $genres = (array) ($context['genres'] ?? []);
        $countries = (array) ($context['countries'] ?? []);

        $hasAny = static fn(array $haystack, array $needles): bool => array_intersect($needles, $haystack) !== [];

        if (isset($condition['type']) && !in_array($type, (array) $condition['type'], true)) {
            return false;
        }
        if (isset($condition['!type']) && in_array($type, (array) $condition['!type'], true)) {
            return false;
        }
        if (isset($condition['genres']) && !$hasAny($genres, (array) $condition['genres'])) {
            return false;
        }
        if (isset($condition['!genres']) && $hasAny($genres, (array) $condition['!genres'])) {
            return false;
        }
        if (isset($condition['countries']) && !$hasAny($countries, (array) $condition['countries'])) {
            return false;
        }
        if (isset($condition['!countries']) && $hasAny($countries, (array) $condition['!countries'])) {
            return false;
        }

        return true;
    }
}

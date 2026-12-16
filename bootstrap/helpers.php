<?php

/**
 * Checks if a feature is enabled.
 *
 * @param string $feature The name of the feature to check.
 * @return bool True if the feature is enabled, false otherwise.
 */
function is_feature_enabled(string $feature): bool
{
    $features = config('cms.features', []);

    return isset($features[$feature]) && $features[$feature] === true;
}

/**
 * Retrieves a value from the 'cms' configuration array.
 *
 * @param string $key The key to retrieve.
 * @param mixed $default The default value to return if the key is not set.
 * @return mixed The retrieved value or the default value if the key is not set.
 */
function cms(string $key, mixed $default = null): mixed
{
    $cms = config('cms', []);

    return $cms[$key] ?? $default;
}

/**
 * Builds a full TMDB image URL or returns null when no path is given.
 *
 * @param string|null $path
 * @param string $size
 * @return string|null
 */
function tmdb_image(?string $path, string $size = 'w185'): ?string
{
    $path = trim((string) $path);
    if ($path === '') {
        return null;
    }

    $baseUrl = rtrim((string) config('tmdb.image_base_url', 'https://image.tmdb.org/t/p/'), '/');
    $normalizedPath = '/' . ltrim($path, '/');

    return "{$baseUrl}/{$size}{$normalizedPath}";
}

/**
 * Formats a human-readable countdown until a future air date.
 *
 * @param string|null $dateString
 * @return string
 */
function countdown(?string $dateString): string
{
    $dateString = trim((string) $dateString);
    if ($dateString === '') {
        return _e('Aired');
    }

    try {
        $target = new DateTimeImmutable($dateString);
        $now = new DateTimeImmutable('now');
    } catch (Throwable) {
        return _e('Aired');
    }

    if ($now >= $target) {
        return _e('Aired');
    }

    $remaining = $target->diff($now);

    return ($remaining->d > 0 ? $remaining->d . ' ' . _e('days and') . ' ' : '')
        . $remaining->h . ' ' . _e('hours');
}

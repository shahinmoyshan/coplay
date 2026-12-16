<?php

namespace App\DTOs;

use Spark\Support\Str;
use Throwable;

readonly class PersonDto
{
    /**
     * @param string[] $alsoKnownAs
     * @param MediaSummaryDto[] $movieCredits
     * @param MediaSummaryDto[] $tvCredits
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $originalName,
        public ?string $profilePath,
        public ?string $birthday = null,
        public ?string $placeOfBirth = null,
        public string $biography = '',
        public array $alsoKnownAs = [],
        public array $movieCredits = [],
        public array $tvCredits = [],
    ) {
    }

    /**
     * @param array<int, string> $movieGenres
     * @param array<int, string> $tvGenres
     */
    public static function fromTmdb(array $raw, array $movieGenres = [], array $tvGenres = []): self
    {
        $profilePath = trim((string) ($raw['profile_path'] ?? ''));
        $birthday = trim((string) ($raw['birthday'] ?? ''));
        $placeOfBirth = trim((string) ($raw['place_of_birth'] ?? ''));

        $alsoKnownAs = array_values(array_filter(
            array_map('strval', $raw['also_known_as'] ?? []),
            fn(string $alias): bool => trim($alias) !== ''
        ));

        $movieCredits = [];
        $tvCredits = [];
        $seenMovies = [];
        $seenTv = [];

        foreach ($raw['combined_credits']['cast'] ?? [] as $credit) {
            $mediaType = $credit['media_type'] ?? null;
            $creditId = (int) ($credit['id'] ?? 0);
            if ($creditId <= 0) {
                continue;
            }

            if ($mediaType === 'movie' && !isset($seenMovies[$creditId])) {
                $seenMovies[$creditId] = true;
                $movieCredits[] = MediaSummaryDto::fromTmdb($credit, $movieGenres, 'movie');
            } elseif ($mediaType === 'tv' && !isset($seenTv[$creditId])) {
                $seenTv[$creditId] = true;
                $tvCredits[] = MediaSummaryDto::fromTmdb($credit, $tvGenres, 'tv');
            }
        }

        return new self(
            id: (int) ($raw['id'] ?? 0),
            name: (string) ($raw['name'] ?? ''),
            originalName: (string) ($raw['original_name'] ?? $raw['name'] ?? ''),
            profilePath: $profilePath !== '' ? $profilePath : null,
            birthday: $birthday !== '' ? $birthday : null,
            placeOfBirth: $placeOfBirth !== '' ? $placeOfBirth : null,
            biography: (string) ($raw['biography'] ?? ''),
            alsoKnownAs: $alsoKnownAs,
            movieCredits: $movieCredits,
            tvCredits: $tvCredits,
        );
    }

    public function displayName(): string
    {
        return $this->originalName !== '' ? $this->originalName : $this->name;
    }

    public function url(): string
    {
        return route_url('people', [
            'slug' => Str::slug($this->displayName() . '-' . $this->id),
        ]);
    }

    public function profileUrl(string $size = 'w185'): ?string
    {
        return tmdb_image($this->profilePath, $size);
    }

    public function formattedBirthday(string $format = 'd M, Y'): ?string
    {
        if ($this->birthday === null) {
            return null;
        }

        try {
            return carbon($this->birthday)->format($format);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, MediaSummaryDto[]>
     */
    public function creditCollections(): array
    {
        return array_filter([
            'movie' => $this->movieCredits,
            'tv-series' => $this->tvCredits,
        ], fn(array $items): bool => $items !== []);
    }
}

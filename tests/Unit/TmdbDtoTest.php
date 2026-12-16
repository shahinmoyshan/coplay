<?php

namespace Tests\Unit;

use App\DTOs\MediaDetailDto;
use App\DTOs\MediaSummaryDto;
use App\DTOs\PersonDto;
use Tests\TestCase;

final class TmdbDtoTest extends TestCase
{
    public function test_media_summary_handles_empty_release_dates_without_defaulting_to_current_year(): void
    {
        $dto = MediaSummaryDto::fromTmdb([
            'id' => 101,
            'title' => 'Untitled Movie',
            'release_date' => '',
            'vote_average' => 7.4,
            'genre_ids' => [28],
        ], [28 => 'Action'], 'movie');

        $this->assertNull($dto->releaseDate);
        $this->assertNull($dto->releaseYear());
        $this->assertNull($dto->formattedReleaseDate());
        $this->assertSame(74, $dto->ratingPercent());
        $this->assertCount(1, $dto->genres);
        $this->assertSame('Action', $dto->genres[0]->name);
    }

    public function test_media_detail_compares_original_title_accurately_and_formats_runtime(): void
    {
        $detail = MediaDetailDto::fromTmdb([
            'id' => 202,
            'title' => 'Inception',
            'original_title' => 'Inception',
            'runtime' => 148,
            'release_date' => '2010-07-16',
        ], 'movie');

        $this->assertFalse($detail->hasDifferentOriginalTitle());
        $this->assertSame('02:28:', $detail->formattedRuntime());
        $this->assertFalse($detail->isUpcoming());
    }

    public function test_person_dto_deduplicates_credits_and_handles_missing_birthday(): void
    {
        $person = PersonDto::fromTmdb([
            'id' => 50,
            'name' => 'Jane Doe',
            'birthday' => '',
            'combined_credits' => [
                'cast' => [
                    ['id' => 1, 'media_type' => 'movie', 'title' => 'Film A'],
                    ['id' => 1, 'media_type' => 'movie', 'title' => 'Film A'],
                    ['id' => 2, 'media_type' => 'tv', 'name' => 'Show B'],
                ],
            ],
        ]);

        $this->assertNull($person->formattedBirthday());
        $this->assertCount(1, $person->movieCredits);
        $this->assertCount(1, $person->tvCredits);
    }
}

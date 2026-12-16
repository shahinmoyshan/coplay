<?php

namespace App\DTOs;

readonly class MediaHubDto
{
    /**
     * @param array<string, MediaSummaryDto[]> $collections
     * @param MediaSummaryDto[] $topRated
     */
    public function __construct(
        public array $collections,
        public array $topRated,
    ) {
    }
}

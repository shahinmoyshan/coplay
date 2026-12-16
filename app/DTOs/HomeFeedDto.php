<?php

namespace App\DTOs;

readonly class HomeFeedDto
{
    /**
     * @param MediaSummaryDto[] $sliderItems
     * @param array<string, MediaSummaryDto[]> $collections
     * @param PersonDto[] $people
     */
    public function __construct(
        public array $sliderItems,
        public array $collections,
        public array $people,
    ) {
    }
}

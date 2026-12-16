<?php

namespace App\DTOs;

readonly class EmbedLinkDto
{
    public function __construct(
        public string $id,
        public string $name,
        public string $quality,
        public int $priority,
        public string $source,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'quality' => $this->quality,
            'priority' => $this->priority,
            'source' => $this->source,
        ];
    }
}

<?php

namespace App\DTOs;

use Spark\Support\Str;

readonly class GenreDto
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) ($data['id'] ?? 0),
            name: (string) ($data['name'] ?? ''),
        );
    }

    public function slug(): string
    {
        return Str::slug($this->name) . '-' . $this->id;
    }

    public function url(string $type): string
    {
        return route_url('genre', [
            'type' => $type === 'tv' ? 'tv' : 'movie',
            'slug' => $this->slug(),
        ]);
    }
}

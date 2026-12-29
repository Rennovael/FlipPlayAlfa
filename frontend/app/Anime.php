<?php
declare(strict_types=1);

namespace FlipPlay;

final class Anime extends Media
{
    public function __construct(
        int $id,
        string $title,
        string $synopsis,
        string $coverPath,
        string $genre,
        int $releaseYear,
        private int $episodeCount,
        private string $studio,
    ) {
        parent::__construct($id, $title, 'Anime', $synopsis, $coverPath, $genre, $releaseYear);
    }

    public function getFormatLabel(): string
    {
        return 'Serial anime';
    }

    /** @return array<string, string|int> */
    public function getDetails(): array
    {
        return parent::getDetails() + [
            'Jumlah episode' => $this->episodeCount,
            'Studio' => $this->studio,
        ];
    }
}

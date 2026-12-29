<?php
declare(strict_types=1);

namespace FlipPlay;

final class Drama extends Media
{
    public function __construct(
        int $id,
        string $title,
        string $synopsis,
        string $coverPath,
        string $genre,
        int $releaseYear,
        private int $episodeCount,
        private string $origin,
    ) {
        parent::__construct($id, $title, 'Drama', $synopsis, $coverPath, $genre, $releaseYear);
    }

    public function getFormatLabel(): string
    {
        return 'Serial drama';
    }

    /** @return array<string, string|int> */
    public function getDetails(): array
    {
        return parent::getDetails() + [
            'Jumlah episode' => $this->episodeCount,
            'Asal' => $this->origin,
        ];
    }
}

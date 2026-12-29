<?php
declare(strict_types=1);

namespace FlipPlay;

final class LightNovel extends Media
{
    public function __construct(
        int $id,
        string $title,
        string $synopsis,
        string $coverPath,
        string $genre,
        int $releaseYear,
        private int $volumeCount,
        private string $author,
    ) {
        parent::__construct($id, $title, 'Light Novel', $synopsis, $coverPath, $genre, $releaseYear);
    }

    public function getFormatLabel(): string
    {
        return 'Novel ringan';
    }

    /** @return array<string, string|int> */
    public function getDetails(): array
    {
        return parent::getDetails() + [
            'Jumlah volume' => $this->volumeCount,
            'Penulis' => $this->author,
        ];
    }
}

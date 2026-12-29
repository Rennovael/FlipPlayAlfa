<?php
declare(strict_types=1);

namespace FlipPlay;

final class Manga extends Media
{
    public function __construct(
        int $id,
        string $title,
        string $synopsis,
        string $coverPath,
        string $genre,
        int $releaseYear,
        private int $chapterCount,
        private string $author,
    ) {
        parent::__construct($id, $title, 'Manga', $synopsis, $coverPath, $genre, $releaseYear);
    }

    public function getFormatLabel(): string
    {
        return 'Komik';
    }

    /** @return array<string, string|int> */
    public function getDetails(): array
    {
        return parent::getDetails() + [
            'Jumlah chapter' => $this->chapterCount,
            'Penulis' => $this->author,
        ];
    }
}

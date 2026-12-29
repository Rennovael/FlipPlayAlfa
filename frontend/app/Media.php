<?php
declare(strict_types=1);

namespace FlipPlay;

abstract class Media
{
    public function __construct(
        private int $id,
        private string $title,
        private string $category,
        private string $synopsis,
        private string $coverPath,
        private string $genre,
        private int $releaseYear,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getSynopsis(): string
    {
        return $this->synopsis;
    }

    public function getCoverPath(): string
    {
        return $this->coverPath;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getReleaseYear(): int
    {
        return $this->releaseYear;
    }

    abstract public function getFormatLabel(): string;

    /** @return array<string, string|int> */
    public function getDetails(): array
    {
        return [
            'Kategori' => $this->category,
            'Genre' => $this->genre,
            'Tahun rilis' => $this->releaseYear,
        ];
    }

    public function matches(string $query): bool
    {
        $query = strtolower(trim($query));
        if ($query === '') {
            return true;
        }

        $searchableText = strtolower(implode(' ', [
            $this->title,
            $this->category,
            $this->genre,
            $this->synopsis,
        ]));

        return str_contains($searchableText, $query);
    }
}

<?php
declare(strict_types=1);

namespace FlipPlay;

final class MediaCatalog
{
    /** @var list<Media> */
    private array $items;

    /** @param list<Media> $items */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof Media) {
                throw new \InvalidArgumentException('Katalog hanya menerima objek Media.');
            }
        }

        $this->items = array_values($items);
    }

    /** @return list<Media> */
    public function getAll(): array
    {
        return $this->items;
    }

    public function findById(int $id): ?Media
    {
        foreach ($this->items as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }

        return null;
    }

    public function add(Media $media): bool
    {
        if ($this->findById($media->getId()) !== null) {
            return false;
        }

        $this->items[] = $media;
        return true;
    }

    /** @return list<Media> */
    public function search(string $query = '', string $category = 'Semua'): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (Media $item): bool =>
                ($category === 'Semua' || $item->getCategory() === $category)
                && $item->matches($query),
        ));
    }
}

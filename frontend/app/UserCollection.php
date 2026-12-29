<?php
declare(strict_types=1);

namespace FlipPlay;

final class UserCollection
{
    /** @var array<int, true> */
    private array $mediaIds = [];

    /** @param list<int|string> $mediaIds */
    public function __construct(array $mediaIds = [])
    {
        foreach ($mediaIds as $mediaId) {
            $id = filter_var($mediaId, FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0) {
                $this->mediaIds[$id] = true;
            }
        }
    }

    public function add(Media $media): bool
    {
        $id = $media->getId();
        if (isset($this->mediaIds[$id])) {
            return false;
        }

        $this->mediaIds[$id] = true;
        return true;
    }

    public function remove(int $mediaId): bool
    {
        if (!isset($this->mediaIds[$mediaId])) {
            return false;
        }

        unset($this->mediaIds[$mediaId]);
        return true;
    }

    public function contains(int $mediaId): bool
    {
        return isset($this->mediaIds[$mediaId]);
    }

    public function count(): int
    {
        return count($this->mediaIds);
    }

    /** @return list<int> */
    public function getIds(): array
    {
        return array_map('intval', array_keys($this->mediaIds));
    }

    /** @return list<Media> */
    public function getItems(MediaCatalog $catalog): array
    {
        $items = [];
        foreach ($this->getIds() as $id) {
            $media = $catalog->findById($id);
            if ($media !== null) {
                $items[] = $media;
            }
        }

        return $items;
    }
}

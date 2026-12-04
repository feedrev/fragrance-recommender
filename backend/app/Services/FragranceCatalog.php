<?php

namespace App\Services;

use RuntimeException;

final class FragranceCatalog
{
    public const string ID_PATTERN = '/\A[FMU]\d{3}\z/';

    private ?array $itemsById = null;
    private array $detailsById = [];

    public function __construct(private readonly string $directory) {}

    public function catalog(): array
    {
        return ['items' => array_values($this->items())];
    }

    public function has(string $id): bool
    {
        return isset($this->items()[$id]);
    }

    public function find(string $id): ?array
    {
        $item = $this->items()[$id] ?? null;

        if ($item === null) {
            return null;
        }

        if (!isset($this->detailsById[$id])) {
            $detail = $this->read("fragrances/{$id}.json");

            if (
                $id !== $detail['id']
                || $item['sku'] !== $detail['sku']
                || $item['name'] !== $detail['name']
            ) {
                throw new RuntimeException(
                    "Catalog and detail disagree for {$id}"
                );
            }

            $this->detailsById[$id] = $detail;
        }

        return $this->detailsById[$id];
    }

    public function details(): array
    {
        foreach (array_keys($this->items()) as $id) {
            $this->find($id);
        }

        ksort($this->detailsById, SORT_STRING);

        return $this->detailsById;
    }

    private function items(): array
    {
        if ($this->itemsById === null) {
            $items = [];
            foreach ($this->read('fragrances.json')['items'] as $item) {
                $id = $item['id'];
                if (!preg_match(self::ID_PATTERN, $id) || isset($items[$id])) {
                    throw new RuntimeException("Invalid or duplicate fragrance ID: {$id}");
                }
                $items[$id] = $item;
            }
            ksort($items, SORT_STRING);
            $this->itemsById = $items;
        }

        return $this->itemsById;
    }

    private function read(string $path): array
    {
        $file = $this->directory.'/'.$path;
        if (!is_file($file) || !is_readable($file) || ($content = file_get_contents($file)) === false) {
            throw new RuntimeException("Unable to read fragrance data: {$path}");
        }
        return json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }
}

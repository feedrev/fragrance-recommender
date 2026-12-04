<?php

namespace App\Services;

use JsonException;
use RuntimeException;
use stdClass;

final class RecommendationRepository
{
    public function __construct(private readonly string $directory) {}

    public function get(string $id): stdClass
    {
        $path = $this->directory."/fragrances/{$id}/similar.json";
        $json = is_file($path) && is_readable($path) ? @file_get_contents($path) : false;
        if ($json === false) {
            throw new RuntimeException("Unable to read recommendations for {$id}");
        }

        try {
            $result = json_decode($json, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException("Invalid recommendations for {$id}", previous: $error);
        }

        if (!$result instanceof stdClass || ($result->mode ?? null) !== 'computed'
            || !is_array($result->items ?? null)) {
            throw new RuntimeException("Invalid recommendations for {$id}");
        }

        foreach ($result->items as $item) {
            if (!$this->hasItemStructure($item)) {
                throw new RuntimeException("Invalid recommendation item for {$id}");
            }
        }

        return $result;
    }

    private function hasItemStructure(mixed $item): bool
    {
        if (!$item instanceof stdClass || !is_string($item->id ?? null)
            || (!is_int($item->score ?? null) && !is_float($item->score ?? null))
            || !(($item->shared ?? null) instanceof stdClass)) {
            return false;
        }

        foreach (['accords', 'notes', 'families'] as $group) {
            $values = $item->shared->{$group} ?? null;
            if (!is_array($values)) {
                return false;
            }
            foreach ($values as $value) {
                if (!is_string($value)) {
                    return false;
                }
            }
        }

        return true;
    }
}

<?php

namespace App\Services;

use DomainException;

final class RecommendationValidator
{
    /** @param array<string, array> $catalog Details keyed by fragrance ID. */
    public function validate(string $id, array $items, array $catalog): void
    {
        if (!preg_match(FragranceCatalog::ID_PATTERN, $id) || !isset($catalog[$id])) {
            throw new DomainException("Unknown source fragrance: {$id}");
        }
        if (count($items) > RecommendationService::LIMIT) {
            throw new DomainException("Too many recommendations for {$id}");
        }

        $seen = [];
        foreach ($items as $item) {
            $target = $item['id'];
            if (!preg_match(FragranceCatalog::ID_PATTERN, $target) || !isset($catalog[$target])) {
                throw new DomainException("Invalid recommendation ID {$target} for {$id}");
            }
            if ($target === $id || isset($seen[$target])) {
                throw new DomainException("Self or duplicate recommendation {$target} for {$id}");
            }
            $score = $item['score'];
            if (!is_finite($score) || $score < 0 || $score > 1) {
                throw new DomainException("Invalid similarity score for {$id} and {$target}");
            }
            $seen[$target] = true;
        }
    }
}

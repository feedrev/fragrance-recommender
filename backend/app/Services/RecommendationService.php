<?php

namespace App\Services;

final class RecommendationService
{
    private const array NOTE_LEVELS = ['top', 'middle', 'base'];
    public const int LIMIT = 3;

    public function __construct(private readonly array $weights) {}

    public function jaccard(?array $left, ?array $right): ?float
    {
        if ($left === null || $right === null) {
            return null;
        }
        $union = array_unique([...$left, ...$right]);

        return $union === [] ? null : count($this->shared($left, $right)) / count($union);
    }

    public function compare(array $left, array $right): array
    {
        [$leftNotes, $rightNotes] = $this->comparableNotes($left['notes'] ?? [], $right['notes'] ?? []);
        $groups = [
            'accords' => [$left['accords'] ?? null, $right['accords'] ?? null],
            'notes' => [$leftNotes, $rightNotes],
            'families' => [$left['families'] ?? null, $right['families'] ?? null],
        ];

        $weightedScore = 0.0;
        $totalWeight = 0.0;
        $shared = [];
        foreach ($groups as $group => [$a, $b]) {
            $score = $this->jaccard($a, $b);
            $shared[$group] = $score === null ? [] : $this->shared($a, $b);
            if ($score !== null) {
                $weight = $this->weights[$group];
                $weightedScore += $weight * $score;
                $totalWeight += $weight;
            }
        }

        return [
            'score' => $totalWeight > 0 ? round($weightedScore / $totalWeight, 12) : 0.0,
            'shared' => $shared,
        ];
    }

    public function forFragrance(array $fragrance, iterable $catalog): array
    {
        $items = [];
        foreach ($catalog as $candidate) {
            if ($candidate['id'] === $fragrance['id']) {
                continue;
            }

            $result = $this->compare($fragrance, $candidate);
            if ($result['score'] > 0) {
                $items[] = ['id' => $candidate['id'], ...$result];
            }
        }

        usort($items, static fn (array $a, array $b) =>
            ($b['score'] <=> $a['score']) ?: strcmp($a['id'], $b['id']));

        return ['mode' => 'computed', 'items' => array_slice($items, 0, self::LIMIT)];
    }

    private function comparableNotes(array $left, array $right): array
    {
        $leftNotes = [];
        $rightNotes = [];

        foreach (self::NOTE_LEVELS as $level) {
            if (isset($left[$level], $right[$level])) {
                $leftNotes = [...$leftNotes, ...$left[$level]];
                $rightNotes = [...$rightNotes, ...$right[$level]];
            }
        }

        return [$leftNotes, $rightNotes];
    }

    private function shared(array $left, array $right): array
    {
        return array_values(array_unique(array_intersect($left, $right)));
    }
}

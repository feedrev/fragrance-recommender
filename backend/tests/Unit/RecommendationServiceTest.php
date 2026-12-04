<?php

namespace Tests\Unit;

use App\Services\RecommendationService;
use PHPUnit\Framework\TestCase;

final class RecommendationServiceTest extends TestCase
{
    private function service(): RecommendationService
    {
        $config = require __DIR__.'/../../config/recommendations.php';
        return new RecommendationService($config['weights']);
    }

    public function test_jaccard_counts_distinct_values_and_handles_unavailable_groups(): void
    {
        $service = $this->service();
        self::assertEqualsWithDelta(1 / 3, $service->jaccard(['a', 'b', 'b'], ['b', 'c']), 1e-12);
        self::assertSame(0.0, $service->jaccard(['a'], ['b']));
        self::assertSame(1.0, $service->jaccard(['a', 'a'], ['a']));
        self::assertNull($service->jaccard([], []));
        self::assertNull($service->jaccard(['a'], null));
    }

    public function test_weights_and_explanations_use_sets_across_comparable_levels(): void
    {
        $left = $this->fragrance('F101', ['wood', 'green'], ['floral', 'fresh'], [
            'top' => ['lime', 'rose'], 'middle' => ['rose'], 'base' => ['cedar'],
        ]);
        $right = $this->fragrance('F102', ['wood', 'sweet'], ['floral'], [
            'top' => ['cedar'], 'middle' => ['rose', 'musk'], 'base' => ['musk'],
        ]);

        $result = $this->service()->compare($left, $right);
        self::assertEqualsWithDelta(.55 / 3 + .35 * (2 / 4) + .1 / 2, $result['score'], 1e-12);
        self::assertSame([
            'accords' => ['wood'], 'notes' => ['rose', 'cedar'], 'families' => ['floral'],
        ], $result['shared']);
    }

    public function test_missing_note_level_is_excluded_for_both_sides_and_group_weight_is_redistributed(): void
    {
        $left = $this->fragrance('F101', null, ['floral'], [
            'top' => ['lime'], 'middle' => null, 'base' => ['cedar'],
        ]);
        $right = $this->fragrance('F102', ['wood'], ['fresh'], [
            'top' => ['lime'], 'middle' => ['cedar', 'rose'], 'base' => ['musk'],
        ]);

        $result = $this->service()->compare($left, $right);
        self::assertEqualsWithDelta((35 / 3) / (35 + 10), $result['score'], 1e-12);
        self::assertSame(['accords' => [], 'notes' => ['lime'], 'families' => []], $result['shared']);
        self::assertSame($result['score'], $this->service()->compare($right, $left)['score']);
    }

    public function test_no_common_note_level_and_no_comparable_groups(): void
    {
        $left = $this->fragrance('F101', ['wood'], null, ['top' => ['lime']]);
        $right = $this->fragrance('F102', ['wood'], null, ['middle' => ['lime']]);
        $service = $this->service();

        self::assertSame([
            'score' => 1.0, 'shared' => ['accords' => ['wood'], 'notes' => [], 'families' => []],
        ], $service->compare($left, $right));
        self::assertSame(0.0, $service->compare(
            $this->fragrance('F103', null, null, []), $right,
        )['score']);
    }

    public function test_ranking_excludes_self_and_zero_and_limits_results_with_id_tie_breaks(): void
    {
        $query = $this->fragrance('F101', ['wood', 'fresh'], null, []);
        $best = $this->fragrance('U201', ['wood', 'fresh'], null, []);
        $ties = [
            $this->fragrance('U202', ['wood'], null, []),
            $this->fragrance('M001', ['fresh'], null, []),
            $this->fragrance('F102', ['wood'], null, []),
        ];
        $zero = $this->fragrance('F103', ['sweet'], null, []);
        $service = $this->service();
        $ranked = $service->forFragrance($query, [$zero, ...$ties, $query, $best]);

        self::assertSame('computed', $ranked['mode']);
        self::assertSame(['U201', 'F102', 'M001'], array_column($ranked['items'], 'id'));
        self::assertSame([1.0, 0.5, 0.5], array_column($ranked['items'], 'score'));
        self::assertSame([], $service->forFragrance($query, [$query, $zero])['items']);
    }

    private function fragrance(string $id, ?array $accords, ?array $families, array $notes): array
    {
        return compact('id', 'accords', 'families', 'notes');
    }
}

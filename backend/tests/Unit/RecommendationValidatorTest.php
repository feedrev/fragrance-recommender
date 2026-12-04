<?php

namespace Tests\Unit;

use App\Services\RecommendationService;
use App\Services\RecommendationValidator;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecommendationValidatorTest extends TestCase
{
    public function test_accepts_empty_results_and_score_bounds(): void
    {
        $validator = new RecommendationValidator();
        $validator->validate('F105', [], $this->catalog());
        $validator->validate('F105', [
            ['id' => 'F107', 'score' => 1],
            ['id' => 'M001', 'score' => 0],
        ], $this->catalog());

        $this->addToAssertionCount(2);
    }

    #[DataProvider('invalidResults')]
    public function test_rejects_invalid_generated_results(string $id, array $items): void
    {
        $this->expectException(DomainException::class);

        (new RecommendationValidator())->validate($id, $items, $this->catalog());
    }

    public static function invalidResults(): array
    {
        $item = static fn (string $id, float $score = .5) => compact('id', 'score');

        return [
            'unknown source' => ['F999', []],
            'invalid target ID' => ['F105', [$item('bad')]],
            'unknown target' => ['F105', [$item('F999')]],
            'self recommendation' => ['F105', [$item('F105')]],
            'duplicate' => ['F105', [$item('F107'), $item('F107')]],
            'negative' => ['F105', [$item('F107', -.01)]],
            'over one' => ['F105', [$item('F107', 1.01)]],
            'non-finite' => ['F105', [$item('F107', NAN)]],
            'too many' => ['F105', array_map($item, array_slice(['F107', 'M001', 'M002', 'U201'], 0, RecommendationService::LIMIT + 1))],
        ];
    }

    private function catalog(): array
    {
        return array_fill_keys(['F105', 'F107', 'M001', 'M002', 'U201'], []);
    }
}

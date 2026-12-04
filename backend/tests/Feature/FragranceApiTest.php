<?php

namespace Tests\Feature;

use App\Services\FragranceCatalog;
use App\Services\RecommendationRepository;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;

final class FragranceApiTest extends TestCase
{
    public function test_catalog_details_recommendations_and_unknown_id(): void
    {
        $catalog = $this->getJson('/api/fragrances')->assertOk()->assertJsonCount(12, 'items')->json('items');
        self::assertSame('F901', $catalog[0]['id']);
        $this->getJson('/api/fragrances/U901')->assertOk()
            ->assertJsonPath('sku', 'DEMO-U901')->assertJsonPath('notes.middle', null);
        $this->getJson('/api/fragrances/F902/similar')->assertOk()
            ->assertJsonPath('mode', 'computed')->assertJsonCount(3, 'items');
        $this->getJson('/api/fragrances/U901/similar')->assertOk()
            ->assertJsonPath('items.0.id', 'U902')
            ->assertJsonPath('items.0.shared.notes', ['лимон', 'мускус']);
        $this->getJson('/api/fragrances/U903/similar')->assertOk()
            ->assertExactJson(['mode' => 'computed', 'items' => []]);
        $this->getJson('/api/fragrances/M901/similar')->assertOk()
            ->assertJsonPath('items.0.id', 'M902')->assertJsonPath('items.0.score', 0.825)
            ->assertJsonPath('items.1.id', 'M903')->assertJsonPath('items.1.score', 0.825);
        $this->getJson('/api/fragrances/F999')->assertNotFound()
            ->assertExactJson(['error' => 'FRAGRANCE_NOT_FOUND']);
        $this->getJson('/api/fragrances/F999/similar')->assertNotFound()
            ->assertExactJson(['error' => 'FRAGRANCE_NOT_FOUND']);
    }

    public function test_export_matches_api_for_every_response_and_explanations_match_source(): void
    {
        $directory = sys_get_temp_dir().'/fragrance-export-'.bin2hex(random_bytes(8));
        try {
            self::assertSame(0, Artisan::call('fragrances:export', ['directory' => $directory]));
            self::assertCount(25, File::allFiles($directory));

            $catalog = $this->getJson('/api/fragrances')->assertOk()->json();
            self::assertSame($catalog, $this->readExport($directory.'/fragrances.json'));

            $details = [];
            foreach ($catalog['items'] as $item) {
                $id = $item['id'];
                $details[$id] = $this->getJson("/api/fragrances/{$id}")->assertOk()->json();
                self::assertSame($details[$id], $this->readExport("{$directory}/fragrances/{$id}.json"));
            }
            foreach ($details as $id => $detail) {
                $body = $this->getJson("/api/fragrances/{$id}/similar")->assertOk()->json();
                self::assertSame($body, $this->readExport("{$directory}/fragrances/{$id}/similar.json"));
                self::assertSame('computed', $body['mode']);
                self::assertLessThanOrEqual(3, count($body['items']));
                self::assertCount(count($body['items']), array_unique(array_column($body['items'], 'id')));
                foreach ($body['items'] as $result) {
                    self::assertNotSame($id, $result['id']);
                    self::assertGreaterThan(0, $result['score']);
                    self::assertLessThanOrEqual(1, $result['score']);
                    $this->assertSharedFeatures($detail, $details[$result['id']], $result['shared']);
                }
            }
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_similar_reads_precomputed_json_without_detail_files_or_algorithm(): void
    {
        $directory = $this->recommendationDirectory();
        try {
            $this->app->bind(RecommendationService::class, static function () {
                throw new LogicException('HTTP must not resolve the recommendation algorithm');
            });
            $body = ['mode' => 'computed', 'items' => [[
                'id' => 'F901',
                'score' => 0.123,
                'shared' => ['accords' => ['древесный'], 'notes' => [], 'families' => []],
            ]]];
            File::put("{$directory}/fragrances/F902/similar.json", json_encode($body, JSON_THROW_ON_ERROR));

            $this->getJson('/api/fragrances/F902/similar')->assertOk()->assertExactJson($body);

            $empty = ['mode' => 'computed', 'items' => []];
            File::put("{$directory}/fragrances/F902/similar.json", json_encode($empty, JSON_THROW_ON_ERROR));
            $this->getJson('/api/fragrances/F902/similar')->assertOk()->assertExactJson($empty);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_repository_reads_structural_data_without_checking_generation_rules(): void
    {
        $directory = $this->recommendationDirectory();
        try {
            $body = ['mode' => 'computed', 'items' => array_fill(0, 4, [
                'id' => 'F902',
                'score' => 1.25,
                'shared' => ['accords' => [], 'notes' => [], 'families' => []],
            ])];
            File::put("{$directory}/fragrances/F902/similar.json", json_encode($body, JSON_THROW_ON_ERROR));

            $this->getJson('/api/fragrances/F902/similar')->assertOk()->assertExactJson($body);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_export_exits_before_writing_if_generated_score_is_invalid(): void
    {
        $directory = $this->recommendationDirectory();
        try {
            foreach (['F901' => 'Other', 'F902' => 'Current'] as $id => $name) {
                File::put("{$directory}/fragrances/{$id}.json", json_encode([
                    'id' => $id,
                    'name' => $name,
                    'sku' => 'DEMO-'.$id,
                    'accords' => ['woody'],
                    'families' => null,
                    'notes' => ['top' => [$id], 'middle' => null, 'base' => null],
                ], JSON_THROW_ON_ERROR));
            }
            $this->app->instance(RecommendationService::class, new RecommendationService([
                'accords' => 2, 'notes' => -1, 'families' => 0,
            ]));

            self::assertSame(1, Artisan::call('fragrances:export', ['directory' => $directory.'/output']));
            self::assertStringContainsString('Invalid similarity score', Artisan::output());
            self::assertFalse(File::exists($directory.'/output'));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    #[DataProvider('invalidRecommendationFiles')]
    public function test_known_fragrance_with_invalid_recommendations_returns_500(?string $content): void
    {
        $directory = $this->recommendationDirectory();
        try {
            if ($content !== null) {
                File::put("{$directory}/fragrances/F902/similar.json", $content);
            }
            $this->getJson('/api/fragrances/F902/similar')->assertStatus(500)
                ->assertExactJson(['error' => 'RECOMMENDATIONS_UNAVAILABLE']);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public static function invalidRecommendationFiles(): array
    {
        return [
            'missing' => [null],
            'broken JSON' => ['{"mode":'],
            'object instead of list' => ['{"mode":"computed","items":{}}'],
            'bad item' => ['{"mode":"computed","items":[{"id":"F901","score":0.5}]}'],
            'wrong score type' => ['{"mode":"computed","items":[{"id":"F901","score":"0.5","shared":{"accords":[],"notes":[],"families":[]}}]}'],
        ];
    }

    private function recommendationDirectory(): string
    {
        $directory = sys_get_temp_dir().'/fragrance-recommendations-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists("{$directory}/fragrances/F902");
        File::put("{$directory}/fragrances.json", json_encode(['items' => [
            ['id' => 'F901', 'name' => 'Other', 'sku' => 'DEMO-F901'],
            ['id' => 'F902', 'name' => 'Current', 'sku' => 'DEMO-F902'],
        ]], JSON_THROW_ON_ERROR));
        $this->app->instance(FragranceCatalog::class, new FragranceCatalog($directory));
        $this->app->instance(RecommendationRepository::class, new RecommendationRepository($directory));

        return $directory;
    }


    private function assertSharedFeatures(array $left, array $right, array $shared): void
    {
        foreach (['accords', 'families'] as $group) {
            $expected = $left[$group] === null || $right[$group] === null ? [] :
                array_unique(array_intersect($left[$group], $right[$group]));
            self::assertEqualsCanonicalizing(array_values($expected), $shared[$group]);
        }

        $leftNotes = [];
        $rightNotes = [];
        foreach ($left['notes'] as $level => $notes) {
            if ($notes !== null && $right['notes'][$level] !== null) {
                array_push($leftNotes, ...$notes);
                array_push($rightNotes, ...$right['notes'][$level]);
            }
        }
        self::assertEqualsCanonicalizing(
            array_values(array_unique(array_intersect($leftNotes, $rightNotes))),
            $shared['notes'],
        );
    }

    private function readExport(string $file): array
    {
        return json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);
    }
}

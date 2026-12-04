<?php

namespace App\Http\Controllers;

use App\Services\FragranceCatalog;
use App\Services\RecommendationRepository;
use Illuminate\Http\JsonResponse;
use RuntimeException;

final class FragranceController
{
    public function __construct(
        private readonly FragranceCatalog $catalog,
        private readonly RecommendationRepository $recommendations,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json($this->catalog->catalog());
    }

    public function show(string $id): JsonResponse
    {
        $fragrance = $this->catalog->find($id);

        return $fragrance === null ? $this->notFound() : response()->json($fragrance);
    }

    public function similar(string $id): JsonResponse
    {
        if (!$this->catalog->has($id)) {
            return $this->notFound();
        }

        try {
            return response()->json($this->recommendations->get($id));
        } catch (RuntimeException $error) {
            report($error);

            return response()->json(['error' => 'RECOMMENDATIONS_UNAVAILABLE'], 500);
        }
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['error' => 'FRAGRANCE_NOT_FOUND'], 404);
    }
}

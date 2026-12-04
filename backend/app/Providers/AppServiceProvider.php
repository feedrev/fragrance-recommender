<?php

namespace App\Providers;

use App\Services\FragranceCatalog;
use App\Services\RecommendationRepository;
use App\Services\RecommendationService;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $directory = base_path('../data');
        $this->app->scoped(FragranceCatalog::class, fn () => new FragranceCatalog($directory));
        $this->app->singleton(RecommendationRepository::class, fn () => new RecommendationRepository($directory));
        $this->app->singleton(RecommendationService::class, fn () => new RecommendationService(
            config('recommendations.weights'),
        ));
    }
}

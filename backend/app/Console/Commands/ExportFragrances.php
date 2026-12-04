<?php

namespace App\Console\Commands;

use App\Services\FragranceCatalog;
use App\Services\RecommendationService;
use App\Services\RecommendationValidator;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

final class ExportFragrances extends Command
{
    protected $signature = 'fragrances:export {directory? : Output directory (default: ../data)}';

    protected $description = 'Export the fragrance catalog, details and computed similarities as static JSON';

    public function handle(
        FragranceCatalog $catalog,
        RecommendationService $recommendations,
        RecommendationValidator $validator,
    ): int {
        $directory = $this->argument('directory') ?? base_path('../data');
        $details = $catalog->details();
        $files = ['fragrances.json' => $catalog->catalog()];
        foreach ($details as $id => $fragrance) {
            $files["fragrances/{$id}.json"] = $fragrance;
            $result = $recommendations->forFragrance($fragrance, $details);
            try {
                $validator->validate($id, $result['items'], $details);
            } catch (DomainException $error) {
                $this->error($error->getMessage());

                return self::FAILURE;
            }
            $files["fragrances/{$id}/similar.json"] = $result;
        }

        // Encode all payloads before writing and replace each file atomically.
        $json = array_map(static fn (array $data) => json_encode(
            $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ).PHP_EOL, $files);
        foreach ($json as $path => $content) {
            $file = $directory.'/'.$path;
            File::ensureDirectoryExists(dirname($file));
            if (!File::exists($file) || json_decode(File::get($file), true) !== $files[$path]) {
                File::replace($file, $content);
            }
        }

        $this->info(sprintf('Exported %d fragrances (%d JSON files) to %s', count($details), count($files), $directory));

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\ProductImage;
use App\Services\ImageOptimizationService;
use Illuminate\Console\Command;

class OptimizeExistingImages extends Command
{
    protected $signature = 'images:optimize {--force : Re-optimize images that already have optimized versions}';
    protected $description = 'Optimize all existing product images (generate WebP thumbnails, medium, and large versions)';

    public function __construct(
        private ImageOptimizationService $optimizer
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $query = ProductImage::query();

        if (!$this->option('force')) {
            $query->whereNull('thumbnail_url');
        }

        $images = $query->get();

        if ($images->isEmpty()) {
            $this->info('No images to optimize.');
            return self::SUCCESS;
        }

        $this->info("Optimizing {$images->count()} images...");
        $bar = $this->output->createProgressBar($images->count());
        $bar->start();

        $optimized = 0;
        $failed = 0;

        foreach ($images as $image) {
            try {
                $result = $this->optimizer->optimizeExisting($image->image_url);

                if ($result) {
                    $image->update([
                        'thumbnail_url' => $result['thumbnail'],
                        'medium_url'    => $result['medium'],
                        'large_url'     => $result['large'],
                    ]);
                    $optimized++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $this->newLine();
                $this->warn("Failed to optimize image #{$image->id}: {$e->getMessage()}");
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Done! Optimized: {$optimized}, Failed: {$failed}");

        return self::SUCCESS;
    }
}

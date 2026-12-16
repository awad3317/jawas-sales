<?php

namespace App\Console\Commands;

use App\Models\Custody;
use App\Services\ImageOptimizationService;
use finfo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class OptimizeStoredImagesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jawas:optimize-images
        {--dry-run : Report projected storage savings without modifying files or database records}
        {--disk= : Specific filesystem disk to scan (defaults to scanning both local and public)}
        {--threshold=300 : Minimum file size in KB required before compressing}
        {--max-dimension=1280 : Maximum width or height in pixels}
        {--quality=75 : Target WebP/JPEG compression quality (10-100)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Optimize existing stored custody and receipt images > 300 KB down to <= 1280px WebP/JPEG and update database paths cleanly';

    public function handle(ImageOptimizationService $optimizer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $diskOption = trim((string) ($this->option('disk') ?? ''));
        $thresholdKb = max(1, (int) $this->option('threshold'));
        $thresholdBytes = $thresholdKb * 1024;
        $maxDimension = max(128, (int) $this->option('max-dimension'));
        $quality = max(10, min(100, (int) $this->option('quality')));

        $disks = $diskOption !== '' ? [$diskOption] : ['local', 'public'];

        $dbCustodyPaths = Custody::query()
            ->whereNotNull('paper_photo_path')
            ->pluck('paper_photo_path')
            ->filter(fn (mixed $path): bool => is_string($path) && trim($path) !== '')
            ->unique()
            ->values()
            ->all();

        $totalScanned = 0;
        $totalEligible = 0;
        $totalOptimized = 0;
        $totalBytesSaved = 0;
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($disks as $diskName) {
            try {
                $disk = Storage::disk($diskName);
            } catch (Throwable $e) {
                $this->warn("Skipping unavailable disk [{$diskName}]: {$e->getMessage()}");

                continue;
            }

            $candidatePaths = [];

            foreach ($dbCustodyPaths as $custodyPath) {
                if ($disk->exists($custodyPath)) {
                    $candidatePaths[$custodyPath] = true;
                }
            }

            if ($disk->exists('custodies')) {
                foreach ($disk->allFiles('custodies') as $filePath) {
                    if ($this->hasImageExtension($filePath)) {
                        $candidatePaths[$filePath] = true;
                    }
                }
            }

            if ($diskName === 'public') {
                foreach ($disk->allFiles() as $filePath) {
                    if ($this->hasImageExtension($filePath)) {
                        $candidatePaths[$filePath] = true;
                    }
                }
            }

            foreach (array_keys($candidatePaths) as $relativePath) {
                if (! $disk->exists($relativePath)) {
                    continue;
                }

                $totalScanned++;
                $beforeBytes = (int) $disk->size($relativePath);

                if ($beforeBytes <= $thresholdBytes) {
                    continue;
                }

                $totalEligible++;
                $binary = $disk->get($relativePath);

                if (! is_string($binary) || $binary === '') {
                    continue;
                }

                $detectedMime = strtolower(trim((string) ($finfo->buffer($binary) ?: '')));
                if (! array_key_exists($detectedMime, ImageOptimizationService::ALLOWED_MIMES)) {
                    continue;
                }

                $result = $optimizer->optimizeBinaryContent(
                    $binary,
                    $detectedMime,
                    $maxDimension,
                    $quality,
                    false
                );

                $afterBytes = strlen($result['contents']);
                if ($afterBytes <= 0 || $afterBytes >= $beforeBytes) {
                    continue;
                }

                $savedBytes = $beforeBytes - $afterBytes;
                $newPath = $this->replaceExtension($relativePath, $result['extension']);

                if ($newPath !== $relativePath && $disk->exists($newPath)) {
                    $newPath = $this->appendOptimizedSuffix($relativePath, $result['extension']);
                }

                if ($dryRun) {
                    $totalOptimized++;
                    $totalBytesSaved += $savedBytes;
                    $this->line(sprintf(
                        '[DRY-RUN] [%s] %s -> %s (%s KB -> %s KB, saved %s KB)',
                        $diskName,
                        $relativePath,
                        $newPath,
                        number_format($beforeBytes / 1024, 1),
                        number_format($afterBytes / 1024, 1),
                        number_format($savedBytes / 1024, 1)
                    ));

                    continue;
                }

                if (! $disk->put($newPath, $result['contents'])) {
                    $this->warn("Failed to write optimized image [{$diskName}:{$newPath}].");

                    continue;
                }

                if ($newPath !== $relativePath) {
                    Custody::query()
                        ->where('paper_photo_path', $relativePath)
                        ->update(['paper_photo_path' => $newPath]);

                    $disk->delete($relativePath);
                }

                $totalOptimized++;
                $totalBytesSaved += $savedBytes;

                $this->line(sprintf(
                    '[%s] %s -> %s (%s KB -> %s KB, saved %s KB)',
                    $diskName,
                    $relativePath,
                    $newPath,
                    number_format($beforeBytes / 1024, 1),
                    number_format($afterBytes / 1024, 1),
                    number_format($savedBytes / 1024, 1)
                ));
            }
        }

        $savedMb = $totalBytesSaved / (1024 * 1024);
        $modePrefix = $dryRun ? '[DRY-RUN] ' : '';

        $this->info(sprintf(
            '%sScanned: %d | Over %d KB: %d | Optimized: %d | Total saved: %.2f MB',
            $modePrefix,
            $totalScanned,
            $thresholdKb,
            $totalEligible,
            $totalOptimized,
            $savedMb
        ));

        return self::SUCCESS;
    }

    private function hasImageExtension(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    private function replaceExtension(string $path, string $newExtension): string
    {
        $dir = pathinfo($path, PATHINFO_DIRNAME);
        $filename = pathinfo($path, PATHINFO_FILENAME);
        $cleanDir = ($dir === '.' || $dir === '') ? '' : str_replace('\\', '/', $dir).'/';

        return $cleanDir.$filename.'.'.ltrim($newExtension, '.');
    }

    private function appendOptimizedSuffix(string $path, string $newExtension): string
    {
        $dir = pathinfo($path, PATHINFO_DIRNAME);
        $filename = pathinfo($path, PATHINFO_FILENAME);
        $cleanDir = ($dir === '.' || $dir === '') ? '' : str_replace('\\', '/', $dir).'/';

        return $cleanDir.$filename.'-opt.'.ltrim($newExtension, '.');
    }
}

<?php

namespace App\Services;

use finfo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ImageOptimizationService
{
    /**
     * Maximum allowed raw upload size in bytes (10 MB safety ceiling before optimization).
     */
    public const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024;

    /**
     * Threshold below which an already-optimized WebP/JPEG within maxDimension is stored as-is (250 KB).
     */
    public const SKIP_REENCODE_MAX_BYTES = 250 * 1024;

    /**
     * Map of allowed image MIME types to canonical file extensions.
     *
     * @var array<string, string>
     */
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validate, downscale (<= $maxDimension), WebP/JPEG-compress, and store an UploadedFile.
     * Falls back safely to direct storage if GD is unavailable or decoding fails.
     */
    public function storeOptimized(
        UploadedFile $file,
        string $directory,
        string $disk = 'public',
        int $maxDimension = 1280,
        int $quality = 75
    ): string {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('ملف الصورة المرفوع غير صالح.');
        }

        $size = (int) $file->getSize();
        $this->validateByteSize($size);

        $realPath = $file->getRealPath();
        $sourcePath = is_string($realPath) && is_file($realPath) ? $realPath : $file->getPathname();
        $detectedMime = null;

        if (is_string($sourcePath) && is_file($sourcePath)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($sourcePath) ?: null;
        }

        $mime = strtolower(trim((string) ($detectedMime ?? $file->getMimeType())));
        $fallbackExtension = $this->resolveExtension($mime);

        $binary = is_string($sourcePath) && is_file($sourcePath) ? file_get_contents($sourcePath) : false;
        if ($binary === false || $binary === '') {
            $stored = $file->store($this->normalizeDirectory($directory), $disk);
            if (! is_string($stored) || $stored === '') {
                throw new RuntimeException('تعذر حفظ الصورة في وحدة التخزين.');
            }

            return $stored;
        }

        $this->validateByteSize(strlen($binary));

        $optimized = $this->optimizeBinaryContent(
            $binary,
            $mime,
            $maxDimension,
            $quality,
            false
        );

        $extension = $optimized['extension'] !== '' ? $optimized['extension'] : $fallbackExtension;
        $path = $this->buildStoragePath($directory, $extension);

        if (! Storage::disk($disk)->put($path, $optimized['contents'])) {
            throw new RuntimeException('تعذر حفظ الصورة في وحدة التخزين.');
        }

        return $path;
    }

    /**
     * Validate, optimize, and store a Base64-encoded image (used by offline custody sync payloads).
     */
    public function storeOptimizedBase64(
        string $base64Data,
        string $directory,
        string $disk = 'local',
        int $maxDimension = 1280,
        int $quality = 75
    ): string {
        $trimmed = trim($base64Data);
        if ($trimmed === '') {
            throw new InvalidArgumentException('بيانات الصورة بصيغة Base64 فارغة.');
        }

        $declaredMime = null;
        $rawBase64 = $trimmed;

        if (preg_match('/^data:([^;]+);base64,(.*)$/s', $trimmed, $matches) === 1) {
            $declaredMime = strtolower(trim($matches[1]));
            $rawBase64 = $matches[2];

            if (! array_key_exists($declaredMime, self::ALLOWED_MIMES)) {
                throw new InvalidArgumentException("نوع الصورة غير مدعوم: {$declaredMime}");
            }
        }

        $binary = base64_decode(preg_replace('/\s+/', '', $rawBase64) ?? '', true);
        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('ترميز الصورة بصيغة Base64 غير صالح.');
        }

        $this->validateByteSize(strlen($binary));

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower(trim((string) ($finfo->buffer($binary) ?: '')));
        $this->resolveExtension($detectedMime);

        if ($declaredMime !== null && $declaredMime !== $detectedMime) {
            throw new InvalidArgumentException('نوع الصورة الفعلي لا يطابق الترويسة المعلنة.');
        }

        $optimized = $this->optimizeBinaryContent(
            $binary,
            $detectedMime,
            $maxDimension,
            $quality,
            true
        );

        $path = $this->buildStoragePath($directory, $optimized['extension']);

        if (! Storage::disk($disk)->put($path, $optimized['contents'])) {
            throw new RuntimeException('تعذر حفظ الصورة في وحدة التخزين.');
        }

        return $path;
    }

    /**
     * Optimize raw validated image bytes in memory using PHP GD.
     *
     * @return array{
     *     contents: string,
     *     extension: string,
     *     was_reencoded: bool,
     *     width: int,
     *     height: int
     * }
     */
    public function optimizeBinaryContent(
        string $binary,
        string $detectedMime,
        int $maxDimension = 1280,
        int $quality = 75,
        bool $allowSmallPngPassThrough = false
    ): array {
        $normalizedMime = strtolower(trim($detectedMime));
        $originalExtension = $this->resolveExtension($normalizedMime);
        $byteLength = strlen($binary);
        $targetMaxDimension = max(64, $maxDimension);
        $clampedQuality = max(10, min(100, $quality));

        $imageInfo = @getimagesizefromstring($binary);
        $origWidth = is_array($imageInfo) ? (int) ($imageInfo[0] ?? 0) : 0;
        $origHeight = is_array($imageInfo) ? (int) ($imageInfo[1] ?? 0) : 0;

        $orientation = $normalizedMime === 'image/jpeg'
            ? $this->detectJpegExifOrientation($binary)
            : 1;

        $passThroughMimes = $allowSmallPngPassThrough
            ? ['image/webp', 'image/jpeg', 'image/png']
            : ['image/webp', 'image/jpeg'];

        if (
            in_array($normalizedMime, $passThroughMimes, true)
            && $byteLength <= self::SKIP_REENCODE_MAX_BYTES
            && $origWidth > 0
            && $origHeight > 0
            && $origWidth <= $targetMaxDimension
            && $origHeight <= $targetMaxDimension
            && $orientation <= 1
        ) {
            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        $srcImage = @imagecreatefromstring($binary);
        if (! $srcImage instanceof GdImage) {
            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        if ($orientation > 1) {
            $srcImage = $this->applyExifOrientation($srcImage, $orientation);
        }

        $srcWidth = imagesx($srcImage);
        $srcHeight = imagesy($srcImage);

        if ($srcWidth <= 0 || $srcHeight <= 0) {
            unset($srcImage);

            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $origWidth,
                'height' => $origHeight,
            ];
        }

        $targetWidth = $srcWidth;
        $targetHeight = $srcHeight;
        $largestSide = max($srcWidth, $srcHeight);

        if ($largestSide > $targetMaxDimension) {
            $scale = $targetMaxDimension / $largestSide;
            $targetWidth = max(1, (int) round($srcWidth * $scale));
            $targetHeight = max(1, (int) round($srcHeight * $scale));
        }

        $dstImage = imagecreatetruecolor($targetWidth, $targetHeight);
        if (! $dstImage instanceof GdImage) {
            unset($srcImage);

            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $srcWidth,
                'height' => $srcHeight,
            ];
        }

        $white = imagecolorallocate($dstImage, 255, 255, 255);
        if ($white !== false) {
            imagefilledrectangle($dstImage, 0, 0, $targetWidth, $targetHeight, $white);
        }
        imagealphablending($dstImage, true);

        $resampled = imagecopyresampled(
            $dstImage,
            $srcImage,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $srcWidth,
            $srcHeight
        );

        unset($srcImage);

        if (! $resampled) {
            unset($dstImage);

            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $srcWidth,
                'height' => $srcHeight,
            ];
        }

        $encodedBytes = null;
        $encodedExtension = 'jpg';

        if (function_exists('imagewebp')) {
            ob_start();
            $ok = @imagewebp($dstImage, null, $clampedQuality);
            $buffer = ob_get_clean();
            if ($ok && is_string($buffer) && $buffer !== '') {
                $encodedBytes = $buffer;
                $encodedExtension = 'webp';
            }
        }

        if ($encodedBytes === null && function_exists('imagejpeg')) {
            ob_start();
            $ok = @imagejpeg($dstImage, null, $clampedQuality);
            $buffer = ob_get_clean();
            if ($ok && is_string($buffer) && $buffer !== '') {
                $encodedBytes = $buffer;
                $encodedExtension = 'jpg';
            }
        }

        unset($dstImage);

        if ($encodedBytes === null || $encodedBytes === '') {
            return [
                'contents' => $binary,
                'extension' => $originalExtension,
                'was_reencoded' => false,
                'width' => $targetWidth,
                'height' => $targetHeight,
            ];
        }

        return [
            'contents' => $encodedBytes,
            'extension' => $encodedExtension,
            'was_reencoded' => true,
            'width' => $targetWidth,
            'height' => $targetHeight,
        ];
    }

    /**
     * Read JPEG EXIF orientation tag (1-8) safely in memory when ext-exif is available.
     */
    private function detectJpegExifOrientation(string $binary): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $stream = @fopen('php://temp', 'r+b');
        if (! is_resource($stream)) {
            return 1;
        }

        try {
            fwrite($stream, $binary);
            rewind($stream);
            $exif = @exif_read_data($stream);

            return is_array($exif) && isset($exif['Orientation'])
                ? (int) $exif['Orientation']
                : 1;
        } catch (\Throwable) {
            return 1;
        } finally {
            fclose($stream);
        }
    }

    /**
     * Rotate a GdImage according to its EXIF orientation flag so upright text stays upright.
     */
    private function applyExifOrientation(GdImage $image, int $orientation): GdImage
    {
        if (! function_exists('imagerotate')) {
            return $image;
        }

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if ($rotated instanceof GdImage) {
            unset($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * Ensure image byte size is non-empty and within the 10 MB safety ceiling.
     */
    private function validateByteSize(int $bytes): void
    {
        if ($bytes <= 0) {
            throw new InvalidArgumentException('ملف الصورة فارغ.');
        }

        if ($bytes > self::MAX_FILE_SIZE_BYTES) {
            throw new InvalidArgumentException('حجم الصورة يتجاوز الحد الأقصى المسموح به (10 ميجابايت).');
        }
    }

    /**
     * Resolve canonical extension from validated MIME type.
     */
    private function resolveExtension(?string $mime): string
    {
        $normalized = strtolower(trim((string) $mime));

        if (! array_key_exists($normalized, self::ALLOWED_MIMES)) {
            throw new InvalidArgumentException("صيغة الملف غير مسموحة ({$normalized}). الصيغ المسموحة: JPEG, PNG, WEBP.");
        }

        return self::ALLOWED_MIMES[$normalized];
    }

    /**
     * Normalize target folder path without leading/trailing slashes.
     */
    private function normalizeDirectory(string $directory): string
    {
        $clean = trim(str_replace('\\', '/', $directory), '/');
        if ($clean === '') {
            throw new InvalidArgumentException('يجب تحديد مجلد حفظ الصور.');
        }

        return $clean;
    }

    /**
     * Build relative storage path: {directory}/{YYYY}/{MM}/{uuid}.{ext}
     * (or {directory}/{uuid}.{ext} if {YYYY}/{MM} was already included in $directory).
     */
    private function buildStoragePath(string $directory, string $extension): string
    {
        $cleanDirectory = $this->normalizeDirectory($directory);
        $uuid = (string) Str::uuid();

        if (preg_match('#/\d{4}/\d{2}$#', $cleanDirectory) === 1) {
            return sprintf('%s/%s.%s', $cleanDirectory, $uuid, $extension);
        }

        $now = now();

        return sprintf('%s/%s/%s/%s.%s', $cleanDirectory, $now->format('Y'), $now->format('m'), $uuid, $extension);
    }
}

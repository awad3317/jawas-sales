<?php

namespace App\Services;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ImageStorageService
{
    /**
     * Maximum allowed image size in bytes (5 MB).
     */
    public const MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024;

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
     * Validate and store an uploaded image file in private/target disk storage.
     */
    public function storeUploadedFile(UploadedFile $file, string $folder, string $disk = 'local'): string
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('ملف الصورة المرفوع غير صالح.');
        }

        $size = (int) $file->getSize();
        $this->validateByteSize($size);

        $realPath = $file->getRealPath();
        $detectedMime = null;

        if (is_string($realPath) && is_file($realPath)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($realPath) ?: null;
        }

        $mime = $detectedMime ?? $file->getMimeType();
        $extension = $this->resolveExtension($mime);
        $path = $this->buildStoragePath($folder, $extension);

        $contents = file_get_contents($realPath ?: $file->getPathname());
        if ($contents === false) {
            throw new RuntimeException('تعذر قراءة محتوى الصورة المرفوعة.');
        }

        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new RuntimeException('تعذر حفظ الصورة في وحدة التخزين.');
        }

        return $path;
    }

    /**
     * Validate and store a Base64-encoded image (with or without data URI prefix).
     */
    public function storeBase64Image(string $base64Data, string $folder, string $disk = 'local'): string
    {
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
        $detectedMime = $finfo->buffer($binary) ?: null;
        $extension = $this->resolveExtension($detectedMime);

        if ($declaredMime !== null && $declaredMime !== $detectedMime) {
            throw new InvalidArgumentException('نوع الصورة الفعلي لا يطابق الترويسة المعلنة.');
        }

        $path = $this->buildStoragePath($folder, $extension);

        if (! Storage::disk($disk)->put($path, $binary)) {
            throw new RuntimeException('تعذر حفظ الصورة في وحدة التخزين.');
        }

        return $path;
    }

    /**
     * Delete a stored image if it exists on the given disk.
     */
    public function delete(?string $path, string $disk = 'local'): bool
    {
        if (! $this->exists($path, $disk)) {
            return false;
        }

        return Storage::disk($disk)->delete((string) $path);
    }

    /**
     * Check whether a stored image exists on the given disk.
     */
    public function exists(?string $path, string $disk = 'local'): bool
    {
        if ($path === null || trim($path) === '') {
            return false;
        }

        return Storage::disk($disk)->exists($path);
    }

    /**
     * Ensure image byte size is non-empty and within the 5 MB limit.
     */
    private function validateByteSize(int $bytes): void
    {
        if ($bytes <= 0) {
            throw new InvalidArgumentException('ملف الصورة فارغ.');
        }

        if ($bytes > self::MAX_FILE_SIZE_BYTES) {
            throw new InvalidArgumentException('حجم الصورة يتجاوز الحد الأقصى المسموح به (5 ميجابايت).');
        }
    }

    /**
     * Resolve file extension from validated MIME type.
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
     * Build relative storage path: {folder}/{YYYY}/{MM}/{uuid}.{ext}.
     */
    private function buildStoragePath(string $folder, string $extension): string
    {
        $cleanFolder = trim(str_replace('\\', '/', $folder), '/');
        if ($cleanFolder === '') {
            throw new InvalidArgumentException('يجب تحديد مجلد حفظ الصور.');
        }

        $now = now();
        $uuid = (string) Str::uuid();

        return sprintf('%s/%s/%s/%s.%s', $cleanFolder, $now->format('Y'), $now->format('m'), $uuid, $extension);
    }
}

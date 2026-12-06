<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class QuestionImageStorage
{
    private const STORAGE_DISK = 'supabase';

    private const LEGACY_STORAGE_DISK = 'public';

    private const MAX_BYTES = 5 * 1024 * 1024;

    private const MAX_DIMENSION = 720;

    private const QUALITY = 80;

    private const ANIMATED_GIF_ERROR = 'Animated GIF images cannot be compressed with the configured GD driver. Upload a static GIF or another image format.';

    private const EXTENSIONS_BY_MIME_TYPE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(private ImageCompressor $imageCompressor) {}

    public function validationError(string $contents): ?string
    {
        if (strlen($contents) > self::MAX_BYTES) {
            return 'Each question image must be no larger than 5 MB.';
        }

        $image = @getimagesizefromstring($contents);
        $mimeType = is_array($image) ? ($image['mime'] ?? null) : null;

        if (! is_string($mimeType) || ! array_key_exists($mimeType, self::EXTENSIONS_BY_MIME_TYPE)) {
            return 'Question images must be JPG, PNG, GIF, or WebP files.';
        }

        if ($mimeType === 'image/gif' && ! class_exists(\Imagick::class)) {
            try {
                if ($this->imageCompressor->isAnimatedGif($contents)) {
                    return self::ANIMATED_GIF_ERROR;
                }
            } catch (InvalidArgumentException) {
                return 'The GIF question image could not be processed.';
            }
        }

        return null;
    }

    public function storeUpload(UploadedFile $file, int $subjectId): string
    {
        $filePath = $file->getRealPath();

        if ($filePath === false) {
            throw new RuntimeException('The uploaded question image could not be read.');
        }

        $contents = file_get_contents($filePath);

        if ($contents === false) {
            throw new RuntimeException('The uploaded question image could not be read.');
        }

        return $this->storeContents($contents, $subjectId);
    }

    public function storeContents(string $contents, int $subjectId): string
    {
        $error = $this->validationError($contents);

        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }

        $image = getimagesizefromstring($contents);
        $mimeType = is_array($image) ? ($image['mime'] ?? '') : '';

        if (! array_key_exists($mimeType, self::EXTENSIONS_BY_MIME_TYPE)) {
            throw new InvalidArgumentException('Question images must be JPG, PNG, GIF, or WebP files.');
        }

        $compressedContents = $this->imageCompressor->compressContents(
            $contents,
            $mimeType,
            self::MAX_DIMENSION,
            self::QUALITY,
        );
        $path = sprintf(
            'questions/%d/%s.%s',
            $subjectId,
            (string) Str::uuid(),
            self::EXTENSIONS_BY_MIME_TYPE[$mimeType],
        );

        if (! Storage::disk(self::STORAGE_DISK)->put($path, $compressedContents)) {
            throw new RuntimeException('The question image could not be saved.');
        }

        return $path;
    }

    public function publicUrl(string $path): string
    {
        return Storage::disk(self::STORAGE_DISK)->url($path);
    }

    public function publicUrlBase(): string
    {
        $url = config('filesystems.disks.'.self::STORAGE_DISK.'.url');

        if (! is_string($url) || trim($url) === '') {
            throw new RuntimeException('The Supabase disk must define a public URL for question images.');
        }

        return rtrim($url, '/');
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    public function deleteMany(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $path) {
            if (! preg_match('~\Aquestions/\d+/[0-9a-f-]{36}\.(?:jpg|png|gif|webp)\z~i', $path)) {
                continue;
            }

            foreach ([self::STORAGE_DISK, self::LEGACY_STORAGE_DISK] as $disk) {
                if (! Storage::disk($disk)->delete($path)) {
                    throw new RuntimeException('A question image could not be removed from storage.');
                }
            }
        }
    }
}

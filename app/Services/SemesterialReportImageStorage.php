<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SemesterialReportImageStorage
{
    private const STORAGE_DISK = 'supabase';

    private const MAX_FILES = 5;

    private const MAX_BYTES = 5 * 1024 * 1024;

    private const MAX_DIMENSION = 1080;

    private const QUALITY = 80;

    private const EXTENSIONS_BY_MIME_TYPE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(private ImageCompressor $imageCompressor) {}

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, string>
     */
    public function storeMany(array $files, int $userId): array
    {
        if (count($files) < 1 || count($files) > self::MAX_FILES) {
            throw new InvalidArgumentException('Upload between one and five semester report images.');
        }

        $paths = [];
        $storedAllFiles = false;

        try {
            foreach ($files as $file) {
                $paths[] = $this->store($file, $userId);
            }

            $storedAllFiles = true;

            return $paths;
        } finally {
            if (! $storedAllFiles) {
                $this->deleteMany($paths);
            }
        }
    }

    public function validationError(UploadedFile $file): ?string
    {
        return $this->validationErrorForContents($this->readContents($file));
    }

    public function publicUrl(string $path): string
    {
        $this->assertReportImagePath($path);

        return Storage::disk(self::STORAGE_DISK)->url($path);
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function deleteMany(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            $this->assertReportImagePath($path);

            if (! Storage::disk(self::STORAGE_DISK)->delete($path)) {
                throw new RuntimeException('A semester report image could not be removed from storage.');
            }
        }
    }

    private function store(UploadedFile $file, int $userId): string
    {
        $contents = $this->readContents($file);
        $error = $this->validationErrorForContents($contents);

        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }

        $image = @getimagesizefromstring($contents);
        $mimeType = is_array($image) ? ($image['mime'] ?? null) : null;

        if (! is_string($mimeType) || ! array_key_exists($mimeType, self::EXTENSIONS_BY_MIME_TYPE)) {
            throw new InvalidArgumentException('Semester report images must be JPG, PNG, GIF, or WebP files.');
        }

        $compressedContents = $this->imageCompressor->compressContents(
            $contents,
            $mimeType,
            self::MAX_DIMENSION,
            self::QUALITY,
        );
        $path = sprintf(
            'semesterial-reports/%d/%s.%s',
            $userId,
            (string) Str::uuid(),
            self::EXTENSIONS_BY_MIME_TYPE[$mimeType],
        );

        if (! Storage::disk(self::STORAGE_DISK)->put($path, $compressedContents)) {
            throw new RuntimeException('A semester report image could not be saved.');
        }

        return $path;
    }

    private function validationErrorForContents(string $contents): ?string
    {
        if (strlen($contents) > self::MAX_BYTES) {
            return 'Each semester report image must be no larger than 5 MB.';
        }

        $image = @getimagesizefromstring($contents);
        $mimeType = is_array($image) ? ($image['mime'] ?? null) : null;

        if (! is_string($mimeType) || ! array_key_exists($mimeType, self::EXTENSIONS_BY_MIME_TYPE)) {
            return 'Semester report images must be JPG, PNG, GIF, or WebP files.';
        }

        if ($mimeType === 'image/gif' && ! class_exists(\Imagick::class)) {
            try {
                if ($this->imageCompressor->isAnimatedGif($contents)) {
                    return 'Animated GIF report images cannot be compressed with the configured GD driver. Upload a static GIF or another image format.';
                }
            } catch (InvalidArgumentException) {
                return 'The GIF semester report image could not be processed.';
            }
        }

        return null;
    }

    private function readContents(UploadedFile $file): string
    {
        $filePath = $file->getRealPath();

        if ($filePath === false) {
            throw new RuntimeException('A semester report image could not be read.');
        }

        $contents = file_get_contents($filePath);

        if ($contents === false) {
            throw new RuntimeException('A semester report image could not be read.');
        }

        return $contents;
    }

    private function assertReportImagePath(string $path): void
    {
        if (! preg_match('~\Asemesterial-reports/\d+/[0-9a-f-]{36}\.(?:jpg|png|gif|webp)\z~i', $path)) {
            throw new InvalidArgumentException('The semester report image path is invalid.');
        }
    }
}

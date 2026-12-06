<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class RewardImageStorage
{
    private const STORAGE_DISK = 'supabase';

    private const MAX_BYTES = 5 * 1024 * 1024;

    private const MAX_DIMENSION = 720;

    private const QUALITY = 80;

    private const EXTENSIONS_BY_MIME_TYPE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(private ImageCompressor $imageCompressor) {}

    public function validationError(UploadedFile $file): ?string
    {
        return $this->validationErrorForContents($this->readContents($file));
    }

    public function store(UploadedFile $file): string
    {
        $contents = $this->readContents($file);
        $error = $this->validationErrorForContents($contents);

        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }

        $image = @getimagesizefromstring($contents);
        $mimeType = is_array($image) ? ($image['mime'] ?? null) : null;

        if (! is_string($mimeType) || ! array_key_exists($mimeType, self::EXTENSIONS_BY_MIME_TYPE)) {
            throw new InvalidArgumentException('Reward images must be JPG, PNG, GIF, or WebP files.');
        }

        $compressedContents = $this->imageCompressor->compressContents(
            $contents,
            $mimeType,
            self::MAX_DIMENSION,
            self::QUALITY,
        );
        $path = sprintf(
            'rewards/%s.%s',
            (string) Str::uuid(),
            self::EXTENSIONS_BY_MIME_TYPE[$mimeType],
        );

        if (! Storage::disk(self::STORAGE_DISK)->put($path, $compressedContents)) {
            throw new RuntimeException('The reward image could not be saved.');
        }

        return $path;
    }

    public function publicUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $this->assertRewardImagePath($path);

        return Storage::disk(self::STORAGE_DISK)->url($path);
    }

    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $this->assertRewardImagePath($path);

        if (! Storage::disk(self::STORAGE_DISK)->delete($path)) {
            throw new RuntimeException('The reward image could not be removed from storage.');
        }
    }

    private function validationErrorForContents(string $contents): ?string
    {
        if (strlen($contents) > self::MAX_BYTES) {
            return 'The reward image must be no larger than 5 MB.';
        }

        $image = @getimagesizefromstring($contents);
        $mimeType = is_array($image) ? ($image['mime'] ?? null) : null;

        if (! is_string($mimeType) || ! array_key_exists($mimeType, self::EXTENSIONS_BY_MIME_TYPE)) {
            return 'Reward images must be JPG, PNG, GIF, or WebP files.';
        }

        if ($mimeType === 'image/gif' && ! class_exists(\Imagick::class)) {
            try {
                if ($this->imageCompressor->isAnimatedGif($contents)) {
                    return 'Animated GIF reward images cannot be compressed with the configured GD driver. Upload a static GIF or another image format.';
                }
            } catch (InvalidArgumentException) {
                return 'The GIF reward image could not be processed.';
            }
        }

        return null;
    }

    private function readContents(UploadedFile $file): string
    {
        $filePath = $file->getRealPath();

        if ($filePath === false) {
            throw new RuntimeException('The uploaded reward image could not be read.');
        }

        $contents = file_get_contents($filePath);

        if ($contents === false) {
            throw new RuntimeException('The uploaded reward image could not be read.');
        }

        return $contents;
    }

    private function assertRewardImagePath(string $path): void
    {
        if (! preg_match('~\Arewards/[0-9a-f-]{36}\.(?:jpg|png|gif|webp)\z~i', $path)) {
            throw new InvalidArgumentException('The reward image path is invalid.');
        }
    }
}

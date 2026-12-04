<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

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
                if ($this->isAnimatedGif($contents)) {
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

        $compressedContents = $this->compressContents(
            $contents,
            $mimeType,
            self::EXTENSIONS_BY_MIME_TYPE[$mimeType],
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

    private function compressContents(string $contents, string $mimeType, string $extension): string
    {
        $sourcePath = tempnam(sys_get_temp_dir(), 'question-image-');

        if ($sourcePath === false) {
            throw new RuntimeException('A temporary file for the question image could not be created.');
        }

        $processedPath = $sourcePath.'.'.$extension;

        try {
            if (file_put_contents($sourcePath, $contents) === false) {
                throw new RuntimeException('The question image could not be prepared for compression.');
            }

            $image = Image::load($sourcePath);

            $image
                ->fit(Fit::Max, self::MAX_DIMENSION, self::MAX_DIMENSION)
                ->quality(self::QUALITY)
                ->format($extension)
                ->save($processedPath);

            $processedContents = file_get_contents($processedPath);

            if ($processedContents === false) {
                throw new RuntimeException('The compressed question image could not be read.');
            }

            $processedImage = @getimagesizefromstring($processedContents);

            if (
                ! is_array($processedImage)
                || ($processedImage['mime'] ?? null) !== $mimeType
                || ($processedImage[0] ?? self::MAX_DIMENSION + 1) > self::MAX_DIMENSION
                || ($processedImage[1] ?? self::MAX_DIMENSION + 1) > self::MAX_DIMENSION
            ) {
                throw new RuntimeException('The question image could not be compressed without changing its format or size limits.');
            }

            return $processedContents;
        } finally {
            if (is_file($sourcePath)) {
                unlink($sourcePath);
            }

            if (is_file($processedPath)) {
                unlink($processedPath);
            }
        }
    }

    private function isAnimatedGif(string $contents): bool
    {
        $length = strlen($contents);

        if ($length < 13 || ! in_array(substr($contents, 0, 6), ['GIF87a', 'GIF89a'], true)) {
            throw new InvalidArgumentException('The GIF question image could not be processed.');
        }

        $offset = 13;
        $packed = ord($contents[10]);

        if (($packed & 0x80) !== 0) {
            $offset += 3 * (1 << (($packed & 0x07) + 1));
        }

        if ($offset > $length) {
            throw new InvalidArgumentException('The GIF question image could not be processed.');
        }

        $frameCount = 0;

        while ($offset < $length) {
            $blockType = ord($contents[$offset++]);

            if ($blockType === 0x3B) {
                return $frameCount > 1;
            }

            if ($blockType === 0x21) {
                if ($offset >= $length) {
                    throw new InvalidArgumentException('The GIF question image could not be processed.');
                }

                $offset = $this->skipGifSubBlocks($contents, $offset + 1);

                continue;
            }

            if ($blockType !== 0x2C || $offset + 9 > $length) {
                throw new InvalidArgumentException('The GIF question image could not be processed.');
            }

            $frameCount++;

            if ($frameCount > 1) {
                return true;
            }

            $packed = ord($contents[$offset + 8]);
            $offset += 9;

            if (($packed & 0x80) !== 0) {
                $offset += 3 * (1 << (($packed & 0x07) + 1));
            }

            if ($offset >= $length) {
                throw new InvalidArgumentException('The GIF question image could not be processed.');
            }

            $offset = $this->skipGifSubBlocks($contents, $offset + 1);
        }

        throw new InvalidArgumentException('The GIF question image could not be processed.');
    }

    private function skipGifSubBlocks(string $contents, int $offset): int
    {
        $length = strlen($contents);

        while ($offset < $length) {
            $blockSize = ord($contents[$offset++]);

            if ($blockSize === 0) {
                return $offset;
            }

            if ($offset + $blockSize > $length) {
                break;
            }

            $offset += $blockSize;
        }

        throw new InvalidArgumentException('The GIF question image could not be processed.');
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

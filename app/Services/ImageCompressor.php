<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;

class ImageCompressor
{
    private const EXTENSIONS_BY_MIME_TYPE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function compressContents(
        string $contents,
        string $mimeType,
        int $maxDimension,
        int $quality = 80,
    ): string {
        $extension = self::EXTENSIONS_BY_MIME_TYPE[$mimeType] ?? null;

        if ($extension === null || $maxDimension < 1 || $quality < 1 || $quality > 100) {
            throw new InvalidArgumentException('The image compression options are invalid.');
        }

        $sourcePath = tempnam(sys_get_temp_dir(), 'compressed-image-');

        if ($sourcePath === false) {
            throw new RuntimeException('A temporary file for the image could not be created.');
        }

        $processedPath = $sourcePath.'.'.$extension;

        try {
            if (file_put_contents($sourcePath, $contents) === false) {
                throw new RuntimeException('The image could not be prepared for compression.');
            }

            $image = Image::load($sourcePath);

            $image
                ->fit(Fit::Max, $maxDimension, $maxDimension)
                ->quality($quality)
                ->format($extension)
                ->save($processedPath);

            $processedContents = file_get_contents($processedPath);

            if ($processedContents === false) {
                throw new RuntimeException('The compressed image could not be read.');
            }

            $processedImage = @getimagesizefromstring($processedContents);

            if (
                ! is_array($processedImage)
                || ($processedImage['mime'] ?? null) !== $mimeType
                || ($processedImage[0] ?? $maxDimension + 1) > $maxDimension
                || ($processedImage[1] ?? $maxDimension + 1) > $maxDimension
            ) {
                throw new RuntimeException('The image could not be compressed without changing its format or exceeding the size limit.');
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

    public function isAnimatedGif(string $contents): bool
    {
        $length = strlen($contents);

        if ($length < 13 || ! in_array(substr($contents, 0, 6), ['GIF87a', 'GIF89a'], true)) {
            throw new InvalidArgumentException('The GIF image could not be processed.');
        }

        $offset = 13;
        $packed = ord($contents[10]);

        if (($packed & 0x80) !== 0) {
            $offset += 3 * (1 << (($packed & 0x07) + 1));
        }

        if ($offset > $length) {
            throw new InvalidArgumentException('The GIF image could not be processed.');
        }

        $frameCount = 0;

        while ($offset < $length) {
            $blockType = ord($contents[$offset++]);

            if ($blockType === 0x3B) {
                return $frameCount > 1;
            }

            if ($blockType === 0x21) {
                if ($offset >= $length) {
                    throw new InvalidArgumentException('The GIF image could not be processed.');
                }

                $offset = $this->skipGifSubBlocks($contents, $offset + 1);

                continue;
            }

            if ($blockType !== 0x2C || $offset + 9 > $length) {
                throw new InvalidArgumentException('The GIF image could not be processed.');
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
                throw new InvalidArgumentException('The GIF image could not be processed.');
            }

            $offset = $this->skipGifSubBlocks($contents, $offset + 1);
        }

        throw new InvalidArgumentException('The GIF image could not be processed.');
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

        throw new InvalidArgumentException('The GIF image could not be processed.');
    }
}

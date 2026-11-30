<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class QuestionImageStorage
{
    private const MAX_BYTES = 5 * 1024 * 1024;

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

        $path = sprintf(
            'questions/%d/%s.%s',
            $subjectId,
            (string) Str::uuid(),
            self::EXTENSIONS_BY_MIME_TYPE[$mimeType],
        );

        if (! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException('The question image could not be saved.');
        }

        return $path;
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

            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('A question image could not be removed from storage.');
            }
        }
    }
}

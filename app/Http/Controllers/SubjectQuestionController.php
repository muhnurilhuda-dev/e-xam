<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Services\QuestionImageStorage;
use App\Services\QuestionSpreadsheetImporter;
use App\Support\SubjectQuestionData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use JsonException;
use Throwable;

class SubjectQuestionController extends Controller
{
    public function index(Subject $subject, QuestionImageStorage $imageStorage): View
    {
        return view('admin.questions', [
            'subject' => $subject,
            'imageBaseUrl' => $imageStorage->publicUrlBase(),
        ]);
    }

    public function update(
        Request $request,
        Subject $subject,
        SubjectQuestionData $questionData,
        QuestionImageStorage $imageStorage,
    ): JsonResponse {
        $questionPayload = $request->input('questions');

        if (is_string($questionPayload)) {
            try {
                $questionPayload = json_decode($questionPayload, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw ValidationException::withMessages([
                    'questions' => 'The question data must be valid JSON.',
                ]);
            }

            $request->merge(['questions' => $questionPayload]);
        }

        $validated = $request->validate([
            'questions' => ['required', 'array'],
            'image_files' => ['sometimes', 'array'],
            'image_files.*' => ['image', 'mimes:jpg,jpeg,png,gif,webp', 'extensions:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);
        $validator = $questionData->validator($validated['questions']);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Review the question fields and try again.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validatedQuestions = $validator->validated()['questions'];
        $uploadedImages = $request->file('image_files', []);

        foreach ($uploadedImages as $index => $file) {
            if (! ctype_digit((string) $index) || ! array_key_exists((int) $index, $validatedQuestions)) {
                throw ValidationException::withMessages([
                    'image_files' => 'An image upload does not match a question.',
                ]);
            }
        }

        $storedPaths = [];

        try {
            $result = DB::transaction(function () use (
                $subject,
                $questionData,
                $validatedQuestions,
                $uploadedImages,
                $imageStorage,
                &$storedPaths,
            ): array {
                $lockedSubject = Subject::query()
                    ->lockForUpdate()
                    ->findOrFail($subject->id);
                $questions = $questionData->normalize(
                    $validatedQuestions,
                    $lockedSubject->questions ?? [],
                );

                foreach ($uploadedImages as $index => $file) {
                    try {
                        $path = $imageStorage->storeUpload($file, $lockedSubject->id);
                    } catch (InvalidArgumentException $exception) {
                        throw ValidationException::withMessages([
                            "image_files.{$index}" => $exception->getMessage(),
                        ]);
                    }

                    $storedPaths[] = $path;
                    $questions[(int) $index]['image_path'] = $path;
                }

                $oldPaths = collect($lockedSubject->questions ?? [])
                    ->pluck('image_path')
                    ->filter(fn (mixed $path): bool => is_string($path))
                    ->all();
                $newPaths = collect($questions)
                    ->pluck('image_path')
                    ->filter(fn (mixed $path): bool => is_string($path))
                    ->all();

                $lockedSubject->update(['questions' => $questions]);

                return [
                    'questions' => $questions,
                    'obsolete_paths' => array_values(array_diff($oldPaths, $newPaths)),
                ];
            });
        } catch (Throwable $exception) {
            $imageStorage->deleteMany($storedPaths);

            throw $exception;
        }

        $imageStorage->deleteMany($result['obsolete_paths']);

        return response()->json([
            'message' => 'Questions saved.',
            'questions' => $result['questions'],
        ]);
    }

    public function import(
        Request $request,
        Subject $subject,
        SubjectQuestionData $questionData,
        QuestionSpreadsheetImporter $importer,
        QuestionImageStorage $imageStorage,
    ): JsonResponse {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:10240'],
        ]);
        $result = $importer->parse($validated['file']);

        if ($result['row_errors'] !== []) {
            return response()->json([
                'message' => 'No questions were imported. Correct the listed rows and upload the file again.',
                'row_errors' => $result['row_errors'],
            ], 422);
        }

        $questions = $questionData->normalize($result['questions']);
        $storedPaths = [];

        try {
            foreach ($result['images'] as $index => $image) {
                $path = $imageStorage->storeContents($image['contents'], $subject->id);
                $storedPaths[] = $path;
                $questions[$index]['image_path'] = $path;
            }

            DB::transaction(function () use ($subject, $questions): void {
                $lockedSubject = Subject::query()
                    ->lockForUpdate()
                    ->findOrFail($subject->id);

                $lockedSubject->update([
                    'questions' => array_merge($lockedSubject->questions ?? [], $questions),
                ]);
            });
        } catch (Throwable $exception) {
            $imageStorage->deleteMany($storedPaths);

            throw $exception;
        }

        return response()->json([
            'message' => count($questions).' questions imported.',
            'imported_count' => count($questions),
        ]);
    }
}

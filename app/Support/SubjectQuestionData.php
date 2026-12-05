<?php

namespace App\Support;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubjectQuestionData
{
    /**
     * @param  array<int, array<string, mixed>>  $questions
     */
    public function validator(array $questions): ValidatorContract
    {
        $validator = Validator::make(['questions' => $questions], [
            'questions' => ['present', 'array'],
            'questions.*' => ['required', 'array:question_id,question_number,topic,question,answer_options,answer_key,key_answers,short_explanation,notes,remove_image'],
            'questions.*.question_id' => ['nullable', 'uuid'],
            'questions.*.question_number' => ['required', 'integer', 'min:1'],
            'questions.*.topic' => ['nullable', 'string', 'max:255'],
            'questions.*.question' => ['required', 'string', 'max:5000'],
            'questions.*.answer_options' => ['required', 'array:A,B,C,D,E'],
            'questions.*.answer_options.A' => ['required', 'string', 'max:1000'],
            'questions.*.answer_options.B' => ['required', 'string', 'max:1000'],
            'questions.*.answer_options.C' => ['required', 'string', 'max:1000'],
            'questions.*.answer_options.D' => ['required', 'string', 'max:1000'],
            'questions.*.answer_options.E' => ['sometimes', 'required', 'string', 'max:1000'],
            'questions.*.answer_key' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'questions.*.key_answers' => ['required', 'string', 'max:1000'],
            'questions.*.short_explanation' => ['nullable', 'string', 'max:5000'],
            'questions.*.notes' => ['nullable', 'string', 'max:5000'],
            'questions.*.remove_image' => ['sometimes', 'boolean'],
        ]);

        $validator->after(function (ValidatorContract $validator) use ($questions): void {
            $seenIds = [];

            foreach ($questions as $index => $question) {
                if (! is_array($question)) {
                    continue;
                }

                $questionId = $question['question_id'] ?? null;

                if (is_string($questionId) && $questionId !== '') {
                    if (isset($seenIds[$questionId])) {
                        $validator->errors()->add(
                            "questions.$index.question_id",
                            'Each question must have a unique ID.',
                        );
                    }

                    $seenIds[$questionId] = true;
                }

                $answers = $question['answer_options'] ?? null;
                $answerTexts = is_array($answers) ? array_values($answers) : [];
                $hasValidAnswerTexts = in_array(count($answerTexts), [4, 5], true)
                    && count(array_filter($answerTexts, 'is_string')) === count($answerTexts);

                if (
                    $hasValidAnswerTexts
                    && count(array_unique($answerTexts, SORT_STRING)) !== count($answerTexts)
                    && ! $validator->errors()->has("questions.$index.answer_options")
                ) {
                    $validator->errors()->add(
                        "questions.$index.answer_options",
                        'Each answer option must be unique.',
                    );
                }

                $answerKey = $question['answer_key'] ?? null;
                $keyAnswer = $question['key_answers'] ?? null;

                if (
                    $hasValidAnswerTexts
                    && count(array_unique($answerTexts, SORT_STRING)) === count($answerTexts)
                    && is_string($answerKey)
                    && is_string($keyAnswer)
                    && ! $validator->errors()->has("questions.$index.answer_options")
                    && ! $validator->errors()->has("questions.$index.answer_key")
                    && ! $validator->errors()->has("questions.$index.key_answers")
                ) {
                    if (($answers[$answerKey] ?? null) !== $keyAnswer) {
                        $validator->errors()->add(
                            "questions.$index.key_answers",
                            'The correct answer text must match the selected answer key.',
                        );
                    }
                }
            }
        });

        return $validator;
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     * @param  array<int, array<string, mixed>>  $existingQuestions
     * @return array<int, array<string, mixed>>
     */
    public function normalize(array $questions, array $existingQuestions = []): array
    {
        $existingById = collect($existingQuestions)
            ->filter(fn (array $question): bool => is_string($question['question_id'] ?? null))
            ->keyBy('question_id');

        return collect($questions)
            ->map(function (array $question) use ($existingById): array {
                $questionId = $question['question_id'] ?? null;
                $existingQuestion = is_string($questionId) ? $existingById->get($questionId) : null;
                $questionId = $existingQuestion !== null
                    ? $questionId
                    : (string) Str::uuid();
                $imagePath = is_array($existingQuestion)
                    && is_string($existingQuestion['image_path'] ?? null)
                    ? $existingQuestion['image_path']
                    : null;

                $answerOptions = [
                    'A' => $question['answer_options']['A'],
                    'B' => $question['answer_options']['B'],
                    'C' => $question['answer_options']['C'],
                    'D' => $question['answer_options']['D'],
                ];

                if (array_key_exists('E', $question['answer_options'])) {
                    $answerOptions['E'] = $question['answer_options']['E'];
                }

                return [
                    'question_id' => $questionId,
                    'question_number' => (int) $question['question_number'],
                    'topic' => blank($question['topic'] ?? null) ? null : $question['topic'],
                    'question' => $question['question'],
                    'answer_options' => $answerOptions,
                    'answer_key' => $question['answer_key'],
                    'key_answers' => $question['key_answers'],
                    'short_explanation' => blank($question['short_explanation'] ?? null)
                        ? null
                        : $question['short_explanation'],
                    'notes' => blank($question['notes'] ?? null) ? null : $question['notes'],
                    'image_path' => ($question['remove_image'] ?? false) ? null : $imagePath,
                ];
            })
            ->values()
            ->all();
    }
}

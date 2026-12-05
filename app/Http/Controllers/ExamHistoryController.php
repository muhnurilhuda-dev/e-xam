<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Services\ExamEvidenceStorage;
use App\Services\QuestionImageStorage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamHistoryController extends Controller
{
    public function studentIndex(Request $request): View
    {
        $student = $request->user();
        abort_if($student->role === 'admin', 403);

        return view('student.exam-history', [
            'attempts' => $student->examAttempts()
                ->whereNotNull('submitted_at')
                ->orderByDesc('submitted_at')
                ->paginate(20),
        ]);
    }

    public function studentShow(
        Request $request,
        ExamAttempt $examAttempt,
        QuestionImageStorage $imageStorage,
        ExamEvidenceStorage $evidenceStorage,
    ): View {
        $student = $request->user();
        abort_if($student->role === 'admin', 403);
        abort_unless((int) $examAttempt->user_id === (int) $student->id, 404);

        return $this->showDetails(
            $examAttempt,
            route('student.history.index'),
            false,
            $imageStorage,
            $evidenceStorage,
        );
    }

    public function adminIndex(): View
    {
        return view('admin.exam-history', [
            'attempts' => ExamAttempt::query()
                ->whereNotNull('submitted_at')
                ->orderByDesc('submitted_at')
                ->paginate(30),
        ]);
    }

    public function adminShow(
        ExamAttempt $examAttempt,
        QuestionImageStorage $imageStorage,
        ExamEvidenceStorage $evidenceStorage,
    ): View {
        return $this->showDetails(
            $examAttempt,
            route('admin.exam-history.index'),
            true,
            $imageStorage,
            $evidenceStorage,
        );
    }

    private function showDetails(
        ExamAttempt $attempt,
        string $historyUrl,
        bool $showStudent,
        QuestionImageStorage $imageStorage,
        ExamEvidenceStorage $evidenceStorage,
    ): View {
        abort_if($attempt->submitted_at === null, 404);

        $currentQuestions = collect($attempt->subject?->questions ?? [])
            ->filter(fn (mixed $question): bool => is_array($question)
                && is_string($question['question_id'] ?? null))
            ->keyBy('question_id');
        $answers = $attempt->answers ?? [];

        $reviewQuestions = collect($attempt->questions ?? [])
            ->filter(fn (mixed $question): bool => is_array($question))
            ->values()
            ->map(function (array $question, int $index) use ($answers, $currentQuestions, $imageStorage): array {
                $questionId = $question['question_id'] ?? null;
                $currentQuestion = is_string($questionId)
                    ? $currentQuestions->get($questionId)
                    : null;
                $hasSnapshotExplanation = array_key_exists('short_explanation', $question);
                $answerOptions = is_array($question['answer_options'] ?? null)
                    ? $question['answer_options']
                    : [];
                $correctKey = $question['answer_key'] ?? null;
                $studentKey = is_string($questionId) ? ($answers[$questionId] ?? null) : null;
                $explanation = $hasSnapshotExplanation
                    ? $question['short_explanation']
                    : (is_array($currentQuestion) ? ($currentQuestion['short_explanation'] ?? null) : null);
                $notes = array_key_exists('notes', $question)
                    ? $question['notes']
                    : (is_array($currentQuestion) ? ($currentQuestion['notes'] ?? null) : null);
                $imagePath = array_key_exists('image_path', $question)
                    ? $question['image_path']
                    : (is_array($currentQuestion) ? ($currentQuestion['image_path'] ?? null) : null);
                $imagePath = is_string($imagePath) ? $imagePath : null;

                return [
                    'number' => $index + 1,
                    'topic' => $question['topic'] ?? null,
                    'question' => $question['question'] ?? '',
                    'answer_options' => $answerOptions,
                    'image_url' => $imagePath === null ? null : $imageStorage->publicUrl($imagePath),
                    'student_key' => is_string($studentKey) ? $studentKey : null,
                    'student_answer' => is_string($studentKey)
                        ? ($answerOptions[$studentKey] ?? null)
                        : null,
                    'correct_key' => is_string($correctKey) ? $correctKey : null,
                    'correct_answer' => is_string($correctKey)
                        ? ($question['key_answers'] ?? $answerOptions[$correctKey] ?? null)
                        : null,
                    'is_correct' => is_string($studentKey)
                        && is_string($correctKey)
                        && $studentKey === $correctKey,
                    'short_explanation' => is_string($explanation) ? $explanation : null,
                    'explanation_unavailable' => ! $hasSnapshotExplanation && ! is_array($currentQuestion),
                    'notes' => is_string($notes) ? $notes : null,
                ];
            });
        $evidenceImages = collect($attempt->evidence ?? [])
            ->filter(fn (mixed $path): bool => is_string($path))
            ->map(fn (string $path): string => $evidenceStorage->publicUrl($path))
            ->all();

        return view('exam-history.show', [
            'attempt' => $attempt,
            'reviewQuestions' => $reviewQuestions,
            'evidenceImages' => $evidenceImages,
            'historyUrl' => $historyUrl,
            'showStudent' => $showStudent,
        ]);
    }
}

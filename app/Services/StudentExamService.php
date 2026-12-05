<?php

namespace App\Services;

use App\Models\ClassGrade;
use App\Models\ExamAttempt;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentExamService
{
    private const QUESTION_COUNT = 5;

    public function recentQuestionIds(User $user): array
    {
        return $user->questionExposures()
            ->where('last_shown_at', '>', now()->subDays(7))
            ->pluck('question_id')
            ->all();
    }

    /**
     * @param  array<int, string>  $recentQuestionIds
     * @return array<int, array<string, mixed>>
     */
    public function eligibleQuestions(Subject $subject, array $recentQuestionIds): array
    {
        return collect($subject->questions ?? [])
            ->filter(fn (mixed $question): bool => is_array($question)
                && is_string($question['question_id'] ?? null)
                && is_string($question['question'] ?? null)
                && is_array($question['answer_options'] ?? null)
                && is_string($question['answer_key'] ?? null)
                && in_array($question['answer_key'], ['A', 'B', 'C', 'D', 'E'], true)
                && array_key_exists($question['answer_key'], $question['answer_options'])
                && ! in_array($question['question_id'], $recentQuestionIds, true))
            ->unique('question_id')
            ->values()
            ->all();
    }

    public function start(User $user, Subject $subject): ExamAttempt
    {
        return DB::transaction(function () use ($user, $subject): ExamAttempt {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedSubject = Subject::query()->lockForUpdate()->findOrFail($subject->id);

            if ((int) $lockedUser->class_grade_id !== (int) $lockedSubject->class_grade_id) {
                abort(404);
            }

            $lockedUser->load('classGrade');
            $classGrade = $lockedUser->classGrade;

            if (! $classGrade instanceof ClassGrade) {
                abort(403);
            }

            $existingAttempt = ExamAttempt::query()
                ->where('user_id', $lockedUser->id)
                ->where('subject_id', $lockedSubject->id)
                ->whereNull('submitted_at')
                ->latest('started_at')
                ->first();

            if ($existingAttempt !== null) {
                return $existingAttempt;
            }

            $eligibleQuestions = $this->eligibleQuestions(
                $lockedSubject,
                $this->recentQuestionIds($lockedUser),
            );

            if (count($eligibleQuestions) < self::QUESTION_COUNT) {
                throw ValidationException::withMessages([
                    'subject' => 'This subject does not have five questions available right now.',
                ]);
            }

            $startedAt = now();
            $questions = collect($eligibleQuestions)
                ->shuffle()
                ->take(self::QUESTION_COUNT)
                ->map(fn (array $question): array => [
                    'question_id' => $question['question_id'],
                    'question_number' => $question['question_number'] ?? null,
                    'topic' => $question['topic'] ?? null,
                    'question' => $question['question'],
                    'answer_options' => $question['answer_options'],
                    'answer_key' => $question['answer_key'],
                    'key_answers' => $question['key_answers'] ?? null,
                    'short_explanation' => $question['short_explanation'] ?? null,
                    'notes' => $question['notes'] ?? null,
                    'image_path' => $question['image_path'] ?? null,
                ])
                ->values()
                ->all();

            $attempt = $lockedUser->examAttempts()->create([
                'student_name' => $lockedUser->name,
                'class_grade_name' => $this->classGradeLabel($classGrade),
                'subject_id' => $lockedSubject->id,
                'subject_name' => $lockedSubject->subject_name,
                'questions' => $questions,
                'started_at' => $startedAt,
            ]);

            foreach ($questions as $question) {
                $lockedUser->questionExposures()->updateOrCreate(
                    ['question_id' => $question['question_id']],
                    ['last_shown_at' => $startedAt],
                );
            }

            return $attempt;
        });
    }

    /**
     * @param  array<string, string>  $answers
     * @param  array<int, string>  $evidencePaths
     */
    public function submit(User $user, ExamAttempt $attempt, array $answers, array $evidencePaths): ExamAttempt
    {
        return DB::transaction(function () use ($user, $attempt, $answers, $evidencePaths): ExamAttempt {
            $lockedAttempt = ExamAttempt::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            if ($lockedAttempt->submitted_at !== null) {
                return $lockedAttempt;
            }

            $questionIds = collect($lockedAttempt->questions)
                ->pluck('question_id')
                ->all();

            if (
                count($answers) !== self::QUESTION_COUNT
                || array_diff($questionIds, array_keys($answers)) !== []
                || array_diff(array_keys($answers), $questionIds) !== []
            ) {
                throw ValidationException::withMessages([
                    'answers' => 'Submit one answer for each question in this exam.',
                ]);
            }

            if (count($evidencePaths) < 1 || count($evidencePaths) > 5) {
                throw ValidationException::withMessages([
                    'evidence' => 'Upload between one and five evidence images.',
                ]);
            }

            $correctCount = collect($lockedAttempt->questions)
                ->filter(fn (array $question): bool => $answers[$question['question_id']] === $question['answer_key'])
                ->count();
            $submittedAt = now();
            $elapsedSeconds = (int) $lockedAttempt->started_at->diffInSeconds($submittedAt);
            $perfectFastBonus = $correctCount === self::QUESTION_COUNT
                && $submittedAt->lt($lockedAttempt->started_at->copy()->addMinutes(10));
            $pointsAwarded = ($correctCount * 5) + ($perfectFastBonus ? 5 : 0);

            $lockedAttempt->update([
                'answers' => $answers,
                'evidence' => $evidencePaths,
                'submitted_at' => $submittedAt,
                'elapsed_seconds' => $elapsedSeconds,
                'correct_count' => $correctCount,
                'points_awarded' => $pointsAwarded,
            ]);
            User::query()->whereKey($lockedAttempt->user_id)->increment('total_points', $pointsAwarded);

            return $lockedAttempt->refresh();
        });
    }

    private function classGradeLabel(ClassGrade $classGrade): string
    {
        $label = $classGrade->class_name
            ?: ($classGrade->class_number !== null ? 'Grade '.$classGrade->class_number : 'Class');

        return filled($classGrade->school_category)
            ? $label.' · '.$classGrade->school_category
            : $label;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamEvidenceStorage;
use App\Services\QuestionImageStorage;
use App\Services\StudentExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentExamController extends Controller
{
    public function index(Request $request, StudentExamService $examService): View
    {
        $student = $request->user();
        abort_if($student->role === 'admin', 403);

        $subjects = collect();
        $pendingAttempts = collect();
        $classGrade = $student->classGrade;

        if ($classGrade !== null) {
            $recentQuestionIds = $examService->recentQuestionIds($student);
            $pendingAttempts = ExamAttempt::query()
                ->where('user_id', $student->id)
                ->whereNull('submitted_at')
                ->get()
                ->keyBy('subject_id');
            $subjects = Subject::query()
                ->where('class_grade_id', $classGrade->id)
                ->orderBy('subject_name')
                ->get(['id', 'class_grade_id', 'subject_name', 'questions'])
                ->map(function (Subject $subject) use ($examService, $recentQuestionIds): Subject {
                    $subject->setAttribute(
                        'eligible_question_count',
                        count($examService->eligibleQuestions($subject, $recentQuestionIds)),
                    );

                    return $subject;
                });
        }

        return view('student.subjects', [
            'classGrade' => $classGrade,
            'pendingAttempts' => $pendingAttempts,
            'subjects' => $subjects,
        ]);
    }

    public function start(
        Request $request,
        Subject $subject,
        StudentExamService $examService,
    ): RedirectResponse {
        $student = $request->user();
        abort_if($student->role === 'admin', 403);
        abort_unless($student->class_grade_id !== null, 403);
        abort_unless((int) $subject->class_grade_id === (int) $student->class_grade_id, 404);

        $attempt = $examService->start($student, $subject);

        return redirect()->route('student.exams.show', $attempt);
    }

    public function show(
        Request $request,
        ExamAttempt $examAttempt,
        QuestionImageStorage $imageStorage,
        StudentExamService $examService,
    ): View|RedirectResponse {
        $this->authorizeAttempt($request->user(), $examAttempt);

        if ($examAttempt->submitted_at !== null) {
            return redirect()->route('student.exams.result', $examAttempt);
        }

        $examAttempt = $examService->startTimer($request->user(), $examAttempt);

        if ($examAttempt->submitted_at !== null) {
            return redirect()->route('student.exams.result', $examAttempt);
        }

        $questions = collect($examAttempt->questions)
            ->map(fn (array $question): array => [
                'question_id' => $question['question_id'],
                'question_number' => $question['question_number'],
                'topic' => $question['topic'],
                'question' => $question['question'],
                'answer_options' => $question['answer_options'],
                'image_path' => $question['image_path'],
                'image_url' => is_string($question['image_path'] ?? null)
                    ? $imageStorage->publicUrl($question['image_path'])
                    : null,
            ])
            ->all();

        return view('student.exam', [
            'attempt' => $examAttempt,
            'questions' => $questions,
            'answers' => $examAttempt->answers ?? [],
        ]);
    }

    public function saveAnswer(
        Request $request,
        ExamAttempt $examAttempt,
        StudentExamService $examService,
    ): JsonResponse {
        $student = $request->user();
        $this->authorizeAttempt($student, $examAttempt);

        $validated = $request->validate([
            'question_id' => ['required', 'string', 'max:64'],
            'answer' => ['required', 'string', Rule::in(['A', 'B', 'C', 'D', 'E'])],
        ]);

        $answers = $examService->saveDraftAnswer(
            $student,
            $examAttempt,
            $validated['question_id'],
            $validated['answer'],
        );

        if ($answers === null) {
            return response()->json([
                'message' => 'This exam has already been submitted.',
            ], 409);
        }

        return response()->json(['message' => 'Answer saved.']);
    }

    public function submit(
        Request $request,
        ExamAttempt $examAttempt,
        StudentExamService $examService,
        ExamEvidenceStorage $evidenceStorage,
    ): RedirectResponse {
        $student = $request->user();
        $this->authorizeAttempt($student, $examAttempt);

        if ($examAttempt->submitted_at !== null) {
            return redirect()->route('student.exams.result', $examAttempt);
        }

        $validated = $request->validate([
            'answers' => ['required', 'array', 'size:5'],
            'answers.*' => ['required', 'string', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'evidence' => ['required', 'array', 'min:1', 'max:5'],
            'evidence.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'evidence.required' => 'Upload at least one evidence image before submitting your exam.',
            'evidence.min' => 'Upload at least one evidence image before submitting your exam.',
            'evidence.max' => 'You can upload up to five evidence images.',
            'evidence.*.image' => 'Evidence files must be valid images.',
            'evidence.*.mimes' => 'Evidence images must be JPG, PNG, GIF, or WebP files.',
            'evidence.*.max' => 'Each evidence image must be no larger than 5 MB.',
        ]);

        foreach ($validated['evidence'] as $index => $file) {
            $evidenceError = $evidenceStorage->validationError($file);

            if ($evidenceError !== null) {
                throw ValidationException::withMessages([
                    'evidence.'.$index => $evidenceError,
                ]);
            }
        }

        $evidencePaths = $evidenceStorage->storeMany($validated['evidence'], (int) $examAttempt->id);
        $evidenceWasAttached = false;

        try {
            $submittedAttempt = $examService->submit(
                $student,
                $examAttempt,
                $validated['answers'],
                $evidencePaths,
            );
            $evidenceWasAttached = array_diff($evidencePaths, $submittedAttempt->evidence ?? []) === [];
        } finally {
            if (! $evidenceWasAttached) {
                $evidenceStorage->deleteMany($evidencePaths);
            }
        }

        return redirect()->route('student.exams.result', $submittedAttempt);
    }

    public function result(Request $request, ExamAttempt $examAttempt): View|RedirectResponse
    {
        $this->authorizeAttempt($request->user(), $examAttempt);

        if ($examAttempt->submitted_at === null) {
            return redirect()->route('student.exams.show', $examAttempt);
        }

        return view('student.result', ['attempt' => $examAttempt]);
    }

    private function authorizeAttempt(User $student, ExamAttempt $attempt): void
    {
        abort_if($student->role === 'admin', 403);
        abort_unless((int) $attempt->user_id === (int) $student->id, 404);
    }
}

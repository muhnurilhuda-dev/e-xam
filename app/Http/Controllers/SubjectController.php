<?php

namespace App\Http\Controllers;

use App\Models\ClassGrade;
use App\Models\Subject;
use App\Services\QuestionImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        return view('admin.subjects', [
            'subjects' => Subject::query()
                ->with('classGrade')
                ->orderBy('subject_name')
                ->get(),
            'classGrades' => ClassGrade::query()
                ->orderBy('school_category')
                ->orderBy('class_number')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedData($request);
        $validated['questions'] = [];

        $subject = Subject::create($validated);

        return response()->json([
            'message' => 'Subject created.',
            'subject' => $subject->load('classGrade'),
        ], 201);
    }

    public function update(Request $request, Subject $subject): JsonResponse
    {
        $validated = $this->validatedData($request);
        $subject->update($validated);

        return response()->json([
            'message' => 'Subject updated.',
            'subject' => $subject->refresh()->load('classGrade'),
        ]);
    }

    public function destroy(Subject $subject, QuestionImageStorage $imageStorage): JsonResponse
    {
        $imagePaths = collect($subject->questions ?? [])
            ->pluck('image_path')
            ->filter(fn (mixed $path): bool => is_string($path))
            ->all();

        $subject->delete();
        $imageStorage->deleteMany($imagePaths);

        return response()->json(['message' => 'Subject deleted.']);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'subject_name' => ['required', 'string', 'max:255'],
            'class_grade_id' => ['required', 'integer', Rule::exists('class_grade', 'id')],
        ]);
    }
}

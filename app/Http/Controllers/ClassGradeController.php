<?php

namespace App\Http\Controllers;

use App\Models\ClassGrade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassGradeController extends Controller
{
    public function index(): View
    {
        return view('admin.class-grades', [
            'classGrades' => ClassGrade::query()
                ->withCount('subjects')
                ->orderBy('school_category')
                ->orderBy('class_number')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $classGrade = ClassGrade::create($this->validatedData($request));

        return response()->json([
            'message' => 'Class grade created.',
            'classGrade' => $classGrade,
        ], 201);
    }

    public function update(Request $request, ClassGrade $classGrade): JsonResponse
    {
        $classGrade->update($this->validatedData($request));

        return response()->json([
            'message' => 'Class grade updated.',
            'classGrade' => $classGrade->refresh(),
        ]);
    }

    public function destroy(ClassGrade $classGrade): JsonResponse
    {
        if ($classGrade->subjects()->exists() || $classGrade->users()->exists()) {
            return response()->json([
                'message' => 'This class grade cannot be deleted while students or subjects are assigned to it.',
            ], 409);
        }

        $classGrade->delete();

        return response()->json(['message' => 'Class grade deleted.']);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'class_name' => ['nullable', 'string', 'max:255'],
            'class_number' => ['nullable', 'integer', 'min:1'],
            'school_category' => ['nullable', 'string', 'max:255'],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassGrade;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(): View
    {
        return view('admin.students', [
            'students' => User::query()
                ->where(fn ($query) => $query->whereNull('role')->orWhere('role', '!=', 'admin'))
                ->with('classGrade')
                ->orderBy('name')
                ->get(),
            'classGrades' => ClassGrade::query()
                ->orderBy('school_category')
                ->orderBy('class_number')
                ->get(),
        ]);
    }

    public function update(Request $request, User $student): RedirectResponse
    {
        abort_if($student->role === 'admin', 404);

        $validated = $request->validate([
            'class_grade_id' => ['nullable', 'integer', Rule::exists('class_grade', 'id')],
        ]);

        $student->update($validated);

        return redirect()
            ->route('admin.students.index')
            ->with('status', 'Student class grade updated.');
    }
}

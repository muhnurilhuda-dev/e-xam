<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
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

    public function adminIndex(): View
    {
        return view('admin.exam-history', [
            'attempts' => ExamAttempt::query()
                ->whereNotNull('submitted_at')
                ->orderByDesc('submitted_at')
                ->paginate(30),
        ]);
    }
}

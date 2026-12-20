<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\RewardRequest;
use App\Models\SemesterialRewardSubject;
use App\Models\Subject;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = today();
        $chartStart = $today->copy()->subDays(29)->startOfDay();
        $chartEnd = $today->copy()->endOfDay();

        $attemptCountsByDate = ExamAttempt::query()
            ->whereNotNull('submitted_at')
            ->whereBetween('submitted_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(submitted_at) as activity_date, COUNT(*) as attempt_count')
            ->groupByRaw('DATE(submitted_at)')
            ->pluck('attempt_count', 'activity_date');

        $examActivity = collect(range(0, 29))
            ->map(function (int $dayOffset) use ($today, $attemptCountsByDate): array {
                $date = $today->copy()->subDays(29 - $dayOffset);

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('M j'),
                    'count' => (int) $attemptCountsByDate->get($date->toDateString(), 0),
                ];
            })
            ->all();

        return view('admin.dashboard', [
            'studentCount' => User::query()
                ->where(fn ($query) => $query->whereNull('role')->orWhere('role', '!=', 'admin'))
                ->count(),
            'leaderboardStudents' => User::query()
                ->where(fn ($query) => $query->whereNull('role')->orWhere('role', '!=', 'admin'))
                ->with('classGrade:id,class_name,class_number,school_category')
                ->orderByDesc('total_points')
                ->orderBy('name')
                ->orderBy('id')
                ->limit(10)
                ->get(['id', 'name', 'class_grade_id', 'total_points']),
            'subjectCount' => Subject::query()->count(),
            'completedExamCount' => ExamAttempt::query()
                ->whereNotNull('submitted_at')
                ->whereBetween('submitted_at', [$chartStart, $chartEnd])
                ->count(),
            'pendingRewardCount' => RewardRequest::query()
                ->where('status', 'requested')
                ->count(),
            'pendingSemesterialSubjectCount' => SemesterialRewardSubject::query()
                ->where('status', 'pending')
                ->count(),
            'examActivity' => $examActivity,
            'recentAttempts' => ExamAttempt::query()
                ->whereNotNull('submitted_at')
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get([
                    'id',
                    'student_name',
                    'subject_name',
                    'correct_count',
                    'questions',
                    'points_awarded',
                    'submitted_at',
                ]),
        ]);
    }
}

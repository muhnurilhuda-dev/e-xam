@extends('layouts.portal')

@section('page-title', 'Dashboard')

@section('content')
    <section class="space-y-7">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Admin Dashboard</h2>
            <p class="mt-1 text-sm text-slate-500">A quick overview of your exam platform.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Students</p>
                    <span class="flex size-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($studentCount) }}</p>
                <a href="{{ route('admin.students.index') }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                    Manage students <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Subjects</p>
                    <span class="flex size-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($subjectCount) }}</p>
                <a href="{{ route('admin.subjects.index') }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                    Manage subjects <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Exams · 30 days</p>
                    <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="fa-solid fa-file-circle-check" aria-hidden="true"></i></span>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($completedExamCount) }}</p>
                <a href="{{ route('admin.exam-history.index') }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                    View exam history <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Pending reward requests</p>
                    <span class="flex size-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="fa-solid fa-gift" aria-hidden="true"></i></span>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($pendingRewardCount) }}</p>
                <a href="{{ route('admin.rewards.index') }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                    Review rewards <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">Pending semester subjects</p>
                    <span class="flex size-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span>
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($pendingSemesterialSubjectCount) }}</p>
                <a href="{{ route('admin.semesterial-reward-requests.index') }}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                    Review reports <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </article>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(18rem,0.8fr)]">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-slate-950">Exam activity</h3>
                        <p class="mt-1 text-sm text-slate-500">Completed exams per day over the last 30 days</p>
                    </div>
                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">Last 30 days</span>
                </div>

                <div class="mt-5">
                    <div class="relative h-56">
                        <canvas
                            data-exam-activity-chart
                            role="img"
                            aria-label="Daily completed exam activity for the last 30 days. Daily values are also available in the following table."
                        >
                            <p>Your browser does not support the exam activity chart. See the daily data table below.</p>
                        </canvas>
                    </div>
                    <script>
                        (() => {
                            const activity = @js($examActivity);
                            const canvas = document.querySelector('[data-exam-activity-chart]');

                            canvas.chartConfig = {
                                type: 'line',
                                data: {
                                    labels: activity.map((day) => day.label),
                                    datasets: [
                                        {
                                            label: 'Completed exams',
                                            data: activity.map((day) => day.count),
                                            borderColor: '#4f46e5',
                                            backgroundColor: 'rgba(79, 70, 229, 0.12)',
                                            borderWidth: 3,
                                            fill: true,
                                            tension: 0.3,
                                            pointBackgroundColor: '#4f46e5',
                                            pointBorderColor: '#ffffff',
                                            pointBorderWidth: 2,
                                            pointHoverRadius: 6,
                                            pointRadius: 3,
                                        },
                                    ],
                                },
                                options: {
                                    maintainAspectRatio: false,
                                    responsive: true,
                                    interaction: {
                                        intersect: false,
                                        mode: 'index',
                                    },
                                    plugins: {
                                        legend: {
                                            display: false,
                                        },
                                        tooltip: {
                                            callbacks: {
                                                title(items) {
                                                    return activity[items[0].dataIndex].date;
                                                },
                                                label(context) {
                                                    const count = context.parsed.y;

                                                    return `${count} completed ${count === 1 ? 'exam' : 'exams'}`;
                                                },
                                            },
                                        },
                                    },
                                    scales: {
                                        x: {
                                            grid: {
                                                display: false,
                                            },
                                            ticks: {
                                                color: '#64748b',
                                                maxTicksLimit: 7,
                                            },
                                        },
                                        y: {
                                            beginAtZero: true,
                                            grid: {
                                                color: '#e2e8f0',
                                                borderDash: [4, 5],
                                            },
                                            ticks: {
                                                color: '#64748b',
                                                precision: 0,
                                            },
                                        },
                                    },
                                },
                            };
                        })();
                    </script>
                    <div class="sr-only">
                        <table>
                            <caption>Daily completed exam activity for the last 30 days</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Completed exams</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($examActivity as $day)
                                    <tr>
                                        <th scope="row">{{ $day['date'] }}</th>
                                        <td>{{ $day['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="font-semibold text-slate-950">Quick actions</h3>
                <p class="mt-1 text-sm text-slate-500">Common administration tasks</p>
                <div class="mt-5 grid gap-3">
                    <a href="{{ route('admin.class-grades.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50/50 hover:text-indigo-700">
                        <span class="flex items-center gap-3"><i class="fa-solid fa-layer-group w-5 text-center text-indigo-600" aria-hidden="true"></i>Manage class grades</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('admin.subjects.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50/50 hover:text-indigo-700">
                        <span class="flex items-center gap-3"><i class="fa-solid fa-book-open w-5 text-center text-indigo-600" aria-hidden="true"></i>Manage subjects</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('admin.rewards.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50/50 hover:text-indigo-700">
                        <span class="flex items-center gap-3"><i class="fa-solid fa-gift w-5 text-center text-indigo-600" aria-hidden="true"></i>Review reward requests</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('admin.semesterial-reward-requests.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50/50 hover:text-indigo-700">
                        <span class="flex items-center gap-3"><i class="fa-solid fa-file-circle-check w-5 text-center text-indigo-600" aria-hidden="true"></i>Review semester reports</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-6">
                <div>
                    <h3 class="font-semibold text-slate-950">Students leaderboard</h3>
                    <p class="mt-1 text-sm text-slate-500">Top 10 students by current points balance</p>
                </div>
                <a href="{{ route('admin.students.index') }}" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">
                    Manage students <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="w-20 px-5 py-3 sm:px-6">Rank</th>
                            <th scope="col" class="px-5 py-3">Student</th>
                            <th scope="col" class="px-5 py-3">Class grade</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Points</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($leaderboardStudents as $student)
                            <tr>
                                <td class="px-5 py-4 sm:px-6">
                                    <span class="inline-flex size-8 items-center justify-center rounded-full {{ $loop->iteration === 1 ? 'bg-amber-100 text-amber-700' : ($loop->iteration === 2 ? 'bg-slate-100 text-slate-700' : ($loop->iteration === 3 ? 'bg-orange-100 text-orange-700' : 'bg-slate-50 text-slate-500')) }} font-semibold tabular-nums">
                                        {{ $loop->iteration }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $student->name }}</td>
                                <td class="px-5 py-4 text-slate-600">
                                    @if ($student->classGrade)
                                        {{ $student->classGrade->class_name ?: ($student->classGrade->class_number ? 'Grade '.$student->classGrade->class_number : 'Class') }}
                                        @if ($student->classGrade->school_category)
                                            <span class="text-slate-400">·</span> {{ $student->classGrade->school_category }}
                                        @endif
                                    @else
                                        <span class="text-slate-400">Unassigned</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right font-semibold tabular-nums text-indigo-700 sm:px-6">{{ number_format((int) $student->total_points) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">No students to rank yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-6">
                <div>
                    <h3 class="font-semibold text-slate-950">Recent exam submissions</h3>
                    <p class="mt-1 text-sm text-slate-500">The latest completed student exams</p>
                </div>
                <a href="{{ route('admin.exam-history.index') }}" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">
                    View all <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 sm:px-6">Student</th>
                            <th scope="col" class="px-5 py-3">Subject</th>
                            <th scope="col" class="px-5 py-3">Correct</th>
                            <th scope="col" class="px-5 py-3">Points</th>
                            <th scope="col" class="px-5 py-3">Finished</th>
                            <th scope="col" class="px-5 py-3 text-right">Review</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentAttempts as $attempt)
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-900 sm:px-6">{{ $attempt->student_name ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-700">{{ $attempt->subject_name }}</td>
                                <td class="px-5 py-4 tabular-nums text-slate-600">{{ (int) $attempt->correct_count }} / {{ count($attempt->questions ?? []) }}</td>
                                <td class="px-5 py-4 font-semibold text-indigo-700">{{ number_format((int) $attempt->points_awarded) }}</td>
                                <td class="px-5 py-4 text-slate-500">{{ $attempt->submitted_at->format('M j, Y · H:i') }}</td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('admin.exam-history.show', $attempt) }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">No completed exams yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection

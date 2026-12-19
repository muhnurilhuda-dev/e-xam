@extends('layouts.portal')

@section('page-title', 'Exam History')

@section('content')
    <section class="space-y-5">
        <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Exam History</h2>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1040px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">Student</th>
                            <th scope="col" class="px-5 py-3">Class</th>
                            <th scope="col" class="px-5 py-3">Subject</th>
                            <th scope="col" class="px-5 py-3">Accuracy</th>
                            <th scope="col" class="px-5 py-3">Points</th>
                            <th scope="col" class="px-5 py-3">Duration</th>
                            <th scope="col" class="px-5 py-3">Finished</th>
                            <th scope="col" class="px-5 py-3 text-right">Review</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($attempts as $attempt)
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $attempt->student_name ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-600">{{ $attempt->class_grade_name ?: '—' }}</td>
                                <td class="px-5 py-4 text-slate-700">{{ $attempt->subject_name }}</td>
                                <td class="px-5 py-4 text-slate-700">
                                    <span class="font-semibold tabular-nums text-slate-900">{{ $attempt->correctAnswerPercentage() }}%</span>
                                    <span class="block text-xs text-slate-500">{{ (int) $attempt->correct_count }} / {{ $attempt->totalQuestionCount() }} correct</span>
                                </td>
                                <td class="px-5 py-4 font-semibold text-indigo-700">{{ number_format($attempt->points_awarded) }}</td>
                                <td class="px-5 py-4 font-mono tabular-nums text-slate-600">{{ $attempt->durationLabel() }}</td>
                                <td class="px-5 py-4 text-slate-500">{{ $attempt->submitted_at->format('M j, Y · H:i') }}</td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('admin.exam-history.show', $attempt) }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-500">No completed exams yet</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($attempts->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $attempts->links() }}</div>
            @endif
        </div>
    </section>
@endsection

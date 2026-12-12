@extends('layouts.portal')

@section('page-title', 'Pending Semesterial Reward Requests')

@section('content')
    <div class="space-y-7">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-amber-700">Needs review</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Pending semester reports</h2>
                <p class="mt-2 text-sm text-slate-600">Review each subject independently. Every accepted subject awards the student 100 points.</p>
            </div>
            <a href="{{ route('admin.rewards.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Back to Rewards
            </a>
        </div>

        @if ($reports->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <i class="fa-solid fa-check text-lg" aria-hidden="true"></i>
                </span>
                <p class="mt-4 font-semibold text-slate-900">No semester reports need review</p>
                <p class="mt-1 text-sm text-slate-500">New reports will appear here.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Student</th>
                                <th scope="col" class="px-5 py-3">Period</th>
                                <th scope="col" class="px-5 py-3">Score type</th>
                                <th scope="col" class="px-5 py-3">Pending subjects</th>
                                <th scope="col" class="px-5 py-3">Submitted</th>
                                <th scope="col" class="px-5 py-3"><span class="sr-only">Review</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($reports as $report)
                                <tr>
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-900">{{ $report->user->name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $report->user->email }}</p>
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-800">{{ $report->period_label }}</td>
                                    <td class="px-5 py-4 text-slate-600">{{ $report->score_type === 'alphabetical' ? 'Alphabetical' : 'Numerical' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ $report->pending_subjects_count }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $report->created_at->format('M j, Y g:i A') }}</td>
                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route('admin.semesterial-reward-requests.show', $report) }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700">
                                            Review
                                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($reports->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4">{{ $reports->links() }}</div>
                @endif
            </div>
        @endif
    </div>
@endsection

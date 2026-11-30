@extends('layouts.portal')

@section('page-title', 'Exam result')

@section('content')
    <section class="mx-auto w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 text-center shadow-sm sm:p-9">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
            <i class="fa-solid fa-check text-xl" aria-hidden="true"></i>
        </span>
        <p class="mt-5 text-sm font-medium text-slate-500">{{ $attempt->subject_name }}</p>
        <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950">Exam complete</h2>

        <div class="mt-7 rounded-2xl bg-slate-50 px-5 py-6">
            <p class="text-5xl font-semibold tracking-tight text-indigo-600">{{ number_format($attempt->points_awarded) }}</p>
            <p class="mt-1 text-sm font-medium text-slate-500">points earned</p>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 text-left">
            <div class="rounded-xl border border-slate-200 p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Correct</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">{{ $attempt->correct_count }} / 5</p>
            </div>
            <div class="rounded-xl border border-slate-200 p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Time</p>
                <p class="mt-1 font-mono text-lg font-semibold tabular-nums text-slate-900">{{ $attempt->durationLabel() }}</p>
            </div>
        </div>

        @if ($attempt->points_awarded > ($attempt->correct_count * 5))
            <p class="mt-4 text-sm font-medium text-emerald-700">Perfect score bonus +5</p>
        @endif

        <div class="mt-7 grid gap-2 sm:grid-cols-2">
            <a href="{{ route('student.subjects.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                Back to subjects
            </a>
            <a href="{{ route('student.history.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-500/10">
                Exam history
            </a>
        </div>
    </section>
@endsection

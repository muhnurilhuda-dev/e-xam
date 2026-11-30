@extends('layouts.portal')

@section('page-title', 'Choose a subject')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-medium text-indigo-600">{{ $classGrade?->school_category }}</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Choose a subject</h2>
            </div>
            <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-600">5 questions · Stopwatch</span>
        </div>

        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </p>
        @endif

        @if (! $classGrade)
            <section class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                <i class="fa-solid fa-user-clock text-2xl text-slate-400" aria-hidden="true"></i>
                <p class="mt-3 font-medium text-slate-800">Your class grade has not been assigned</p>
            </section>
        @elseif ($subjects->isEmpty())
            <section class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
                <i class="fa-solid fa-book-open text-2xl text-slate-400" aria-hidden="true"></i>
                <p class="mt-3 font-medium text-slate-800">No subjects available</p>
            </section>
        @else
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($subjects as $subject)
                    <article class="flex min-h-52 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                            </span>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $pendingAttempts->has($subject->id) || $subject->eligible_question_count >= 5 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $pendingAttempts->has($subject->id) ? 'In progress' : min($subject->eligible_question_count, 5).'/5 ready' }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ $subject->subject_name }}</h3>
                        <div class="mt-auto pt-5">
                            @if ($pendingAttempts->has($subject->id))
                                <a href="{{ route('student.exams.show', $pendingAttempts->get($subject->id)) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                                    Continue exam
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </a>
                            @elseif ($subject->eligible_question_count >= 5)
                                <form method="POST" action="{{ route('student.exams.start', $subject) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                                        Start exam
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @else
                                <button type="button" disabled class="w-full cursor-not-allowed rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-400">
                                    Not available yet
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection

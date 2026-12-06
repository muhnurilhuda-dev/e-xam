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

        @if ($pendingAttempts->isNotEmpty())
            <section aria-labelledby="running-exams-title" class="relative overflow-hidden rounded-3xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-indigo-50 p-5 shadow-sm sm:p-8">
                <div class="pointer-events-none absolute -right-10 -top-14 size-48 rounded-full bg-amber-200/30 blur-3xl"></div>
                <div class="relative">
                    <div class="flex items-start gap-4">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                            <i class="fa-solid fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-amber-700">Unfinished exams</p>
                            <h2 id="running-exams-title" class="mt-1 text-xl font-semibold tracking-tight text-slate-950 sm:text-2xl">
                                {{ $pendingAttempts->count() === 1 && ! $pendingAttempts->first()->timer_started_at ? 'Your exam is ready to open' : ($pendingAttempts->count() === 1 ? 'Your exam is still running' : 'Your exams are unfinished') }}
                            </h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">
                                Open each attempt to start its stopwatch. Once started, it continues while you are away; submit your answers to finish it.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2">
                        @foreach ($pendingAttempts as $runningAttempt)
                            <article
                                x-data="{
                                    startedAt: @js($runningAttempt->timer_started_at?->toIso8601String()),
                                    elapsedSeconds: 0,
                                    intervalId: null,
                                    init() {
                                        if (!this.startedAt) return;

                                        this.startedAt = Date.parse(this.startedAt);
                                        this.updateElapsed();
                                        this.intervalId = window.setInterval(() => this.updateElapsed(), 1000);
                                    },
                                    destroy() {
                                        window.clearInterval(this.intervalId);
                                    },
                                    updateElapsed() {
                                        if (!this.startedAt) return;

                                        this.elapsedSeconds = Math.max(0, Math.floor((Date.now() - this.startedAt) / 1000));
                                    },
                                    get elapsedLabel() {
                                        const hours = Math.floor(this.elapsedSeconds / 3600).toString().padStart(2, '0');
                                        const minutes = Math.floor((this.elapsedSeconds % 3600) / 60).toString().padStart(2, '0');
                                        const seconds = (this.elapsedSeconds % 60).toString().padStart(2, '0');
                                        return hours === '00' ? `${minutes}:${seconds}` : `${hours}:${minutes}:${seconds}`;
                                    },
                                }"
                                class="rounded-2xl border border-white/80 bg-white/90 p-5 shadow-sm backdrop-blur"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-lg font-semibold text-slate-950">{{ $runningAttempt->subject_name }}</h3>
                                        <p class="mt-1 text-sm text-slate-500">{{ $runningAttempt->class_grade_name }}</p>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $runningAttempt->timer_started_at ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800' }}">
                                        @if ($runningAttempt->timer_started_at)
                                            <span class="size-1.5 animate-pulse rounded-full bg-amber-600"></span>
                                            Running
                                        @else
                                            Ready to open
                                        @endif
                                    </span>
                                </div>

                                <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                            {{ $runningAttempt->timer_started_at ? 'Time elapsed' : 'Timer starts on open' }}
                                        </p>
                                        <time class="mt-1 block font-mono text-3xl font-semibold tabular-nums tracking-tight text-indigo-700" aria-live="off" x-text="elapsedLabel">00:00</time>
                                    </div>
                                    <div class="text-right text-xs leading-5 text-slate-500">
                                        <p>{{ count($runningAttempt->questions ?? []) }} questions</p>
                                        <p>{{ $runningAttempt->timer_started_at ? 'Started '.$runningAttempt->timer_started_at->format('M j, g:i A') : 'Not opened yet' }}</p>
                                    </div>
                                </div>

                                <a href="{{ route('student.exams.show', $runningAttempt) }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                                    {{ $runningAttempt->timer_started_at ? 'Return to exam' : 'Open exam' }}
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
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
                                {{ $pendingAttempts->has($subject->id) ? ($pendingAttempts->get($subject->id)->timer_started_at ? 'In progress' : 'Ready to open') : min($subject->eligible_question_count, 5).'/5 ready' }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-lg font-semibold text-slate-900">{{ $subject->subject_name }}</h3>
                        <div class="mt-auto pt-5">
                            @if ($pendingAttempts->has($subject->id))
                                <a href="{{ route('student.exams.show', $pendingAttempts->get($subject->id)) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                                    {{ $pendingAttempts->get($subject->id)->timer_started_at ? 'Continue exam' : 'Open exam' }}
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </a>
                            @elseif ($subject->eligible_question_count >= 5)
                                <form
                                    x-data="{
                                        starting: false,
                                        async confirmStart() {
                                            if (this.starting) return;

                                            await window.Swal.fire({
                                                icon: 'warning',
                                                iconColor: '#d97706',
                                                title: 'Start this exam?',
                                                text: 'Five eligible questions are selected at random. The seven-day question cooldown begins immediately, and the stopwatch starts when the exam page opens. If you leave or sign out after opening it, the attempt keeps running; submit your answers to end it.',
                                                showCancelButton: true,
                                                showLoaderOnConfirm: true,
                                                allowOutsideClick: () => !window.Swal.isLoading(),
                                                allowEscapeKey: () => !window.Swal.isLoading(),
                                                confirmButtonText: 'Start exam',
                                                cancelButtonText: 'Not now',
                                                buttonsStyling: false,
                                                customClass: {
                                                    popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                                                    title: 'text-slate-900',
                                                    htmlContainer: 'text-slate-600',
                                                    confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                                                    cancelButton: 'rounded-xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-slate-500/10',
                                                    actions: 'gap-3',
                                                },
                                                preConfirm: () => window.withModalButtonLoading('Starting…', () => {
                                                    this.starting = true;
                                                    this.$refs.startForm.submit();

                                                    return new Promise(() => {});
                                                }),
                                            });
                                        },
                                    }"
                                    x-ref="startForm"
                                    method="POST"
                                    action="{{ route('student.exams.start', $subject) }}"
                                    @submit.prevent="confirmStart()"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        :disabled="starting"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 active:scale-[0.99] focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-wait disabled:opacity-70"
                                    >
                                        <i x-show="starting" style="display: none" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                        <span x-text="starting ? 'Starting…' : 'Start exam'">Start exam</span>
                                        <i x-show="!starting" class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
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

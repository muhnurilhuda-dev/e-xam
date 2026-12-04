@extends('layouts.portal')

@section('page-title', $attempt->subject_name)

@section('content')
    <div
        x-data="{
            startedAt: Date.parse(@js($attempt->started_at->toIso8601String())),
            questionIds: @js(array_column($questions, 'question_id')),
            answers: @js(old('answers', [])),
            currentIndex: 0,
            elapsedSeconds: 0,
            intervalId: null,
            isSubmitting: false,
            backWarningOpen: false,
            allowBackNavigation: false,
            popStateHandler: null,
            init() {
                this.updateElapsed();
                this.intervalId = window.setInterval(() => this.updateElapsed(), 1000);
                this.installBackNavigationGuard();
            },
            destroy() {
                window.clearInterval(this.intervalId);
                window.removeEventListener('popstate', this.popStateHandler);
            },
            updateElapsed() {
                this.elapsedSeconds = Math.max(0, Math.floor((Date.now() - this.startedAt) / 1000));
            },
            get elapsedLabel() {
                const hours = Math.floor(this.elapsedSeconds / 3600).toString().padStart(2, '0');
                const minutes = Math.floor((this.elapsedSeconds % 3600) / 60).toString().padStart(2, '0');
                const seconds = (this.elapsedSeconds % 60).toString().padStart(2, '0');
                return hours === '00' ? `${minutes}:${seconds}` : `${hours}:${minutes}:${seconds}`;
            },
            get answeredCount() {
                return this.questionIds.filter((questionId) => Boolean(this.answers[questionId])).length;
            },
            installBackNavigationGuard() {
                const guardState = { examNavigationGuard: true };
                window.history.pushState(guardState, '', window.location.href);
                this.popStateHandler = () => {
                    if (this.allowBackNavigation) return;

                    window.history.pushState(guardState, '', window.location.href);

                    if (!this.backWarningOpen) {
                        this.confirmLeave();
                    }
                };
                window.addEventListener('popstate', this.popStateHandler);
            },
            async confirmLeave(destination = null) {
                if (this.backWarningOpen) return;

                this.backWarningOpen = true;
                const confirmation = await window.Swal.fire({
                    icon: 'warning',
                    iconColor: '#d97706',
                    title: 'Leaving an active exam?',
                    text: 'The exam keeps running even if you go back or sign out. The stopwatch continues. Submit your answers to stop this attempt.',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Stay in exam',
                    denyButtonText: 'Submit exam',
                    cancelButtonText: 'Leave running',
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                        title: 'text-slate-900',
                        htmlContainer: 'text-slate-600',
                        confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                        denyButton: 'rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-500/20',
                        cancelButton: 'rounded-xl bg-rose-50 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-4 focus:ring-rose-500/15',
                        actions: 'gap-3',
                    },
                });
                this.backWarningOpen = false;

                if (confirmation.isDenied) {
                    await this.confirmSubmit();

                    return;
                }

                if (confirmation.dismiss === window.Swal.DismissReason.cancel) {
                    if (destination) {
                        window.location.assign(destination);

                        return;
                    }

                    this.allowBackNavigation = true;
                    window.history.go(-2);
                }
            },
            async confirmSubmit() {
                if (this.isSubmitting) return;

                if (this.answeredCount !== this.questionIds.length) {
                    const firstUnanswered = this.questionIds.findIndex((questionId) => !this.answers[questionId]);
                    const missingCount = this.questionIds.length - this.answeredCount;

                    await window.Swal.fire({
                        icon: 'info',
                        iconColor: '#4f46e5',
                        title: 'Review your answers',
                        text: `${missingCount} ${missingCount === 1 ? 'question is' : 'questions are'} still unanswered.`,
                        confirmButtonText: 'Review questions',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                            title: 'text-slate-900',
                            htmlContainer: 'text-slate-600',
                            confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                        },
                    });

                    this.currentIndex = firstUnanswered;
                    this.$nextTick(() => {
                        document.getElementById(`question-${firstUnanswered}`)?.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start',
                        });
                    });

                    return;
                }

                const confirmation = await window.Swal.fire({
                    icon: 'question',
                    iconColor: '#4f46e5',
                    title: 'Submit your exam?',
                    text: 'Your answers will be scored as soon as you submit.',
                    showCancelButton: true,
                    confirmButtonText: 'Submit exam',
                    cancelButtonText: 'Keep reviewing',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                        title: 'text-slate-900',
                        htmlContainer: 'text-slate-600',
                        confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                        cancelButton: 'rounded-xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-slate-500/10',
                        actions: 'gap-3',
                    },
                });

                if (confirmation.isConfirmed) {
                    this.isSubmitting = true;
                    this.$refs.examForm.submit();
                }
            },
        }"
        class="mx-auto max-w-7xl"
    >
        @if ($errors->any())
            <p role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </p>
        @endif

        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('student.subjects.index') }}"
                @click.prevent="confirmLeave($el.href)"
                class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-white hover:text-indigo-700"
            >
                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                All subjects
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700">
                <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                {{ count($questions) }} questions · one at a time
            </span>
        </div>

        <form
            x-ref="examForm"
            method="POST"
            action="{{ route('student.exams.submit', $attempt) }}"
            @submit.prevent="confirmSubmit()"
        >
            @csrf

            <div class="grid items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)]">
                <aside class="space-y-4 lg:sticky lg:top-24">
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400">Subject</p>
                        <h2 class="mt-2 text-lg font-semibold leading-snug text-slate-950">{{ $attempt->subject_name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $attempt->class_grade_name }}</p>
                    </section>

                    <section class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-700">Stopwatch</p>
                            <i class="fa-regular fa-clock text-indigo-500" aria-hidden="true"></i>
                        </div>
                        <time class="mt-2 block font-mono text-3xl font-semibold tabular-nums tracking-tight text-slate-950" aria-live="off" x-text="elapsedLabel">00:00</time>
                        <p class="mt-1 text-xs text-slate-500">Time elapsed</p>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-sm font-semibold text-slate-900">Questions</h2>
                            <span class="text-xs font-medium text-slate-500">
                                <span x-text="answeredCount">0</span>/{{ count($questions) }} answered
                            </span>
                        </div>

                        <nav aria-label="Question navigation" class="mt-4 grid grid-cols-5 gap-2">
                            @foreach ($questions as $index => $question)
                                <button
                                    type="button"
                                    aria-label="Go to question {{ $index + 1 }}"
                                    :aria-current="currentIndex === {{ $index }} ? 'step' : null"
                                    @click="currentIndex = {{ $index }}"
                                    :class="currentIndex === {{ $index }}
                                        ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm'
                                        : (answers['{{ $question['question_id'] }}']
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:border-emerald-300'
                                            : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:text-indigo-700')"
                                    class="flex aspect-square items-center justify-center rounded-xl border text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-indigo-500/15"
                                >
                                    {{ $index + 1 }}
                                </button>
                            @endforeach
                        </nav>

                        <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-4 text-[11px] font-medium text-slate-500">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2 rounded-full bg-indigo-600"></span>
                                Current
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2 rounded-full bg-emerald-500"></span>
                                Answered
                            </span>
                        </div>
                    </section>
                </aside>

                <section class="min-w-0">
                    @foreach ($questions as $index => $question)
                        <fieldset
                            id="question-{{ $index }}"
                            x-show="currentIndex === {{ $index }}"
                            x-cloak
                            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8"
                        >
                            <legend class="sr-only">Question {{ $index + 1 }} of {{ count($questions) }}</legend>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Question {{ $index + 1 }}</p>
                                    @if ($question['topic'])
                                        <p class="mt-1 text-sm text-slate-500">{{ $question['topic'] }}</p>
                                    @endif
                                </div>
                                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                                    {{ $index + 1 }} of {{ count($questions) }}
                                </span>
                            </div>

                            <div class="py-6 sm:py-8">
                                <h2 class="whitespace-pre-line text-lg font-semibold leading-8 text-slate-950 sm:text-xl">{{ $question['question'] }}</h2>
                                @if ($question['image_url'])
                                    <img
                                        src="{{ $question['image_url'] }}"
                                        alt="Question image"
                                        class="mt-5 max-h-80 max-w-full rounded-2xl border border-slate-200 object-contain"
                                    >
                                @endif

                                <div class="mt-6 grid gap-3">
                                    @foreach ($question['answer_options'] as $letter => $option)
                                        <label class="group flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/40 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                            <input
                                                type="radio"
                                                name="answers[{{ $question['question_id'] }}]"
                                                value="{{ $letter }}"
                                                x-model="answers['{{ $question['question_id'] }}']"
                                                class="mt-1 size-4 shrink-0 border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            >
                                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-600 transition group-has-[:checked]:bg-indigo-600 group-has-[:checked]:text-white">{{ $letter }}</span>
                                            <span class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ $option }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                                <button
                                    type="button"
                                    @click="currentIndex = Math.max(0, currentIndex - 1)"
                                    :disabled="currentIndex === 0"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                >
                                    <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                    Previous
                                </button>

                                <div class="flex flex-col gap-3 sm:flex-row">
                                    <button
                                        type="submit"
                                        :disabled="isSubmitting"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-wait disabled:opacity-70"
                                    >
                                        <i x-show="isSubmitting" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                        <span x-text="isSubmitting ? 'Submitting…' : 'Submit exam'">Submit exam</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="currentIndex = Math.min({{ count($questions) - 1 }}, currentIndex + 1)"
                                        :disabled="currentIndex === {{ count($questions) - 1 }}"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-slate-500/15 disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        Next
                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </fieldset>
                    @endforeach
                </section>
            </div>
        </form>
    </div>
@endsection

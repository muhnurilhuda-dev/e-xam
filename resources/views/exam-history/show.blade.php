@extends('layouts.portal')

@section('page-title', 'Exam Review')

@section('content')
    <div
        x-data="{
            currentIndex: 0,
            imagePreview: null,
            imagePreviewTrigger: null,
            openImagePreview(button, questionNumber) {
                this.imagePreviewTrigger = button;
                this.imagePreview = {
                    src: button.dataset.imageSrc,
                    questionNumber,
                };
                this.$nextTick(() => this.$refs.imagePreviewClose.focus());
            },
            closeImagePreview() {
                const trigger = this.imagePreviewTrigger;
                this.imagePreview = null;
                this.imagePreviewTrigger = null;

                if (trigger) {
                    this.$nextTick(() => trigger.focus());
                }
            },
        }"
        @keydown.escape.window="closeImagePreview()"
        class="mx-auto max-w-7xl"
    >
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $historyUrl }}" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-white hover:text-indigo-700">
                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                Exam history
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                Exam review
            </span>
        </div>

        <section class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Subject</p>
                <p class="mt-1 font-semibold text-slate-900">{{ $attempt->subject_name }}</p>
            </div>
            @if ($showStudent)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Student</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $attempt->student_name ?: '—' }}</p>
                </div>
            @endif
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Score</p>
                <p class="mt-1 font-semibold text-indigo-700">{{ number_format($attempt->points_awarded) }} points</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Duration</p>
                <p class="mt-1 font-mono font-semibold tabular-nums text-slate-900">{{ $attempt->durationLabel() }}</p>
            </div>
        </section>

        @if (count($evidenceImages) > 0)
            <section class="mb-5 rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-950">Submitted evidence</h2>
                        <p class="mt-1 text-sm text-slate-500">Images attached to this exam submission.</p>
                    </div>
                    <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                        {{ count($evidenceImages) }} {{ count($evidenceImages) === 1 ? 'image' : 'images' }}
                    </span>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($evidenceImages as $index => $imageUrl)
                        <a
                            href="{{ $imageUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Open evidence image {{ $index + 1 }}"
                            class="group overflow-hidden rounded-xl border border-slate-200 bg-slate-50 transition hover:border-indigo-300 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
                        >
                            <img
                                src="{{ $imageUrl }}"
                                alt="Evidence image {{ $index + 1 }}"
                                class="aspect-square w-full object-contain p-2"
                            >
                            <span class="flex items-center justify-between gap-2 border-t border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 group-hover:text-indigo-700">
                                Evidence {{ $index + 1 }}
                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)]">
            <aside class="space-y-4 lg:sticky lg:top-24">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-sm font-semibold text-slate-900">Questions</h2>
                        <span class="text-xs font-medium text-slate-500">{{ count($reviewQuestions) }} total</span>
                    </div>

                    <nav aria-label="Question navigation" class="mt-4 grid grid-cols-5 gap-2">
                        @foreach ($reviewQuestions as $index => $question)
                            <button
                                type="button"
                                aria-label="Review question {{ $index + 1 }}"
                                :aria-current="currentIndex === {{ $index }} ? 'step' : null"
                                @click="currentIndex = {{ $index }}"
                                :class="currentIndex === {{ $index }}
                                    ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm'
                                    : '{{ $question['is_correct'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:border-emerald-300' : 'border-rose-200 bg-rose-50 text-rose-700 hover:border-rose-300' }}'"
                                class="flex aspect-square items-center justify-center rounded-xl border text-sm font-semibold transition focus:outline-none focus:ring-4 focus:ring-indigo-500/15"
                            >
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </nav>

                    <div class="mt-4 flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-4 text-[11px] font-medium text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-emerald-500"></span>
                            Correct
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-rose-500"></span>
                            Incorrect
                        </span>
                    </div>
                </section>
            </aside>

            <section class="min-w-0">
                @foreach ($reviewQuestions as $index => $question)
                    <article
                        id="review-question-{{ $index }}"
                        x-show="currentIndex === {{ $index }}"
                        x-cloak
                        class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-5">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Question {{ $index + 1 }}</p>
                                @if ($question['topic'])
                                    <p class="mt-1 text-sm text-slate-500">{{ $question['topic'] }}</p>
                                @endif
                            </div>
                            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold {{ $question['is_correct'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                <i class="fa-solid {{ $question['is_correct'] ? 'fa-circle-check' : 'fa-circle-xmark' }}" aria-hidden="true"></i>
                                {{ $question['is_correct'] ? 'Correct' : 'Incorrect' }}
                            </span>
                        </div>

                        <div class="py-6 sm:py-8">
                            <h2 class="whitespace-pre-line text-lg font-semibold leading-8 text-slate-950 sm:text-xl">{{ $question['question'] }}</h2>

                            @if ($question['image_url'])
                                <button
                                    type="button"
                                    data-image-src="{{ $question['image_url'] }}"
                                    aria-label="Preview image for question {{ $index + 1 }}"
                                    @click="openImagePreview($el, {{ $index + 1 }})"
                                    class="group mt-5 block overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 text-left focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
                                >
                                    <img
                                        src="{{ $question['image_url'] }}"
                                        alt="Image for question {{ $index + 1 }}"
                                        class="max-h-72 max-w-full object-contain transition duration-300 group-hover:scale-[1.02]"
                                    >
                                    <span class="flex items-center gap-2 border-t border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-indigo-700">
                                        <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                                        View image
                                    </span>
                                </button>
                            @endif

                            <div class="mt-6 grid gap-3">
                                @foreach ($question['answer_options'] as $letter => $option)
                                    @php
                                        $isCorrectOption = $letter === $question['correct_key'];
                                        $isStudentOption = $letter === $question['student_key'];
                                    @endphp
                                    <div class="flex items-start gap-3 rounded-2xl border p-4 {{ $isCorrectOption ? 'border-emerald-300 bg-emerald-50/70' : ($isStudentOption ? 'border-rose-300 bg-rose-50/70' : 'border-slate-200 bg-white') }}">
                                        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold {{ $isCorrectOption ? 'bg-emerald-600 text-white' : ($isStudentOption ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600') }}">{{ $letter }}</span>
                                        <span class="whitespace-pre-line flex-1 text-sm leading-6 text-slate-700">{{ $option }}</span>
                                        @if ($isStudentOption)
                                            <span class="shrink-0 text-[11px] font-semibold {{ $isCorrectOption ? 'text-emerald-700' : 'text-rose-700' }}">Your answer</span>
                                        @endif
                                        @if ($isCorrectOption)
                                            <span class="shrink-0 text-[11px] font-semibold text-emerald-700">Correct answer</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="space-y-4 border-t border-slate-100 pt-5">
                            @if ($question['explanation_unavailable'])
                                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                    Explanation is unavailable for this history entry.
                                </div>
                            @elseif ($question['short_explanation'])
                                <div>
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Explanation</h3>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $question['short_explanation'] }}</p>
                                </div>
                            @endif
                            @if ($question['notes'])
                                <div class="rounded-xl bg-slate-50 px-4 py-3">
                                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Notes</h3>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $question['notes'] }}</p>
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 flex items-center justify-between gap-3 border-t border-slate-100 pt-5">
                            <button
                                type="button"
                                @click="currentIndex = Math.max(0, currentIndex - 1)"
                                :disabled="currentIndex === 0"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <i class="fa-solid fa-arrow-left text-xs" aria-hidden="true"></i>
                                Previous
                            </button>
                            <span class="text-xs font-medium text-slate-500">{{ $index + 1 }} of {{ count($reviewQuestions) }}</span>
                            <button
                                type="button"
                                @click="currentIndex = Math.min({{ count($reviewQuestions) - 1 }}, currentIndex + 1)"
                                :disabled="currentIndex === {{ count($reviewQuestions) - 1 }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Next
                                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                            </button>
                        </div>
                    </article>
                @endforeach
            </section>
        </div>

        <div
            x-cloak
            x-show="imagePreview"
            x-transition.opacity.duration.200ms
            @click.self="closeImagePreview()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm sm:p-8"
            role="dialog"
            aria-modal="true"
            aria-label="Question image preview"
        >
            <div
                x-show="imagePreview"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                x-transition:leave-end="translate-y-3 scale-95 opacity-0"
                class="relative flex max-h-full w-full max-w-5xl flex-col overflow-hidden rounded-3xl border border-white/15 bg-slate-900 shadow-2xl"
            >
                <div class="flex items-center justify-between gap-4 border-b border-white/10 px-5 py-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-300">Image preview</p>
                        <p class="mt-1 text-sm font-medium text-white" x-text="imagePreview ? `Question ${imagePreview.questionNumber}` : ''"></p>
                    </div>
                    <button
                        type="button"
                        x-ref="imagePreviewClose"
                        @click="closeImagePreview()"
                        aria-label="Close image preview"
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="flex min-h-0 flex-1 items-center justify-center overflow-auto p-4 sm:p-8">
                    <img
                        :src="imagePreview?.src"
                        :alt="imagePreview ? `Question ${imagePreview.questionNumber} image` : ''"
                        class="max-h-[75vh] max-w-full rounded-xl object-contain"
                    >
                </div>
            </div>
        </div>
    </div>
@endsection

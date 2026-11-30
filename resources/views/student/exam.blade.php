@extends('layouts.portal')

@section('page-title', $attempt->subject_name)

@section('content')
    <div
        x-data="{
            startedAt: Date.parse(@js($attempt->started_at->toIso8601String())),
            elapsedSeconds: 0,
            intervalId: null,
            init() {
                this.updateElapsed();
                this.intervalId = window.setInterval(() => this.updateElapsed(), 1000);
            },
            destroy() {
                window.clearInterval(this.intervalId);
            },
            updateElapsed() {
                this.elapsedSeconds = Math.max(0, Math.floor((Date.now() - this.startedAt) / 1000));
            },
            get elapsedLabel() {
                const minutes = Math.floor(this.elapsedSeconds / 60).toString().padStart(2, '0');
                const seconds = (this.elapsedSeconds % 60).toString().padStart(2, '0');
                return `${minutes}:${seconds}`;
            },
        }"
        class="mx-auto max-w-4xl space-y-5"
    >
        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </p>
        @endif

        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold text-slate-950 sm:text-2xl">Exam</h2>
                <p class="mt-1 text-sm text-slate-500">Choose one answer for each question.</p>
            </div>
            <div class="flex shrink-0 items-center gap-2 rounded-xl border border-indigo-100 bg-indigo-50 px-3 py-2 text-indigo-700" aria-live="off">
                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                <time class="font-mono text-sm font-semibold tabular-nums" x-text="elapsedLabel">00:00</time>
            </div>
        </div>

        <form method="POST" action="{{ route('student.exams.submit', $attempt) }}" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            <div class="space-y-4">
                @foreach ($questions as $index => $question)
                    <fieldset class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <legend class="sr-only">Question {{ $index + 1 }}</legend>
                        <div class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-sm font-semibold text-indigo-700">{{ $index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                @if ($question['topic'])
                                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $question['topic'] }}</p>
                                @endif
                                <h3 class="mt-1 whitespace-pre-line font-medium leading-7 text-slate-900">{{ $question['question'] }}</h3>
                                @if ($question['image_path'])
                                    <img
                                        src="{{ '/storage/'.ltrim($question['image_path'], '/') }}"
                                        alt="Question image"
                                        class="mt-4 max-h-72 max-w-full rounded-xl border border-slate-200 object-contain"
                                    >
                                @endif
                            </div>
                        </div>

                        <div class="mt-5 grid gap-2 sm:grid-cols-2">
                            @foreach ($question['answer_options'] as $letter => $option)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-indigo-300 hover:bg-indigo-50/50 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                    <input
                                        type="radio"
                                        name="answers[{{ $question['question_id'] }}]"
                                        value="{{ $letter }}"
                                        required
                                        class="mt-0.5 size-4 shrink-0 border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                    >
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-slate-100 text-xs font-semibold text-slate-600">{{ $letter }}</span>
                                    <span class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>

            <div class="mt-5 flex justify-end">
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-wait disabled:opacity-70"
                >
                    <i x-show="submitting" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                    <span x-text="submitting ? 'Submitting…' : 'Submit answers'">Submit answers</span>
                </button>
            </div>
        </form>
    </div>
@endsection

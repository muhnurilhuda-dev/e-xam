@extends('layouts.portal')

@section('page-title', $attempt->subject_name)

@section('content')
    <div
        x-data="{
            startedAt: Date.parse(@js($attempt->timer_started_at->toIso8601String())),
            questionIds: @js(array_column($questions, 'question_id')),
            answers: @js(old('answers', $answers)),
            answerSaveUrl: @js(route('student.exams.answers.save', $attempt)),
            csrfToken: @js(csrf_token()),
            evidenceFiles: [],
            pendingDraftAnswers: {},
            draftSaveRunning: false,
            draftSaveStatus: 'saved',
            draftSaveMessage: '',
            imagePreview: null,
            imagePreviewTrigger: null,
            imagePreviewTitle: 'Evidence preview',
            nextEvidenceId: 1,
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
                this.evidenceFiles.forEach((image) => URL.revokeObjectURL(image.previewUrl));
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
            get draftSaveLabel() {
                if (this.draftSaveStatus === 'saving') return 'Saving answers…';
                if (this.draftSaveStatus === 'failed') return this.draftSaveMessage;
                return this.answeredCount > 0 ? 'Answers saved' : 'Answers save automatically';
            },
            saveDraftAnswer(questionId, answer) {
                this.answers[questionId] = answer;
                this.pendingDraftAnswers[questionId] = answer;
                this.draftSaveStatus = 'saving';
                this.draftSaveMessage = '';
                this.processDraftAnswers();
            },
            async retryDraftAnswers() {
                if (this.draftSaveRunning) return;

                this.draftSaveStatus = 'saving';
                this.draftSaveMessage = '';
                await this.processDraftAnswers();
            },
            async processDraftAnswers() {
                if (this.draftSaveRunning) return;

                this.draftSaveRunning = true;

                try {
                    while (Object.keys(this.pendingDraftAnswers).length > 0) {
                        const [questionId, answer] = Object.entries(this.pendingDraftAnswers)[0];

                        try {
                            const response = await fetch(this.answerSaveUrl, {
                                method: 'PUT',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                },
                                body: JSON.stringify({ question_id: questionId, answer }),
                                keepalive: true,
                            });

                            if (!response.ok) throw new Error('The answer could not be saved.');

                            if (this.pendingDraftAnswers[questionId] === answer) {
                                delete this.pendingDraftAnswers[questionId];
                            }
                        } catch {
                            this.draftSaveStatus = 'failed';
                            this.draftSaveMessage = 'Autosave failed. Check your connection and retry.';

                            return;
                        }
                    }

                    this.draftSaveStatus = 'saved';
                    this.draftSaveMessage = '';
                } finally {
                    this.draftSaveRunning = false;
                }
            },
            evidenceFileKey(file) {
                return `${file.name}:${file.size}:${file.lastModified}`;
            },
            addEvidenceFiles(event) {
                const imagesByKey = new Map(
                    this.evidenceFiles.map((image) => [this.evidenceFileKey(image.file), image]),
                );
                const newFiles = Array.from(event.target.files).filter((file) => (
                    !imagesByKey.has(this.evidenceFileKey(file))
                ));

                if (imagesByKey.size + newFiles.length > 5) {
                    this.syncEvidenceInput();
                    window.Swal.fire({
                        icon: 'warning',
                        title: 'Maximum images reached',
                        text: 'You can attach up to five evidence images.',
                        confirmButtonText: 'Got it',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                            title: 'text-slate-900',
                            htmlContainer: 'text-slate-600',
                            confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                        },
                    });

                    return;
                }

                newFiles.forEach((file) => {
                    const image = {
                        id: this.nextEvidenceId++,
                        file,
                        previewUrl: URL.createObjectURL(file),
                    };
                    imagesByKey.set(this.evidenceFileKey(file), image);
                });

                this.evidenceFiles = Array.from(imagesByKey.values());
                this.syncEvidenceInput();
            },
            syncEvidenceInput() {
                const transfer = new DataTransfer();
                this.evidenceFiles.forEach((image) => transfer.items.add(image.file));
                this.$refs.evidenceInput.files = transfer.files;
            },
            removeEvidenceFile(id) {
                const image = this.evidenceFiles.find((selectedImage) => selectedImage.id === id);

                if (!image) return;

                if (this.imagePreview?.id === id) {
                    this.closeImagePreview();
                }

                URL.revokeObjectURL(image.previewUrl);
                this.evidenceFiles = this.evidenceFiles.filter((selectedImage) => selectedImage.id !== id);
                this.syncEvidenceInput();
            },
            openImagePreview(image, trigger, title = 'Evidence preview') {
                this.imagePreviewTrigger = trigger;
                this.imagePreviewTitle = title;
                this.imagePreview = image;
                this.$nextTick(() => this.$refs.imagePreviewClose.focus());
            },
            closeImagePreview() {
                const trigger = this.imagePreviewTrigger;
                this.imagePreview = null;
                this.imagePreviewTrigger = null;
                this.imagePreviewTitle = 'Evidence preview';

                if (trigger) {
                    this.$nextTick(() => {
                        if (trigger.isConnected) trigger.focus();
                    });
                }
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

                const evidenceFiles = Array.from(this.$refs.evidenceInput.files);

                if (evidenceFiles.length === 0) {
                    await window.Swal.fire({
                        icon: 'warning',
                        title: 'Evidence required',
                        text: 'Upload at least one evidence image before submitting your exam.',
                        confirmButtonText: 'Choose evidence',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                            title: 'text-slate-900',
                            htmlContainer: 'text-slate-600',
                            confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                        },
                    });

                    this.$refs.evidenceInput.focus();

                    return;
                }

                if (evidenceFiles.length > 5 || evidenceFiles.some((file) => file.size > 5 * 1024 * 1024)) {
                    await window.Swal.fire({
                        icon: 'warning',
                        title: 'Check your evidence images',
                        text: 'Choose up to five images, each no larger than 5 MB.',
                        confirmButtonText: 'Review images',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-3xl border border-slate-100 shadow-2xl',
                            title: 'text-slate-900',
                            htmlContainer: 'text-slate-600',
                            confirmButton: 'rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20',
                        },
                    });

                    this.$refs.evidenceInput.focus();

                    return;
                }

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

                await window.Swal.fire({
                    icon: 'question',
                    iconColor: '#4f46e5',
                    title: 'Submit your exam?',
                    text: 'Your answers will be scored as soon as you submit.',
                    showCancelButton: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !window.Swal.isLoading(),
                    allowEscapeKey: () => !window.Swal.isLoading(),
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
                    preConfirm: () => window.withModalButtonLoading('Submitting…', () => {
                        this.isSubmitting = true;
                        this.$refs.examForm.submit();

                        return new Promise(() => {});
                    }),
                });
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
            <div
                role="status"
                aria-live="polite"
                class="inline-flex max-w-full items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold"
                :class="draftSaveStatus === 'failed'
                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                    : (draftSaveStatus === 'saving'
                        ? 'border-indigo-100 bg-indigo-50 text-indigo-700'
                        : 'border-emerald-100 bg-emerald-50 text-emerald-700')"
            >
                <i x-cloak x-show="draftSaveStatus === 'saving'" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                <i x-cloak x-show="draftSaveStatus === 'saved'" class="fa-solid fa-check" aria-hidden="true"></i>
                <i x-cloak x-show="draftSaveStatus === 'failed'" class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span class="min-w-0 truncate" x-text="draftSaveLabel">Answers save automatically</span>
                <button
                    type="button"
                    x-cloak
                    x-show="draftSaveStatus === 'failed'"
                    @click="retryDraftAnswers()"
                    class="shrink-0 underline underline-offset-2 focus:outline-none focus:ring-2 focus:ring-rose-500/30"
                >
                    Retry
                </button>
            </div>
        </div>

        <form
            x-ref="examForm"
            method="POST"
            enctype="multipart/form-data"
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

                    <section class="rounded-2xl border border-indigo-100 bg-white p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">
                                    Evidence <span class="text-rose-600" aria-hidden="true">*</span>
                                </h2>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Attach 1–5 images, up to 5 MB each.</p>
                            </div>
                            <span aria-live="polite" class="shrink-0 rounded-full bg-indigo-50 px-2 py-1 text-[11px] font-semibold text-indigo-700" x-text="`${evidenceFiles.length}/5`">0/5</span>
                        </div>
                        <p class="mt-1 text-xs leading-5 text-slate-500">JPG, PNG, GIF, or WebP. 5 MB maximum each.</p>

                        <label for="exam-evidence" class="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50/50 hover:text-indigo-700">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-cloud-arrow-up text-indigo-600" aria-hidden="true"></i>
                                Choose images
                            </span>
                            <input
                                id="exam-evidence"
                                x-ref="evidenceInput"
                                type="file"
                                name="evidence[]"
                                accept=".jpg,.jpeg,.png,.gif,.webp,image/jpeg,image/png,image/gif,image/webp"
                                multiple
                                aria-required="true"
                                @change="addEvidenceFiles($event)"
                                class="sr-only"
                            >
                        </label>

                        <div x-show="evidenceFiles.length > 0" class="mt-3" x-cloak>
                            <div class="grid grid-cols-3 gap-2">
                                <template x-for="image in evidenceFiles" :key="image.id">
                                    <div class="group relative aspect-square overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                        <button
                                            type="button"
                                            @click="openImagePreview(image, $el)"
                                            :aria-label="`Preview ${image.file.name}`"
                                            class="block size-full focus:outline-none focus:ring-4 focus:ring-inset focus:ring-indigo-500/40"
                                        >
                                            <img
                                                :src="image.previewUrl"
                                                :alt="image.file.name"
                                                class="size-full object-cover transition duration-200 group-hover:scale-105"
                                            >
                                        </button>
                                        <button
                                            type="button"
                                            @click.stop="removeEvidenceFile(image.id)"
                                            :aria-label="`Remove ${image.file.name}`"
                                            class="absolute right-1 top-1 flex size-7 items-center justify-center rounded-full bg-slate-950/75 text-white shadow-sm transition hover:bg-rose-600 focus:outline-none focus:ring-2 focus:ring-white"
                                        >
                                            <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <p class="mt-2 text-[11px] leading-4 text-slate-500">Select a thumbnail to preview it. Use × to remove it.</p>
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
                                    <button
                                        type="button"
                                        data-preview-url="{{ $question['image_url'] }}"
                                        @click="openImagePreview({ file: { name: 'Question image' }, previewUrl: $el.dataset.previewUrl }, $el, 'Question preview')"
                                        aria-label="Preview question image"
                                        class="mt-5 inline-flex max-w-full rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/30"
                                    >
                                        <img
                                            src="{{ $question['image_url'] }}"
                                            alt="Question image"
                                            class="max-h-80 max-w-full rounded-2xl border border-slate-200 object-contain"
                                        >
                                    </button>
                                @endif

                                <div class="mt-6 grid gap-3">
                                    @foreach ($question['answer_options'] as $letter => $option)
                                        <label class="group flex cursor-pointer items-start gap-3 rounded-2xl border border-slate-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50/40 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50">
                                            <input
                                                type="radio"
                                                name="answers[{{ $question['question_id'] }}]"
                                                value="{{ $letter }}"
                                                x-model="answers['{{ $question['question_id'] }}']"
                                                @change="saveDraftAnswer('{{ $question['question_id'] }}', $event.target.value)"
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

        <div
            x-cloak
            x-show="imagePreview"
            x-transition.opacity.duration.200ms
            @click.self="closeImagePreview()"
            @keydown.escape.window="closeImagePreview()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm sm:p-8"
            role="dialog"
            aria-modal="true"
            aria-labelledby="image-preview-title"
        >
            <div
                x-show="imagePreview"
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="translate-y-3 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                x-transition:leave-end="translate-y-3 scale-95 opacity-0"
                class="relative flex max-h-full w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-white/15 bg-slate-900 shadow-2xl"
            >
                <div class="flex items-center justify-between gap-4 border-b border-white/10 px-4 py-3 sm:px-5">
                    <div class="min-w-0">
                        <p id="image-preview-title" class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-300" x-text="imagePreviewTitle">Evidence preview</p>
                        <p class="mt-1 truncate text-sm font-medium text-white" x-text="imagePreview?.file.name"></p>
                    </div>
                    <button
                        type="button"
                        x-ref="imagePreviewClose"
                        @click="closeImagePreview()"
                        aria-label="Close image preview"
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus:ring-4 focus:ring-white/20"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="flex min-h-0 flex-1 items-center justify-center overflow-auto bg-black/20 p-3 sm:p-6">
                    <img
                        :src="imagePreview?.previewUrl"
                        :alt="imagePreview ? `Preview of ${imagePreview.file.name}` : ''"
                        class="max-h-[75vh] max-w-full rounded-lg object-contain"
                    >
                </div>
            </div>
        </div>
    </div>
@endsection

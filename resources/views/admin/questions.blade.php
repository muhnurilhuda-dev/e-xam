<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Questions | {{ config('app.name', 'E-XAM') }}</title>

        <style>
            [x-cloak] {
                display: none !important;
            }

            @keyframes import-progress-indeterminate {
                from {
                    transform: translateX(-100%);
                }

                to {
                    transform: translateX(300%);
                }
            }

            .import-progress-indeterminate {
                animation: import-progress-indeterminate 1.2s ease-in-out infinite;
            }

            @media (prefers-reduced-motion: reduce) {
                .import-progress-indeterminate {
                    animation: none;
                }
            }
        </style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        x-data="{
            sidebarOpen: false,
            isLoggingOut: false,
            imagePreview: null,
            imagePreviewTrigger: null,
            openImagePreview(button) {
                this.imagePreviewTrigger = button;
                this.imagePreview = {
                    src: button.dataset.imageSrc,
                    question: button.dataset.imageAlt,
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
        @keydown.escape.window="sidebarOpen = false; closeImagePreview()"
        :class="imagePreview ? 'overflow-hidden' : ''"
        class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased"
    >
        <div class="min-h-screen lg:flex">
            <button
                type="button"
                aria-label="Close navigation"
                @click="sidebarOpen = false"
                class="pointer-events-none fixed inset-0 z-30 bg-slate-950/40 opacity-0 transition-opacity duration-200 lg:hidden"
                :class="sidebarOpen ? '!pointer-events-auto !opacity-100' : ''"
            ></button>

            <aside
                id="admin-sidebar"
                class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-800 bg-slate-950 text-slate-300 transition-transform duration-200 ease-out lg:static lg:translate-x-0"
                :class="sidebarOpen ? '!translate-x-0' : ''"
            >
                <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 text-base font-semibold tracking-wide text-white">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-indigo-500 text-white">
                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                        </span>
                        E-XAM
                    </a>
                    <button
                        type="button"
                        aria-label="Close navigation"
                        @click="sidebarOpen = false"
                        class="flex size-9 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white lg:hidden"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <nav aria-label="Admin navigation" class="flex-1 space-y-1 px-3 py-5">
                    <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-chart-line w-5 text-center {{ request()->routeIs('admin.dashboard') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                        Dashboard
                    </a>
                    <a href="{{ route('admin.class-grades.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-layer-group w-5 text-center" aria-hidden="true"></i>
                        Class Grades
                    </a>
                    <a
                        href="{{ route('admin.subjects.index') }}"
                        aria-current="page"
                        class="flex items-center gap-3 rounded-xl bg-indigo-500/15 px-3 py-2.5 text-sm font-medium text-white"
                    >
                        <i class="fa-solid fa-book-open w-5 text-center text-indigo-300" aria-hidden="true"></i>
                        Subjects
                    </a>
                    <a href="{{ route('admin.students.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-users w-5 text-center" aria-hidden="true"></i>
                        Students
                    </a>
                    <a href="{{ route('admin.rewards.index') }}" @if (request()->routeIs('admin.rewards.*', 'admin.reward-requests.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.rewards.*', 'admin.reward-requests.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-gift w-5 text-center {{ request()->routeIs('admin.rewards.*', 'admin.reward-requests.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                        Rewards
                    </a>
                    <a href="{{ route('admin.exam-history.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center" aria-hidden="true"></i>
                        Exam History
                    </a>
                    <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.show')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('profile.show') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-user w-5 text-center {{ request()->routeIs('profile.show') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                        Profile
                    </a>
                </nav>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
                    <div class="flex h-16 items-center gap-4 px-4 sm:px-7">
                        <button
                            type="button"
                            aria-label="Open navigation"
                            aria-controls="admin-sidebar"
                            :aria-expanded="sidebarOpen.toString()"
                            @click="sidebarOpen = true"
                            class="flex size-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50 lg:hidden"
                        >
                            <i class="fa-solid fa-bars" aria-hidden="true"></i>
                        </button>
                        <h1 class="text-base font-semibold text-slate-900">Questions</h1>
                        <div class="ml-auto flex items-center gap-3">
                            <a href="{{ route('profile.show') }}" aria-label="View profile: {{ auth()->user()->name }}" class="inline-flex items-center gap-2 rounded-lg px-2 py-2 transition hover:bg-slate-100">
                                <span class="flex size-8 items-center justify-center rounded-full bg-indigo-50 text-indigo-700">
                                    <i class="fa-solid fa-user text-xs" aria-hidden="true"></i>
                                </span>
                                <span class="hidden text-sm font-medium text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                            </a>
                            <form
                                method="POST"
                                action="{{ route('logout') }}"
                                @submit.prevent="isLoggingOut = true; setTimeout(() => $el.submit(), 120)"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    :disabled="isLoggingOut"
                                    :class="isLoggingOut ? 'cursor-wait bg-indigo-100 text-indigo-800' : ''"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition duration-150 hover:bg-indigo-50 hover:text-indigo-700 active:scale-95 active:bg-indigo-200 active:text-indigo-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-100"
                                >
                                    <i x-show="!isLoggingOut" style="display: none" class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                                    <i x-show="isLoggingOut" style="display: none" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                    <span x-text="isLoggingOut ? 'Signing out' : 'Sign out'">Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="mx-auto max-w-7xl space-y-6 px-4 py-7 sm:px-7 lg:py-9">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <a
                                href="{{ route('admin.subjects.index') }}"
                                aria-label="Back to subjects"
                                class="flex size-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50"
                            >
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            </a>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $subject->subject_name }}</p>
                                <h2 class="text-xl font-semibold text-slate-900">Manage questions</h2>
                            </div>
                        </div>
                        <button
                            type="button"
                            id="create-question"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
                        >
                            <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                            Add question
                        </button>
                    </div>

                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-semibold text-slate-900">Import from Excel</h3>
                                <p class="mt-1 text-sm text-slate-500">Upload the .xlsx template with pictures embedded in the Gambar column. Imported questions are appended.</p>
                            </div>
                            <form id="question-import-form" class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                                <label class="sr-only" for="question-import-file">Excel file</label>
                                <input
                                    id="question-import-file"
                                    name="file"
                                    type="file"
                                    accept=".xlsx"
                                    required
                                    class="block w-full max-w-sm rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                                >
                                <button
                                    type="submit"
                                    id="import-questions"
                                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700 disabled:cursor-wait disabled:opacity-60"
                                >
                                    <i data-import-idle-icon class="fa-solid fa-file-import" aria-hidden="true"></i>
                                    <i data-import-spinner class="fa-solid fa-spinner animate-spin" style="display: none" aria-hidden="true"></i>
                                    <span data-import-button-label>Import</span>
                                </button>
                            </form>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[1000px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th scope="col" class="px-5 py-3">No</th>
                                        <th scope="col" class="px-5 py-3">Topik Materi</th>
                                        <th scope="col" class="px-5 py-3">Pertanyaan / Soal</th>
                                        <th scope="col" class="px-5 py-3">Gambar</th>
                                        <th scope="col" class="px-5 py-3">Kunci</th>
                                        <th scope="col" class="px-5 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($subject->questions ?? [] as $index => $question)
                                        <tr>
                                            <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-700">{{ $question['question_number'] ?? $index + 1 }}</td>
                                            <td class="max-w-56 px-5 py-4 text-slate-600">{{ $question['topic'] ?? '—' }}</td>
                                            <td class="max-w-xl px-5 py-4 text-slate-700">
                                                <p class="line-clamp-2">{{ $question['question'] ?? '' }}</p>
                                                <p class="mt-1 text-xs text-slate-400">
                                                    {{ count($question['answer_options'] ?? []) }} options
                                                    @if (! empty($question['short_explanation']))
                                                        <span>· explanation included</span>
                                                    @endif
                                                </p>
                                            </td>
                                            <td class="px-5 py-4">
                                                @if (! empty($question['image_path']))
                                                    <button
                                                        type="button"
                                                        @click="openImagePreview($event.currentTarget)"
                                                        data-image-src="{{ rtrim($imageBaseUrl, '/').'/'.ltrim($question['image_path'], '/') }}"
                                                        data-image-alt="{{ $question['question'] ?? 'Question illustration' }}"
                                                        aria-label="Preview image for question {{ $question['question_number'] ?? $index + 1 }}"
                                                        title="Preview image"
                                                        class="group flex size-10 items-center justify-center rounded-xl border border-indigo-100 bg-indigo-50 text-indigo-600 transition duration-200 hover:-translate-y-0.5 hover:border-indigo-200 hover:bg-indigo-100 hover:text-indigo-700 hover:shadow-sm active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                                                    >
                                                        <i class="fa-solid fa-image text-base transition-transform duration-200 group-hover:scale-110" aria-hidden="true"></i>
                                                    </button>
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-4 font-semibold text-indigo-700">
                                                {{ $question['answer_key'] ?? (array_search($question['key_answers'] ?? null, $question['answer_options'] ?? [], true) ?: '—') }}
                                            </td>
                                            <td class="px-5 py-4">
                                                <div class="flex justify-end gap-2">
                                                    <button
                                                        type="button"
                                                        class="edit-question rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                                        data-question-index="{{ $index }}"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="delete-question rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                        data-question-index="{{ $index }}"
                                                    >
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-12 text-center">
                                                <span class="mx-auto flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                                    <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                                                </span>
                                                <p class="mt-3 text-sm font-medium text-slate-700">No questions yet</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                </main>
            </div>
        </div>

        <div
            x-cloak
            x-show="imagePreview"
            x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click.self="closeImagePreview()"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-md sm:p-8"
            role="dialog"
            aria-modal="true"
            aria-labelledby="image-preview-title"
        >
            <div
                @click.stop
                x-transition:enter="transition duration-300 ease-out motion-reduce:transition-none"
                x-transition:enter-start="translate-y-5 scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                x-transition:leave="transition duration-200 ease-in motion-reduce:transition-none"
                x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                x-transition:leave-end="translate-y-3 scale-95 opacity-0"
                class="w-full max-w-5xl overflow-hidden rounded-3xl border border-white/10 bg-white shadow-2xl shadow-slate-950/30"
            >
                <header class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <i class="fa-solid fa-image" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">Question image</p>
                            <h2 id="image-preview-title" x-text="imagePreview ? imagePreview.question : 'Image preview'" class="mt-0.5 line-clamp-1 text-sm font-semibold text-slate-800 sm:text-base"></h2>
                        </div>
                    </div>
                    <button
                        type="button"
                        x-ref="imagePreviewClose"
                        @click="closeImagePreview()"
                        aria-label="Close image preview"
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    >
                        <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
                    </button>
                </header>
                <div class="relative flex max-h-[75vh] min-h-64 items-center justify-center overflow-auto bg-gradient-to-br from-slate-900 via-slate-950 to-indigo-950 p-4 sm:p-8">
                    <div class="pointer-events-none absolute -left-20 -top-20 size-64 rounded-full bg-indigo-500/20 blur-3xl"></div>
                    <img
                        :src="imagePreview ? imagePreview.src : ''"
                        :alt="imagePreview ? imagePreview.question : 'Question illustration'"
                        class="relative max-h-[68vh] max-w-full rounded-lg object-contain shadow-2xl"
                    >
                </div>
                <footer class="flex items-center justify-between gap-3 px-5 py-3 text-xs text-slate-400 sm:px-6">
                    <span>Full-size preview</span>
                    <span class="hidden sm:inline">Press Esc or click outside to close</span>
                </footer>
            </div>
        </div>

        <script>
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const questionsUpdateUrl = @json(route('admin.subjects.questions.update', $subject));
            const questionsImportUrl = @json(route('admin.subjects.questions.import', $subject));
            const imageBaseUrl = @json($imageBaseUrl);
            const questions = @json(array_values($subject->questions ?? []));
            const letters = ['A', 'B', 'C', 'D', 'E'];

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                })[character]);
            }

            function imageUrl(path) {
                const baseUrl = imageBaseUrl.replace(/\/$/, '');
                const encodedPath = String(path).split('/').map(encodeURIComponent).join('/');

                return `${baseUrl}/${encodedPath}`;
            }

            function draftQuestion(question = {}, index = questions.length) {
                const answerOptions = question.answer_options ?? {};
                const answerKey = question.answer_key ?? letters.find(
                    (letter) => answerOptions[letter] === question.key_answers,
                ) ?? 'A';
                const draftAnswerOptions = {
                    A: answerOptions.A ?? '',
                    B: answerOptions.B ?? '',
                    C: answerOptions.C ?? '',
                    D: answerOptions.D ?? '',
                };

                if (typeof answerOptions.E === 'string') {
                    draftAnswerOptions.E = answerOptions.E;
                }

                return {
                    question_id: question.question_id ?? null,
                    question_number: question.question_number ?? index + 1,
                    topic: question.topic ?? '',
                    question: question.question ?? '',
                    answer_options: draftAnswerOptions,
                    answer_key: answerKey,
                    key_answers: question.key_answers ?? answerOptions[answerKey] ?? '',
                    short_explanation: question.short_explanation ?? '',
                    notes: question.notes ?? '',
                    image_path: question.image_path ?? null,
                };
            }

            function field(label, id, value, attributes = '') {
                return `
                    <label class="block text-left text-sm font-medium text-slate-700" for="${id}">
                        ${label}
                        <input
                            id="${id}"
                            value="${escapeHtml(value)}"
                            ${attributes}
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        >
                    </label>
                `;
            }

            function questionDialogHtml(question) {
                const answerFields = letters.map((letter) => field(
                    letter === 'E' ? 'Opsi E (optional)' : `Opsi ${letter}`,
                    `swal-option-${letter}`,
                    question.answer_options[letter],
                    `maxlength="1000"`,
                )).join('');
                const answerKeyOptions = letters.map((letter) => `
                    <option value="${letter}" ${letter === 'E' && !question.answer_options.E ? 'disabled' : ''} ${question.answer_key === letter ? 'selected' : ''}>${letter}</option>
                `).join('');

                return `
                    <div class="grid max-h-[65vh] gap-4 overflow-y-auto px-1 text-left sm:grid-cols-2">
                        ${field('No', 'swal-question-number', question.question_number, 'type="number" min="1" required')}
                        ${field('Topik Materi', 'swal-topic', question.topic, 'maxlength="255"')}
                        <label class="block text-sm font-medium text-slate-700 sm:col-span-2" for="swal-question">
                            Pertanyaan / Soal
                            <textarea
                                id="swal-question"
                                maxlength="5000"
                                rows="3"
                                required
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            >${escapeHtml(question.question)}</textarea>
                        </label>
                        <div class="space-y-2 sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700" for="swal-image">Gambar</label>
                            <div class="flex min-h-24 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 p-3">
                                <img
                                    id="swal-image-preview"
                                    src="${question.image_path ? escapeHtml(imageUrl(question.image_path)) : ''}"
                                    alt="Question image preview"
                                    class="${question.image_path ? '' : 'hidden'} max-h-40 max-w-full rounded-lg object-contain"
                                >
                                <span id="swal-image-empty" class="${question.image_path ? 'hidden' : ''} text-sm text-slate-400">No image selected</span>
                            </div>
                            <input
                                id="swal-image"
                                type="file"
                                accept="image/jpeg,image/png,image/gif,image/webp"
                                class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                            >
                            <p class="text-xs text-slate-500">JPG, PNG, GIF, or WebP; up to 5 MB.</p>
                            ${question.image_path ? `
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                                    <input id="swal-remove-image" type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    Remove current image
                                </label>
                            ` : '<input id="swal-remove-image" type="checkbox" class="hidden">'}
                        </div>
                        ${answerFields}
                        <label class="block text-sm font-medium text-slate-700" for="swal-answer-key">
                            Kunci
                            <select
                                id="swal-answer-key"
                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            >${answerKeyOptions}</select>
                        </label>
                        ${field('Teks Jawaban Benar', 'swal-key-answers', question.key_answers, 'maxlength="1000" required')}
                        <label class="block text-sm font-medium text-slate-700 sm:col-span-2" for="swal-explanation">
                            Pembahasan Singkat
                            <textarea
                                id="swal-explanation"
                                maxlength="5000"
                                rows="2"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            >${escapeHtml(question.short_explanation)}</textarea>
                        </label>
                        <label class="block text-sm font-medium text-slate-700 sm:col-span-2" for="swal-notes">
                            Catatan
                            <textarea
                                id="swal-notes"
                                maxlength="5000"
                                rows="2"
                                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            >${escapeHtml(question.notes)}</textarea>
                        </label>
                    </div>
                `;
            }

            async function requestErrorMessage(response) {
                const result = await response.json();
                const validationErrors = Object.values(result.errors ?? {}).flat();

                return validationErrors.join(' ') || result.message || 'The request could not be completed.';
            }

            async function showRequestError(response) {
                await window.Swal.fire({
                    icon: 'error',
                    title: 'Unable to save questions',
                    text: await requestErrorMessage(response),
                });
            }

            async function saveQuestions(nextQuestions) {
                const formData = new FormData();
                formData.append('_method', 'PUT');
                formData.append('questions', JSON.stringify(nextQuestions.map((question) => {
                    const data = { ...question };
                    delete data.image_path;
                    delete data._imageFile;

                    return data;
                })));
                nextQuestions.forEach((question, index) => {
                    if (question._imageFile) {
                        formData.append(`image_files[${index}]`, question._imageFile);
                    }
                });
                let response;

                try {
                    response = await fetch(questionsUpdateUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: formData,
                    });
                } catch {
                    window.Swal.showValidationMessage('The server could not be reached. Please try again.');

                    return false;
                }

                if (!response.ok) {
                    window.Swal.showValidationMessage(await requestErrorMessage(response));

                    return false;
                }

                return response.json();
            }

            async function editQuestion(index = null) {
                const isEditing = index !== null;
                const question = draftQuestion(isEditing ? questions[index] : {}, isEditing ? index : questions.length);
                const result = await window.Swal.fire({
                    title: isEditing ? 'Edit question' : 'Add question',
                    width: 900,
                    html: questionDialogHtml(question),
                    focusConfirm: false,
                    showCancelButton: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !window.Swal.isLoading(),
                    allowEscapeKey: () => !window.Swal.isLoading(),
                    confirmButtonText: isEditing ? 'Save question' : 'Add question',
                    cancelButtonText: 'Cancel',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700',
                        cancelButton: 'ml-2 rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200',
                    },
                    didOpen: () => {
                        const answerKey = document.getElementById('swal-answer-key');
                        const correctAnswer = document.getElementById('swal-key-answers');
                        const imageInput = document.getElementById('swal-image');
                        const imagePreview = document.getElementById('swal-image-preview');
                        const emptyImageLabel = document.getElementById('swal-image-empty');
                        const removeImage = document.getElementById('swal-remove-image');
                        let previewObjectUrl = null;

                        const showImage = (source) => {
                            imagePreview.src = source;
                            imagePreview.classList.remove('hidden');
                            emptyImageLabel.classList.add('hidden');
                        };

                        const hideImage = () => {
                            imagePreview.removeAttribute('src');
                            imagePreview.classList.add('hidden');
                            emptyImageLabel.classList.remove('hidden');
                        };

                        document.getElementById('swal-question-number').focus();
                        answerKey.addEventListener('change', () => {
                            correctAnswer.value = document.getElementById(`swal-option-${answerKey.value}`).value;
                        });
                        const optionE = document.getElementById('swal-option-E');
                        const optionEKey = answerKey.querySelector('option[value="E"]');
                        const updateOptionEKeyAvailability = () => {
                            optionEKey.disabled = optionE.value.trim() === '';

                            if (optionEKey.disabled && answerKey.value === 'E') {
                                answerKey.value = 'A';
                                correctAnswer.value = document.getElementById('swal-option-A').value;
                            }
                        };

                        optionE.addEventListener('input', updateOptionEKeyAvailability);
                        updateOptionEKeyAvailability();

                        letters.forEach((letter) => {
                            document.getElementById(`swal-option-${letter}`).addEventListener('input', (event) => {
                                if (answerKey.value === letter) {
                                    correctAnswer.value = event.target.value;
                                }
                            });
                        });

                        imageInput.addEventListener('change', () => {
                            const file = imageInput.files[0];

                            if (!file) {
                                return;
                            }

                            removeImage.checked = false;
                            if (previewObjectUrl) {
                                URL.revokeObjectURL(previewObjectUrl);
                            }
                            previewObjectUrl = URL.createObjectURL(file);
                            showImage(previewObjectUrl);
                        });

                        removeImage.addEventListener('change', () => {
                            if (removeImage.checked) {
                                imageInput.value = '';
                                hideImage();
                            } else if (question.image_path) {
                                showImage(imageUrl(question.image_path));
                            }
                        });
                    },
                    preConfirm: () => window.withModalButtonLoading('Saving…', () => {
                        const nextQuestions = [...questions];
                        const questionData = {
                            question_id: question.question_id,
                            question_number: Number(document.getElementById('swal-question-number').value),
                            topic: document.getElementById('swal-topic').value.trim() || null,
                            question: document.getElementById('swal-question').value.trim(),
                            answer_options: letters.reduce((options, letter) => {
                                const value = document.getElementById(`swal-option-${letter}`).value.trim();

                                if (letter !== 'E' || value !== '') {
                                    options[letter] = value;
                                }

                                return options;
                            }, {}),
                            answer_key: document.getElementById('swal-answer-key').value,
                            key_answers: document.getElementById('swal-key-answers').value.trim(),
                            short_explanation: document.getElementById('swal-explanation').value.trim() || null,
                            notes: document.getElementById('swal-notes').value.trim() || null,
                            remove_image: document.getElementById('swal-remove-image').checked,
                            _imageFile: document.getElementById('swal-image').files[0] ?? null,
                        };

                        if (isEditing) {
                            nextQuestions[index] = questionData;
                        } else {
                            nextQuestions.push(questionData);
                        }

                        return saveQuestions(nextQuestions);
                    }),
                });

                if (!result.isConfirmed) {
                    return;
                }

                await window.Swal.fire({
                    icon: 'success',
                    title: 'Saved',
                    text: result.value.message,
                    timer: 1200,
                    showConfirmButton: false,
                });

                window.location.reload();
            }

            function showImportErrors(rowErrors) {
                const rows = rowErrors.map(({ row, messages }) => `
                    <li class="mb-3 text-left">
                        <span class="font-semibold">Row ${escapeHtml(row)}</span>
                        <ul class="ml-5 list-disc">${messages.map((message) => `<li>${escapeHtml(message)}</li>`).join('')}</ul>
                    </li>
                `).join('');

                return window.Swal.fire({
                    icon: 'error',
                    title: 'Import not completed',
                    html: `
                        <p class="mb-3 text-left">No rows were imported. Fix these spreadsheet issues and try again.</p>
                        <ul class="max-h-64 overflow-y-auto">${rows}</ul>
                    `,
                    confirmButtonText: 'Close',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700',
                    },
                });
            }

            function updateImportStep(container, number, state, detail) {
                const step = container.querySelector(`[data-import-step="${number}"]`);
                const indicator = step.querySelector('[data-step-indicator]');
                const styles = {
                    waiting: 'border-slate-200 bg-white text-slate-400',
                    active: 'border-indigo-600 bg-indigo-600 text-white',
                    complete: 'border-emerald-600 bg-emerald-600 text-white',
                    error: 'border-rose-600 bg-rose-600 text-white',
                };
                const icons = {
                    waiting: String(number),
                    active: '<i class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>',
                    complete: '<i class="fa-solid fa-check" aria-hidden="true"></i>',
                    error: '<i class="fa-solid fa-xmark" aria-hidden="true"></i>',
                };

                step.dataset.state = state;
                indicator.className = `flex size-8 shrink-0 items-center justify-center rounded-full border text-xs font-semibold ${styles[state]}`;
                indicator.innerHTML = icons[state];
                step.querySelector('[data-step-detail]').textContent = detail;
            }

            function setImportProgress(container, percent, status, label = 'Workbook upload') {
                const progressBar = container.querySelector('[role="progressbar"]');
                const fill = container.querySelector('#import-upload-fill');

                progressBar.removeAttribute('aria-valuetext');
                progressBar.setAttribute('aria-valuenow', String(percent));
                fill.classList.remove('import-progress-indeterminate');
                fill.style.width = `${percent}%`;
                container.querySelector('#import-progress-label').textContent = label;
                container.querySelector('#import-upload-percent').textContent = `${percent}%`;
                container.querySelector('#import-progress-status').textContent = status;
            }

            function setImportProcessing(container, status) {
                const progressBar = container.querySelector('[role="progressbar"]');
                const fill = container.querySelector('#import-upload-fill');

                progressBar.removeAttribute('aria-valuenow');
                progressBar.setAttribute('aria-valuetext', status);
                fill.style.width = '35%';
                fill.classList.add('import-progress-indeterminate');
                container.querySelector('#import-progress-label').textContent = 'Server processing';
                container.querySelector('#import-upload-percent').textContent = 'Processing…';
                container.querySelector('#import-progress-status').textContent = status;
            }

            function setImportButtonLoading(button, loading) {
                button.disabled = loading;
                button.querySelector('[data-import-idle-icon]').style.display = loading ? 'none' : '';
                button.querySelector('[data-import-spinner]').style.display = loading ? '' : 'none';
                button.querySelector('[data-import-button-label]').textContent = loading ? 'Importing…' : 'Import';

                if (loading) {
                    button.setAttribute('aria-busy', 'true');
                } else {
                    button.removeAttribute('aria-busy');
                }
            }

            async function completeImportResponse(xhr, container, submit) {
                let result = null;

                try {
                    result = JSON.parse(xhr.responseText);
                } catch {
                    result = null;
                }

                if (!result) {
                    window.Swal.close();
                    setImportButtonLoading(submit, false);
                    await window.Swal.fire({
                        icon: 'error',
                        title: 'Unable to read server response',
                        text: 'The import response was not valid JSON. Check the question list before retrying.',
                    });

                    return;
                }

                if (xhr.status >= 200 && xhr.status < 300) {
                    [2, 3, 4].forEach((number) => {
                        updateImportStep(container, number, 'complete', 'Complete');
                    });
                    setImportProgress(container, 100, 'Import complete', 'Import complete');
                    await new Promise((resolve) => setTimeout(resolve, 450));
                    window.Swal.close();

                    await window.Swal.fire({
                        icon: 'success',
                        title: 'Import complete',
                        text: result.message,
                        timer: 1400,
                        showConfirmButton: false,
                    });
                    window.location.reload();

                    return;
                }

                if (Array.isArray(result.row_errors)) {
                    const templateError = result.row_errors.some(({ row }) => row === 1);

                    if (templateError) {
                        updateImportStep(container, 2, 'error', 'Template header or workbook could not be read.');
                    } else {
                        updateImportStep(container, 2, 'complete', 'Template read successfully.');
                        updateImportStep(container, 3, 'error', 'One or more question rows failed validation.');
                    }
                    updateImportStep(container, 4, 'waiting', 'No questions were saved.');
                } else {
                    updateImportStep(container, 2, 'error', 'The file could not be accepted for processing.');
                    updateImportStep(container, 3, 'waiting', 'Not started.');
                    updateImportStep(container, 4, 'waiting', 'No questions were saved.');
                }

                setImportProgress(container, 100, 'Import stopped', 'Import stopped');
                await new Promise((resolve) => setTimeout(resolve, 650));
                window.Swal.close();
                setImportButtonLoading(submit, false);

                if (Array.isArray(result.row_errors)) {
                    await showImportErrors(result.row_errors);
                } else {
                    await showRequestError({
                        json: async () => result,
                    });
                }
            }

            document.getElementById('create-question').addEventListener('click', () => editQuestion());

            document.querySelectorAll('.edit-question').forEach((button) => {
                button.addEventListener('click', () => editQuestion(Number(button.dataset.questionIndex)));
            });

            document.querySelectorAll('.delete-question').forEach((button) => {
                button.addEventListener('click', async () => {
                    const index = Number(button.dataset.questionIndex);
                    const confirmation = await window.Swal.fire({
                        icon: 'warning',
                        title: 'Delete question?',
                        text: questions[index]?.question ?? '',
                        showCancelButton: true,
                        showLoaderOnConfirm: true,
                        allowOutsideClick: () => !window.Swal.isLoading(),
                        allowEscapeKey: () => !window.Swal.isLoading(),
                        confirmButtonText: 'Delete',
                        cancelButtonText: 'Cancel',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-2xl',
                            confirmButton: 'rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700',
                            cancelButton: 'ml-2 rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200',
                        },
                        preConfirm: () => window.withModalButtonLoading('Deleting…', () => {
                            const nextQuestions = [...questions];
                            nextQuestions.splice(index, 1);

                            return saveQuestions(nextQuestions);
                        }),
                    });

                    if (!confirmation.isConfirmed) {
                        return;
                    }

                    await window.Swal.fire({
                        icon: 'success',
                        title: 'Deleted',
                        text: confirmation.value.message,
                        timer: 1200,
                        showConfirmButton: false,
                    });

                    window.location.reload();
                });
            });

            document.getElementById('question-import-form').addEventListener('submit', (event) => {
                event.preventDefault();

                const form = event.currentTarget;
                const submit = document.getElementById('import-questions');
                const formData = new FormData(form);
                const file = document.getElementById('question-import-file').files[0];
                setImportButtonLoading(submit, true);

                window.Swal.fire({
                    title: 'Importing questions',
                    html: `
                        <div class="space-y-5 text-left">
                            <div>
                                <div class="mb-2 flex items-center justify-between gap-3 text-xs">
                                    <span id="import-progress-label" class="font-semibold text-slate-700">Workbook upload</span>
                                    <span id="import-upload-percent" class="font-semibold text-indigo-700">0%</span>
                                </div>
                                <div
                                    role="progressbar"
                                    aria-label="Question import progress"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="0"
                                    class="h-2 overflow-hidden rounded-full bg-slate-100"
                                >
                                    <div id="import-upload-fill" class="h-full rounded-full bg-indigo-600 transition-[width] duration-150" style="width: 0%"></div>
                                </div>
                            </div>
                            <ol class="space-y-4">
                                <li data-import-step="1" class="flex items-start gap-3">
                                    <span data-step-indicator class="flex size-8 shrink-0 items-center justify-center rounded-full border border-indigo-600 bg-indigo-600 text-xs font-semibold text-white">1</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">Upload workbook</span>
                                        <span data-step-detail class="block break-all text-xs text-slate-500">${escapeHtml(file?.name ?? '')}</span>
                                    </span>
                                </li>
                                <li data-import-step="2" class="flex items-start gap-3">
                                    <span data-step-indicator class="flex size-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-xs font-semibold text-slate-400">2</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">Read template</span>
                                        <span data-step-detail class="block text-xs text-slate-500">Check the template headers, question rows, and embedded Gambar images.</span>
                                    </span>
                                </li>
                                <li data-import-step="3" class="flex items-start gap-3">
                                    <span data-step-indicator class="flex size-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-xs font-semibold text-slate-400">3</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">Validate every row</span>
                                        <span data-step-detail class="block text-xs text-slate-500">Check required fields, image files, A–D options, and answer key consistency.</span>
                                    </span>
                                </li>
                                <li data-import-step="4" class="flex items-start gap-3">
                                    <span data-step-indicator class="flex size-8 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-xs font-semibold text-slate-400">4</span>
                                    <span>
                                        <span class="block text-sm font-semibold text-slate-800">Append questions</span>
                                        <span data-step-detail class="block text-xs text-slate-500">Save the complete batch only after all rows pass.</span>
                                    </span>
                                </li>
                            </ol>
                            <p id="import-progress-status" role="status" aria-live="polite" class="flex items-center gap-2 rounded-lg bg-indigo-50 px-3 py-2.5 text-xs font-medium text-indigo-800">
                                Uploading workbook…
                            </p>
                        </div>
                    `,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                    },
                    didOpen: () => {
                        const container = window.Swal.getHtmlContainer();
                        const request = new XMLHttpRequest();
                        let uploadComplete = false;

                        request.open('POST', questionsImportUrl);
                        request.setRequestHeader('Accept', 'application/json');
                        request.setRequestHeader('X-CSRF-TOKEN', csrfToken);

                        request.upload.addEventListener('progress', (progressEvent) => {
                            if (!progressEvent.lengthComputable) {
                                return;
                            }

                            const percent = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                            container.querySelector('[role="progressbar"]').setAttribute('aria-valuenow', String(percent));
                            setImportProgress(container, percent, 'Uploading workbook…');
                        });

                        request.upload.addEventListener('load', () => {
                            uploadComplete = true;
                            updateImportStep(container, 1, 'complete', 'Upload complete.');
                            updateImportStep(container, 2, 'active', 'Checking the template and reading workbook rows.');
                            setImportProcessing(container, 'Upload complete. Server is processing the workbook.');
                        });

                        request.addEventListener('load', () => {
                            void completeImportResponse(request, container, submit);
                        });

                        request.addEventListener('error', () => {
                            window.Swal.close();
                            setImportButtonLoading(submit, false);
                            window.Swal.fire({
                                icon: 'error',
                                title: 'Import connection failed',
                                text: uploadComplete
                                    ? 'The server response was interrupted. Check the question list before retrying.'
                                    : 'The workbook could not be uploaded. Check your connection and try again.',
                            });
                        });

                        request.send(formData);
                    },
                });
            });
        </script>
    </body>
</html>

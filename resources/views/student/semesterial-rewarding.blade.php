@extends('layouts.portal')

@section('page-title', 'Semesterial Rewarding')

@section('content')
    <div
        x-data="{
            modalOpen: @js($errors->any()),
            loading: false,
            scoreType: @js(old('score_type', 'alphabetical')),
            rows: @js(old('subjects', [['subject_name' => '', 'score' => 'A']])),
            nextRowId: 1,
            reportImages: [],
            reportImageError: '',
            init() {
                this.rows = this.rows.map((row) => ({
                    subject_name: row.subject_name || '',
                    score: this.scoreType === 'alphabetical' ? 'A' : (row.score || ''),
                    id: this.nextRowId++,
                }));
            },
            destroy() {
                this.reportImages.forEach((image) => URL.revokeObjectURL(image.url));
            },
            addRow() {
                this.rows.push({
                    subject_name: '',
                    score: this.scoreType === 'alphabetical' ? 'A' : '',
                    id: this.nextRowId++,
                });
            },
            removeRow(id) {
                if (this.rows.length > 1) this.rows = this.rows.filter((row) => row.id !== id);
            },
            changeScoreType() {
                this.rows.forEach((row) => row.score = this.scoreType === 'alphabetical' ? 'A' : '');
            },
            reportImageKey(file) {
                return `${file.name}:${file.size}:${file.lastModified}`;
            },
            addReportImages(event) {
                const imagesByKey = new Map(
                    this.reportImages.map((image) => [this.reportImageKey(image.file), image]),
                );
                const newFiles = Array.from(event.target.files || []).filter((file) => (
                    !imagesByKey.has(this.reportImageKey(file))
                ));

                if (imagesByKey.size + newFiles.length > 5) {
                    this.reportImageError = 'You can upload up to five report images.';
                    this.syncReportImagesInput();

                    return;
                }

                newFiles.forEach((file) => {
                    imagesByKey.set(this.reportImageKey(file), {
                        file,
                        name: file.name,
                        url: URL.createObjectURL(file),
                    });
                });

                this.reportImages = Array.from(imagesByKey.values());
                this.reportImageError = '';
                this.syncReportImagesInput();
            },
            syncReportImagesInput() {
                const transfer = new DataTransfer();
                this.reportImages.forEach((image) => transfer.items.add(image.file));
                this.$refs.reportImagesInput.files = transfer.files;
            },
            removeReportImage(url) {
                const image = this.reportImages.find((selectedImage) => selectedImage.url === url);

                if (!image) return;

                URL.revokeObjectURL(image.url);
                this.reportImages = this.reportImages.filter((selectedImage) => selectedImage.url !== url);
                this.reportImageError = '';
                this.syncReportImagesInput();
            },
        }"
        @keydown.escape.window="modalOpen = false"
        class="space-y-7"
    >
        <section class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-600 p-6 text-white shadow-sm sm:p-8">
            <div class="pointer-events-none absolute -right-10 -top-16 size-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-5">
                <div>
                    <p class="text-sm font-semibold text-indigo-100">Academic achievement</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight">Semesterial Rewarding</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-indigo-100">Submit your semester report and scores. Each subject is reviewed individually, and every accepted subject earns 100 points.</p>
                </div>
                <button
                    type="button"
                    @click="modalOpen = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-indigo-700 shadow-sm transition hover:bg-indigo-50"
                >
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Add report
                </button>
            </div>
        </section>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section aria-labelledby="semesterial-report-history" class="space-y-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Your submissions</p>
                <h2 id="semesterial-report-history" class="mt-1 text-xl font-semibold tracking-tight text-slate-950">Report history</h2>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @if ($reports->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                            <i class="fa-solid fa-file-circle-check text-lg" aria-hidden="true"></i>
                        </span>
                        <p class="mt-4 font-semibold text-slate-900">No semester reports submitted</p>
                        <p class="mt-1 text-sm text-slate-500">Use Add report to submit your first report for review.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[780px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Period</th>
                                    <th scope="col" class="px-5 py-3">Score type</th>
                                    <th scope="col" class="px-5 py-3">Subject decisions</th>
                                    <th scope="col" class="px-5 py-3">Report images</th>
                                    <th scope="col" class="px-5 py-3">Submitted</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($reports as $report)
                                    <tr class="align-top">
                                        <td class="px-5 py-4 font-semibold text-slate-900">{{ $report->period_label }}</td>
                                        <td class="px-5 py-4 text-slate-600">{{ $report->score_type === 'alphabetical' ? 'Alphabetical' : 'Numerical' }}</td>
                                        <td class="px-5 py-4">
                                            <ul class="space-y-2">
                                                @foreach ($report->subjects as $subject)
                                                    <li class="flex flex-wrap items-center gap-2">
                                                        <span class="font-medium text-slate-800">{{ $subject->subject_name }}: {{ $subject->score }}</span>
                                                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ match ($subject->status) {
                                                            'accepted' => 'bg-emerald-50 text-emerald-700',
                                                            'rejected' => 'bg-rose-50 text-rose-700',
                                                            default => 'bg-amber-50 text-amber-800',
                                                        } }}">{{ ucfirst($subject->status) }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </td>
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-2">
                                                @foreach ($report->image_urls as $index => $imageUrl)
                                                    <a href="{{ $imageUrl }}" target="_blank" rel="noopener" aria-label="Open report image {{ $index + 1 }}">
                                                        <img src="{{ $imageUrl }}" alt="Semester report image {{ $index + 1 }}" loading="lazy" class="size-14 rounded-lg border border-slate-200 object-cover">
                                                    </a>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $report->created_at->format('M j, Y g:i A') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($reports->hasPages())
                        <div class="border-t border-slate-100 px-5 py-4">{{ $reports->links() }}</div>
                    @endif
                @endif
            </div>
        </section>

        <div
            x-cloak
            x-show="modalOpen"
            x-transition.opacity
            @click.self="modalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="new-semesterial-report-title"
                @keydown.escape.window="modalOpen = false"
                class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
            >
                <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 sm:px-7">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">New submission</p>
                        <h2 id="new-semesterial-report-title" class="mt-1 text-xl font-semibold text-slate-950">Add semester report</h2>
                    </div>
                    <button type="button" aria-label="Close dialog" @click="modalOpen = false" class="flex size-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </header>

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{ route('student.semesterial-rewarding.store') }}"
                    @submit="loading = true"
                    class="space-y-6 p-5 sm:p-7"
                >
                    @csrf
                    <div class="grid gap-5 sm:grid-cols-2">
                        <label class="space-y-1.5 text-sm font-medium text-slate-700">
                            <span>Semester / period label</span>
                            <input name="period_label" value="{{ old('period_label') }}" required maxlength="100" placeholder="e.g. Semester 1, 2026" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        </label>
                        <label class="space-y-1.5 text-sm font-medium text-slate-700">
                            <span>Score type</span>
                            <select name="score_type" x-model="scoreType" @change="changeScoreType()" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                                <option value="alphabetical">Alphabetical (A)</option>
                                <option value="numerical">Numerical (87-100)</option>
                            </select>
                        </label>
                    </div>

                    <div class="space-y-2">
                        <label for="semesterial-report-images" class="block text-sm font-semibold text-slate-700">Report images</label>
                        <input
                            id="semesterial-report-images"
                            name="report_images[]"
                            type="file"
                            accept=".jpg,.jpeg,.png,.gif,.webp"
                            multiple
                            required
                            x-ref="reportImagesInput"
                            @change="addReportImages($event)"
                            class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                        >
                        <p class="text-xs leading-5 text-slate-500">Upload 1-5 JPG, PNG, GIF, or WebP images, up to 5 MB each. Images are compressed to fit within 1080 x 1080.</p>
                        <p x-show="reportImageError" x-text="reportImageError" role="alert" class="text-xs font-medium text-rose-600"></p>
                        <div x-show="reportImages.length" class="flex flex-wrap gap-2 pt-1">
                            <template x-for="(image, index) in reportImages" :key="image.url">
                                <div class="relative w-20">
                                    <img :src="image.url" :alt="'Selected report image ' + (index + 1)" class="size-20 rounded-lg border border-slate-200 object-cover">
                                    <button type="button" @click="removeReportImage(image.url)" :aria-label="'Remove report image ' + (index + 1)" class="absolute -right-1.5 -top-1.5 flex size-6 items-center justify-center rounded-full bg-slate-900 text-xs text-white shadow transition hover:bg-rose-600">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                    <p class="mt-1 truncate text-[11px] text-slate-500" x-text="image.name"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <fieldset class="space-y-3">
                        <legend class="text-sm font-semibold text-slate-800">Subjects and scores</legend>
                        <template x-for="(row, index) in rows" :key="row.id">
                            <div class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-[1fr_10rem_auto] sm:items-end">
                                <label class="space-y-1.5 text-sm font-medium text-slate-700">
                                    <span>Subject</span>
                                    <input :name="`subjects[${index}][subject_name]`" x-model="row.subject_name" required maxlength="255" placeholder="e.g. Mathematics" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                                </label>
                                <label class="space-y-1.5 text-sm font-medium text-slate-700">
                                    <span>Score</span>
                                    <input x-show="scoreType === 'alphabetical'" value="A" disabled class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-slate-600">
                                    <input
                                        x-show="scoreType === 'numerical'"
                                        :name="`subjects[${index}][score]`"
                                        x-model="row.score"
                                        :disabled="scoreType !== 'numerical'"
                                        type="number"
                                        min="87"
                                        max="100"
                                        step="1"
                                        required
                                        placeholder="87-100"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                                    >
                                    <input :name="`subjects[${index}][score]`" type="hidden" value="A" :disabled="scoreType !== 'alphabetical'">
                                </label>
                                <button type="button" @click="removeRow(row.id)" :disabled="rows.length === 1" aria-label="Remove subject" class="flex size-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-40">
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                </button>
                            </div>
                        </template>
                        <button type="button" @click="addRow()" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            Add subject
                        </button>
                    </fieldset>

                    <footer class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5">
                        <button type="button" @click="modalOpen = false" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                        <button type="submit" :disabled="loading" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-70">
                            <i x-show="!loading" class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                            <span x-text="loading ? 'Submitting…' : 'Submit report'">Submit report</span>
                        </button>
                    </footer>
                </form>
            </section>
        </div>
    </div>
@endsection

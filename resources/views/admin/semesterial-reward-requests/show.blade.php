@extends('layouts.portal')

@section('page-title', 'Review Semesterial Reward Request')

@section('content')
    <div class="space-y-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('admin.semesterial-reward-requests.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Pending semester reports
                </a>
                <p class="mt-4 text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Report review</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $report->period_label }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $report->user->name }} · {{ $report->user->email }} · Submitted {{ $report->created_at->format('M j, Y g:i A') }}</p>
            </div>
            <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">{{ $report->score_type === 'alphabetical' ? 'Alphabetical scores' : 'Numerical scores' }}</span>
        </div>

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

        <section aria-labelledby="report-images-heading" class="space-y-3">
            <div>
                <h3 id="report-images-heading" class="text-lg font-semibold text-slate-950">Submitted report images</h3>
                <p class="text-sm text-slate-500">Open an image in a new tab to inspect it at full size.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($report->image_urls as $index => $imageUrl)
                    <a href="{{ $imageUrl }}" target="_blank" rel="noopener" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-indigo-300">
                        <img src="{{ $imageUrl }}" alt="Semester report image {{ $index + 1 }}" loading="lazy" class="aspect-[4/3] w-full object-contain">
                        <span class="block border-t border-slate-100 px-3 py-2 text-xs font-medium text-slate-600">Report image {{ $index + 1 }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="subject-review-heading" class="space-y-4">
            <div>
                <h3 id="subject-review-heading" class="text-lg font-semibold text-slate-950">Subject decisions</h3>
                <p class="text-sm text-slate-500">Choose accept or reject for each pending subject. Every accepted subject awards 100 points.</p>
            </div>

            <form
                x-data="{ loading: false }"
                method="POST"
                action="{{ route('admin.semesterial-reward-requests.update', $report) }}"
                @submit.prevent="if (loading || !window.confirm('Save these subject decisions? Accepted subjects will award 100 points each.')) return; loading = true; $el.submit()"
                class="space-y-4"
            >
                @csrf
                @method('PUT')

                @foreach ($report->subjects as $subject)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h4 class="font-semibold text-slate-950">{{ $subject->subject_name }}</h4>
                                <p class="mt-1 text-sm text-slate-600">
                                    Score: <span class="font-semibold text-slate-900">{{ $subject->score }}</span>
                                    <span class="text-slate-400">·</span>
                                    {{ $report->score_type === 'alphabetical' ? 'Alphabetical' : 'Numerical' }}
                                </p>
                            </div>
                            @if ($subject->status === 'pending')
                                <label class="w-full space-y-1.5 text-sm font-medium text-slate-700 sm:w-56">
                                    <span>Decision</span>
                                    <select name="decisions[{{ $subject->id }}]" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                                        <option value="">Choose a decision</option>
                                        <option value="accepted" @selected(old('decisions.'.$subject->id) === 'accepted')>Accept (+100 points)</option>
                                        <option value="rejected" @selected(old('decisions.'.$subject->id) === 'rejected')>Reject</option>
                                    </select>
                                </label>
                            @else
                                <div class="text-right">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $subject->status === 'accepted' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($subject->status) }}</span>
                                    <p class="mt-2 text-xs text-slate-500">
                                        {{ $subject->reviewed_at?->format('M j, Y g:i A') }}
                                        @if ($subject->reviewer)
                                            <span class="block">by {{ $subject->reviewer->name }}</span>
                                        @endif
                                    </p>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach

                @if ($report->subjects->contains('status', 'pending'))
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4">
                        <p class="text-sm text-indigo-900">Accepted subjects will add points to {{ $report->user->name }}'s balance.</p>
                        <button type="submit" :disabled="loading" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-70">
                            <i x-show="!loading" class="fa-solid fa-check" aria-hidden="true"></i>
                            <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                            <span x-text="loading ? 'Saving…' : 'Save decisions'">Save decisions</span>
                        </button>
                    </div>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm font-medium text-slate-600">
                        All subjects in this report have been reviewed.
                    </div>
                @endif
            </form>
        </section>
    </div>
@endsection

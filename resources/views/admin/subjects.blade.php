<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Subjects | {{ config('app.name', 'E-XAM') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        x-data="{ sidebarOpen: false, isLoggingOut: false }"
        @keydown.escape.window="sidebarOpen = false"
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
                        <h1 class="text-base font-semibold text-slate-900">Subjects</h1>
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

                <main class="mx-auto max-w-7xl px-4 py-7 sm:px-7 lg:py-9">
                    <div class="mb-5 flex justify-end">
                        <button
                            type="button"
                            id="create-subject"
                            @disabled($classGrades->isEmpty())
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none"
                        >
                            <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                            Add subject
                        </button>
                    </div>

                    @if ($classGrades->isEmpty())
                        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            <a href="{{ route('admin.class-grades.index') }}" class="font-semibold underline underline-offset-2">Add a class grade</a>
                            <span> before creating subjects.</span>
                        </div>
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[700px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">Subject</th>
                                        <th scope="col" class="px-6 py-3">Class grade</th>
                                        <th scope="col" class="px-6 py-3">Questions</th>
                                        <th scope="col" class="px-6 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($subjects as $subject)
                                        <tr>
                                            <td class="px-6 py-4 font-medium text-slate-900">{{ $subject->subject_name }}</td>
                                            <td class="px-6 py-4 text-slate-600">
                                                {{ $subject->classGrade->school_category }}
                                                @if ($subject->classGrade->class_number)
                                                    <span class="text-slate-400">·</span> {{ $subject->classGrade->class_number }}
                                                @endif
                                                @if ($subject->classGrade->class_name)
                                                    <span class="text-slate-400">·</span> {{ $subject->classGrade->class_name }}
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-slate-600">{{ count($subject->questions ?? []) }}</td>
                                            <td class="px-6 py-4">
                                                <div class="flex justify-end gap-2">
                                                    <a
                                                        href="{{ route('admin.subjects.questions.index', $subject) }}"
                                                        class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50"
                                                    >
                                                        Questions
                                                    </a>
                                                    <button
                                                        type="button"
                                                        class="edit-subject rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                                        data-id="{{ $subject->id }}"
                                                        data-name="{{ $subject->subject_name }}"
                                                        data-class-grade-id="{{ $subject->class_grade_id }}"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="delete-subject rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                        data-id="{{ $subject->id }}"
                                                        data-name="{{ $subject->subject_name }}"
                                                    >
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-6 py-12 text-center">
                                                <span class="mx-auto flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                                    <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                                </span>
                                                <p class="mt-3 text-sm font-medium text-slate-700">No subjects yet</p>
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

        <template id="class-grade-options">
            <option value="">Select class grade</option>
            @foreach ($classGrades as $classGrade)
                <option value="{{ $classGrade->id }}">
                    {{ $classGrade->school_category }}{{ $classGrade->class_number ? ' · '.$classGrade->class_number : '' }}{{ $classGrade->class_name ? ' · '.$classGrade->class_name : '' }}
                </option>
            @endforeach
        </template>

        <script>
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const storeUrl = @json(route('admin.subjects.store'));
            const updateUrlTemplate = @json(route('admin.subjects.update', ['subject' => '__id__']));
            const deleteUrlTemplate = @json(route('admin.subjects.destroy', ['subject' => '__id__']));
            const classGradeOptions = document.getElementById('class-grade-options').innerHTML;

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                })[character]);
            }

            async function sendSubjectRequest(url, method, values) {
                let response;

                try {
                    response = await fetch(url, {
                        method,
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        ...(values ? { body: JSON.stringify(values) } : {}),
                    });
                } catch {
                    window.Swal.showValidationMessage('The server could not be reached. Please try again.');

                    return false;
                }

                if (!response.ok) {
                    const result = await response.json();
                    const validationErrors = Object.values(result.errors ?? {}).flat();

                    window.Swal.showValidationMessage(
                        validationErrors.join(' ') || result.message || 'The request could not be completed.',
                    );

                    return false;
                }

                return response.json();
            }

            async function openSubjectDialog(subject = null) {
                const isEditing = subject !== null;
                const url = isEditing
                    ? updateUrlTemplate.replace('__id__', encodeURIComponent(subject.id))
                    : storeUrl;
                const dialog = await window.Swal.fire({
                    title: isEditing ? 'Edit subject' : 'Add subject',
                    html: `
                        <div class="space-y-4 text-left">
                            <label class="block text-sm font-medium text-slate-700" for="swal-subject-name">
                                Subject name
                                <input
                                    id="swal-subject-name"
                                    maxlength="255"
                                    value="${escapeHtml(subject?.subject_name)}"
                                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                            </label>
                            <label class="block text-sm font-medium text-slate-700" for="swal-class-grade">
                                Class grade
                                <select
                                    id="swal-class-grade"
                                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >${classGradeOptions}</select>
                            </label>
                        </div>
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !window.Swal.isLoading(),
                    allowEscapeKey: () => !window.Swal.isLoading(),
                    confirmButtonText: isEditing ? 'Save changes' : 'Create subject',
                    cancelButtonText: 'Cancel',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700',
                        cancelButton: 'ml-2 rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200',
                    },
                    didOpen: () => {
                        const gradeSelect = document.getElementById('swal-class-grade');
                        gradeSelect.value = subject?.class_grade_id ?? '';
                    },
                    preConfirm: () => window.withModalButtonLoading(
                        'Saving…',
                        () => sendSubjectRequest(
                            url,
                            isEditing ? 'PUT' : 'POST',
                            {
                                subject_name: document.getElementById('swal-subject-name').value.trim(),
                                class_grade_id: Number(document.getElementById('swal-class-grade').value),
                            },
                        ),
                    ),
                });

                if (!dialog.isConfirmed) {
                    return;
                }

                await window.Swal.fire({
                    icon: 'success',
                    title: 'Saved',
                    text: dialog.value.message,
                    timer: 1200,
                    showConfirmButton: false,
                });

                window.location.reload();
            }

            document.getElementById('create-subject').addEventListener('click', () => {
                openSubjectDialog();
            });

            document.querySelectorAll('.edit-subject').forEach((button) => {
                button.addEventListener('click', () => {
                    openSubjectDialog({
                        id: button.dataset.id,
                        subject_name: button.dataset.name,
                        class_grade_id: button.dataset.classGradeId,
                    });
                });
            });

            document.querySelectorAll('.delete-subject').forEach((button) => {
                button.addEventListener('click', async () => {
                    const confirmation = await window.Swal.fire({
                        icon: 'warning',
                        title: 'Delete subject?',
                        text: button.dataset.name,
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
                        preConfirm: () => window.withModalButtonLoading(
                            'Deleting…',
                            () => sendSubjectRequest(
                                deleteUrlTemplate.replace('__id__', encodeURIComponent(button.dataset.id)),
                                'DELETE',
                            ),
                        ),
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
        </script>
    </body>
</html>

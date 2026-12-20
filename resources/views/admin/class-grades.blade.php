<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Manage class grades | {{ config('app.name', 'E-XAM') }}</title>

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
                    <a
                        href="{{ route('admin.class-grades.index') }}"
                        aria-current="page"
                        class="flex items-center gap-3 rounded-xl bg-indigo-500/15 px-3 py-2.5 text-sm font-medium text-white"
                    >
                        <i class="fa-solid fa-layer-group w-5 text-center text-indigo-300" aria-hidden="true"></i>
                        Class Grades
                    </a>
                    <a href="{{ route('admin.subjects.index') }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-book-open w-5 text-center" aria-hidden="true"></i>
                        Subjects
                    </a>
                    <a href="{{ route('admin.students.index') }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-users w-5 text-center" aria-hidden="true"></i>
                        Students
                    </a>
                    <a href="{{ route('admin.rewards.index') }}" @if (request()->routeIs('admin.rewards.*', 'admin.reward-requests.*')) aria-current="page" @endif class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm transition {{ request()->routeIs('admin.rewards.*', 'admin.reward-requests.*') ? 'bg-indigo-500/15 font-medium text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-gift w-5 text-center {{ request()->routeIs('admin.rewards.*', 'admin.reward-requests.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                        Rewards
                    </a>
                    <a href="{{ route('admin.exam-history.index') }}" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-clock-rotate-left w-5 text-center" aria-hidden="true"></i>
                        Exam History
                    </a>
                    <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.show')) aria-current="page" @endif class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm transition {{ request()->routeIs('profile.show') ? 'bg-indigo-500/15 font-medium text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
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
                        <h1 class="text-base font-semibold text-slate-900">Class Grades</h1>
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
                                    <i
                                        x-show="!isLoggingOut"
                                        style="display: none"
                                        class="fa-solid fa-arrow-right-from-bracket"
                                        aria-hidden="true"
                                    ></i>
                                    <i
                                        x-show="isLoggingOut"
                                        style="display: none"
                                        class="fa-solid fa-spinner animate-spin"
                                        aria-hidden="true"
                                    ></i>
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
                            id="create-class-grade"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
                        >
                            <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                            Add class grade
                        </button>
                    </div>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[640px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">Class name</th>
                                        <th scope="col" class="px-6 py-3">Class number</th>
                                        <th scope="col" class="px-6 py-3">School category</th>
                                        <th scope="col" class="px-6 py-3">Subjects</th>
                                        <th scope="col" class="px-6 py-3 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($classGrades as $classGrade)
                                        <tr>
                                            <td class="px-6 py-4 font-medium text-slate-900">{{ $classGrade->class_name ?: '—' }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $classGrade->class_number ?? '—' }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $classGrade->school_category ?: '—' }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $classGrade->subjects_count }}</td>
                                            <td class="px-6 py-4">
                                                <div class="flex justify-end gap-2">
                                                    <button
                                                        type="button"
                                                        class="edit-class-grade rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                                        data-id="{{ $classGrade->id }}"
                                                        data-class-name="{{ $classGrade->class_name }}"
                                                        data-class-number="{{ $classGrade->class_number }}"
                                                        data-school-category="{{ $classGrade->school_category }}"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="delete-class-grade rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                                        data-id="{{ $classGrade->id }}"
                                                    >
                                                        Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-6 py-12 text-center">
                                                <span class="mx-auto flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                                                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                                </span>
                                                <p class="mt-3 text-sm font-medium text-slate-700">No class grades yet</p>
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

        <script>
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const storeUrl = @json(route('admin.class-grades.store'));
            const updateUrlTemplate = @json(route('admin.class-grades.update', ['classGrade' => '__id__']));
            const deleteUrlTemplate = @json(route('admin.class-grades.destroy', ['classGrade' => '__id__']));

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (character) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                })[character]);
            }

            async function saveClassGrade(url, method, values) {
                let response;

                try {
                    response = await fetch(url, {
                        method,
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(values),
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

            async function openClassGradeDialog(classGrade = null) {
                const isEditing = classGrade !== null;
                const url = isEditing
                    ? updateUrlTemplate.replace('__id__', encodeURIComponent(classGrade.id))
                    : storeUrl;
                const result = await window.Swal.fire({
                    title: isEditing ? 'Edit class grade' : 'Add class grade',
                    html: `
                        <div class="space-y-3 text-left">
                            <label class="block text-sm font-medium text-slate-700" for="swal-class-name">
                                Class name
                                <input id="swal-class-name" class="swal2-input !mx-0 !mt-1 !w-full" maxlength="255" value="${escapeHtml(classGrade?.className)}">
                            </label>
                            <label class="block text-sm font-medium text-slate-700" for="swal-class-number">
                                Class number
                                <input id="swal-class-number" class="swal2-input !mx-0 !mt-1 !w-full" type="number" min="1" step="1" value="${escapeHtml(classGrade?.classNumber)}">
                            </label>
                            <label class="block text-sm font-medium text-slate-700" for="swal-school-category">
                                School category
                                <input id="swal-school-category" class="swal2-input !mx-0 !mt-1 !w-full" maxlength="255" value="${escapeHtml(classGrade?.schoolCategory)}">
                            </label>
                        </div>
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !window.Swal.isLoading(),
                    allowEscapeKey: () => !window.Swal.isLoading(),
                    confirmButtonText: isEditing ? 'Save changes' : 'Create class grade',
                    cancelButtonText: 'Cancel',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-2xl',
                        confirmButton: 'rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700',
                        cancelButton: 'ml-2 rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200',
                    },
                    preConfirm: () => window.withModalButtonLoading(
                        'Saving…',
                        () => saveClassGrade(
                            url,
                            isEditing ? 'PUT' : 'POST',
                            {
                                class_name: document.getElementById('swal-class-name').value.trim() || null,
                                class_number: document.getElementById('swal-class-number').value === ''
                                    ? null
                                    : Number(document.getElementById('swal-class-number').value),
                                school_category: document.getElementById('swal-school-category').value.trim() || null,
                            },
                        ),
                    ),
                });

                if (!result.isConfirmed) {
                    return;
                }

                await window.Swal.fire({
                    icon: 'success',
                    title: 'Saved',
                    text: result.value.message,
                    timer: 1300,
                    showConfirmButton: false,
                });

                window.location.reload();
            }

            document.getElementById('create-class-grade').addEventListener('click', () => {
                openClassGradeDialog();
            });

            document.querySelectorAll('.edit-class-grade').forEach((button) => {
                button.addEventListener('click', () => {
                    openClassGradeDialog({
                        id: button.dataset.id,
                        className: button.dataset.className,
                        classNumber: button.dataset.classNumber,
                        schoolCategory: button.dataset.schoolCategory,
                    });
                });
            });

            document.querySelectorAll('.delete-class-grade').forEach((button) => {
                button.addEventListener('click', async () => {
                    const confirmation = await window.Swal.fire({
                        icon: 'warning',
                        title: 'Delete this class grade?',
                        text: 'Class grades with assigned subjects cannot be deleted.',
                        showCancelButton: true,
                        showLoaderOnConfirm: true,
                        allowOutsideClick: () => !window.Swal.isLoading(),
                        allowEscapeKey: () => !window.Swal.isLoading(),
                        confirmButtonText: 'Delete',
                        cancelButtonText: 'Keep it',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-2xl',
                            confirmButton: 'rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700',
                            cancelButton: 'ml-2 rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200',
                        },
                        preConfirm: () => window.withModalButtonLoading(
                            'Deleting…',
                            () => saveClassGrade(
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
                        timer: 1300,
                        showConfirmButton: false,
                    });

                    window.location.reload();
                });
            });
        </script>
    </body>
</html>

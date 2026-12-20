<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Students | {{ config('app.name', 'E-XAM') }}</title>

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
                <div class="flex h-16 items-center border-b border-white/10 px-5">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 text-base font-semibold tracking-wide text-white">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-indigo-500 text-white">
                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                        </span>
                        E-XAM
                    </a>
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
                    <a href="{{ route('admin.subjects.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-white/5 hover:text-white">
                        <i class="fa-solid fa-book-open w-5 text-center" aria-hidden="true"></i>
                        Subjects
                    </a>
                    <a href="{{ route('admin.students.index') }}" aria-current="page" class="flex items-center gap-3 rounded-xl bg-indigo-500/15 px-3 py-2.5 text-sm font-medium text-white">
                        <i class="fa-solid fa-users w-5 text-center text-indigo-300" aria-hidden="true"></i>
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
                        <h1 class="text-base font-semibold text-slate-900">Students</h1>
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
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-700 active:scale-95"
                                >
                                    <i x-show="!isLoggingOut" style="display: none" class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                                    <i x-show="isLoggingOut" style="display: none" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                    <span x-text="isLoggingOut ? 'Signing out' : 'Sign out'">Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="mx-auto max-w-7xl space-y-5 px-4 py-7 sm:px-7 lg:py-9">
                    @if (session('status'))
                        <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </p>
                    @endif

                    @if ($errors->any())
                        <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                            {{ $errors->first() }}
                        </p>
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[680px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th scope="col" class="px-6 py-3">Student</th>
                                        <th scope="col" class="px-6 py-3">Email</th>
                                        <th scope="col" class="px-6 py-3">Class grade</th>
                                        <th scope="col" class="px-6 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($students as $student)
                                        <tr>
                                            <td class="px-6 py-4 font-medium text-slate-900">{{ $student->name }}</td>
                                            <td class="px-6 py-4 text-slate-600">{{ $student->email }}</td>
                                            <td colspan="2" class="px-6 py-3">
                                                <form
                                                    x-data="{ isSaving: false }"
                                                    @submit.prevent="if (!isSaving) { isSaving = true; setTimeout(() => $el.submit(), 120); }"
                                                    method="POST"
                                                    action="{{ route('admin.students.update', $student) }}"
                                                    class="flex flex-wrap items-center justify-end gap-2"
                                                >
                                                    @csrf
                                                    @method('PUT')
                                                    <label class="sr-only" for="class-grade-{{ $student->id }}">Class grade for {{ $student->name }}</label>
                                                    <select
                                                        id="class-grade-{{ $student->id }}"
                                                        name="class_grade_id"
                                                        class="min-w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/10"
                                                    >
                                                        <option value="">Unassigned</option>
                                                        @foreach ($classGrades as $classGrade)
                                                            <option value="{{ $classGrade->id }}" @selected($student->class_grade_id === $classGrade->id)>
                                                                {{ $classGrade->class_name ?: 'Grade '.$classGrade->class_number }} · {{ $classGrade->school_category }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <button
                                                        type="submit"
                                                        :disabled="isSaving"
                                                        :aria-busy="isSaving"
                                                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-wait disabled:opacity-70"
                                                    >
                                                        <i x-show="isSaving" style="display: none" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                                        <span x-text="isSaving ? 'Saving…' : 'Save'">Save</span>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-6 py-12 text-center text-sm text-slate-500">No student accounts</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                </main>
            </div>
        </div>
    </body>
</html>

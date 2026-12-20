<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('page-title', 'E-XAM') | {{ config('app.name', 'E-XAM') }}</title>

        <style>
            [x-cloak] {
                display: none !important;
            }
        </style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    @php($examInProgress = request()->routeIs('student.exams.show'))
    <body
        x-data="{ sidebarOpen: false, isLoggingOut: false, examInProgress: @js($examInProgress) }"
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
                id="portal-sidebar"
                class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col overflow-y-auto border-r border-slate-800 bg-slate-950 text-slate-300 transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
                :class="sidebarOpen ? '!translate-x-0' : ''"
            >
                <div @if ($examInProgress) inert @endif class="flex h-16 items-center border-b border-white/10 px-5">
                    <a href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('student.subjects.index') }}" class="flex items-center gap-3 text-base font-semibold tracking-wide text-white">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-indigo-500 text-white">
                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                        </span>
                        E-XAM
                    </a>
                </div>

                <nav aria-label="Main navigation" @if ($examInProgress) inert @endif class="flex-1 space-y-1 px-3 py-5">
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-chart-line w-5 text-center {{ request()->routeIs('admin.dashboard') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Dashboard
                        </a>
                        <a href="{{ route('admin.class-grades.index') }}" @if (request()->routeIs('admin.class-grades.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.class-grades.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-layer-group w-5 text-center {{ request()->routeIs('admin.class-grades.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Class Grades
                        </a>
                        <a href="{{ route('admin.subjects.index') }}" @if (request()->routeIs('admin.subjects.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.subjects.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-book-open w-5 text-center {{ request()->routeIs('admin.subjects.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Subjects
                        </a>
                        <a href="{{ route('admin.students.index') }}" @if (request()->routeIs('admin.students.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.students.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-users w-5 text-center {{ request()->routeIs('admin.students.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Students
                        </a>
                        <a href="{{ route('admin.rewards.index') }}" @if (request()->routeIs('admin.rewards.*', 'admin.reward-requests.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.rewards.*', 'admin.reward-requests.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-gift w-5 text-center {{ request()->routeIs('admin.rewards.*', 'admin.reward-requests.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Rewards
                        </a>
                        <a href="{{ route('admin.exam-history.index') }}" @if (request()->routeIs('admin.exam-history.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('admin.exam-history.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-clock-rotate-left w-5 text-center {{ request()->routeIs('admin.exam-history.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Exam History
                        </a>
                    @else
                        <a href="{{ route('student.subjects.index') }}" @if (request()->routeIs('student.subjects.index', 'student.exams.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('student.subjects.index', 'student.exams.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-book-open w-5 text-center {{ request()->routeIs('student.subjects.index', 'student.exams.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Exams
                        </a>
                        <a href="{{ route('student.history.index') }}" @if (request()->routeIs('student.history.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('student.history.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-clock-rotate-left w-5 text-center {{ request()->routeIs('student.history.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Exam History
                        </a>
                        <a href="{{ route('student.rewards.index') }}" @if (request()->routeIs('student.rewards.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('student.rewards.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-gift w-5 text-center {{ request()->routeIs('student.rewards.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Rewards
                        </a>
                        <a href="{{ route('student.semesterial-rewarding.index') }}" @if (request()->routeIs('student.semesterial-rewarding.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('student.semesterial-rewarding.*') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                            <i class="fa-solid fa-file-circle-check w-5 text-center {{ request()->routeIs('student.semesterial-rewarding.*') ? 'text-indigo-300' : '' }}" aria-hidden="true"></i>
                            Semesterial Rewarding
                        </a>
                        <span aria-disabled="true" title="Admin access only" class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500/60">
                            <i class="fa-solid fa-layer-group w-5 text-center" aria-hidden="true"></i>
                            Class Grades
                            <i class="fa-solid fa-lock ml-auto text-xs" aria-hidden="true"></i>
                        </span>
                        <span aria-disabled="true" title="Admin access only" class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-500/60">
                            <i class="fa-solid fa-book w-5 text-center" aria-hidden="true"></i>
                            Subject Management
                            <i class="fa-solid fa-lock ml-auto text-xs" aria-hidden="true"></i>
                        </span>
                    @endif

                    <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.show')) aria-current="page" @endif class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('profile.show') ? 'bg-indigo-500/15 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white' }}">
                        <i class="fa-solid fa-user w-5 text-center" aria-hidden="true"></i>
                        Profile
                    </a>
                </nav>

                @if (auth()->user()->role !== 'admin')
                    <div class="border-t border-white/10 px-5 py-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total points</p>
                        <p class="mt-1 text-xl font-semibold text-white">{{ number_format(auth()->user()->total_points) }}</p>
                    </div>
                @endif

                @if ($examInProgress)
                    <div role="status" aria-live="polite" class="absolute inset-0 z-50 flex items-center justify-center bg-slate-950/75 px-5 text-center backdrop-blur-md">
                        <div class="w-full max-w-[13rem] rounded-2xl border border-amber-400/20 bg-slate-900/90 p-5 shadow-xl">
                            <span class="mx-auto flex size-11 items-center justify-center rounded-xl bg-amber-400/10 text-amber-300">
                                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            </span>
                            <p class="mt-4 text-sm font-semibold text-white">Exam in progress</p>
                            <p class="mt-2 text-xs leading-5 text-slate-300">Navigation is locked while you complete this exam. Submit your answers to finish.</p>
                        </div>
                    </div>
                @endif
            </aside>

            <div class="min-w-0 flex-1">
                <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
                    <div class="flex h-16 items-center gap-4 px-4 sm:px-7">
                        <button
                            type="button"
                            aria-label="Open navigation"
                            aria-controls="portal-sidebar"
                            :aria-expanded="sidebarOpen.toString()"
                            @click="sidebarOpen = true"
                            class="flex size-10 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-50 lg:hidden"
                        >
                            <i class="fa-solid fa-bars" aria-hidden="true"></i>
                        </button>
                        <h1 class="text-base font-semibold text-slate-900">@yield('page-title', 'E-XAM')</h1>
                        <div class="ml-auto flex items-center gap-3">
                            @if (auth()->user()->role !== 'admin')
                                <span class="hidden rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 sm:inline">
                                    {{ number_format(auth()->user()->total_points) }} pts
                                </span>
                            @endif
                            @if ($examInProgress)
                                <button type="button" disabled aria-disabled="true" class="inline-flex items-center gap-2 rounded-lg px-2 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-indigo-700">
                                    <span class="flex size-8 items-center justify-center rounded-full bg-indigo-50 text-indigo-700">
                                        <i class="fa-solid fa-user text-xs" aria-hidden="true"></i>
                                    </span>
                                    <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                                </button>
                            @else
                                <a href="{{ route('profile.show') }}" class="inline-flex items-center gap-2 rounded-lg px-2 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-indigo-700">
                                    <span class="flex size-8 items-center justify-center rounded-full bg-indigo-50 text-indigo-700">
                                        <i class="fa-solid fa-user text-xs" aria-hidden="true"></i>
                                    </span>
                                    <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                                </a>
                            @endif
                            <form
                                method="POST"
                                action="{{ route('logout') }}"
                                @submit.prevent="if (examInProgress) return; isLoggingOut = true; setTimeout(() => $el.submit(), 120)"
                            >
                                @csrf
                                <button
                                    type="submit"
                                    @if ($examInProgress) disabled aria-disabled="true" title="Sign out is unavailable while an exam is in progress." @endif
                                    :disabled="isLoggingOut || examInProgress"
                                    :class="isLoggingOut ? 'cursor-wait bg-indigo-100 text-indigo-800' : ''"
                                    class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-700 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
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
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') | {{ config('app.name', 'E-XAM') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <main class="min-h-screen lg:flex">
            <section class="relative hidden min-h-screen overflow-hidden bg-slate-950 text-white lg:flex lg:w-[46%] lg:flex-col lg:justify-between lg:px-14 lg:py-12 xl:px-20">
                <div class="pointer-events-none absolute -left-32 top-1/4 size-96 rounded-full bg-indigo-600/20 blur-3xl"></div>
                <div class="pointer-events-none absolute -right-24 bottom-0 size-80 rounded-full bg-cyan-400/10 blur-3xl"></div>

                <a href="{{ route('login') }}" class="relative flex w-fit items-center gap-3 text-lg font-bold tracking-wide text-white">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-indigo-500 text-white shadow-lg shadow-indigo-950/40">
                        <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                    </span>
                    E-XAM
                </a>

                <div class="relative max-w-lg py-16">
                    <p class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs font-semibold tracking-wide text-indigo-200">
                        <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                        YOUR SPACE TO SUCCEED
                    </p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">
                        Make every study session count.
                    </h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-slate-300">
                        A calmer place to prepare, practice, and show what you know.
                    </p>

                    <div class="mt-10 flex items-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-cyan-400/10 text-cyan-300">
                            <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-white">Stay focused on your goals</p>
                            <p class="mt-1 text-sm text-slate-400">Your next step starts with showing up.</p>
                        </div>
                    </div>
                </div>

                <p class="relative text-xs text-slate-500">&copy; {{ date('Y') }} E-XAM</p>
            </section>

            <section class="flex min-h-screen flex-1 items-center justify-center px-5 py-10 sm:px-10 lg:px-12">
                <div class="w-full max-w-md">
                    <a href="{{ route('login') }}" class="mb-10 flex w-fit items-center gap-2.5 text-base font-bold tracking-wide text-slate-900 lg:hidden">
                        <span class="flex size-9 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                        </span>
                        E-XAM
                    </a>

                    @yield('auth-content')

                    <p class="mt-10 text-center text-xs leading-5 text-slate-400">
                        By continuing, you agree to use this platform responsibly.
                    </p>
                </div>
            </section>
        </main>
    </body>
</html>

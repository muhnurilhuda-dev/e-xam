@extends('layouts.auth')

@section('title', 'Sign in')

@section('auth-content')
    <div class="mb-8">
        <p class="mb-3 text-sm font-semibold text-indigo-600">WELCOME BACK</p>
        <h2 class="text-3xl font-semibold tracking-tight text-slate-950">Sign in to your account</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Pick up where you left off and keep moving forward.</p>
    </div>

    @if (session('status'))
        <p class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </p>
    @endif

    <form
        x-data="{ showPassword: false, isSubmitting: false }"
        @submit.prevent="if (!isSubmitting) { isSubmitting = true; setTimeout(() => $el.submit(), 120); }"
        method="POST"
        action="{{ route('login.store') }}"
        class="space-y-5"
    >
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
            <div class="relative">
                <i class="fa-regular fa-envelope pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="you@example.com"
                    class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                >
            </div>
            @error('email')
                <p class="mt-2 text-sm text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                <span class="text-xs font-medium text-slate-400">Forgot password?</span>
            </div>
            <div class="relative">
                <i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    type="password"
                    autocomplete="current-password"
                    required
                    placeholder="Enter your password"
                    class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    class="absolute right-3 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                >
                    <i :class="showPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye'" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            Keep me signed in
        </label>

        <button
            type="submit"
            :disabled="isSubmitting"
            :aria-busy="isSubmitting"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3.5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20 disabled:cursor-wait disabled:opacity-70"
        >
            <i x-show="isSubmitting" style="display: none" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
            <span x-text="isSubmitting ? 'Signing in…' : 'Sign in'">Sign in</span>
            <i x-show="!isSubmitting" class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </button>
    </form>

    <p class="mt-7 text-center text-sm text-slate-500">
        New to E-XAM?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Create an account</a>
    </p>
@endsection

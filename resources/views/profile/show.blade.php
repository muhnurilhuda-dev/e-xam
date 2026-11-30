@extends('layouts.portal')

@section('page-title', 'Profile')

@section('content')
    <section class="mx-auto max-w-3xl space-y-5">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Profile</h2>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="flex items-center gap-4 border-b border-slate-100 pb-5">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-indigo-50 text-xl text-indigo-600">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="truncate text-lg font-semibold text-slate-900">{{ $user->name }}</h3>
                    <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="grid gap-4 pt-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Account type</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-900">{{ $user->role === 'admin' ? 'Administrator' : 'Student' }}</dd>
                </div>
                @if ($user->role !== 'admin')
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Class grade</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-900">
                            @if ($user->classGrade)
                                {{ $user->classGrade->class_name ?: 'Grade '.$user->classGrade->class_number }}
                                @if ($user->classGrade->school_category)
                                    · {{ $user->classGrade->school_category }}
                                @endif
                            @else
                                Unassigned
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total points</dt>
                        <dd class="mt-1 text-lg font-semibold text-indigo-700">{{ number_format($user->total_points) }}</dd>
                    </div>
                @endif
            </dl>
        </div>
    </section>
@endsection

@extends('layouts.portal')

@section('page-title', 'Rewards')

@section('content')
    <div class="space-y-8">
        <section class="relative overflow-hidden rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-600 p-6 text-white shadow-sm sm:p-8">
            <div class="pointer-events-none absolute -right-10 -top-16 size-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-5">
                <div>
                    <p class="text-sm font-semibold text-indigo-100">Your points, your rewards</p>
                    <h2 class="mt-2 text-3xl font-semibold tracking-tight">Reward store</h2>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-indigo-100">Redeem your points for rewards. Requests are reviewed by an administrator; rejected requests are refunded.</p>
                </div>
                <div class="rounded-2xl border border-white/20 bg-white/10 px-5 py-3 backdrop-blur">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-100">Available points</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format(auth()->user()->total_points) }}</p>
                </div>
            </div>
        </section>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</p>
        @endif

        <section aria-labelledby="available-rewards-title" class="space-y-4">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Browse</p>
                    <h2 id="available-rewards-title" class="mt-1 text-xl font-semibold tracking-tight text-slate-950">Available rewards</h2>
                </div>
                <span class="text-sm text-slate-500">{{ $rewards->count() }} {{ \Illuminate\Support\Str::plural('reward', $rewards->count()) }}</span>
            </div>

            @if ($rewards->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <i class="fa-solid fa-gift text-lg" aria-hidden="true"></i>
                    </span>
                    <p class="mt-4 font-semibold text-slate-900">No rewards available yet</p>
                    <p class="mt-1 text-sm text-slate-500">Check back later for new rewards.</p>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($rewards as $reward)
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                            <div class="mb-4 overflow-hidden rounded-xl border border-slate-100 bg-slate-50">
                                @if ($reward->image_url)
                                    <img src="{{ $reward->image_url }}" alt="{{ $reward->name }}" loading="lazy" decoding="async" class="aspect-[16/10] w-full object-cover">
                                @else
                                    <div class="flex aspect-[16/10] items-center justify-center text-indigo-300">
                                        <i class="fa-solid fa-gift text-3xl" aria-hidden="true"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                    <i class="fa-solid fa-gift" aria-hidden="true"></i>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
                                    <i class="fa-solid fa-coins" aria-hidden="true"></i>
                                    {{ number_format($reward->points_cost) }} pts
                                </span>
                            </div>
                            <h3 class="mt-4 text-lg font-semibold text-slate-950">{{ $reward->name }}</h3>
                            <p class="mt-2 min-h-12 text-sm leading-6 text-slate-600">{{ $reward->description ?: 'A reward from your school.' }}</p>
                            <div class="mt-auto pt-5">
                                @if (auth()->user()->total_points >= $reward->points_cost)
                                    <form
                                        x-data="{ loading: false }"
                                        data-reward-name="{{ $reward->name }}"
                                        data-points-cost="{{ $reward->points_cost }}"
                                        method="POST"
                                        action="{{ route('student.rewards.requests.store', $reward) }}"
                                        @submit.prevent="if (loading || !window.confirm('Request ' + $el.dataset.rewardName + ' for ' + $el.dataset.pointsCost + ' points?')) return; loading = true; $el.submit()"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            :disabled="loading"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 active:scale-[0.99] disabled:cursor-wait disabled:opacity-70"
                                        >
                                            <i x-show="!loading" class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                            <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                            <span x-text="loading ? 'Requesting…' : 'Redeem reward'">Redeem reward</span>
                                        </button>
                                    </form>
                                @else
                                    <p class="rounded-xl bg-slate-100 px-4 py-3 text-center text-sm font-medium text-slate-500">
                                        Need {{ number_format($reward->points_cost - auth()->user()->total_points) }} more points
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-labelledby="reward-history-title" class="space-y-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Your activity</p>
                <h2 id="reward-history-title" class="mt-1 text-xl font-semibold tracking-tight text-slate-950">My reward requests</h2>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @if ($rewardRequests->isEmpty())
                    <div class="px-6 py-10 text-center">
                        <p class="font-medium text-slate-800">You haven't requested a reward yet</p>
                        <p class="mt-1 text-sm text-slate-500">Your requests and their review status will appear here.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Reward</th>
                                    <th scope="col" class="px-5 py-3">Points</th>
                                    <th scope="col" class="px-5 py-3">Requested</th>
                                    <th scope="col" class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rewardRequests as $rewardRequest)
                                    <tr>
                                        <td class="px-5 py-4 font-medium text-slate-900">{{ $rewardRequest->reward_name }}</td>
                                        <td class="px-5 py-4 text-slate-600">{{ number_format($rewardRequest->points_cost) }} pts</td>
                                        <td class="px-5 py-4 text-slate-600">{{ $rewardRequest->created_at->format('M j, Y g:i A') }}</td>
                                        <td class="px-5 py-4">
                                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ match ($rewardRequest->status) {
                                                'accepted' => 'bg-emerald-50 text-emerald-700',
                                                'rejected' => 'bg-rose-50 text-rose-700',
                                                default => 'bg-amber-50 text-amber-800',
                                            } }}">
                                                {{ ucfirst($rewardRequest->status) }}
                                                @if ($rewardRequest->status === 'rejected')
                                                    · points refunded
                                                @endif
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($rewardRequests->hasPages())
                        <div class="border-t border-slate-100 px-5 py-4">{{ $rewardRequests->links() }}</div>
                    @endif
                @endif
            </div>
        </section>
    </div>
@endsection

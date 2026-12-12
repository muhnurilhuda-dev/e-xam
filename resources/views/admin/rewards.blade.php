@extends('layouts.portal')

@section('page-title', 'Rewards')

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Student points program</p>
                <h2 class="mt-1 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Reward management</h2>
                <p class="mt-2 text-sm text-slate-600">Create the rewards students can request and review their redemptions.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="#pending-requests" class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">
                    <i class="fa-solid fa-inbox" aria-hidden="true"></i>
                    Pending requests
                    @if ($pendingRequests->total() > 0)
                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs">{{ $pendingRequests->total() }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.semesterial-reward-requests.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-white px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:bg-amber-50">
                    <i class="fa-solid fa-file-circle-check" aria-hidden="true"></i>
                    Pending semester reports
                    @if ($pendingSemesterialReports > 0)
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs">{{ $pendingSemesterialReports }}</span>
                    @endif
                </a>
            </div>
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

        <section aria-labelledby="catalog-title" class="space-y-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Catalog</p>
                <h2 id="catalog-title" class="mt-1 text-xl font-semibold tracking-tight text-slate-950">Manage rewards</h2>
            </div>

            <form
                x-data="{ loading: false }"
                method="POST"
                enctype="multipart/form-data"
                action="{{ route('admin.rewards.store') }}"
                @submit.prevent="if (loading) return; loading = true; $el.submit()"
                class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm sm:p-6"
            >
                @csrf
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
                    <div>
                        <h3 class="font-semibold text-slate-900">Add a reward</h3>
                        <p class="text-sm text-slate-500">The catalog starts empty; add rewards whenever you're ready.</p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <label class="space-y-1.5 text-sm font-medium text-slate-700">
                        <span>Reward name</span>
                        <input name="name" value="{{ old('name') }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10" placeholder="e.g. School merchandise">
                    </label>
                    <label class="space-y-1.5 text-sm font-medium text-slate-700">
                        <span>Points cost</span>
                        <input name="points_cost" type="number" min="1" max="2147483647" value="{{ old('points_cost') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10" placeholder="100">
                    </label>
                    <label class="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                        <span>Description <span class="font-normal text-slate-400">(optional)</span></span>
                        <input name="description" value="{{ old('description') }}" maxlength="2000" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10" placeholder="Tell students what they can redeem">
                    </label>
                    <label class="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                        <span>Reward image <span class="font-normal text-slate-400">(optional)</span></span>
                        <input name="image" type="file" accept=".jpg,.jpeg,.png,.gif,.webp" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                        <span class="block text-xs font-normal text-slate-500">JPG, PNG, GIF, or WebP up to 5 MB. Images are compressed to fit within 720 × 720.</span>
                    </label>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="is_active" value="1" checked class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Available to students
                    </label>
                    <button type="submit" :disabled="loading" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-70">
                        <i x-show="!loading" class="fa-solid fa-plus" aria-hidden="true"></i>
                        <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                        <span x-text="loading ? 'Saving…' : 'Add reward'">Add reward</span>
                    </button>
                </div>
            </form>

            @if ($rewards->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                    <p class="font-medium text-slate-800">No rewards in the catalog</p>
                    <p class="mt-1 text-sm text-slate-500">Add the first reward using the form above.</p>
                </div>
            @else
                <div class="grid gap-4 xl:grid-cols-2">
                    @foreach ($rewards as $reward)
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            @if ($reward->image_url)
                                <img src="{{ $reward->image_url }}" alt="{{ $reward->name }}" loading="lazy" class="mb-4 aspect-[16/9] w-full rounded-xl object-cover">
                            @endif
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                        <i class="fa-solid fa-gift" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <h3 class="font-semibold text-slate-900">{{ $reward->name }}</h3>
                                        <p class="mt-1 text-sm text-slate-500">{{ number_format($reward->points_cost) }} points · {{ $reward->requests_count }} {{ \Illuminate\Support\Str::plural('request', $reward->requests_count) }}</p>
                                    </div>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $reward->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $reward->is_active ? 'Available' : 'Hidden' }}
                                </span>
                            </div>

                            <details class="group mt-4 border-t border-slate-100 pt-4">
                                <summary class="cursor-pointer list-none text-sm font-semibold text-indigo-700 hover:text-indigo-800">
                                    <span class="group-open:hidden">Edit reward</span>
                                    <span class="hidden group-open:inline">Close editor</span>
                                </summary>
                                <form
                                    x-data="{ loading: false }"
                                    method="POST"
                                    enctype="multipart/form-data"
                                    action="{{ route('admin.rewards.update', $reward) }}"
                                    @submit.prevent="if (loading) return; loading = true; $el.submit()"
                                    class="mt-4 space-y-4"
                                >
                                    @csrf
                                    @method('PUT')
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label class="space-y-1.5 text-sm font-medium text-slate-700">
                                            <span>Reward name</span>
                                            <input name="name" value="{{ $reward->name }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                                        </label>
                                        <label class="space-y-1.5 text-sm font-medium text-slate-700">
                                            <span>Points cost</span>
                                            <input name="points_cost" type="number" min="1" max="2147483647" value="{{ $reward->points_cost }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                                        </label>
                                        <label class="space-y-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                                            <span>Description <span class="font-normal text-slate-400">(optional)</span></span>
                                            <textarea name="description" rows="2" maxlength="2000" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">{{ $reward->description }}</textarea>
                                        </label>
                                        <div class="space-y-3 sm:col-span-2">
                                            @if ($reward->image_url)
                                                <div class="flex flex-wrap items-center gap-4">
                                                    <img src="{{ $reward->image_url }}" alt="{{ $reward->name }}" class="size-20 rounded-xl border border-slate-200 object-cover">
                                                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                                                        <input type="hidden" name="remove_image" value="0">
                                                        <input type="checkbox" name="remove_image" value="1" class="size-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                        Remove current image
                                                    </label>
                                                </div>
                                            @endif
                                            <label class="block space-y-1.5 text-sm font-medium text-slate-700">
                                                <span>{{ $reward->image_url ? 'Replace image' : 'Reward image' }} <span class="font-normal text-slate-400">(optional)</span></span>
                                                <input name="image" type="file" accept=".jpg,.jpeg,.png,.gif,.webp" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                                <span class="block text-xs font-normal text-slate-500">Leave blank to keep the current image. JPG, PNG, GIF, or WebP up to 5 MB; compressed to 720 × 720.</span>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-between gap-4">
                                        <div>
                                            <input type="hidden" name="is_active" value="0">
                                            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                                                <input type="checkbox" name="is_active" value="1" @checked($reward->is_active) class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                Available to students
                                            </label>
                                        </div>
                                        <button type="submit" :disabled="loading" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-70">
                                            <i x-show="!loading" class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                            <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                            <span x-text="loading ? 'Saving…' : 'Save changes'">Save changes</span>
                                        </button>
                                    </div>
                                </form>

                                @if ($reward->requests_count === 0)
                                    <form
                                        x-data="{ loading: false }"
                                        method="POST"
                                        action="{{ route('admin.rewards.destroy', $reward) }}"
                                        @submit.prevent="if (loading || !window.confirm('Delete this reward?')) return; loading = true; $el.submit()"
                                        class="mt-3 border-t border-slate-100 pt-3"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="loading" class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-wait disabled:opacity-70">
                                            <i x-show="!loading" class="fa-solid fa-trash" aria-hidden="true"></i>
                                            <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                            <span x-text="loading ? 'Deleting…' : 'Delete reward'">Delete reward</span>
                                        </button>
                                    </form>
                                @else
                                    <p class="mt-3 border-t border-slate-100 pt-3 text-xs leading-5 text-slate-500">This reward has request history and cannot be deleted. You can hide it from students instead.</p>
                                @endif
                            </details>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section id="pending-requests" aria-labelledby="pending-requests-title" class="scroll-mt-24 space-y-4">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-amber-700">Needs review</p>
                    <h2 id="pending-requests-title" class="mt-1 text-xl font-semibold tracking-tight text-slate-950">Pending reward requests</h2>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $pendingRequests->total() }} pending</span>
            </div>

            @if ($pendingRequests->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                    <span class="mx-auto flex size-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </span>
                    <p class="mt-3 font-medium text-slate-800">No requests need review</p>
                    <p class="mt-1 text-sm text-slate-500">New student requests will appear in this section.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($pendingRequests as $rewardRequest)
                        <article class="flex flex-col gap-5 rounded-2xl border border-amber-200 bg-white p-5 shadow-sm lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-950">{{ $rewardRequest->reward_name }}</h3>
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">{{ number_format($rewardRequest->points_cost) }} pts</span>
                                </div>
                                <p class="mt-2 text-sm text-slate-600">{{ $rewardRequest->user->name }} <span class="text-slate-400">·</span> {{ $rewardRequest->user->email }}</p>
                                <p class="mt-1 text-xs text-slate-500">Requested {{ $rewardRequest->created_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach (['accepted' => 'Accept', 'rejected' => 'Reject'] as $status => $label)
                                    <form
                                        x-data="{ loading: false }"
                                        method="POST"
                                        action="{{ route('admin.reward-requests.update', $rewardRequest) }}"
                                        @submit.prevent="if (loading || (@js($status === 'rejected') && !window.confirm('Reject this request and refund {{ number_format($rewardRequest->points_cost) }} points to the student?'))) return; loading = true; $el.submit()"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="{{ $status }}">
                                        <button
                                            type="submit"
                                            :disabled="loading"
                                            class="inline-flex min-w-28 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition disabled:cursor-wait disabled:opacity-70 {{ $status === 'accepted' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50' }}"
                                        >
                                            <i x-show="!loading" class="fa-solid {{ $status === 'accepted' ? 'fa-check' : 'fa-xmark' }}" aria-hidden="true"></i>
                                            <i x-cloak x-show="loading" class="fa-solid fa-spinner animate-spin" aria-hidden="true"></i>
                                            <span x-text="loading ? '{{ $status === 'accepted' ? 'Accepting…' : 'Rejecting…' }}' : '{{ $label }}'">{{ $label }}</span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
                @if ($pendingRequests->hasPages())
                    <div>{{ $pendingRequests->links() }}</div>
                @endif
            @endif
        </section>

        <section aria-labelledby="reviewed-requests-title" class="space-y-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">History</p>
                <h2 id="reviewed-requests-title" class="mt-1 text-xl font-semibold tracking-tight text-slate-950">Reviewed requests</h2>
            </div>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @if ($reviewedRequests->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-slate-500">Reviewed requests will appear here.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[720px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Reward</th>
                                    <th scope="col" class="px-5 py-3">Student</th>
                                    <th scope="col" class="px-5 py-3">Points</th>
                                    <th scope="col" class="px-5 py-3">Status</th>
                                    <th scope="col" class="px-5 py-3">Reviewed</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($reviewedRequests as $rewardRequest)
                                    <tr>
                                        <td class="px-5 py-4 font-medium text-slate-900">{{ $rewardRequest->reward_name }}</td>
                                        <td class="px-5 py-4 text-slate-600">{{ $rewardRequest->user->name }}</td>
                                        <td class="px-5 py-4 text-slate-600">{{ number_format($rewardRequest->points_cost) }} pts</td>
                                        <td class="px-5 py-4">
                                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $rewardRequest->status === 'accepted' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                                {{ ucfirst($rewardRequest->status) }}
                                            </span>
                                            @if ($rewardRequest->status === 'rejected')
                                                <span class="ml-1 text-xs text-slate-500">Refunded</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-slate-600">
                                            {{ $rewardRequest->reviewed_at?->format('M j, Y g:i A') }}
                                            @if ($rewardRequest->reviewer)
                                                <span class="block text-xs text-slate-400">by {{ $rewardRequest->reviewer->name }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($reviewedRequests->hasPages())
                        <div class="border-t border-slate-100 px-5 py-4">{{ $reviewedRequests->links() }}</div>
                    @endif
                @endif
            </div>
        </section>
    </div>
@endsection

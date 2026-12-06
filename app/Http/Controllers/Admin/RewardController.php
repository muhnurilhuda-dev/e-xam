<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use App\Models\RewardRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RewardController extends Controller
{
    public function index(): View
    {
        return view('admin.rewards', [
            'rewards' => Reward::query()
                ->withCount('requests')
                ->orderBy('name')
                ->get(),
            'pendingRequests' => RewardRequest::query()
                ->with('user')
                ->where('status', 'requested')
                ->orderBy('created_at')
                ->orderBy('id')
                ->paginate(10, ['*'], 'pending_page'),
            'reviewedRequests' => RewardRequest::query()
                ->with(['user', 'reviewer'])
                ->whereIn('status', ['accepted', 'rejected'])
                ->latest()
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'history_page'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Reward::create($this->validatedData($request));

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', 'Reward created.');
    }

    public function update(Request $request, Reward $reward): RedirectResponse
    {
        $reward->update($this->validatedData($request));

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', 'Reward updated.');
    }

    public function destroy(Reward $reward): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($reward): bool {
            $lockedReward = Reward::query()
                ->whereKey($reward->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReward->requests()->exists()) {
                return false;
            }

            $lockedReward->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->route('admin.rewards.index')
                ->withErrors([
                    'reward' => 'Rewards with redemption requests cannot be deleted. Deactivate this reward instead.',
                ]);
        }

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', 'Reward deleted.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'points_cost' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}

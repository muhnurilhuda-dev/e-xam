<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RewardRequest as RewardRedemptionRequest;
use App\Services\RewardRedemptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RewardRequestController extends Controller
{
    public function update(
        Request $request,
        RewardRedemptionRequest $rewardRequest,
        RewardRedemptionService $redemptionService,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
        ]);

        $redemptionService->review(
            $rewardRequest,
            $request->user(),
            $validated['status'],
        );

        return redirect()
            ->to(route('admin.rewards.index').'#pending-requests')
            ->with('status', 'Reward request '.$validated['status'].'.');
    }
}

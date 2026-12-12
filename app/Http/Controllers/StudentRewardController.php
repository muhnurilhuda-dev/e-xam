<?php

namespace App\Http\Controllers;

use App\Models\Reward;
use App\Models\RewardRequest;
use App\Services\RewardImageStorage;
use App\Services\RewardRedemptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentRewardController extends Controller
{
    public function index(Request $request, RewardImageStorage $imageStorage): View
    {
        abort_if($request->user()->role === 'admin', 403);

        $rewards = Reward::query()
            ->where('is_active', true)
            ->orderBy('points_cost')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $rewards->each(fn (Reward $reward) => $reward->setAttribute(
            'image_url',
            $imageStorage->publicUrl($reward->image_path),
        ));

        return view('student.rewards', [
            'rewards' => $rewards,
            'rewardRequests' => RewardRequest::query()
                ->whereBelongsTo($request->user())
                ->latest()
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    public function store(
        Request $request,
        Reward $reward,
        RewardRedemptionService $redemptionService,
    ): RedirectResponse {
        abort_if($request->user()->role === 'admin', 403);

        $redemptionService->request($request->user(), $reward);

        return redirect()
            ->route('student.rewards.index')
            ->with('status', 'Reward requested. Points were deducted and will be refunded if the request is rejected.');
    }
}

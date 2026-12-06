<?php

namespace App\Services;

use App\Models\Reward;
use App\Models\RewardRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RewardRedemptionService
{
    public function request(User $user, Reward $reward): RewardRequest
    {
        return DB::transaction(function () use ($user, $reward): RewardRequest {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $lockedReward = Reward::query()
                ->whereKey($reward->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedReward->is_active) {
                throw ValidationException::withMessages([
                    'reward' => 'This reward is no longer available.',
                ]);
            }

            $pointsCost = (int) $lockedReward->points_cost;

            if ($lockedUser->total_points < $pointsCost) {
                throw ValidationException::withMessages([
                    'reward' => 'You do not have enough points for this reward.',
                ]);
            }

            $lockedUser->decrement('total_points', $pointsCost);

            return $lockedUser->rewardRequests()->create([
                'reward_id' => $lockedReward->id,
                'reward_name' => $lockedReward->name,
                'points_cost' => $pointsCost,
                'status' => 'requested',
            ]);
        });
    }

    public function review(RewardRequest $rewardRequest, User $admin, string $status): RewardRequest
    {
        if (! in_array($status, ['accepted', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Choose whether to accept or reject this reward request.',
            ]);
        }

        return DB::transaction(function () use ($rewardRequest, $admin, $status): RewardRequest {
            $lockedRequest = RewardRequest::query()
                ->whereKey($rewardRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'requested') {
                throw ValidationException::withMessages([
                    'status' => 'This reward request has already been reviewed.',
                ]);
            }

            if ($status === 'rejected') {
                $requestingUser = User::query()
                    ->whereKey($lockedRequest->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $requestingUser->increment('total_points', $lockedRequest->points_cost);
            }

            $lockedRequest->update([
                'status' => $status,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $lockedRequest->refresh();
        });
    }
}

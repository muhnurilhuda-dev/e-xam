<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use App\Models\RewardRequest;
use App\Models\SemesterialRewardRequest;
use App\Services\RewardImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RewardController extends Controller
{
    public function index(RewardImageStorage $imageStorage): View
    {
        $rewards = Reward::query()
            ->withCount('requests')
            ->orderBy('points_cost')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $rewards->each(fn (Reward $reward) => $reward->setAttribute(
            'image_url',
            $imageStorage->publicUrl($reward->image_path),
        ));

        return view('admin.rewards', [
            'rewards' => $rewards,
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
            'pendingSemesterialReports' => SemesterialRewardRequest::query()
                ->whereHas('subjects', fn ($query) => $query->where('status', 'pending'))
                ->count(),
        ]);
    }

    public function store(Request $request, RewardImageStorage $imageStorage): RedirectResponse
    {
        $validated = $this->validatedData($request, $imageStorage);
        $image = $validated['image'] ?? null;
        unset($validated['image'], $validated['remove_image']);

        $imagePath = $image ? $imageStorage->store($image) : null;
        $created = false;

        try {
            Reward::create([...$validated, 'image_path' => $imagePath]);
            $created = true;
        } finally {
            if (! $created) {
                $imageStorage->delete($imagePath);
            }
        }

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', 'Reward created.');
    }

    public function update(Request $request, Reward $reward, RewardImageStorage $imageStorage): RedirectResponse
    {
        $validated = $this->validatedData($request, $imageStorage);
        $image = $validated['image'] ?? null;
        $removeImage = $request->boolean('remove_image');
        unset($validated['image'], $validated['remove_image']);

        $oldImagePath = $reward->image_path;
        $newImagePath = $image ? $imageStorage->store($image) : null;
        $updated = false;

        try {
            $updated = $reward->update([
                ...$validated,
                'image_path' => $newImagePath ?? ($removeImage ? null : $oldImagePath),
            ]);
        } finally {
            if (! $updated) {
                $imageStorage->delete($newImagePath);
            }
        }

        if ($newImagePath !== null || $removeImage) {
            $imageStorage->delete($oldImagePath);
        }

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', 'Reward updated.');
    }

    public function destroy(Reward $reward, RewardImageStorage $imageStorage): RedirectResponse
    {
        [$deleted, $imagePath] = DB::transaction(function () use ($reward): array {
            $lockedReward = Reward::query()
                ->whereKey($reward->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedReward->requests()->exists()) {
                return [false, null];
            }

            $imagePath = $lockedReward->image_path;
            $lockedReward->delete();

            return [true, $imagePath];
        });

        if (! $deleted) {
            return redirect()
                ->route('admin.rewards.index')
                ->withErrors([
                    'reward' => 'Rewards with redemption requests cannot be deleted. Deactivate this reward instead.',
                ]);
        }

        $imageStorage->delete($imagePath);

        return redirect()
            ->route('admin.rewards.index')
            ->with('status', 'Reward deleted.');
    }

    private function validatedData(Request $request, RewardImageStorage $imageStorage): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'points_cost' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);

        $image = $validated['image'] ?? null;

        if ($image !== null && ($error = $imageStorage->validationError($image)) !== null) {
            throw ValidationException::withMessages(['image' => $error]);
        }

        return $validated;
    }
}

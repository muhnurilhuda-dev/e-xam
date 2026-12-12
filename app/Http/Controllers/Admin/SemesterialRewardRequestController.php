<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SemesterialRewardRequest;
use App\Services\SemesterialReportImageStorage;
use App\Services\SemesterialRewardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemesterialRewardRequestController extends Controller
{
    public function index(): View
    {
        $reports = SemesterialRewardRequest::query()
            ->with('user')
            ->withCount([
                'subjects as pending_subjects_count' => fn ($query) => $query->where('status', 'pending'),
            ])
            ->whereHas('subjects', fn ($query) => $query->where('status', 'pending'))
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(15);

        return view('admin.semesterial-reward-requests.index', ['reports' => $reports]);
    }

    public function show(
        SemesterialRewardRequest $semesterialRewardRequest,
        SemesterialReportImageStorage $imageStorage,
    ): View {
        $semesterialRewardRequest->load(['user', 'subjects.reviewer']);
        $semesterialRewardRequest->setAttribute(
            'image_urls',
            collect($semesterialRewardRequest->image_paths ?? [])
                ->map(fn (string $path): string => $imageStorage->publicUrl($path))
                ->all(),
        );

        return view('admin.semesterial-reward-requests.show', [
            'report' => $semesterialRewardRequest,
        ]);
    }

    public function update(
        Request $request,
        SemesterialRewardRequest $semesterialRewardRequest,
        SemesterialRewardingService $rewardingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*' => ['required', Rule::in(['accepted', 'rejected'])],
        ]);

        $rewardingService->review(
            $semesterialRewardRequest,
            $request->user(),
            $validated['decisions'],
        );

        return redirect()
            ->route('admin.semesterial-reward-requests.show', $semesterialRewardRequest)
            ->with('status', 'Semester report subject decisions saved.');
    }
}

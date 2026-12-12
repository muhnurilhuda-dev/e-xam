<?php

namespace App\Http\Controllers;

use App\Models\SemesterialRewardRequest;
use App\Services\SemesterialReportImageStorage;
use App\Services\SemesterialRewardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SemesterialRewardingController extends Controller
{
    public function index(Request $request, SemesterialReportImageStorage $imageStorage): View
    {
        abort_if($request->user()->role === 'admin', 403);

        $reports = SemesterialRewardRequest::query()
            ->whereBelongsTo($request->user())
            ->with('subjects')
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);

        $reports->getCollection()->each(function (SemesterialRewardRequest $report) use ($imageStorage): void {
            $report->setAttribute(
                'image_urls',
                collect($report->image_paths ?? [])
                    ->map(fn (string $path): string => $imageStorage->publicUrl($path))
                    ->all(),
            );
        });

        return view('student.semesterial-rewarding', ['reports' => $reports]);
    }

    public function store(
        Request $request,
        SemesterialReportImageStorage $imageStorage,
        SemesterialRewardingService $rewardingService,
    ): RedirectResponse {
        $student = $request->user();
        abort_if($student->role === 'admin', 403);

        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:100'],
            'score_type' => ['required', Rule::in(['alphabetical', 'numerical'])],
            'report_images' => ['required', 'array', 'min:1', 'max:5'],
            'report_images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.subject_name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'subjects.*.score' => [
                'required',
                Rule::when(
                    $request->input('score_type') === 'alphabetical',
                    ['string', Rule::in(['A'])],
                    ['integer', 'min:90', 'max:100'],
                ),
            ],
        ], [
            'report_images.required' => 'Upload at least one semester report image.',
            'report_images.min' => 'Upload at least one semester report image.',
            'report_images.max' => 'You can upload up to five semester report images.',
            'report_images.*.image' => 'Semester report files must be valid images.',
            'report_images.*.mimes' => 'Semester report images must be JPG, PNG, GIF, or WebP files.',
            'report_images.*.max' => 'Each semester report image must be no larger than 5 MB.',
            'subjects.required' => 'Add at least one subject and score.',
            'subjects.min' => 'Add at least one subject and score.',
            'subjects.*.subject_name.distinct' => 'Each subject can only be listed once per report.',
            'subjects.*.score.min' => 'Numerical scores must be between 90 and 100.',
            'subjects.*.score.max' => 'Numerical scores must be between 90 and 100.',
        ]);

        foreach ($validated['report_images'] as $index => $file) {
            $imageError = $imageStorage->validationError($file);

            if ($imageError !== null) {
                throw ValidationException::withMessages([
                    'report_images.'.$index => $imageError,
                ]);
            }
        }

        $rewardingService->submit($student, $validated);

        return redirect()
            ->route('student.semesterial-rewarding.index')
            ->with('status', 'Semester report submitted for review.');
    }
}

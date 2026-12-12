<?php

namespace App\Services;

use App\Models\SemesterialRewardRequest;
use App\Models\SemesterialRewardSubject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SemesterialRewardingService
{
    private const POINTS_PER_ACCEPTED_SUBJECT = 100;

    public function __construct(private SemesterialReportImageStorage $imageStorage) {}

    /**
     * @param  array{
     *     period_label: string,
     *     score_type: string,
     *     subjects: array<int, array{subject_name: string, score: string|int}>,
     *     report_images: array<int, \Illuminate\Http\UploadedFile>
     * }  $data
     */
    public function submit(User $student, array $data): SemesterialRewardRequest
    {
        $imagePaths = $this->imageStorage->storeMany($data['report_images'], (int) $student->id);
        $requestCreated = false;

        try {
            $report = DB::transaction(function () use ($student, $data, $imagePaths): SemesterialRewardRequest {
                $report = $student->semesterialRewardRequests()->create([
                    'period_label' => $data['period_label'],
                    'score_type' => $data['score_type'],
                    'image_paths' => $imagePaths,
                ]);

                $report->subjects()->createMany(array_map(
                    fn (array $subject): array => [
                        'subject_name' => $subject['subject_name'],
                        'score' => (string) $subject['score'],
                    ],
                    $data['subjects'],
                ));

                return $report;
            });

            $requestCreated = true;

            return $report;
        } finally {
            if (! $requestCreated) {
                $this->imageStorage->deleteMany($imagePaths);
            }
        }
    }

    /**
     * @param  array<int|string, string>  $decisions
     */
    public function review(
        SemesterialRewardRequest $semesterialRewardRequest,
        User $admin,
        array $decisions,
    ): SemesterialRewardRequest {
        return DB::transaction(function () use ($semesterialRewardRequest, $admin, $decisions): SemesterialRewardRequest {
            $lockedRequest = SemesterialRewardRequest::query()
                ->whereKey($semesterialRewardRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $subjects = $lockedRequest->subjects()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $pendingSubjects = $subjects->where('status', 'pending')->values();

            if ($pendingSubjects->isEmpty()) {
                throw ValidationException::withMessages([
                    'decisions' => 'This semester report has already been reviewed.',
                ]);
            }

            $decisions = collect($decisions)
                ->mapWithKeys(fn (string $decision, int|string $id): array => [(int) $id => $decision])
                ->all();
            $submittedIds = collect(array_keys($decisions))
                ->map(fn (int|string $id): int => (int) $id)
                ->sort()
                ->values()
                ->all();
            $pendingIds = $pendingSubjects->pluck('id')
                ->map(fn (int $id): int => $id)
                ->sort()
                ->values()
                ->all();

            if ($submittedIds !== $pendingIds) {
                throw ValidationException::withMessages([
                    'decisions' => 'Refresh the report and submit a decision for every pending subject.',
                ]);
            }

            $acceptedCount = $pendingSubjects->filter(
                fn (SemesterialRewardSubject $subject): bool => $decisions[$subject->id] === 'accepted',
            )->count();

            if ($acceptedCount > 0) {
                $student = User::query()
                    ->whereKey($lockedRequest->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $student->increment('total_points', $acceptedCount * self::POINTS_PER_ACCEPTED_SUBJECT);
            }

            $reviewedAt = now();

            foreach ($pendingSubjects as $subject) {
                $subject->update([
                    'status' => $decisions[$subject->id],
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => $reviewedAt,
                ]);
            }

            return $lockedRequest->refresh()->load('subjects');
        });
    }
}

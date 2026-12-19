<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'student_name',
        'class_grade_name',
        'subject_id',
        'subject_name',
        'questions',
        'evidence',
        'answers',
        'started_at',
        'timer_started_at',
        'submitted_at',
        'elapsed_seconds',
        'correct_count',
        'points_awarded',
    ];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'evidence' => 'array',
            'answers' => 'array',
            'started_at' => 'datetime',
            'timer_started_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function durationLabel(): string
    {
        $elapsedSeconds = (int) $this->elapsed_seconds;

        return sprintf(
            '%02d:%02d',
            intdiv($elapsedSeconds, 60),
            $elapsedSeconds % 60,
        );
    }

    public function totalQuestionCount(): int
    {
        return count($this->questions ?? []);
    }

    public function correctAnswerPercentage(): int
    {
        $totalQuestionCount = $this->totalQuestionCount();

        if ($totalQuestionCount === 0) {
            return 0;
        }

        return (int) round(((int) $this->correct_count / $totalQuestionCount) * 100);
    }
}

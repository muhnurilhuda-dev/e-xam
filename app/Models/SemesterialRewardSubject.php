<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SemesterialRewardSubject extends Model
{
    protected $fillable = [
        'semesterial_reward_request_id',
        'subject_name',
        'score',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function semesterialRewardRequest(): BelongsTo
    {
        return $this->belongsTo(SemesterialRewardRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

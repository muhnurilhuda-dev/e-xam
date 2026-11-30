<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserQuestionExposure extends Model
{
    protected $fillable = [
        'user_id',
        'question_id',
        'last_shown_at',
    ];

    protected function casts(): array
    {
        return [
            'last_shown_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

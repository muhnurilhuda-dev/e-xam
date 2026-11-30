<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<int, array{
 *     question_id: string,
 *     question_number?: int,
 *     topic?: string|null,
 *     question: string,
 *     answer_options: array<string, string>,
 *     answer_key?: string,
 *     key_answers: string,
 *     short_explanation?: string|null,
 *     notes?: string|null,
 *     image_path?: string|null
 * }>|null $questions
 */
class Subject extends Model
{
    protected $table = 'subject';

    protected $fillable = [
        'subject_name',
        'class_grade_id',
        'questions',
    ];

    protected function casts(): array
    {
        return [
            'questions' => 'array',
        ];
    }

    public function classGrade(): BelongsTo
    {
        return $this->belongsTo(ClassGrade::class, 'class_grade_id');
    }
}

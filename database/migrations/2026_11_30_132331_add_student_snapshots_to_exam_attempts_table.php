<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->string('student_name')->nullable()->after('user_id');
            $table->string('class_grade_name')->nullable()->after('student_name');
            $table->index('submitted_at');
            $table->index(['user_id', 'submitted_at']);
        });

        DB::table('exam_attempts')
            ->join('users', 'users.id', '=', 'exam_attempts.user_id')
            ->leftJoin('class_grade', 'class_grade.id', '=', 'users.class_grade_id')
            ->select([
                'exam_attempts.id',
                'users.name as student_name',
                'class_grade.class_name',
                'class_grade.class_number',
                'class_grade.school_category',
            ])
            ->chunkById(200, function ($attempts): void {
                foreach ($attempts as $attempt) {
                    $className = $attempt->class_name
                        ?: ($attempt->class_number !== null ? 'Grade '.$attempt->class_number : null);

                    if ($attempt->school_category !== null && $attempt->school_category !== '') {
                        $className = $className === null
                            ? $attempt->school_category
                            : $className.' · '.$attempt->school_category;
                    }

                    DB::table('exam_attempts')
                        ->where('id', $attempt->id)
                        ->update([
                            'student_name' => $attempt->student_name,
                            'class_grade_name' => $className,
                        ]);
                }
            }, 'exam_attempts.id', 'id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex(['submitted_at']);
            $table->dropIndex(['user_id', 'submitted_at']);
            $table->dropColumn(['student_name', 'class_grade_name']);
        });
    }
};

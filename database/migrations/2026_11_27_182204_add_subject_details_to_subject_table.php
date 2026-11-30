<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subject', function (Blueprint $table) {
            $table->string('subject_name');
            $table->foreignId('class_grade_id')
                ->constrained('class_grade')
                ->restrictOnDelete();
            $table->json('questions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subject', function (Blueprint $table) {
            $table->dropForeign(['class_grade_id']);
            $table->dropColumn(['subject_name', 'class_grade_id', 'questions']);
        });
    }
};

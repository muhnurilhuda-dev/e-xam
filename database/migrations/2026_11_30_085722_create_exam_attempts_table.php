<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->nullable()
                ->constrained('subject')
                ->nullOnDelete();
            $table->string('subject_name');
            $table->json('questions');
            $table->json('answers')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('elapsed_seconds')->nullable();
            $table->unsignedTinyInteger('correct_count')->nullable();
            $table->unsignedTinyInteger('points_awarded')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'subject_id', 'submitted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};

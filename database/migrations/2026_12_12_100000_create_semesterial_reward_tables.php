<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesterial_reward_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('period_label', 100);
            $table->string('score_type', 20);
            $table->json('image_paths');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('semesterial_reward_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semesterial_reward_request_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('subject_name');
            $table->string('score', 10);
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['semesterial_reward_request_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semesterial_reward_subjects');
        Schema::dropIfExists('semesterial_reward_requests');
    }
};

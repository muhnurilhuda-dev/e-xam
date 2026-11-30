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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('total_points')->default(0);
        });

        DB::table('users')->orderBy('id')->chunkById(200, function ($users): void {
            $pointsByUser = DB::table('exam_attempts')
                ->whereIn('user_id', $users->pluck('id'))
                ->whereNotNull('submitted_at')
                ->select('user_id')
                ->selectRaw('SUM(points_awarded) AS points_total')
                ->groupBy('user_id')
                ->pluck('points_total', 'user_id');

            foreach ($users as $user) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['total_points' => $pointsByUser[$user->id] ?? 0]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('total_points');
        });
    }
};

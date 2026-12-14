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
        Schema::create('competition_jury_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('competition_participant_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('jury_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('round_name')->default('Utama');
            $table->json('score_details')->nullable();
            $table->decimal('final_score', 8, 2)->default(0);
            $table->string('time_recorded')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['competition_category_id', 'competition_participant_team_id', 'jury_user_id', 'round_name'],
                'uq_competition_jury_score'
            );
            $table->index(
                ['jury_user_id', 'competition_category_id'],
                'idx_jury_score_user_category'
            );
        });

        if (Schema::hasColumn('competition_scores', 'jury_user_id')) {
            DB::table('competition_jury_scores')->insertUsing(
                [
                    'competition_category_id',
                    'competition_participant_team_id',
                    'jury_user_id',
                    'round_name',
                    'score_details',
                    'final_score',
                    'time_recorded',
                    'notes',
                    'created_at',
                    'updated_at',
                ],
                DB::table('competition_scores')
                    ->select([
                        'competition_category_id',
                        'competition_participant_team_id',
                        'jury_user_id',
                        'round_name',
                        'score_details',
                        'final_score',
                        'time_recorded',
                        'notes',
                        'created_at',
                        'updated_at',
                    ])
                    ->whereNotNull('jury_user_id')
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_jury_scores');
    }
};

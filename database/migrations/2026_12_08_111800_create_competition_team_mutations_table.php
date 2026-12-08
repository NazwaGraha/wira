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
        Schema::dropIfExists('competition_team_mutations');

        Schema::create('competition_team_mutations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('competition_registration_id');
            $table->unsignedBigInteger('competition_participant_team_id');
            $table->string('mutation_type', 20); // switch | cancel
            $table->unsignedBigInteger('from_category_id');
            $table->unsignedBigInteger('to_category_id')->nullable();
            $table->decimal('old_fee', 12, 2)->default(0);
            $table->decimal('new_fee', 12, 2)->default(0);
            $table->decimal('fee_difference', 12, 2)->default(0); // + kurang bayar, 0 impas, - lebih bayar / batal
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->string('refund_policy', 30)->default('none'); // none | non_refundable | refund
            $table->string('refund_status', 30)->default('none'); // none | pending | completed
            $table->text('refund_bank_info')->nullable();
            $table->string('refund_proof_path')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->text('reason')->nullable();
            $table->string('requested_by', 20)->default('participant'); // participant | admin
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->string('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->foreign('competition_registration_id', 'fk_ctm_registration')
                ->references('id')->on('competition_registrations')->cascadeOnDelete();
            $table->foreign('competition_participant_team_id', 'fk_ctm_team')
                ->references('id')->on('competition_participant_teams')->cascadeOnDelete();
            $table->foreign('from_category_id', 'fk_ctm_from_cat')
                ->references('id')->on('competition_categories')->cascadeOnDelete();
            $table->foreign('to_category_id', 'fk_ctm_to_cat')
                ->references('id')->on('competition_categories')->nullOnDelete();
        });

        if (Schema::hasTable('competition_participant_teams')) {
            Schema::table('competition_participant_teams', function (Blueprint $table) {
                if (! Schema::hasColumn('competition_participant_teams', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('competition_participant_teams', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('competition_participant_teams', 'needs_member_reinput')) {
                    $table->boolean('needs_member_reinput')->default(false)->after('cancellation_reason');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_team_mutations');

        if (Schema::hasTable('competition_participant_teams')) {
            Schema::table('competition_participant_teams', function (Blueprint $table) {
                $cols = array_filter([
                    Schema::hasColumn('competition_participant_teams', 'cancelled_at') ? 'cancelled_at' : null,
                    Schema::hasColumn('competition_participant_teams', 'cancellation_reason') ? 'cancellation_reason' : null,
                    Schema::hasColumn('competition_participant_teams', 'needs_member_reinput') ? 'needs_member_reinput' : null,
                ]);
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

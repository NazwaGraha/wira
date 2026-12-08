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
        if (! Schema::hasTable('competition_team_mutations')) {
            Schema::create('competition_team_mutations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('competition_registration_id')->constrained('competition_registrations')->cascadeOnDelete();
                $table->foreignId('competition_participant_team_id')->constrained('competition_participant_teams')->cascadeOnDelete();
                $table->string('mutation_type', 20); // switch | cancel
                $table->foreignId('from_category_id')->constrained('competition_categories')->cascadeOnDelete();
                $table->foreignId('to_category_id')->nullable()->constrained('competition_categories')->nullOnDelete();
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
            });
        }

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

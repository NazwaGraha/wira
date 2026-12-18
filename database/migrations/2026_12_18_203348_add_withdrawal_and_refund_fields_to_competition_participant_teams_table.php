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
        Schema::table('competition_participant_teams', function (Blueprint $table) {
            if (! Schema::hasColumn('competition_participant_teams', 'withdrawal_status')) {
                $table->string('withdrawal_status', 30)->nullable()->after('is_active')->index('cpt_withdrawal_status_idx');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'withdrawn_at')) {
                $table->timestamp('withdrawn_at')->nullable()->after('withdrawal_status');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'withdrawal_reason')) {
                $table->string('withdrawal_reason', 255)->nullable()->after('withdrawn_at');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'refund_policy')) {
                $table->string('refund_policy', 30)->nullable()->after('withdrawal_reason');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'refund_amount')) {
                $table->unsignedBigInteger('refund_amount')->default(0)->after('refund_policy');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'refund_status')) {
                $table->string('refund_status', 30)->nullable()->after('refund_amount')->index('cpt_refund_status_idx');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('refund_status');
            }
            if (! Schema::hasColumn('competition_participant_teams', 'refund_accounting_transaction_id')) {
                $table->unsignedBigInteger('refund_accounting_transaction_id')->nullable()->after('refunded_at')->index('cpt_refund_acc_tx_id_idx');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('competition_participant_teams', function (Blueprint $table) {
            $columns = [
                'withdrawal_status',
                'withdrawn_at',
                'withdrawal_reason',
                'refund_policy',
                'refund_amount',
                'refund_status',
                'refunded_at',
                'refund_accounting_transaction_id',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('competition_participant_teams', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

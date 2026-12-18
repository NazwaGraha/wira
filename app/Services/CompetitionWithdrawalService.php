<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingProject;
use App\Models\AccountingTransaction;
use App\Models\AccountingTransactionLine;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompetitionWithdrawalService
{
    /**
     * Proses pengunduran diri satu atau lebih regu peserta pada sebuah kontingen.
     *
     * @param  array<int, int>  $teamIds
     * @return array{withdrawn_count: int, total_refund: int, journal_count: int}
     */
    public function withdrawTeams(
        CompetitionRegistration $registration,
        array $teamIds,
        string $refundPolicy,
        string $refundStatus,
        ?string $reason = null,
        ?int $customRefundPerTeam = null,
        int|string|null $actorUserId = null
    ): array {
        return DB::transaction(function () use (
            $registration,
            $teamIds,
            $refundPolicy,
            $refundStatus,
            $reason,
            $customRefundPerTeam,
            $actorUserId
        ): array {
            $teams = CompetitionParticipantTeam::with(['category', 'registration.event'])
                ->where('competition_registration_id', $registration->id)
                ->whereIn('id', $teamIds)
                ->get();

            $withdrawnCount = 0;
            $totalRefund = 0;
            $journalCount = 0;
            $cleanReason = trim((string) ($reason ?? '')) ?: 'Mengundurkan diri menjelang pelaksanaan lomba';

            foreach ($teams as $team) {
                $baseFee = $team->base_registration_fee;

                $refundAmount = match ($refundPolicy) {
                    'full' => $baseFee,
                    'partial' => $customRefundPerTeam !== null
                        ? max(0, min($baseFee, $customRefundPerTeam))
                        : (int) round($baseFee * 0.5),
                    default => 0,
                };

                $effectiveRefundStatus = $refundAmount > 0 ? $refundStatus : 'none';

                $team->update([
                    'is_active' => false,
                    'withdrawal_status' => 'withdrawn',
                    'withdrawn_at' => $team->withdrawn_at ?? now(),
                    'withdrawal_reason' => $cleanReason,
                    'refund_policy' => $refundPolicy,
                    'refund_amount' => $refundAmount,
                    'refund_status' => $effectiveRefundStatus,
                    'refunded_at' => ($effectiveRefundStatus === 'refunded') ? now() : null,
                ]);

                if ($refundAmount > 0 && in_array($effectiveRefundStatus, ['pending', 'refunded'], true)) {
                    $tx = $this->syncRefundJournal($team->fresh(['category', 'registration.event']), $actorUserId);
                    if ($tx) {
                        $journalCount++;
                    }
                } else {
                    $this->removeLinkedJournal($team);
                }

                $withdrawnCount++;
                $totalRefund += $refundAmount;
            }

            return [
                'withdrawn_count' => $withdrawnCount,
                'total_refund' => $totalRefund,
                'journal_count' => $journalCount,
            ];
        });
    }

    /**
     * Perbarui status transfer pengembalian dana (Menunggu Transfer <-> Sudah Ditransfer).
     */
    public function updateRefundStatus(
        CompetitionParticipantTeam $team,
        string $refundStatus,
        int|string|null $actorUserId = null
    ): CompetitionParticipantTeam {
        return DB::transaction(function () use ($team, $refundStatus, $actorUserId): CompetitionParticipantTeam {
            $team->update([
                'refund_status' => $refundStatus,
                'refunded_at' => $refundStatus === 'refunded' ? now() : null,
            ]);

            if ((int) $team->refund_amount > 0 && in_array($refundStatus, ['pending', 'refunded'], true)) {
                $this->syncRefundJournal($team->fresh(['category', 'registration.event']), $actorUserId);
            }

            return $team->fresh(['category', 'registration', 'refundTransaction']);
        });
    }

    /**
     * Batalkan pengunduran diri (aktifkan kembali regu & nomor urut lamanya + batalkan jurnal refund).
     */
    public function restoreTeam(CompetitionParticipantTeam $team): CompetitionParticipantTeam
    {
        return DB::transaction(function () use ($team): CompetitionParticipantTeam {
            $this->removeLinkedJournal($team);

            $team->update([
                'is_active' => true,
                'withdrawal_status' => null,
                'withdrawn_at' => null,
                'withdrawal_reason' => null,
                'refund_policy' => null,
                'refund_amount' => 0,
                'refund_status' => null,
                'refunded_at' => null,
                'refund_accounting_transaction_id' => null,
            ]);

            return $team->fresh(['category', 'registration']);
        });
    }

    /**
     * Buat atau sinkronkan 1 jurnal pengeluaran (BKK) di modul Akuntansi / Buku Kas
     * tanpa duplikasi untuk regu yang memiliki kewajiban refund.
     */
    protected function syncRefundJournal(CompetitionParticipantTeam $team, int|string|null $actorUserId = null): ?AccountingTransaction
    {
        $amount = (int) $team->refund_amount;
        if ($amount <= 0) {
            return null;
        }

        $registration = $team->registration;
        $schoolName = $registration?->school_name ?? $team->team_name;
        $regCode = $registration?->registration_code ?? '-';
        $categoryName = $team->category?->display_name ?? ($team->category?->name ?? 'Cabang Lomba');
        $orderNo = $team->order_number ?: '-';
        $statusTag = $team->refund_status === 'refunded' ? 'SUDAH DITRANSFER' : 'MENUNGGU TRANSFER';

        $description = "Refund Pengunduran Diri Lomba: {$categoryName} (No. Urut {$orderNo}) - {$schoolName} [{$statusTag}]";
        if (! empty($team->withdrawal_reason)) {
            $description .= " | Alasan: {$team->withdrawal_reason}";
        }

        $expenseAccount = $this->resolveRefundExpenseAccount();
        $cashAccount = $this->resolveCashBankAccount();
        $project = AccountingProject::where('status', 'active')->orderByDesc('id')->first()
            ?: AccountingProject::orderByDesc('id')->first();

        $resolvedIntId = null;
        if (is_int($actorUserId) || (is_string($actorUserId) && ctype_digit($actorUserId))) {
            $resolvedIntId = (int) $actorUserId;
        } elseif (is_string($actorUserId) && str_starts_with($actorUserId, 'user_')) {
            $numPart = substr($actorUserId, 5);
            if (ctype_digit($numPart)) {
                $resolvedIntId = (int) $numPart;
            }
        }

        $safeCreatorId = ($resolvedIntId && User::whereKey($resolvedIntId)->exists())
            ? $resolvedIntId
            : null;

        $existingTx = $team->refund_accounting_transaction_id
            ? AccountingTransaction::find($team->refund_accounting_transaction_id)
            : null;

        if ($existingTx) {
            $existingTx->update([
                'recipient_or_payer' => "{$schoolName} ({$regCode})",
                'description' => $description,
                'amount' => $amount,
                'status' => 'posted',
            ]);

            $existingTx->lines()->delete();
            $this->createJournalLines($existingTx, $expenseAccount, $cashAccount, $amount, $description);

            return $existingTx;
        }

        $transaction = AccountingTransaction::create([
            'voucher_number' => AccountingTransaction::generateVoucherNumber('cash_out'),
            'type' => 'cash_out',
            'transaction_date' => now()->toDateString(),
            'accounting_project_id' => $project?->id,
            'recipient_or_payer' => "{$schoolName} ({$regCode})",
            'description' => $description,
            'amount' => $amount,
            'reference_number' => 'REFUND-TEAM-'.$team->id,
            'created_by_user_id' => $safeCreatorId,
            'status' => 'posted',
        ]);

        $this->createJournalLines($transaction, $expenseAccount, $cashAccount, $amount, $description);

        $team->update([
            'refund_accounting_transaction_id' => $transaction->id,
        ]);

        return $transaction;
    }

    protected function createJournalLines(
        AccountingTransaction $transaction,
        AccountingAccount $expenseAccount,
        AccountingAccount $cashAccount,
        int $amount,
        string $memo
    ): void {
        // Debit: Beban Pengembalian Biaya Lomba (Refund)
        AccountingTransactionLine::create([
            'accounting_transaction_id' => $transaction->id,
            'accounting_account_id' => $expenseAccount->id,
            'debit' => $amount,
            'credit' => 0,
            'memo' => $memo,
        ]);

        // Kredit: Kas / Bank Panitia
        AccountingTransactionLine::create([
            'accounting_transaction_id' => $transaction->id,
            'accounting_account_id' => $cashAccount->id,
            'debit' => 0,
            'credit' => $amount,
            'memo' => $memo,
        ]);
    }

    protected function removeLinkedJournal(CompetitionParticipantTeam $team): void
    {
        if (! $team->refund_accounting_transaction_id) {
            return;
        }

        $tx = AccountingTransaction::find($team->refund_accounting_transaction_id);
        if ($tx) {
            $tx->lines()->delete();
            $tx->delete();
        }

        $team->update(['refund_accounting_transaction_id' => null]);
    }

    protected function resolveRefundExpenseAccount(): AccountingAccount
    {
        return AccountingAccount::firstOrCreate(
            ['code' => '5-1099'],
            [
                'name' => 'Pengembalian Biaya Pendaftaran Lomba (Refund)',
                'type' => 'expense',
                'category' => 'operational_expense',
                'is_active' => true,
                'description' => 'Akun otomatis untuk pencatatan pengembalian dana peserta lomba yang mengundurkan diri.',
            ]
        );
    }

    protected function resolveCashBankAccount(): AccountingAccount
    {
        $cash = AccountingAccount::where('type', 'asset')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('category', 'cash_bank')
                    ->orWhere('code', 'like', '1-1%');
            })
            ->orderBy('code')
            ->first();

        if ($cash) {
            return $cash;
        }

        return AccountingAccount::firstOrCreate(
            ['code' => '1-1001'],
            [
                'name' => 'Kas Panitia Lomba',
                'type' => 'asset',
                'category' => 'cash_bank',
                'is_active' => true,
                'description' => 'Kas operasional panitia kegiatan lomba PMR.',
            ]
        );
    }
}

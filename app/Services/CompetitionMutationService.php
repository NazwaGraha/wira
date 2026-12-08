<?php

namespace App\Services;

use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionTeamMutation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CompetitionMutationService
{
    /**
     * Tentukan gelombang tarif yang digunakan untuk cabang tujuan (mengikuti gelombang berjalan, default Gelombang 2 jika waves aktif).
     */
    public function resolveTargetWave(CompetitionEvent $event): int
    {
        $activeWave = $event->getActiveWave();

        if ($activeWave === 1) {
            return 1;
        }

        if ($activeWave === 2) {
            return 2;
        }

        // Jika periode sudah lewat / closed / open tapi waves diaktifkan, gunakan Gelombang 2 sesuai kebijakan panitia
        return $event->is_waves_enabled ? 2 : 1;
    }

    /**
     * Hitung biaya cabang lama, cabang baru, dan selisihnya.
     *
     * @return array{old_fee: float, new_fee: float, fee_difference: float, target_wave: int}
     */
    public function calculateFees(CompetitionParticipantTeam $team, string $mutationType, ?CompetitionCategory $toCategory = null): array
    {
        $team->loadMissing(['registration.event', 'category']);
        $registration = $team->registration;
        $event = $registration->event;

        $oldWave = (int) ($registration->registration_wave ?: 1);
        $oldFee = $team->category
            ? (float) $team->category->getFeeForWave($oldWave)
            : (float) ($event->registration_fee ?: 0);

        $targetWave = $this->resolveTargetWave($event);

        if ($mutationType === CompetitionTeamMutation::TYPE_CANCEL) {
            return [
                'old_fee' => $oldFee,
                'new_fee' => 0.0,
                'fee_difference' => -$oldFee,
                'target_wave' => $targetWave,
            ];
        }

        $newFee = $toCategory
            ? (float) $toCategory->getFeeForWave($targetWave)
            : 0.0;

        return [
            'old_fee' => $oldFee,
            'new_fee' => $newFee,
            'fee_difference' => $newFee - $oldFee,
            'target_wave' => $targetWave,
        ];
    }

    /**
     * Validasi apakah regu boleh dimutasi (pindah / batal).
     *
     * @throws ValidationException
     */
    public function validateTeamEligibility(CompetitionParticipantTeam $team, bool $isAdmin = false): void
    {
        $team->loadMissing(['registration', 'scores', 'mutations']);

        if ($team->is_active === false) {
            throw ValidationException::withMessages([
                'team_id' => 'Regu ini sudah dibatalkan sebelumnya.',
            ]);
        }

        if ($team->mutations()->where('status', CompetitionTeamMutation::STATUS_PENDING)->exists()) {
            throw ValidationException::withMessages([
                'team_id' => 'Regu ini masih memiliki pengajuan pindah/batal yang sedang menunggu verifikasi panitia.',
            ]);
        }

        if ($team->scores()->exists()) {
            throw ValidationException::withMessages([
                'team_id' => 'Regu ini sudah memiliki nilai juri sehingga tidak dapat dibatalkan atau dipindahkan.',
            ]);
        }

        if (! $isAdmin && $team->registration?->is_checked_in) {
            throw ValidationException::withMessages([
                'team_id' => 'Kontingen sudah melakukan Check-In Hari-H. Silakan hubungi panitia secara langsung untuk perubahan regu.',
            ]);
        }
    }

    /**
     * Validasi kuota global & kuota per sekolah untuk cabang tujuan.
     *
     * @throws ValidationException
     */
    public function validateTargetCategory(CompetitionParticipantTeam $team, CompetitionCategory $toCategory): void
    {
        $team->loadMissing(['registration.teams', 'category']);
        $registration = $team->registration;

        if ($toCategory->id === $team->competition_category_id) {
            throw ValidationException::withMessages([
                'to_category_id' => 'Cabang lomba tujuan harus berbeda dengan cabang lomba saat ini.',
            ]);
        }

        if ($toCategory->level !== $registration->level) {
            throw ValidationException::withMessages([
                'to_category_id' => "Cabang lomba tujuan harus berada pada tingkat PMR {$registration->level}.",
            ]);
        }

        if (! $toCategory->is_active) {
            throw ValidationException::withMessages([
                'to_category_id' => 'Cabang lomba tujuan sedang tidak aktif.',
            ]);
        }

        if ($toCategory->is_quota_enforced && $toCategory->isQuotaFull()) {
            throw ValidationException::withMessages([
                'to_category_id' => "Kuota global untuk cabang '{$toCategory->name}' sudah penuh.",
            ]);
        }

        if (! $toCategory->isUnlimitedTeams()) {
            $activeSameCategoryCount = $registration->teams()
                ->where('competition_category_id', $toCategory->id)
                ->where(function ($q) {
                    $q->where('is_active', true)->orWhereNull('is_active');
                })
                ->where('id', '!=', $team->id)
                ->count();

            $maxAllowed = $toCategory->maxTeamsPerSchool();
            if ($activeSameCategoryCount >= $maxAllowed) {
                throw ValidationException::withMessages([
                    'to_category_id' => "Kontingen sekolah ini sudah mencapai batas maksimal ({$maxAllowed} regu) pada cabang '{$toCategory->name}'.",
                ]);
            }
        }
    }

    /**
     * Buat pengajuan mutasi dari peserta (status pending) atau langsung dari admin.
     *
     * @param  array{
     *     mutation_type: string,
     *     to_category_id?: int|null,
     *     reason?: string|null,
     *     refund_bank_info?: string|null,
     *     payment_proof?: UploadedFile|null,
     *     requested_by?: string
     * }  $payload
     */
    public function createMutationRequest(CompetitionParticipantTeam $team, array $payload, bool $isAdmin = false): CompetitionTeamMutation
    {
        $this->validateTeamEligibility($team, $isAdmin);

        $mutationType = $payload['mutation_type'];
        $toCategory = null;

        if ($mutationType === CompetitionTeamMutation::TYPE_SWITCH) {
            $toCategory = CompetitionCategory::findOrFail($payload['to_category_id']);
            $this->validateTargetCategory($team, $toCategory);
        }

        $fees = $this->calculateFees($team, $mutationType, $toCategory);

        if (! $isAdmin && $fees['fee_difference'] > 0 && empty($payload['payment_proof'])) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Bukti transfer kekurangan biaya sebesar Rp '.number_format($fees['fee_difference'], 0, ',', '.').' wajib diunggah.',
            ]);
        }

        $paymentProofPath = null;
        if (! empty($payload['payment_proof']) && $payload['payment_proof'] instanceof UploadedFile) {
            $paymentProofPath = $payload['payment_proof']->store('competition/mutation-proofs', 'public');
        }

        $potentialRefund = $mutationType === CompetitionTeamMutation::TYPE_CANCEL
            ? $fees['old_fee']
            : ($fees['fee_difference'] < 0 ? abs($fees['fee_difference']) : 0.0);

        return CompetitionTeamMutation::create([
            'competition_registration_id' => $team->competition_registration_id,
            'competition_participant_team_id' => $team->id,
            'mutation_type' => $mutationType,
            'from_category_id' => $team->competition_category_id,
            'to_category_id' => $toCategory?->id,
            'old_fee' => $fees['old_fee'],
            'new_fee' => $fees['new_fee'],
            'fee_difference' => $fees['fee_difference'],
            'refund_amount' => $potentialRefund,
            'refund_policy' => $potentialRefund > 0 ? CompetitionTeamMutation::REFUND_POLICY_REFUND : CompetitionTeamMutation::REFUND_POLICY_NONE,
            'refund_status' => $potentialRefund > 0 ? CompetitionTeamMutation::REFUND_STATUS_PENDING : CompetitionTeamMutation::REFUND_STATUS_NONE,
            'refund_bank_info' => $payload['refund_bank_info'] ?? null,
            'payment_proof_path' => $paymentProofPath,
            'reason' => $payload['reason'] ?? null,
            'requested_by' => $payload['requested_by'] ?? ($isAdmin ? 'admin' : 'participant'),
            'status' => CompetitionTeamMutation::STATUS_PENDING,
        ]);
    }

    /**
     * Setujui dan eksekusi mutasi (pindah cabang atau batal ikut) dalam satu transaksi database.
     *
     * @param  array{
     *     refund_policy?: string|null,
     *     refund_amount?: float|int|null,
     *     refund_bank_info?: string|null,
     *     mark_refunded?: bool,
     *     refund_proof?: UploadedFile|null,
     *     admin_notes?: string|null
     * }  $options
     */
    public function approveMutation(CompetitionTeamMutation $mutation, string $adminName, array $options = []): CompetitionTeamMutation
    {
        if ($mutation->status !== CompetitionTeamMutation::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'mutation' => 'Pengajuan mutasi ini sudah diproses sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($mutation, $adminName, $options) {
            $mutation->loadMissing(['registration', 'team.category', 'toCategory']);
            $team = $mutation->team;
            $registration = $mutation->registration;

            if (! $team || $team->is_active === false) {
                throw ValidationException::withMessages([
                    'mutation' => 'Regu sudah tidak aktif atau telah dibatalkan.',
                ]);
            }

            if ($team->scores()->exists()) {
                throw ValidationException::withMessages([
                    'mutation' => 'Regu sudah memiliki nilai juri sehingga mutasi tidak dapat disetujui.',
                ]);
            }

            if ($mutation->mutation_type === CompetitionTeamMutation::TYPE_SWITCH) {
                $toCategory = $mutation->toCategory;
                if (! $toCategory) {
                    throw ValidationException::withMessages([
                        'mutation' => 'Cabang lomba tujuan tidak ditemukan.',
                    ]);
                }

                // Re-validasi kuota saat approval
                $this->validateTargetCategory($team, $toCategory);

                // Hapus file Excel peserta lama jika ada
                if ($team->members_file && Storage::disk('public')->exists($team->members_file)) {
                    Storage::disk('public')->delete($team->members_file);
                }

                // Pindahkan cabang, kosongkan no. urut & daftar peserta agar input ulang
                $team->update([
                    'competition_category_id' => $toCategory->id,
                    'order_number' => null,
                    'members_list' => null,
                    'members_file' => null,
                    'needs_member_reinput' => true,
                ]);
            } else {
                // Batalkan regu (soft deactivate agar audit & bukti bayar tetap terjaga, slot kuota otomatis lepas)
                $team->update([
                    'is_active' => false,
                    'order_number' => null,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $mutation->reason ?: ($options['admin_notes'] ?? 'Dibatalkan oleh panitia/peserta'),
                    'needs_member_reinput' => false,
                ]);
            }

            // Penyesuaian keuangan & kebijakan refund
            $feeDiff = (float) $mutation->fee_difference;
            $refundPolicy = CompetitionTeamMutation::REFUND_POLICY_NONE;
            $refundStatus = CompetitionTeamMutation::REFUND_STATUS_NONE;
            $refundAmount = 0.0;
            $refundProofPath = $mutation->refund_proof_path;
            $refundedAt = null;

            if ($feeDiff > 0) {
                // Kurang bayar sudah diverifikasi: tambahkan ke total_payment
                $registration->total_payment = (float) $registration->total_payment + $feeDiff;
                $registration->save();
            } elseif ($mutation->hasOverpaymentOrCancelValue()) {
                $requestedPolicy = $options['refund_policy'] ?? $mutation->refund_policy;
                $refundPolicy = in_array($requestedPolicy, [
                    CompetitionTeamMutation::REFUND_POLICY_REFUND,
                    CompetitionTeamMutation::REFUND_POLICY_NON_REFUNDABLE,
                ], true) ? $requestedPolicy : CompetitionTeamMutation::REFUND_POLICY_NON_REFUNDABLE;

                if ($refundPolicy === CompetitionTeamMutation::REFUND_POLICY_REFUND) {
                    $refundAmount = isset($options['refund_amount']) && $options['refund_amount'] !== null && $options['refund_amount'] !== ''
                        ? max(0.0, (float) $options['refund_amount'])
                        : $mutation->potential_refund_amount;

                    $isMarkedRefunded = ! empty($options['mark_refunded']);
                    $refundStatus = $isMarkedRefunded
                        ? CompetitionTeamMutation::REFUND_STATUS_COMPLETED
                        : CompetitionTeamMutation::REFUND_STATUS_PENDING;

                    if ($isMarkedRefunded) {
                        $refundedAt = now();
                    }

                    if (! empty($options['refund_proof']) && $options['refund_proof'] instanceof UploadedFile) {
                        $refundProofPath = $options['refund_proof']->store('competition/refund-proofs', 'public');
                    }

                    // Kurangi total_payment bersih pada e-Kwitansi sesuai nominal refund
                    $registration->total_payment = max(0, (float) $registration->total_payment - $refundAmount);
                    $registration->save();
                } else {
                    $refundAmount = 0.0;
                    $refundStatus = CompetitionTeamMutation::REFUND_STATUS_NONE;
                }
            }

            $mutation->update([
                'refund_policy' => $refundPolicy,
                'refund_amount' => $refundAmount,
                'refund_status' => $refundStatus,
                'refund_bank_info' => $options['refund_bank_info'] ?? $mutation->refund_bank_info,
                'refund_proof_path' => $refundProofPath,
                'refunded_at' => $refundedAt,
                'status' => CompetitionTeamMutation::STATUS_APPROVED,
                'processed_by' => $adminName,
                'processed_at' => now(),
                'admin_notes' => $options['admin_notes'] ?? $mutation->admin_notes,
            ]);

            return $mutation->fresh(['registration', 'team', 'fromCategory', 'toCategory']);
        });
    }

    /**
     * Tolak pengajuan mutasi.
     */
    public function rejectMutation(CompetitionTeamMutation $mutation, string $adminName, ?string $adminNotes = null): CompetitionTeamMutation
    {
        if ($mutation->status !== CompetitionTeamMutation::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'mutation' => 'Pengajuan mutasi ini sudah diproses sebelumnya.',
            ]);
        }

        $mutation->update([
            'status' => CompetitionTeamMutation::STATUS_REJECTED,
            'refund_status' => CompetitionTeamMutation::REFUND_STATUS_NONE,
            'processed_by' => $adminName,
            'processed_at' => now(),
            'admin_notes' => $adminNotes,
        ]);

        return $mutation->fresh();
    }

    /**
     * Tandai refund sebagai sudah ditransfer oleh bendahara beserta bukti transfer opsional.
     */
    public function completeRefund(CompetitionTeamMutation $mutation, string $adminName, ?UploadedFile $refundProof = null, ?string $adminNotes = null): CompetitionTeamMutation
    {
        if ($mutation->status !== CompetitionTeamMutation::STATUS_APPROVED || $mutation->refund_policy !== CompetitionTeamMutation::REFUND_POLICY_REFUND) {
            throw ValidationException::withMessages([
                'mutation' => 'Mutasi ini tidak memiliki status refund yang dapat diselesaikan.',
            ]);
        }

        $proofPath = $mutation->refund_proof_path;
        if ($refundProof) {
            if ($proofPath && Storage::disk('public')->exists($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }
            $proofPath = $refundProof->store('competition/refund-proofs', 'public');
        }

        $mutation->update([
            'refund_status' => CompetitionTeamMutation::REFUND_STATUS_COMPLETED,
            'refund_proof_path' => $proofPath,
            'refunded_at' => now(),
            'processed_by' => $adminName,
            'admin_notes' => $adminNotes ?: $mutation->admin_notes,
        ]);

        return $mutation->fresh();
    }
}

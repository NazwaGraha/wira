<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CompetitionTeamMutation extends Model
{
    use HasFactory;

    public const TYPE_SWITCH = 'switch';

    public const TYPE_CANCEL = 'cancel';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const REFUND_POLICY_NONE = 'none';

    public const REFUND_POLICY_NON_REFUNDABLE = 'non_refundable';

    public const REFUND_POLICY_REFUND = 'refund';

    public const REFUND_STATUS_NONE = 'none';

    public const REFUND_STATUS_PENDING = 'pending';

    public const REFUND_STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'competition_registration_id',
        'competition_participant_team_id',
        'mutation_type',
        'from_category_id',
        'to_category_id',
        'old_fee',
        'new_fee',
        'fee_difference',
        'refund_amount',
        'refund_policy',
        'refund_status',
        'refund_bank_info',
        'refund_proof_path',
        'refunded_at',
        'payment_proof_path',
        'reason',
        'requested_by',
        'status',
        'processed_by',
        'processed_at',
        'admin_notes',
    ];

    protected $casts = [
        'old_fee' => 'decimal:2',
        'new_fee' => 'decimal:2',
        'fee_difference' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(function (CompetitionTeamMutation $mutation) {
            if ($mutation->payment_proof_path && Storage::disk('public')->exists($mutation->payment_proof_path)) {
                Storage::disk('public')->delete($mutation->payment_proof_path);
            }
            if ($mutation->refund_proof_path && Storage::disk('public')->exists($mutation->refund_proof_path)) {
                Storage::disk('public')->delete($mutation->refund_proof_path);
            }
        });
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(CompetitionRegistration::class, 'competition_registration_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(CompetitionParticipantTeam::class, 'competition_participant_team_id');
    }

    public function fromCategory(): BelongsTo
    {
        return $this->belongsTo(CompetitionCategory::class, 'from_category_id');
    }

    public function toCategory(): BelongsTo
    {
        return $this->belongsTo(CompetitionCategory::class, 'to_category_id');
    }

    public function getPaymentProofUrlAttribute(): ?string
    {
        if (empty($this->payment_proof_path)) {
            return null;
        }

        if (str_starts_with($this->payment_proof_path, 'http://') || str_starts_with($this->payment_proof_path, 'https://') || str_starts_with($this->payment_proof_path, '/')) {
            return $this->payment_proof_path;
        }

        return asset('storage/'.ltrim($this->payment_proof_path, '/'));
    }

    public function getRefundProofUrlAttribute(): ?string
    {
        if (empty($this->refund_proof_path)) {
            return null;
        }

        if (str_starts_with($this->refund_proof_path, 'http://') || str_starts_with($this->refund_proof_path, 'https://') || str_starts_with($this->refund_proof_path, '/')) {
            return $this->refund_proof_path;
        }

        return asset('storage/'.ltrim($this->refund_proof_path, '/'));
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->mutation_type === self::TYPE_SWITCH ? 'Pindah Cabang' : 'Batal Ikut';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }

    public function hasOverpaymentOrCancelValue(): bool
    {
        return $this->mutation_type === self::TYPE_CANCEL || (float) $this->fee_difference < 0;
    }

    public function getPotentialRefundAmountAttribute(): float
    {
        if ($this->mutation_type === self::TYPE_CANCEL) {
            return max(0, (float) $this->old_fee);
        }

        return (float) $this->fee_difference < 0 ? abs((float) $this->fee_difference) : 0.0;
    }
}

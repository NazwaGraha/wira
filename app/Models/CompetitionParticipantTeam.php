<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class CompetitionParticipantTeam extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (CompetitionParticipantTeam $team) {
            // 1. Hapus berkas fisik Excel peserta jika ada
            if ($team->members_file && Storage::disk('public')->exists($team->members_file)) {
                Storage::disk('public')->delete($team->members_file);
            }

            // 2. Hapus foto-foto bukti penilaian juri dan berkas gambarnya di storage
            $team->photos()->each(function ($photo) {
                if ($photo->photo_path && Storage::disk('public')->exists($photo->photo_path)) {
                    Storage::disk('public')->delete($photo->photo_path);
                }
                $photo->delete();
            });

            // 3. Hapus seluruh data nilai rubrik juri
            $team->scores()->delete();
        });
    }

    protected $fillable = [
        'competition_registration_id',
        'competition_category_id',
        'order_number',
        'team_name',
        'team_label',
        'members_list',
        'members_file',
        'is_active',
        'withdrawal_status',
        'withdrawn_at',
        'withdrawal_reason',
        'refund_policy',
        'refund_amount',
        'refund_status',
        'refunded_at',
        'refund_accounting_transaction_id',
        'cancelled_at',
        'cancellation_reason',
        'needs_member_reinput',
    ];

    protected $casts = [
        'members_list' => 'array',
        'is_active' => 'boolean',
        'withdrawn_at' => 'datetime',
        'refund_amount' => 'integer',
        'refunded_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'needs_member_reinput' => 'boolean',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(CompetitionRegistration::class, 'competition_registration_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CompetitionCategory::class, 'competition_category_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(CompetitionScore::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CompetitionScorePhoto::class, 'competition_participant_team_id');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(CompetitionTeamMutation::class, 'competition_participant_team_id')->latest();
    }

    public function refundTransaction(): BelongsTo
    {
        return $this->belongsTo(AccountingTransaction::class, 'refund_accounting_transaction_id');
    }

    public function isWithdrawn(): bool
    {
        return $this->withdrawal_status === 'withdrawn';
    }

    public function getBaseRegistrationFeeAttribute(): int
    {
        $categoryFee = (int) ($this->category?->registration_fee ?? 0);
        if ($categoryFee > 0) {
            return $categoryFee;
        }

        $eventFee = (int) ($this->registration?->event?->registration_fee ?? 0);

        return $eventFee > 0 ? $eventFee : 60000;
    }

    public function getRefundPolicyLabelAttribute(): string
    {
        return match ($this->refund_policy) {
            'full' => 'Refund 100%',
            'partial' => 'Refund 50% / Sebagian',
            'none' => 'Hangus (0%)',
            default => '-',
        };
    }

    public function getRefundStatusLabelAttribute(): string
    {
        return match ($this->refund_status) {
            'pending' => 'Menunggu Transfer Refund',
            'refunded' => 'Sudah Ditransfer',
            'none' => 'Tanpa Pengembalian',
            default => '-',
        };
    }

    /**
     * URL berkas Excel daftar anggota regu yang diunggah
     */
    public function getMembersFileUrlAttribute(): ?string
    {
        if (empty($this->members_file)) {
            return null;
        }

        if (str_starts_with($this->members_file, 'http://') || str_starts_with($this->members_file, 'https://')) {
            return $this->members_file;
        }

        $cleanPath = ltrim(str_replace('storage/', '', $this->members_file), '/');

        return asset('storage/'.$cleanPath);
    }

    /**
     * Kode nomor urut lengkap dengan kode mata lomba (misal: LPP-MULA-PA-A01)
     */
    public function getFullOrderCodeAttribute(): ?string
    {
        if (empty($this->order_number)) {
            return null;
        }

        $catCode = $this->category?->code;
        $cleanOrder = str_replace('-', '', $this->order_number);

        if ($catCode) {
            return "{$catCode}-{$cleanOrder}";
        }

        return $this->order_number;
    }

    /**
     * Format nomor urut sederhana untuk tampilan (misal: A-01 atau B-01)
     */
    public function getFormattedOrderNumberAttribute(): string
    {
        return $this->order_number ?: '-';
    }

    /**
     * Hitung jumlah anggota valid yang terisi pada regu ini.
     */
    public function getMembersCountAttribute(): int
    {
        $members = is_array($this->members_list)
            ? $this->members_list
            : (is_string($this->members_list) ? json_decode($this->members_list, true) : []);

        if (! is_array($members)) {
            return 0;
        }

        return count(array_filter($members, function ($item) {
            if (is_array($item)) {
                return trim((string) ($item['name'] ?? ($item['nama'] ?? ''))) !== '';
            }

            return trim((string) $item) !== '';
        }));
    }

    /**
     * Batas standar jumlah anggota per regu dari cabang lomba.
     */
    public function getRequiredMembersCountAttribute(): int
    {
        return $this->category ? $this->category->getRequiredTeamMembers() : 2;
    }

    /**
     * Cek apakah jumlah anggota regu saat ini melebihi kuota cabang lomba.
     */
    public function isOverMemberQuota(): bool
    {
        return $this->members_count > $this->required_members_count;
    }
}

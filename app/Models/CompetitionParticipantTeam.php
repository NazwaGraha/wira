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
        'cancelled_at',
        'cancellation_reason',
        'needs_member_reinput',
    ];

    protected $casts = [
        'members_list' => 'array',
        'is_active' => 'boolean',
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
}

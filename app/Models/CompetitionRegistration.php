<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class CompetitionRegistration extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (CompetitionRegistration $registration) {
            // 1. Hapus seluruh tiket parkir kontingen (bersih dari sistem parkir & aplikasi petugas)
            $registration->parkingTickets()->each(function ($ticket) {
                $ticket->delete();
            });

            // 2. Hapus berkas fisik bukti transfer pembayaran dari storage
            if ($registration->payment_proof && Storage::disk('public')->exists($registration->payment_proof)) {
                Storage::disk('public')->delete($registration->payment_proof);
            }

            foreach ($registration->getFollowupHistory() as $fItem) {
                if (! empty($fItem['payment_proof']) && Storage::disk('public')->exists($fItem['payment_proof'])) {
                    Storage::disk('public')->delete($fItem['payment_proof']);
                }
            }

            // 3. Hapus seluruh regu peserta (ini juga akan memicu cascade delete skor juri dan foto penilaian)
            $registration->teams()->each(function ($team) {
                $team->delete();
            });
        });

        static::updating(function (CompetitionRegistration $registration) {
            // Jika nama sekolah diubah, sinkronkan nama regu otomatis
            if ($registration->isDirty('school_name')) {
                $oldName = $registration->getOriginal('school_name');
                $newName = $registration->school_name;

                if (! empty($oldName) && ! empty($newName)) {
                    $registration->teams()->each(function ($team) use ($oldName, $newName) {
                        if (str_contains($team->team_name, $oldName)) {
                            $team->team_name = str_replace($oldName, $newName, $team->team_name);
                            $team->saveQuietly();
                        } elseif (empty($team->team_name)) {
                            $team->team_name = "{$newName} ".($team->team_label ?: 'Regu');
                            $team->saveQuietly();
                        }
                    });
                }
            }
        });
    }

    protected $fillable = [
        'competition_event_id',
        'registration_code',
        'school_name',
        'level',
        'advisor_name',
        'advisor_phone',
        'advisor_email',
        'school_address',
        'payment_proof',
        'total_payment',
        'registration_wave',
        'status',
        'rejection_reason',
        'verified_at',
        'verified_by',
        'is_checked_in',
        'checked_in_at',
        'checked_in_by',
        'checkin_notes',
        'parking_quota_mode',
        'custom_quota_r4',
        'custom_quota_r2',
        'parking_notes',
        'parking_priority_score',
        'parking_priority_rank',
        'parking_priority_criteria',
        'has_pending_followup',
        'followup_history',
    ];

    protected $casts = [
        'total_payment' => 'decimal:2',
        'registration_wave' => 'integer',
        'verified_at' => 'datetime',
        'is_checked_in' => 'boolean',
        'checked_in_at' => 'datetime',
        'custom_quota_r4' => 'integer',
        'custom_quota_r2' => 'integer',
        'parking_priority_score' => 'decimal:2',
        'parking_priority_rank' => 'integer',
        'parking_priority_criteria' => 'array',
        'has_pending_followup' => 'boolean',
        'followup_history' => 'array',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(CompetitionEvent::class, 'competition_event_id');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(CompetitionParticipantTeam::class);
    }

    public function activeTeams(): HasMany
    {
        return $this->hasMany(CompetitionParticipantTeam::class)->where(function ($q) {
            $q->where('is_active', true)->orWhereNull('is_active');
        });
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(CompetitionTeamMutation::class)->latest();
    }

    public function parkingTickets(): HasMany
    {
        return $this->hasMany(ParkingTicket::class, 'competition_registration_id');
    }

    /**
     * Alias accessor untuk total biaya pendaftaran lomba yang dibayarkan ke panitia.
     */
    public function getTotalFeeAttribute(): float
    {
        return (float) ($this->total_payment ?? 0);
    }

    public function getTotalTeamsCountAttribute(): int
    {
        return $this->teams()->where(function ($q) {
            $q->where('is_active', true)->orWhereNull('is_active');
        })->count();
    }

    public function getAllocatedQuotaR4Attribute(): int
    {
        if ($this->parking_quota_mode === 'custom' && ! is_null($this->custom_quota_r4)) {
            return (int) $this->custom_quota_r4;
        }

        return ParkingQuotaSetting::current()->calculateQuota($this->total_teams_count)['quota_r4'];
    }

    public function getAllocatedQuotaR2Attribute(): int
    {
        if ($this->parking_quota_mode === 'custom' && ! is_null($this->custom_quota_r2)) {
            return (int) $this->custom_quota_r2;
        }

        return ParkingQuotaSetting::current()->calculateQuota($this->total_teams_count)['quota_r2'];
    }

    public function getIssuedTicketsR4CountAttribute(): int
    {
        return $this->parkingTickets()
            ->where('is_public', false)
            ->whereIn('vehicle_type', ['r4_car', 'r4_elf', 'r4_bus'])
            ->whereIn('status', ['booked', 'parked'])
            ->count();
    }

    public function getIssuedTicketsR2CountAttribute(): int
    {
        return $this->parkingTickets()
            ->where('is_public', false)
            ->where('vehicle_type', 'r2_motor')
            ->whereIn('status', ['booked', 'parked'])
            ->count();
    }

    /**
     * Batas akhir klaim kuota parkir resmi gratis kontingen (H+1 penutupan pendaftaran gelombang 2).
     */
    public function getParkingRegistrationDeadlineAttribute(): ?Carbon
    {
        $event = $this->event ?: CompetitionEvent::where('is_active', true)->first();
        if (! $event) {
            return null;
        }

        if ($event->is_waves_enabled && $event->wave2_end_date) {
            return $event->wave2_end_date->copy()->addDay()->endOfDay();
        }

        if ($event->wave2_end_date) {
            return $event->wave2_end_date->copy()->addDay()->endOfDay();
        }

        if ($event->wave1_end_date) {
            return $event->wave1_end_date->copy()->addDay()->endOfDay();
        }

        if ($event->end_date) {
            return $event->end_date->copy()->addDay()->endOfDay();
        }

        return null;
    }

    /**
     * Cek apakah batas waktu pendaftaran parkir gratis kontingen telah terlewati.
     */
    public function getIsParkingRegistrationExpiredAttribute(): bool
    {
        $deadline = $this->parking_registration_deadline;

        return $deadline ? now()->gt($deadline) : false;
    }

    public function getRemainingQuotaR4Attribute(): int
    {
        if ($this->is_parking_registration_expired) {
            return 0;
        }

        return max(0, $this->allocated_quota_r4 - $this->issued_tickets_r4_count);
    }

    public function getRemainingQuotaR2Attribute(): int
    {
        if ($this->is_parking_registration_expired) {
            return 0;
        }

        return max(0, $this->allocated_quota_r2 - $this->issued_tickets_r2_count);
    }

    public function getQuotaSourceLabelAttribute(): string
    {
        if ($this->parking_quota_mode === 'custom' && ! is_null($this->custom_quota_r4)) {
            return 'Kustom Admin (Dispensasi)';
        }

        return ParkingQuotaSetting::current()->calculateQuota($this->total_teams_count)['tier_label'];
    }

    /**
     * URL Resolusi Bukti Pembayaran yang aman (menggunakan named route backoffice atau asset lokal).
     */
    public function getPaymentProofUrlAttribute(): ?string
    {
        if (empty($this->payment_proof)) {
            return null;
        }

        if (str_starts_with($this->payment_proof, 'http://') || str_starts_with($this->payment_proof, 'https://')) {
            return $this->payment_proof;
        }

        $cleanPath = ltrim(str_replace('storage/', '', $this->payment_proof), '/');

        // Jika rute admin tersedia dan ID ada, utamakan rute aman controller
        if ($this->id) {
            return route('admin.competition-registrations.proof', $this->id);
        }

        return asset('storage/'.$cleanPath);
    }

    /**
     * Generate format nomor registrasi unik resmi lomba (Contoh: SBB-W54342H)
     */
    public static function generateRegistrationCode(?string $level = null): string
    {
        $prefixChar = 'R';
        if ($level) {
            $lvl = strtolower(trim($level));
            if ($lvl === 'wira') {
                $prefixChar = 'W';
            } elseif ($lvl === 'madya') {
                $prefixChar = 'M';
            } elseif ($lvl === 'mula') {
                $prefixChar = 'U';
            } else {
                $prefixChar = strtoupper(substr($lvl, 0, 1));
            }
        } else {
            $prefixChar = chr(mt_rand(65, 90));
        }

        do {
            $randomDigits = str_pad((string) mt_rand(10000, 99999), 5, '0', STR_PAD_LEFT);
            $suffixChar = chr(mt_rand(65, 90));
            $code = "SBB-{$prefixChar}{$randomDigits}{$suffixChar}";
        } while (static::where('registration_code', $code)->exists());

        return $code;
    }

    /**
     * Dapatkan tautan link grup WhatsApp peserta resmi sesuai jenjang tingkatan:
     * - Tingkat Mula: https://chat.whatsapp.com/BUenufvlBK0EHOfpsKpoLi
     * - Tingkat Madya: https://chat.whatsapp.com/KrkdA8yYjraDxrD0TyeJYj
     * - Tingkat Wira: https://chat.whatsapp.com/BnsSIbpvpRxKsgUlp6YSYT
     */
    public function getWhatsappGroupUrlAttribute(): string
    {
        $lvl = strtolower(trim($this->level ?? ''));

        if ($lvl === 'mula') {
            return 'https://chat.whatsapp.com/BUenufvlBK0EHOfpsKpoLi';
        }

        if ($lvl === 'madya') {
            return 'https://chat.whatsapp.com/KrkdA8yYjraDxrD0TyeJYj';
        }

        // Default Wira
        return 'https://chat.whatsapp.com/BnsSIbpvpRxKsgUlp6YSYT';
    }

    public function getWhatsappGroupUrl(): string
    {
        return $this->getWhatsappGroupUrlAttribute();
    }

    /**
     * Cek apakah pendaftaran memiliki pembayaran/regu susulan yang masih menunggu verifikasi admin.
     */
    public function hasPendingFollowup(): bool
    {
        if (! empty($this->attributes['has_pending_followup'])) {
            return true;
        }

        foreach ($this->getFollowupHistory() as $item) {
            if (($item['status'] ?? '') === 'pending') {
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil riwayat pendaftaran & pembayaran susulan.
     */
    public function getFollowupHistory(): array
    {
        if (! empty($this->followup_history) && is_array($this->followup_history)) {
            return $this->followup_history;
        }

        if (is_string($this->followup_history)) {
            $decoded = json_decode($this->followup_history, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        // Fallback jika disimpan di checkin_notes
        if (! empty($this->checkin_notes) && str_contains($this->checkin_notes, '[FOLLOWUP_HISTORY]')) {
            if (preg_match('/\[FOLLOWUP_HISTORY\](.*?)\[\/FOLLOWUP_HISTORY\]/s', $this->checkin_notes, $matches)) {
                $decoded = json_decode($matches[1], true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    /**
     * Dapatkan total nominal pembayaran susulan yang belum diverifikasi.
     */
    public function getPendingFollowupAmount(): float
    {
        $amount = 0;
        foreach ($this->getFollowupHistory() as $item) {
            if (($item['status'] ?? '') === 'pending') {
                $amount += floatval($item['amount'] ?? 0);
            }
        }

        return $amount;
    }

    /**
     * Dapatkan total nominal seluruh pembayaran susulan (baik pending maupun terverifikasi).
     */
    public function getFollowupTotalAmount(): float
    {
        $total = 0;
        foreach ($this->getFollowupHistory() as $item) {
            $total += floatval($item['amount'] ?? 0);
        }

        return $total;
    }

    /**
     * Dapatkan rincian seluruh tahapan pendaftaran (Pendaftaran Ke-1, Ke-2, Ke-3, dst.)
     * beserta status verifikasi, tanggal, nominal, dan jumlah regu masing-masing.
     */
    public function getRegistrationStages(): array
    {
        $stages = [];
        $followups = $this->getFollowupHistory();
        $totalFollowupAmount = $this->getFollowupTotalAmount();
        $initialAmount = max(0, floatval($this->total_payment) - floatval($totalFollowupAmount));

        // Hitung perkiraan jumlah regu pendaftaran awal
        $followupTeamsCount = 0;
        foreach ($followups as $f) {
            $followupTeamsCount += intval($f['teams_count'] ?? 1);
        }
        $totalTeamsCount = $this->teams()->count();
        $initialTeamsCount = max(1, $totalTeamsCount - $followupTeamsCount);

        // Tahap 1: Pendaftaran Awal
        $stages[] = [
            'stage_number' => 1,
            'stage_name' => 'Pendaftaran Ke-1 (Awal)',
            'registered_at' => $this->created_at,
            'date_formatted' => $this->created_at ? $this->created_at->translatedFormat('d M Y, H:i') : '-',
            'amount' => $initialAmount,
            'teams_count' => $initialTeamsCount,
            'status' => $this->status === 'rejected' ? 'rejected' : ($this->status === 'verified' ? 'verified' : 'pending'),
            'status_label' => $this->status === 'rejected' ? 'Ditolak' : ($this->status === 'verified' ? 'Terverifikasi / Lunas' : 'Menunggu Verifikasi'),
            'is_verified' => $this->status === 'verified',
            'is_pending' => $this->status === 'pending',
            'is_rejected' => $this->status === 'rejected',
            'has_proof' => ! empty($this->payment_proof),
        ];

        // Tahap 2, 3, 4, dst.: Pendaftaran Susulan
        foreach ($followups as $idx => $f) {
            $stageNum = $idx + 2;
            $fStatus = $f['status'] ?? 'pending';
            $regAt = null;
            if (! empty($f['registered_at'])) {
                try {
                    $regAt = Carbon::parse($f['registered_at']);
                } catch (\Throwable $e) {
                    $regAt = null;
                }
            }

            $stages[] = [
                'stage_number' => $stageNum,
                'stage_name' => "Pendaftaran Ke-{$stageNum} (Susulan)",
                'registered_at' => $regAt,
                'date_formatted' => $regAt ? $regAt->translatedFormat('d M Y, H:i') : '-',
                'amount' => floatval($f['amount'] ?? 0),
                'teams_count' => intval($f['teams_count'] ?? 1),
                'teams_labels' => $f['teams_labels'] ?? [],
                'status' => $fStatus,
                'status_label' => $fStatus === 'verified' ? 'Terverifikasi / Lunas' : ($fStatus === 'rejected' ? 'Ditolak' : 'Menunggu Verifikasi Panitia'),
                'is_verified' => $fStatus === 'verified',
                'is_pending' => $fStatus === 'pending',
                'is_rejected' => $fStatus === 'rejected',
                'has_proof' => ! empty($f['payment_proof'] ?? ($f['proof_file'] ?? null)),
            ];
        }

        return $stages;
    }

    /**
     * Dapatkan seluruh berkas bukti pembayaran (pendaftaran awal + seluruh pendaftaran susulan).
     */
    public function getAllPaymentProofs(): array
    {
        $proofs = [];
        if ($this->payment_proof) {
            $initialAmount = max(0, floatval($this->total_payment) - floatval($this->getFollowupTotalAmount()));
            $proofs[] = [
                'type' => 'primary',
                'id' => 'primary',
                'label' => 'Bukti Utama',
                'title' => 'Bukti Transfer Pendaftaran Awal',
                'path' => $this->payment_proof,
                'payment_proof' => $this->payment_proof,
                'url' => route('admin.competition-registrations.proof', $this->id),
                'created_at' => $this->created_at,
                'date' => $this->created_at ? $this->created_at->toDateTimeString() : null,
                'status' => $this->status,
                'amount' => $initialAmount,
                'teams_count' => null,
                'teams_labels' => [],
            ];
        }

        foreach ($this->getFollowupHistory() as $idx => $item) {
            $proofFile = $item['payment_proof'] ?? ($item['proof_file'] ?? null);
            if (! empty($proofFile)) {
                $fId = $item['id'] ?? (string) ($idx + 1);
                $regAt = null;
                if (! empty($item['registered_at'])) {
                    try {
                        $regAt = Carbon::parse($item['registered_at']);
                    } catch (\Throwable $e) {
                        $regAt = null;
                    }
                }

                $proofs[] = [
                    'type' => 'followup',
                    'id' => $fId,
                    'label' => 'Bukti Susulan #'.($idx + 1),
                    'title' => 'Bukti Transfer Susulan #'.($idx + 1),
                    'path' => $proofFile,
                    'payment_proof' => $proofFile,
                    'url' => route('admin.competition-registrations.proof', ['registration' => $this->id, 'followup_id' => $fId]),
                    'created_at' => $regAt,
                    'date' => $item['registered_at'] ?? null,
                    'status' => $item['status'] ?? 'pending',
                    'amount' => floatval($item['amount'] ?? 0),
                    'teams_count' => $item['teams_count'] ?? 1,
                    'teams_labels' => $item['teams_labels'] ?? [],
                ];
            }
        }

        return $proofs;
    }
}

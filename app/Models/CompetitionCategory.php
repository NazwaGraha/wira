<?php

namespace App\Models;

use App\Http\Controllers\Admin\CompetitionScoreController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class CompetitionCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_event_id',
        'code',
        'name',
        'level',
        'gender_category',
        'image',
        'scoring_type',
        'is_photo_required',
        'point_tier',
        'criteria_schema',
        'registration_fee',
        'registration_fee_wave1',
        'registration_fee_wave2',
        'max_team_members',
        'max_quota',
        'max_teams_per_school_pa',
        'max_teams_per_school_pi',
        'max_teams_per_school_mix',
        'is_quota_enforced',
        'has_rounds',
        'order_position',
        'is_active',
    ];

    protected $casts = [
        'is_photo_required' => 'boolean',
        'criteria_schema' => 'array',
        'registration_fee' => 'decimal:2',
        'registration_fee_wave1' => 'decimal:2',
        'registration_fee_wave2' => 'decimal:2',
        'max_team_members' => 'integer',
        'max_quota' => 'integer',
        'max_teams_per_school_pa' => 'integer',
        'max_teams_per_school_pi' => 'integer',
        'max_teams_per_school_mix' => 'integer',
        'is_quota_enforced' => 'boolean',
        'has_rounds' => 'boolean',
        'order_position' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get fee for a specific wave with fallback.
     */
    public function getFeeForWave(int|string $wave = 1): float
    {
        if ($wave == 2) {
            return floatval($this->registration_fee_wave2 !== null ? $this->registration_fee_wave2 : ($this->registration_fee ?? 150000));
        }

        return floatval($this->registration_fee_wave1 !== null ? $this->registration_fee_wave1 : ($this->registration_fee ?? 150000));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(CompetitionEvent::class, 'competition_event_id');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(CompetitionParticipantTeam::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(CompetitionScore::class);
    }

    public function assignedJuries(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'jury_category_assignments',
            'competition_category_id',
            'user_id'
        )->withTimestamps();
    }

    public function getDisplayNameAttribute(): string
    {
        $gender = ($this->gender_category && $this->gender_category !== 'Umum') ? " {$this->gender_category}" : '';

        return "{$this->name} - {$this->level}{$gender}";
    }

    /**
     * URL Foto / Thumbnail Dokumentasi Cabang Lomba
     */
    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image)) {
            return str_starts_with($this->image, 'http') || str_starts_with($this->image, '/')
                ? $this->image
                : asset('storage/'.$this->image);
        }

        $nameLower = strtolower($this->name.' '.$this->code);
        if (str_contains($nameLower, 'pertolongan') || str_contains($nameLower, 'medis') || str_contains($nameLower, 'lpp')) {
            return asset('mockups/03_kegiatan.jpg');
        }
        if (str_contains($nameLower, 'tandu') || str_contains($nameLower, 'lktr')) {
            return asset('mockups/04_galeri.jpg');
        }
        if (str_contains($nameLower, 'cepat tepat') || str_contains($nameLower, 'lct') || str_contains($nameLower, 'olimpiade') || str_contains($nameLower, 'cerdas')) {
            return asset('mockups/07_artikel.jpg');
        }

        return asset('mockups/01_home.jpg');
    }

    public function getRegistrationFeeAttribute($value)
    {
        return $value !== null ? $value : 150000;
    }

    /**
     * Cek apakah cabang lomba memiliki kuota regu tak terbatas.
     * Sesuai ketentuan terbaru, semua cabang (termasuk Mewarnai) dibatasi maksimal 2 regu per sekolah.
     */
    public function isUnlimitedTeams(): bool
    {
        return false;
    }

    /**
     * Cek apakah cabang lomba memperbolehkan pendaftaran lebih dari 1 regu.
     * Khusus PMR Favorite hanya 1 regu per sekolah, sedangkan cabang lainnya memperbolehkan multi regu
     * (2 regu untuk cabang umum & mewarnai, 3 regu untuk olimpiade).
     */
    public function isMultiTeamAllowed(): bool
    {
        $name = strtolower($this->name ?? '');
        if (str_contains($name, 'favorite') || str_contains($name, 'favorit')) {
            return false;
        }

        return $this->maxTeamsPerSchool() > 1;
    }

    /**
     * Dapatkan jumlah standar anggota dalam satu regu untuk cabang lomba ini:
     * - Pertolongan pertama : 3 orang dalam satu regu
     * - Ketangkasan tandu : 2 orang dalam satu regu
     * - Ketangkasan cuci tangan : 2 orang dalam satu regu
     * - Mewarnai : 1 orang dalam satu regu
     * - Cepat tepat : 3 orang dalam satu regu
     * - Pendidikan remaja sebaya / PMR Favorite : 2 orang dalam satu regu
     * - Olimpiade kepalangmerahan : 1 orang dalam satu regu
     */
    public function getRequiredTeamMembers(): int
    {
        if ($this->max_team_members && $this->max_team_members > 0) {
            return (int) $this->max_team_members;
        }

        $name = strtolower($this->name ?? '');

        if (str_contains($name, 'pertolongan pertama')) {
            return 3;
        }
        if (str_contains($name, 'tandu')) {
            return 2;
        }
        if (str_contains($name, 'cuci tangan')) {
            return 2;
        }
        if (str_contains($name, 'mewarnai')) {
            return 1;
        }
        if (str_contains($name, 'cepat tepat')) {
            return 3;
        }
        if (str_contains($name, 'pendidikan remaja sebaya') || str_contains($name, 'prs') || str_contains($name, 'favorite') || str_contains($name, 'favorit')) {
            return 2;
        }
        if (str_contains($name, 'olimpiade') || str_contains($name, 'olympiade')) {
            return 1;
        }
        if (str_contains($name, 'mading')) {
            return 2;
        }

        return 2;
    }

    /**
     * Dapatkan kuota maksimum regu per sekolah untuk cabang lomba ini:
     * - Mewarnai: Tidak dibatasi (unlimited).
     * - Menggunakan konfigurasi dinamis (Putra / Putri / Campuran) jika diatur panitia.
     */
    public function maxTeamsPerSchool(): int
    {
        if ($this->isUnlimitedTeams()) {
            return 999;
        }

        $name = strtolower($this->name ?? '');

        // PMR Favorite dibatasi maksimal 1 regu per sekolah
        if (str_contains($name, 'favorite') || str_contains($name, 'favorit')) {
            return 1;
        }

        if ($this->gender_category === 'Putra') {
            return (int) ($this->max_teams_per_school_pa ?? 2);
        }

        if ($this->gender_category === 'Putri') {
            return (int) ($this->max_teams_per_school_pi ?? 2);
        }

        // Olimpiade Kepalangmerahan dibatasi maksimal 3 regu per sekolah
        if (str_contains($name, 'olimpiade') || str_contains($name, 'olympiade')) {
            if ($this->max_teams_per_school_mix === null || (int) $this->max_teams_per_school_mix <= 2) {
                return 3;
            }

            return (int) $this->max_teams_per_school_mix;
        }

        // Lomba Mewarnai (Mula) dibatasi maksimal 2 regu per sekolah
        if (str_contains($name, 'mewarnai')) {
            return (int) ($this->max_teams_per_school_mix ?? 2);
        }

        // Kategori Umum / Campuran
        if ($this->max_teams_per_school_mix !== null) {
            return (int) $this->max_teams_per_school_mix;
        }

        return 2;
    }

    /**
     * Hitung jumlah regu yang saat ini telah terdaftar (tidak termasuk status rejected).
     */
    public function getRegisteredTeamsCount(): int
    {
        if (isset($this->attributes['registered_teams_count'])) {
            return (int) $this->attributes['registered_teams_count'];
        }

        return $this->teams()
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->whereHas('registration', fn ($q) => $q->where('status', '!=', 'rejected'))
            ->count();
    }

    /**
     * Dapatkan kuota maksimal kategori lomba (default: 50).
     */
    public function getMaxQuota(): int
    {
        return $this->max_quota !== null ? (int) $this->max_quota : 50;
    }

    /**
     * Hitung sisa kuota regu yang masih tersedia.
     */
    public function getRemainingQuota(): int
    {
        $max = $this->getMaxQuota();
        if ($max <= 0) {
            return 999; // Unlimited
        }

        $registered = $this->getRegisteredTeamsCount();

        return max(0, $max - $registered);
    }

    /**
     * Periksa apakah kuota lomba sudah penuh.
     */
    public function isQuotaFull(): bool
    {
        if ($this->getMaxQuota() <= 0) {
            return false;
        }

        return $this->getRemainingQuota() <= 0;
    }

    /**
     * Periksa apakah kuota dalam kondisi kritis (sisa tinggal 1 regu).
     */
    public function isQuotaCritical(): bool
    {
        if ($this->getMaxQuota() <= 0) {
            return false;
        }

        return $this->getRemainingQuota() === 1;
    }

    /**
     * Hitung perolehan poin juara umum berdasarkan peringkat (rank):
     * - Tier 1 (LPP, LCT, Pendidikan Remaja Sebaya, Olimpiade Kepalangmerahan, Mading):
     *   Juara 1: 12 poin, Juara 2: 10 poin, Juara 3: 8 poin, Juara Harapan 1: 6 poin, Juara Harapan 2: 4 poin
     * - Tier 2 (LKTR, LKCT, Lomba Mewarnai):
     *   Juara 1: 10 poin, Juara 2: 8 poin, Juara 3: 6 poin, Juara Harapan 1: 4 poin, Juara Harapan 2: 2 poin
     * - Tier 3 (PMR Favorite):
     *   Juara 1: 3 poin, Juara 2: 2 poin, Juara 3: 1 poin
     */
    public function getPointsForRank(?int $rank): int
    {
        if (! $rank || $rank < 1 || $rank > 5) {
            return 0;
        }

        $tier = $this->point_tier;
        $name = strtolower($this->name ?? '');
        $code = strtoupper($this->code ?? '');

        if (! $tier) {
            if (str_contains($name, 'tandu') || str_contains($name, 'cuci tangan') || str_contains($name, 'mewarnai') || str_starts_with($code, 'LKTR') || str_starts_with($code, 'LKCT') || str_starts_with($code, 'MEWARNAI')) {
                $tier = 'tier_2';
            } elseif (str_contains($name, 'favorite') || str_contains($name, 'favorit') || str_starts_with($code, 'FAV')) {
                $tier = 'tier_3';
            } else {
                $tier = 'tier_1';
            }
        }

        if ($tier === 'tier_1') {
            return match ($rank) {
                1 => 12,
                2 => 10,
                3 => 8,
                4 => 6,
                5 => 4,
                default => 0,
            };
        }

        if ($tier === 'tier_2') {
            return match ($rank) {
                1 => 10,
                2 => 8,
                3 => 6,
                4 => 4,
                5 => 2,
                default => 0,
            };
        }

        if ($tier === 'tier_3') {
            return match ($rank) {
                1 => 3,
                2 => 2,
                3 => 1,
                default => 0,
            };
        }

        if ($tier === 'tier_4') {
            return 0;
        }

        return 0;
    }

    /**
     * Deteksi apakah kategori ini adalah cabang berbabak multi-tahap (LCT / Cepat Tepat).
     */
    public function isMultiStageLct(): bool
    {
        $name = strtolower((string) $this->name);
        $code = strtoupper((string) ($this->code ?? ''));

        if (str_contains($name, 'olimpiade') || str_contains($name, 'olympiade') || str_starts_with($code, 'OLIM')) {
            return false;
        }

        return (bool) $this->has_rounds
            || $this->scoring_type === 'bracket_quiz'
            || str_contains($name, 'cepat tepat')
            || str_contains($name, 'cerdas cermat')
            || str_starts_with($code, 'LCT');
    }

    /**
     * Dapatkan daftar 5 besar pemenang (Juara 1 s.d. Harapan 2) untuk kategori ini.
     * Khusus kategori berbabak (seperti Cerdas Cermat / LCT):
     * - Juara 1, 2, 3 diambil dari Babak Final.
     * - Juara Harapan 1 dan 2 diambil dari nilai tertinggi Semifinal dari 6 regu non-finalis.
     */
    public function getWinners(): Collection
    {
        // Khusus kategori berbabak sistem gugur seperti Cepat Tepat (LCT)
        $isLctCategory = $this->isMultiStageLct();

        $hasLctKnockoutScores = $isLctCategory && CompetitionScore::where('competition_category_id', $this->id)
            ->where(function ($q) {
                $q->where('round_name', 'like', '%Final%')
                    ->orWhere('round_name', 'like', '%Semifinal%')
                    ->orWhere('round_name', 'like', '%Babak 2%')
                    ->orWhere('round_name', 'like', '%Babak 3%');
            })
            ->where(function ($q) {
                $q->where('final_score', '!=', 0)
                    ->orWhereNotNull('rank');
            })
            ->exists();

        if ($hasLctKnockoutScores) {
            $winners = collect();

            // Ambil skor Penyisihan sebagai tie-breaker deterministik (Skor Penyisihan DESC -> Waktu Tercepat ASC)
            $prelimMap = CompetitionScore::where('competition_category_id', $this->id)
                ->where(function ($q) {
                    $q->where('round_name', 'like', '%Penyisihan%')
                        ->orWhere('round_name', 'like', '%Babak 1%')
                        ->orWhere('round_name', 'Utama');
                })
                ->where('is_disqualified', false)
                ->orderByRaw("CASE WHEN round_name = 'Utama' THEN 1 ELSE 0 END ASC")
                ->get()
                ->unique('competition_participant_team_id')
                ->keyBy('competition_participant_team_id');

            // Ambil semua skor babak Semifinal (deduplikasi per regu agar tidak dobel antara 'Semi Final' & 'Babak 2 - Semi Final')
            $allSemiScores = CompetitionScore::where('competition_category_id', $this->id)
                ->where(function ($q) {
                    $q->where('round_name', 'like', '%Semi Final%')
                        ->orWhere('round_name', 'like', '%Semifinal%')
                        ->orWhere('round_name', 'like', '%Babak 2%');
                })
                ->where('is_disqualified', false)
                ->with('team.registration')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get()
                ->unique('competition_participant_team_id')
                ->values();

            $semiByTeam = $allSemiScores->keyBy('competition_participant_team_id');

            $compareWithTieBreakers = function (CompetitionScore $a, CompetitionScore $b, bool $useSemiTieBreaker = false) use ($prelimMap, $semiByTeam): int {
                if ((float) $a->final_score !== (float) $b->final_score) {
                    return (float) $b->final_score <=> (float) $a->final_score;
                }

                if ($useSemiTieBreaker) {
                    $semiA = (float) ($semiByTeam->get($a->competition_participant_team_id)?->final_score ?? -999999);
                    $semiB = (float) ($semiByTeam->get($b->competition_participant_team_id)?->final_score ?? -999999);
                    if ($semiA !== $semiB) {
                        return $semiB <=> $semiA;
                    }
                }

                $preA = $prelimMap->get($a->competition_participant_team_id);
                $preB = $prelimMap->get($b->competition_participant_team_id);
                $preScoreA = (float) ($preA?->final_score ?? -999999);
                $preScoreB = (float) ($preB?->final_score ?? -999999);
                if ($preScoreA !== $preScoreB) {
                    return $preScoreB <=> $preScoreA;
                }

                $secA = $preA?->score_details['time_seconds']
                    ?? CompetitionScoreController::parseTimeToSeconds($preA?->time_recorded)
                    ?? ($a->score_details['time_seconds'] ?? 999999);
                $secB = $preB?->score_details['time_seconds']
                    ?? CompetitionScoreController::parseTimeToSeconds($preB?->time_recorded)
                    ?? ($b->score_details['time_seconds'] ?? 999999);

                return $secA <=> $secB;
            };

            // 1. Ambil Finalis dari Babak Final (deduplikasi per regu & hanya sahkan Juara 1-3 bila Final benar-benar sudah dinilai)
            $finalScores = CompetitionScore::where('competition_category_id', $this->id)
                ->where(function ($q) {
                    $q->where('round_name', 'like', '%Final%')
                        ->orWhere('round_name', 'like', '%Babak 3%');
                })
                ->where('round_name', 'not like', '%Semi%')
                ->where('is_disqualified', false)
                ->with('team.registration')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get()
                ->unique('competition_participant_team_id')
                ->sort(fn (CompetitionScore $a, CompetitionScore $b): int => $compareWithTieBreakers($a, $b, true))
                ->values();

            $hasScoredFinal = $finalScores->contains(fn (CompetitionScore $s): bool => (float) $s->final_score != 0.0
                || isset($s->score_details['total'])
                || $s->rank !== null
            );

            $finalistTeamIds = $finalScores->pluck('competition_participant_team_id')->all();
            if ($hasScoredFinal) {
                foreach ($finalScores->take(3) as $fIdx => $fScore) {
                    $rank = $fIdx + 1;
                    $fScore->official_rank = $rank;
                    $fScore->award_title = match ($rank) {
                        1 => 'Juara 1',
                        2 => 'Juara 2',
                        3 => 'Juara 3',
                        default => "Peringkat {$rank}",
                    };
                    $winners->push($fScore);
                }
            }

            // Pemenang masing-masing termin (Termin 1, 2, 3) adalah tim yang lolos ke Final.
            // Pastikan mereka selalu dikecualikan dari perebutan Juara Harapan 1 & 2.
            $byTermin = $allSemiScores->groupBy(fn ($s) => $s->score_details['termin'] ?? null);
            foreach ([1, 2, 3] as $tNum) {
                $tGroup = $byTermin->get($tNum, collect());
                if ($tGroup->isNotEmpty()) {
                    $winnerScore = $tGroup->where('rank', 1)->first()
                        ?? $tGroup->sort(fn (CompetitionScore $a, CompetitionScore $b): int => $compareWithTieBreakers($a, $b, false))->first();

                    if ($winnerScore && ($winnerScore->final_score != 0 || isset($winnerScore->score_details['total']) || ! empty($winnerScore->score_details['score']) || $winnerScore->rank == 1)) {
                        $finalistTeamIds[] = $winnerScore->competition_participant_team_id;
                    }
                }
            }
            $finalistTeamIds = array_unique(array_filter($finalistTeamIds));

            // 2. Juara Harapan 1 dan 2 diambil dari NILAI TERTINGGI di semi-final dari semua termin
            // (bukan regu atau tim yang masuk ke final), dengan tie-breaker nilai & waktu Penyisihan
            $semiScores = $allSemiScores
                ->whereNotIn('competition_participant_team_id', $finalistTeamIds)
                ->filter(fn ($s) => $s->final_score !== null && ($s->final_score != 0 || isset($s->score_details['total']) || ! empty($s->score_details['score']) || $s->rank !== null))
                ->sort(fn (CompetitionScore $a, CompetitionScore $b): int => $compareWithTieBreakers($a, $b, false))
                ->values();

            // Fallback ke Babak Penyisihan jika non-finalis di Semi-Final kurang dari 2 regu
            $harapanCandidates = $semiScores->values();
            if ($harapanCandidates->count() < 2) {
                $excludedIds = array_unique(array_merge(
                    $finalistTeamIds,
                    $harapanCandidates->pluck('competition_participant_team_id')->all()
                ));

                $prelimFallback = $prelimMap
                    ->reject(fn (CompetitionScore $s) => in_array($s->competition_participant_team_id, $excludedIds, true))
                    ->filter(fn (CompetitionScore $s) => $s->final_score !== null)
                    ->sort(fn (CompetitionScore $a, CompetitionScore $b): int => $compareWithTieBreakers($a, $b, false))
                    ->values();

                $harapanCandidates = $harapanCandidates->concat($prelimFallback)->values();
            }

            if ($harapanCandidates->isNotEmpty()) {
                if (isset($harapanCandidates[0])) {
                    $h1 = $harapanCandidates[0];
                    $h1->official_rank = 4;
                    $h1->award_title = 'Juara Harapan 1';
                    $winners->push($h1);
                }
                if (isset($harapanCandidates[1])) {
                    $h2 = $harapanCandidates[1];
                    $h2->official_rank = 5;
                    $h2->award_title = 'Juara Harapan 2';
                    $winners->push($h2);
                }
            }

            return $winners;
        }

        // Kategori reguler (1 babak): ambil top 6 rank (Juara 1 s/d Juara Harapan 3)
        // Termasuk nilai sementara saat baru sebagian juri yang menginput agar poin juara umum langsung tampil.
        $rankedScores = CompetitionScore::where('competition_category_id', $this->id)
            ->where('is_disqualified', false)
            ->whereIn('rank', [1, 2, 3, 4, 5, 6])
            ->with('team.registration')
            ->orderBy('rank', 'asc')
            ->get();

        if ($rankedScores->isEmpty()) {
            $rankedScores = CompetitionScore::where('competition_category_id', $this->id)
                ->where('round_name', 'Utama')
                ->where('is_disqualified', false)
                ->with('team.registration')
                ->get()
                ->sort(function (CompetitionScore $first, CompetitionScore $second): int {
                    if ((float) $first->final_score !== (float) $second->final_score) {
                        return (float) $second->final_score <=> (float) $first->final_score;
                    }

                    $firstTime = CompetitionScoreController::parseTimeToSeconds($first->time_recorded) ?? PHP_INT_MAX;
                    $secondTime = CompetitionScoreController::parseTimeToSeconds($second->time_recorded) ?? PHP_INT_MAX;

                    return $firstTime <=> $secondTime;
                })
                ->values()
                ->take(6)
                ->map(function (CompetitionScore $score, int $index): CompetitionScore {
                    $score->rank = $index + 1;

                    return $score;
                });
        }

        return $rankedScores->map(function ($s) {
            $s->official_rank = $s->rank;
            $s->award_title = match ($s->rank) {
                1 => 'Juara 1',
                2 => 'Juara 2',
                3 => 'Juara 3',
                4 => 'Juara Harapan 1',
                5 => 'Juara Harapan 2',
                6 => 'Juara Harapan 3',
                default => "Peringkat {$s->rank}",
            };

            return $s;
        });
    }

    /**
     * Dapatkan label representasi aturan poin juara umum.
     */
    public function getPointTierLabel(): string
    {
        return match ($this->point_tier) {
            'tier_1' => '12 / 10 / 8 / 6 / 4 Poin',
            'tier_2' => '10 / 8 / 6 / 4 / 2 Poin',
            'tier_3' => '3 / 2 / 1 Poin',
            'tier_4' => '0 Poin',
            default => '12 / 10 / 8 / 6 / 4 Poin',
        };
    }

    /**
     * Generate nomor urut tampil berikutnya berdasarkan Skema 1 (Pemisahan Sesi Regu A, Regu B, Regu C):
     * - Regu A (slot 0) -> A-01, A-02, A-03, dst.
     * - Regu B (slot 1) -> B-01, B-02, B-03, dst.
     * - Regu C (slot 2) -> C-01, C-02, C-03, dst.
     *
     * @param  int  $slotIndex  Indeks regu sekolah untuk kategori ini (0 untuk Regu A, 1 untuk Regu B, dst)
     * @param  string|null  $label  Label regu (misal: "Regu A", "Regu B", "Regu Putra")
     */
    public function generateNextOrderNumber(int $slotIndex = 0, ?string $label = null): string
    {
        $prefix = 'A';
        if ($slotIndex > 0) {
            $prefix = chr(65 + $slotIndex);
        } elseif ($label) {
            if (preg_match('/\b(?:regu\s+)?([B-Z])\b/i', $label, $matches)) {
                $prefix = strtoupper($matches[1]);
            }
        }

        $existingOrders = CompetitionParticipantTeam::where('competition_category_id', $this->id)
            ->where(function ($q) use ($prefix) {
                $q->where('order_number', 'LIKE', "{$prefix}-%")
                    ->orWhere('order_number', 'LIKE', "%-{$prefix}%");
            })
            ->pluck('order_number');

        $maxNum = 0;
        foreach ($existingOrders as $ord) {
            if (preg_match('/'.preg_quote($prefix, '/').'[-]?(\d+)/i', (string) $ord, $matches)) {
                $val = intval($matches[1]);
                if ($val > $maxNum) {
                    $maxNum = $val;
                }
            }
        }

        $nextNum = $maxNum + 1;

        return sprintf('%s-%02d', $prefix, $nextNum);
    }
}

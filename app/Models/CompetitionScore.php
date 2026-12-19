<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitionScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'competition_category_id',
        'competition_participant_team_id',
        'jury_user_id',
        'round_name',
        'score_details',
        'final_score',
        'time_recorded',
        'rank',
        'is_disqualified',
        'notes',
    ];

    protected $casts = [
        'score_details' => 'array',
        'final_score' => 'decimal:2',
        'rank' => 'integer',
        'is_disqualified' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CompetitionCategory::class, 'competition_category_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(CompetitionParticipantTeam::class, 'competition_participant_team_id');
    }

    public function jury(): BelongsTo
    {
        return $this->belongsTo(User::class, 'jury_user_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CompetitionScorePhoto::class, 'competition_score_id');
    }

    public function isJuryAggregateComplete(): bool
    {
        $assignedJuryCount = (int) ($this->score_details['jury_assigned_count'] ?? 0);
        $submittedJuryCount = (int) ($this->score_details['jury_submission_count'] ?? 0);

        return $assignedJuryCount === 0 || $submittedJuryCount >= $assignedJuryCount;
    }

    public function getPredicateAttribute(): ?string
    {
        return $this->score_details['predicate'] ?? $this->score_details['award_title'] ?? null;
    }

    public function getAwardTitleAttribute(?string $value = null): ?string
    {
        return $value ?? $this->score_details['award_title'] ?? $this->score_details['predicate'] ?? null;
    }
}

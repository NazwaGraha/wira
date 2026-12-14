<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionJuryScore extends Model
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
        'notes',
    ];

    protected $casts = [
        'score_details' => 'array',
        'final_score' => 'decimal:2',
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
}

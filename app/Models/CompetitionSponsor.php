<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CompetitionSponsor extends Model
{
    use HasFactory;

    public const TIER_MAIN = 'main';

    public const TIER_SUPPORTING = 'supporting';

    public const TIER_MEDIA_PARTNER = 'media_partner';

    protected $fillable = [
        'competition_event_id',
        'name',
        'subtitle',
        'tier',
        'logo_path',
        'website_url',
        'order_position',
        'is_active',
    ];

    protected $casts = [
        'order_position' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (CompetitionSponsor $sponsor) {
            if (
                $sponsor->logo_path
                && ! str_starts_with($sponsor->logo_path, 'http://')
                && ! str_starts_with($sponsor->logo_path, 'https://')
                && ! str_starts_with($sponsor->logo_path, '/')
                && Storage::disk('public')->exists($sponsor->logo_path)
            ) {
                Storage::disk('public')->delete($sponsor->logo_path);
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(CompetitionEvent::class, 'competition_event_id');
    }

    public function getLogoUrlAttribute(): string
    {
        if (empty($this->logo_path)) {
            return asset('mockups/logo.png');
        }

        if (str_starts_with($this->logo_path, 'http://') || str_starts_with($this->logo_path, 'https://') || str_starts_with($this->logo_path, '/')) {
            return $this->logo_path;
        }

        return asset('storage/'.$this->logo_path);
    }

    public function getTierLabelAttribute(): string
    {
        return match ($this->tier) {
            self::TIER_MAIN => 'Sponsor Utama',
            self::TIER_MEDIA_PARTNER => 'Media Partner',
            default => 'Sponsor Pendukung',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function tierOptions(): array
    {
        return [
            self::TIER_MAIN => 'Sponsor Utama (Main Sponsor)',
            self::TIER_SUPPORTING => 'Sponsor Pendukung',
            self::TIER_MEDIA_PARTNER => 'Media Partner',
        ];
    }
}

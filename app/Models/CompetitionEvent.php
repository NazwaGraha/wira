<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitionEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'theme',
        'start_date',
        'end_date',
        'location',
        'description',
        'banner_image',
        'handbook_file',
        'registration_fee',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'bank_mula_name',
        'bank_mula_number',
        'bank_mula_holder',
        'bank_mula_name_2',
        'bank_mula_number_2',
        'bank_mula_holder_2',
        'bank_madya_name',
        'bank_madya_number',
        'bank_madya_holder',
        'bank_madya_name_2',
        'bank_madya_number_2',
        'bank_madya_holder_2',
        'bank_wira_name',
        'bank_wira_number',
        'bank_wira_holder',
        'bank_wira_name_2',
        'bank_wira_number_2',
        'bank_wira_holder_2',
        'is_active',
        'is_info_menu_visible',
        'is_registration_open',
        'is_btn_register_visible',
        'is_btn_status_visible',
        'is_btn_scoreboard_visible',
        'is_btn_handbook_visible',
        'is_jury_score_photo_visible',
        'is_countdown_mascot_visible',
        'countdown_mascot_left',
        'countdown_mascot_right',
        'wave1_name',
        'wave1_start_date',
        'wave1_end_date',
        'wave2_name',
        'wave2_start_date',
        'wave2_end_date',
        'is_waves_enabled',
        'display_mode',
        'winner_decree_config',
    ];

    /**
     * Get the display state for competition landing page:
     * - 'empty': no active event or off-season
     * - 'teaser': upcoming event, still months away or forced teaser
     * - 'active': active event with registration open / short-term countdown
     */
    public function getDisplayState(): string
    {
        if (! $this->is_active) {
            return 'empty';
        }

        $mode = $this->display_mode ?? 'auto';

        if (in_array($mode, ['empty', 'completed', 'offseason'], true)) {
            return 'empty';
        }

        if ($mode === 'teaser') {
            return 'teaser';
        }

        if ($mode === 'active') {
            return 'active';
        }

        // Auto mode logic
        // If registration is currently open, it is definitely active
        if ($this->is_registration_open) {
            return 'active';
        }

        $now = now();

        // Jika tanggal akhir lomba telah terlewati dan pendaftaran sudah ditutup, otomatis masuk mode selesai / off-season
        if ($this->end_date && $now->startOfDay()->gt($this->end_date->endOfDay())) {
            return 'empty';
        }

        // If wave 1 start date is in the future (> 7 days), show teaser
        if ($this->wave1_start_date && $now->lt($this->wave1_start_date)) {
            if ($now->diffInDays($this->wave1_start_date, false) >= 7) {
                return 'teaser';
            }

            return 'active';
        }

        // If event start date is in the future (> 14 days) and registration is closed
        if ($this->start_date && $now->lt($this->start_date)) {
            if ($now->diffInDays($this->start_date, false) >= 14) {
                return 'teaser';
            }
        }

        return 'active';
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'wave1_start_date' => 'datetime',
        'wave1_end_date' => 'datetime',
        'wave2_start_date' => 'datetime',
        'wave2_end_date' => 'datetime',
        'is_waves_enabled' => 'boolean',
        'winner_decree_config' => 'array',
        'registration_fee' => 'decimal:2',
        'is_active' => 'boolean',
        'is_info_menu_visible' => 'boolean',
        'is_registration_open' => 'boolean',
        'is_btn_register_visible' => 'boolean',
        'is_btn_status_visible' => 'boolean',
        'is_btn_scoreboard_visible' => 'boolean',
        'is_btn_handbook_visible' => 'boolean',
        'is_countdown_mascot_visible' => 'boolean',
    ];

    /**
     * Cek apakah Menu Informasi Lomba di halaman publik diizinkan tayang atau tidak.
     */
    public function isInfoMenuVisible(): bool
    {
        if (! isset($this->attributes['is_info_menu_visible'])) {
            return true;
        }

        return (bool) $this->is_info_menu_visible;
    }

    /**
     * Cek apakah Tombol 'Daftar Sekarang' di halaman publik diizinkan tampil.
     */
    public function isRegisterButtonVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $btnVisible = isset($this->attributes['is_btn_register_visible']) ? (bool) $this->is_btn_register_visible : true;

        return $btnVisible && (bool) $this->is_registration_open;
    }

    /**
     * Cek apakah Tombol 'Cek Status Pendaftaran' di halaman publik diizinkan tampil.
     */
    public function isStatusButtonVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return isset($this->attributes['is_btn_status_visible']) ? (bool) $this->is_btn_status_visible : true;
    }

    /**
     * Cek apakah Tombol 'Live Klasemen Juara' di halaman publik diizinkan tampil.
     */
    public function isScoreboardButtonVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return isset($this->attributes['is_btn_scoreboard_visible']) ? (bool) $this->is_btn_scoreboard_visible : true;
    }

    /**
     * Cek apakah Tombol 'Unduh Juklak Juknis' di halaman publik diizinkan tampil.
     */
    public function isHandbookButtonVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return isset($this->attributes['is_btn_handbook_visible']) ? (bool) $this->is_btn_handbook_visible : true;
    }

    /**
     * Cek apakah fasilitas 'Foto Lembar Nilai Juri' di Portal Peserta (/peserta) diaktifkan.
     */
    public function isJuryScorePhotoVisible(): bool
    {
        return isset($this->attributes['is_jury_score_photo_visible'])
            ? (bool) $this->is_jury_score_photo_visible
            : true;
    }

    /**
     * Cek apakah Maskot di Kartu Hitung Mundur (/lomba) diizinkan tampil.
     */
    public function isCountdownMascotVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return isset($this->attributes['is_countdown_mascot_visible']) ? (bool) $this->is_countdown_mascot_visible : true;
    }

    /**
     * Dapatkan URL gambar Maskot Kiri untuk Kartu Hitung Mundur.
     */
    public function getCountdownMascotLeftUrl(): string
    {
        $path = $this->countdown_mascot_left ?: 'images/mascot/countdown_mascot_left.png';

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (file_exists(public_path($path))) {
            return asset($path).'?v='.filemtime(public_path($path));
        }

        return asset('images/mascot/countdown_mascot_left.png');
    }

    /**
     * Dapatkan URL gambar Maskot Kanan untuk Kartu Hitung Mundur.
     */
    public function getCountdownMascotRightUrl(): string
    {
        $path = $this->countdown_mascot_right ?: 'images/mascot/countdown_mascot_right.png';

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (file_exists(public_path($path))) {
            return asset($path).'?v='.filemtime(public_path($path));
        }

        return asset('images/mascot/countdown_mascot_right.png');
    }

    /**
     * Get the currently active wave status.
     * Returns:
     * - 'upcoming': before wave 1 starts
     * - 1: Wave 1 is active
     * - 2: Wave 2 is active
     * - 'closed': after wave 2 ends or registration closed
     */
    public function getActiveWave(): string|int
    {
        if (! $this->is_registration_open) {
            return 'closed';
        }

        if (! $this->is_waves_enabled) {
            return 1;
        }

        $now = now();

        // If wave 1 start date is set and now is before wave 1 start
        if ($this->wave1_start_date && $now->lt($this->wave1_start_date)) {
            return 'upcoming';
        }

        // If wave 1 is ongoing
        if ($this->wave1_start_date && $this->wave1_end_date) {
            if ($now->gte($this->wave1_start_date) && $now->lte($this->wave1_end_date)) {
                return 1;
            }
        } elseif ($this->wave1_end_date && $now->lte($this->wave1_end_date)) {
            return 1;
        }

        // If wave 2 is ongoing
        if ($this->wave2_start_date && $this->wave2_end_date) {
            if ($now->gte($this->wave2_start_date) && $now->lte($this->wave2_end_date)) {
                return 2;
            }
        } elseif ($this->wave2_end_date && $now->lte($this->wave2_end_date)) {
            return 2;
        }

        // If wave 2 has passed
        if ($this->wave2_end_date && $now->gt($this->wave2_end_date)) {
            return 'closed';
        }

        // Default fallback
        return 1;
    }

    /**
     * Get the target datetime for countdown timer.
     */
    public function getCountdownTarget(): ?Carbon
    {
        if ($this->getDisplayState() === 'teaser') {
            return $this->wave1_start_date ?? ($this->start_date ? $this->start_date->copy()->startOfDay() : null);
        }

        $activeWave = $this->getActiveWave();

        if ($activeWave === 'upcoming') {
            return $this->wave1_start_date;
        }

        if ($activeWave === 1) {
            return $this->wave1_end_date;
        }

        if ($activeWave === 2) {
            return $this->wave2_end_date;
        }

        return null;
    }

    /**
     * Get human-friendly label for current active wave.
     */
    public function getActiveWaveLabel(): string
    {
        $wave = $this->getActiveWave();
        if ($wave === 'upcoming') {
            return 'Segera Dibuka: '.($this->wave1_name ?: 'Gelombang 1');
        }
        if ($wave === 1) {
            return $this->wave1_name ?: 'Gelombang 1';
        }
        if ($wave === 2) {
            return $this->wave2_name ?: 'Gelombang 2';
        }

        return 'Pendaftaran Ditutup';
    }

    public function categories(): HasMany
    {
        return $this->hasMany(CompetitionCategory::class)->orderBy('order_position');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CompetitionRegistration::class);
    }

    public function infoMenus(): HasMany
    {
        return $this->hasMany(CompetitionInfoMenu::class)->orderBy('order_position');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(CompetitionGallery::class)->orderBy('order_position')->orderBy('id');
    }

    public function sponsors(): HasMany
    {
        return $this->hasMany(CompetitionSponsor::class)->orderBy('order_position')->orderBy('id');
    }

    /**
     * Dapatkan detail rekening tujuan transfer sesuai tingkatan peserta (Mula, Madya, Wira).
     * Jika rekening khusus tingkat belum diisi, otomatis fallback ke rekening utama event.
     */
    public function getBankAccountForLevel(?string $level = null): array
    {
        $levelNormalized = ucfirst(strtolower(trim($level ?? '')));

        if ($levelNormalized === 'Mula') {
            $acc1 = [
                'bank_name' => $this->bank_mula_name ?: 'BANK BRI',
                'account_number' => $this->bank_mula_number ?: '0123-01-001234-53-8',
                'account_holder' => $this->bank_mula_holder ?: 'PMR WIRA SMANIC - MULA',
            ];
            $acc2 = [
                'bank_name' => $this->bank_mula_name_2 ?: 'BANK BSI',
                'account_number' => $this->bank_mula_number_2 ?: '718-293-8475',
                'account_holder' => $this->bank_mula_holder_2 ?: 'BENDAHARA PMR MULA',
                'is_active' => ! empty($this->bank_mula_number_2) || empty($this->bank_mula_number),
            ];

            return [
                'level' => 'Mula',
                'level_label' => 'PMR Mula (SD / MI)',
                'badge_color' => 'emerald',
                'bank_name' => $acc1['bank_name'],
                'account_number' => $acc1['account_number'],
                'account_holder' => $acc1['account_holder'],
                'account_1' => $acc1,
                'account_2' => $acc2,
                'is_custom' => ! empty($this->bank_mula_number),
            ];
        }

        if ($levelNormalized === 'Madya') {
            $acc1 = [
                'bank_name' => $this->bank_madya_name ?: ($this->bank_name ?: 'BANK BCA'),
                'account_number' => $this->bank_madya_number ?: ($this->bank_account_number ?: '521-098-4321'),
                'account_holder' => $this->bank_madya_holder ?: ($this->bank_account_holder ?: 'PMR WIRA SMANIC - MADYA'),
            ];
            $acc2 = [
                'bank_name' => $this->bank_madya_name_2 ?: 'BANK BNI',
                'account_number' => $this->bank_madya_number_2 ?: '098-765-4321',
                'account_holder' => $this->bank_madya_holder_2 ?: 'BENDAHARA PMR MADYA',
                'is_active' => ! empty($this->bank_madya_number_2) || empty($this->bank_madya_number),
            ];

            return [
                'level' => 'Madya',
                'level_label' => 'PMR Madya (SMP / MTs)',
                'badge_color' => 'blue',
                'bank_name' => $acc1['bank_name'],
                'account_number' => $acc1['account_number'],
                'account_holder' => $acc1['account_holder'],
                'account_1' => $acc1,
                'account_2' => $acc2,
                'is_custom' => ! empty($this->bank_madya_number),
            ];
        }

        if ($levelNormalized === 'Wira') {
            $acc1 = [
                'bank_name' => $this->bank_wira_name ?: 'BANK MANDIRI',
                'account_number' => $this->bank_wira_number ?: '133-00-9876543-2',
                'account_holder' => $this->bank_wira_holder ?: 'PMR WIRA SMANIC - WIRA',
            ];
            $acc2 = [
                'bank_name' => $this->bank_wira_name_2 ?: 'BANK BJB',
                'account_number' => $this->bank_wira_number_2 ?: '003-847-2910-100',
                'account_holder' => $this->bank_wira_holder_2 ?: 'BENDAHARA PMR WIRA',
                'is_active' => ! empty($this->bank_wira_number_2) || empty($this->bank_wira_number),
            ];

            return [
                'level' => 'Wira',
                'level_label' => 'PMR Wira (SMA / SMK / MA)',
                'badge_color' => 'amber',
                'bank_name' => $acc1['bank_name'],
                'account_number' => $acc1['account_number'],
                'account_holder' => $acc1['account_holder'],
                'account_1' => $acc1,
                'account_2' => $acc2,
                'is_custom' => ! empty($this->bank_wira_number),
            ];
        }

        // Default Fallback ke Rekening Umum
        $accDefault = [
            'bank_name' => $this->bank_name ?: 'BANK BCA',
            'account_number' => $this->bank_account_number ?: '1234567890',
            'account_holder' => $this->bank_account_holder ?: 'PMR WIRA SMAN 1 CIAWI',
        ];

        return [
            'level' => $levelNormalized ?: 'Umum',
            'level_label' => 'Semua Tingkat',
            'badge_color' => 'slate',
            'bank_name' => $accDefault['bank_name'],
            'account_number' => $accDefault['account_number'],
            'account_holder' => $accDefault['account_holder'],
            'account_1' => $accDefault,
            'account_2' => null,
            'is_custom' => false,
        ];
    }

    /**
     * Dapatkan peta seluruh rekening untuk Mula, Madya, dan Wira.
     */
    public function getAllBankAccounts(): array
    {
        return [
            'Mula' => $this->getBankAccountForLevel('Mula'),
            'Madya' => $this->getBankAccountForLevel('Madya'),
            'Wira' => $this->getBankAccountForLevel('Wira'),
        ];
    }
}

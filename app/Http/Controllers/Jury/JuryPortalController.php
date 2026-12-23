<?php

namespace App\Http\Controllers\Jury;

use App\Http\Controllers\Admin\CompetitionScoreController;
use App\Http\Controllers\Controller;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionJuryScore;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionScore;
use App\Models\CompetitionScorePhoto;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JuryPortalController extends Controller
{
    /**
     * Tampilan login khusus juri (100% Mobile-Friendly & Ramah HP/Browser Jadul)
     */
    public function showLogin(): Response|RedirectResponse
    {
        $authUser = Auth::user();
        if ($authUser instanceof User && in_array($authUser->role, ['jury', 'admin', 'superuser'], true)) {
            return redirect()->route('jury.dashboard');
        }

        // Kirim header no-store agar browser/HP jadul tidak pernah men-cache token CSRF lama (anti error 419)
        return response()
            ->view('jury.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Proses autentikasi akun juri
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Silakan masukkan username juri Anda.',
            'password.required' => 'PIN / Kata sandi wajib diisi.',
        ]);

        // Bersihkan spasi & karakter tak terlihat yang sering ditambahkan keyboard HP jadul
        $rawUsername = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', (string) $request->input('username'));
        $username = Str::lower(trim((string) $rawUsername));
        $password = (string) $request->input('password');
        $trimmedPassword = trim($password);
        $remember = $request->boolean('remember');

        // Cari user berdasarkan username atau email (case-insensitive)
        $user = User::whereRaw('LOWER(TRIM(username)) = ?', [$username])
            ->orWhereRaw('LOWER(TRIM(email)) = ?', [$username])
            ->first();

        $passwordMatched = $user && $user->password && (
            Hash::check($password, $user->password)
            || ($trimmedPassword !== $password && Hash::check($trimmedPassword, $user->password))
        );

        if ($passwordMatched) {
            Auth::login($user, $remember);

            // Cek jika juri login pertama kali dan wajib ganti password
            if ($user->role === 'jury' && $user->must_change_password) {
                Auth::logout();
                $request->session()->put('jury_password_change_user_id', $user->id);

                return redirect()->route('jury.first-password-change')
                    ->with('info', 'Ini adalah login pertama Anda. Demi keamanan, Anda wajib mengganti password / PIN awal terlebih dahulu.');
            }

            $request->session()->regenerate();

            return redirect()->route('jury.dashboard');
        }

        // Coba login via credentials default
        if (Auth::attempt(['login_id' => $username, 'password' => $password], $remember)
            || Auth::attempt(['username' => $username, 'password' => $password], $remember)
            || ($trimmedPassword !== $password && Auth::attempt(['username' => $username, 'password' => $trimmedPassword], $remember))) {
            $authUser = Auth::user();
            if ($authUser instanceof User && $authUser->role === 'jury' && $authUser->must_change_password) {
                $uid = $authUser->id;
                Auth::logout();
                $request->session()->put('jury_password_change_user_id', $uid);

                return redirect()->route('jury.first-password-change')
                    ->with('info', 'Ini adalah login pertama Anda. Demi keamanan, Anda wajib mengganti password / PIN awal terlebih dahulu.');
            }

            $request->session()->regenerate();

            return redirect()->route('jury.dashboard');
        }

        return back()->withInput($request->only('username'))
            ->withErrors(['username' => 'Username atau PIN juri tidak cocok. Pastikan huruf/angka sesuai dengan kartu akun dari panitia.']);
    }

    /**
     * Tampilan form wajib ganti password saat login pertama kali bagi juri
     */
    public function showFirstPasswordChange(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('jury_password_change_user_id');
        if (! $userId) {
            return redirect()->route('jury.login')
                ->with('error', 'Sesi penggantian password tidak ditemukan atau telah kedaluwarsa. Silakan login kembali.');
        }

        $user = User::find($userId);
        if (! $user) {
            return redirect()->route('jury.login');
        }

        return view('jury.first-password-change', compact('user'));
    }

    /**
     * Proses simpan password baru pada login pertama kali bagi juri
     */
    public function updateFirstPassword(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('jury_password_change_user_id');
        if (! $userId) {
            return redirect()->route('jury.login')
                ->with('error', 'Sesi penggantian password telah berakhir. Silakan login kembali.');
        }

        $user = User::find($userId);
        if (! $user) {
            return redirect()->route('jury.login');
        }

        $request->validate([
            'password' => ['required', 'string', 'min:4', 'confirmed'],
        ], [
            'password.required' => 'Password / PIN baru wajib diisi.',
            'password.min' => 'Password / PIN baru minimal 4 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make((string) $request->input('password')),
            'must_change_password' => false,
        ]);

        $request->session()->forget('jury_password_change_user_id');

        return redirect()->route('jury.login')
            ->with('success', 'Kata sandi / PIN berhasil diperbarui! Silakan login sekarang menggunakan username dan kata sandi baru Anda.');
    }

    /**
     * Logout juri
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('jury.login')->with('success', 'Anda telah berhasil keluar dari sesi penjurian.');
    }

    /**
     * Self-healing migration agar website juri di shared hosting tidak pernah Error 500
     */
    public static function ensureTablesExist(): void
    {
        try {
            // 1. Kolom tambahan tabel users
            if (Schema::hasTable('users')) {
                Schema::table('users', function (Blueprint $table) {
                    if (! Schema::hasColumn('users', 'username')) {
                        $table->string('username')->nullable()->unique()->after('name');
                    }
                    if (! Schema::hasColumn('users', 'role')) {
                        $table->string('role')->default('admin')->after('username');
                    }
                    if (! Schema::hasColumn('users', 'phone')) {
                        $table->string('phone')->nullable()->after('email');
                    }
                    if (! Schema::hasColumn('users', 'must_change_password')) {
                        $table->boolean('must_change_password')->default(false)->after('role');
                    }
                });
            }

            // 2. Tabel pivot pemetaan juri
            if (! Schema::hasTable('jury_category_assignments')) {
                Schema::create('jury_category_assignments', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                    $table->foreignId('competition_category_id')->constrained('competition_categories')->cascadeOnDelete();
                    $table->timestamps();

                    $table->unique(['user_id', 'competition_category_id'], 'uq_jury_category');
                });
            }

            // 3. Kolom jury_user_id pada competition_scores
            if (Schema::hasTable('competition_scores') && ! Schema::hasColumn('competition_scores', 'jury_user_id')) {
                Schema::table('competition_scores', function (Blueprint $table) {
                    $table->foreignId('jury_user_id')->nullable()->after('competition_participant_team_id')
                        ->constrained('users')->nullOnDelete();
                });
            }

            // 4. Kolom is_photo_required pada competition_categories
            if (Schema::hasTable('competition_categories') && ! Schema::hasColumn('competition_categories', 'is_photo_required')) {
                Schema::table('competition_categories', function (Blueprint $table) {
                    $table->boolean('is_photo_required')->default(false)->after('scoring_type');
                });
            }

            // 5. Tabel bukti foto competition_score_photos
            if (! Schema::hasTable('competition_score_photos')) {
                Schema::create('competition_score_photos', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('competition_score_id')->nullable()->constrained('competition_scores')->cascadeOnDelete();
                    $table->foreignId('competition_participant_team_id')->constrained('competition_participant_teams')->cascadeOnDelete();
                    $table->string('photo_path');
                    $table->string('caption')->nullable();
                    $table->string('file_size')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('JuryPortalController ensureTablesExist: '.$e->getMessage());
        }
    }

    /**
     * Dashboard Utama Juri: Menampilkan mata lomba yang DITUGASKAN ke juri ini
     */
    public function dashboard(Request $request): View|RedirectResponse
    {
        self::ensureTablesExist();

        $user = $this->authorizePortalUser();

        if ($user->role === 'jury' && $user->must_change_password) {
            $uid = $user->id;
            Auth::logout();
            $request->session()->put('jury_password_change_user_id', $uid);

            return redirect()->route('jury.first-password-change')
                ->with('info', 'Ini adalah login pertama Anda. Demi keamanan, Anda wajib mengganti password / PIN awal terlebih dahulu.');
        }

        // Ambil event aktif
        $event = CompetitionEvent::where('is_active', true)->first()
            ?: CompetitionEvent::orderByDesc('id')->first();

        // Filter cabang lomba yang ditugaskan kepada juri
        if ($user->role === 'jury' && Schema::hasTable('jury_category_assignments')) {
            $categoriesQuery = $user->assignedCategories();
        } else {
            // Jika admin/superuser yang sedang membuka portal juri, tampilkan semua cabang lomba aktif
            $categoriesQuery = CompetitionCategory::query();
        }

        $categories = $categoriesQuery
            ->when($event, fn ($q) => $q->where('competition_event_id', $event->id))
            ->where('is_active', true)
            ->withCount(['teams' => function ($q) {
                $q->where('is_active', true)->where(function ($sq) {
                    $sq->whereHas('registration', fn ($rq) => $rq->where('status', 'verified'))
                        ->orWhereNull('competition_registration_id');
                });
            }])
            ->orderBy('level')
            ->orderBy('order_position')
            ->get();

        // Hitung progres penilaian untuk masing-masing cabang lomba
        $categoryIds = $categories->pluck('id')->toArray();
        $scoresGrouped = collect();
        if ($user->role === 'jury' && Schema::hasTable('competition_jury_scores')) {
            $scoresGrouped = CompetitionJuryScore::whereIn('competition_category_id', $categoryIds)
                ->where('jury_user_id', $user->getKey())
                ->where('round_name', 'Utama')
                ->select('competition_category_id', 'competition_participant_team_id')
                ->distinct()
                ->get()
                ->groupBy('competition_category_id');
        } elseif (Schema::hasTable('competition_scores')) {
            try {
                $scoresGrouped = CompetitionScore::whereIn('competition_category_id', $categoryIds)
                    ->select('competition_category_id', 'competition_participant_team_id')
                    ->distinct()
                    ->get()
                    ->groupBy('competition_category_id');
            } catch (\Throwable $e) {
                Log::warning('JuryPortalController dashboard scoresGrouped error: '.$e->getMessage());
            }
        }

        $totalTeamsAssigned = 0;
        $totalTeamsScored = 0;

        foreach ($categories as $cat) {
            $scoredCount = isset($scoresGrouped[$cat->id]) ? $scoresGrouped[$cat->id]->count() : 0;
            $cat->scored_teams_count = $scoredCount;
            $cat->progress_percent = $cat->teams_count > 0 ? round(($scoredCount / $cat->teams_count) * 100) : 0;

            $totalTeamsAssigned += $cat->teams_count;
            $totalTeamsScored += $scoredCount;
        }

        // Total foto bukti yang tersimpan
        $totalPhotosCount = 0;
        if (Schema::hasTable('competition_score_photos')) {
            try {
                $totalPhotosCount = CompetitionScorePhoto::whereHas('team', function ($q) use ($categoryIds) {
                    $q->whereIn('competition_category_id', $categoryIds);
                })->count();
            } catch (\Throwable $e) {
                Log::warning('JuryPortalController dashboard photos count error: '.$e->getMessage());
                $totalPhotosCount = 0;
            }
        }

        return view('jury.dashboard', compact(
            'user',
            'event',
            'categories',
            'totalTeamsAssigned',
            'totalTeamsScored',
            'totalPhotosCount'
        ));
    }

    /**
     * Form Penilaian & Dokumentasi Foto Mobile (100% Mobile-First)
     */
    public function scoring(CompetitionCategory $category, Request $request): View|RedirectResponse
    {
        self::ensureTablesExist();

        $user = $this->authorizePortalUser();

        // Otorisasi: Juri hanya boleh membuka lomba tugasnya
        if ($user->role === 'jury') {
            $hasAccess = Schema::hasTable('jury_category_assignments')
                && $user->assignedCategories()->where('competition_categories.id', $category->id)->exists();
            if (! $hasAccess) {
                abort(403, 'Anda tidak ditugaskan untuk menilai cabang lomba '.$category->name.' ('.$category->level.').');
            }
        }

        if ($this->isLctCategory($category)) {
            return $this->renderLctScoring($category, $request, $user);
        }

        $withRelations = ['registration', 'scores'];
        if (Schema::hasTable('competition_score_photos')) {
            $withRelations[] = 'photos';
        }

        // Ambil semua regu peserta terverifikasi berurutan no urut tampil
        $teams = CompetitionParticipantTeam::where('competition_category_id', $category->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('registration', fn ($rq) => $rq->where('status', 'verified'))
                    ->orWhereNull('competition_registration_id');
            })
            ->with($withRelations)
            ->orderBy('order_number')
            ->get();

        // Daftar regu yang mengundurkan diri (MUNDUR/SKIP) agar Juri & MC tahu nomor yang dilewati
        $withdrawnTeams = Schema::hasColumn('competition_participant_teams', 'withdrawal_status')
            ? CompetitionParticipantTeam::where('competition_category_id', $category->id)
                ->where('withdrawal_status', 'withdrawn')
                ->with('registration')
                ->orderBy('order_number')
                ->get()
            : collect();

        $isJury = $user->role === 'jury';
        $juryScoresByTeam = $isJury
            ? CompetitionJuryScore::where('competition_category_id', $category->id)
                ->where('jury_user_id', $user->getKey())
                ->where('round_name', 'Utama')
                ->get()
                ->keyBy('competition_participant_team_id')
            : collect();

        // Tentukan regu aktif yang sedang dinilai
        $requestedTeamId = $request->query('team_id');
        if ($requestedTeamId) {
            $activeTeam = $teams->firstWhere('id', (int) $requestedTeamId) ?: $teams->first();
        } else {
            // Default ke regu pertama yang BELUM dinilai, atau regu pertama jika semua sudah
            $unscored = $teams->first(fn ($t) => $isJury
                ? ! $juryScoresByTeam->has($t->id)
                : $t->scores->isEmpty());
            $activeTeam = $unscored ?: $teams->first();
        }

        // Ambil skor aktif regu terpilih
        $activeScore = null;
        $existingRubric = [];
        $existingSubtotals = [];
        if ($activeTeam) {
            $activeScore = $isJury
                ? $juryScoresByTeam->get($activeTeam->id)
                : CompetitionScore::where('competition_category_id', $category->id)
                    ->where('competition_participant_team_id', $activeTeam->id)
                    ->whereIn('round_name', ['Utama', 'Penyisihan'])
                    ->orderByRaw("CASE WHEN round_name = 'Utama' THEN 0 ELSE 1 END ASC")
                    ->first();

            if ($activeScore) {
                $details = is_array($activeScore->score_details)
                    ? $activeScore->score_details
                    : (json_decode($activeScore->score_details ?? '', true) ?? []);
                $existingRubric = is_array($details['grid_rubric'] ?? null) ? $details['grid_rubric'] : [];
                $existingSubtotals = is_array($details['subtotals'] ?? null) ? $details['subtotals'] : [];

                // Fallback dua arah Desktop <-> Mobile untuk Mewarnai (criteria_1..3), Olimpiade (benar/salah/kosong), dan PMR Favorite (likes/stickers)
                foreach (['criteria_1', 'criteria_2', 'criteria_3', 'benar', 'salah', 'kosong', 'likes', 'stickers'] as $compatKey) {
                    if (! array_key_exists($compatKey, $existingRubric) && array_key_exists($compatKey, $details)) {
                        $existingRubric[$compatKey] = $details[$compatKey];
                    }
                }
            }
        }

        // Ambil foto dokumentasi aktif untuk regu terpilih
        $activePhotos = $activeTeam
            ? CompetitionScorePhoto::where('competition_participant_team_id', $activeTeam->id)->get()
            : collect();

        // Hitung menit dan detik dari time_recorded (format mm:ss)
        $recordedMinutes = '00';
        $recordedSeconds = '00';
        if ($activeScore && $activeScore->time_recorded) {
            $timeParts = explode(':', (string) $activeScore->time_recorded);
            if (count($timeParts) >= 2) {
                $recordedMinutes = str_pad(trim($timeParts[0]), 2, '0', STR_PAD_LEFT);
                $recordedSeconds = str_pad(trim($timeParts[1]), 2, '0', STR_PAD_LEFT);
            }
        }

        return view('jury.scoring', compact(
            'category',
            'teams',
            'withdrawnTeams',
            'activeTeam',
            'activeScore',
            'juryScoresByTeam',
            'isJury',
            'activePhotos',
            'existingRubric',
            'existingSubtotals',
            'recordedMinutes',
            'recordedSeconds'
        ));
    }

    /**
     * Simpan Nilai Regu & Lanjut ke Regu Berikutnya
     */
    public function saveScore(CompetitionCategory $category, CompetitionParticipantTeam $team, Request $request): RedirectResponse|JsonResponse
    {
        self::ensureTablesExist();

        if ((int) $team->competition_category_id !== (int) $category->getKey()) {
            abort(404);
        }

        $user = $this->authorizePortalUser();
        $isJury = $user->role === 'jury';
        if ($isJury) {
            $hasAccess = Schema::hasTable('jury_category_assignments')
                && $user->assignedCategories()->where('competition_categories.id', $category->id)->exists();
            if (! $hasAccess) {
                abort(403, 'Anda tidak ditugaskan untuk menilai cabang lomba ini.');
            }
        }

        if (! $team->is_active || ($team->competition_registration_id && ! $team->registration()->where('status', 'verified')->exists())) {
            abort(404);
        }

        $categoryName = strtolower($category->name);
        $categoryCode = strtoupper($category->code ?? '');
        $isMewarnai = str_contains($categoryName, 'mewarnai') || str_starts_with($categoryCode, 'MEWARNAI');
        $isFavorite = $category->scoring_type === 'social_engagement'
            || str_contains($categoryName, 'favorite')
            || str_contains($categoryName, 'favorit')
            || str_starts_with($categoryCode, 'FAV');

        foreach (['minutes', 'seconds', 'manual_minutes', 'manual_seconds'] as $timeField) {
            $timeValue = $request->input($timeField);

            if (is_string($timeValue) && ctype_digit($timeValue)) {
                $request->merge([$timeField => (int) $timeValue]);
            }
        }

        $isOlim = str_contains($categoryName, 'olimpiade')
            || str_contains($categoryName, 'olympiade')
            || str_starts_with($categoryCode, 'OLIM');
        $minFinalScore = $isOlim ? -2000 : 0;
        $maxFinalScore = $isFavorite ? 10000000 : 2500;

        $request->validate([
            'final_score' => ['required_without:fallback_score', 'numeric', 'min:'.$minFinalScore, 'max:'.$maxFinalScore],
            'minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:59'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rubric' => ['nullable', 'array'],
            'rubric.*' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    if (str_ends_with($attribute, '_answer')) {
                        if (! is_string($value) || mb_strlen($value) > 2000) {
                            $fail('Jawaban soal pengetahuan maksimal 2000 karakter.');
                        }

                        return;
                    }

                    if (! is_numeric($value)) {
                        $fail('Nilai rubrik harus berupa angka.');
                    }
                },
            ],
            'subtotals' => ['nullable', 'array'],
            'subtotals.*' => ['nullable', 'numeric'],
            'fallback_score' => ['nullable', 'numeric', 'min:'.$minFinalScore, 'max:'.$maxFinalScore],
            'manual_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'manual_seconds' => ['nullable', 'integer', 'min:0', 'max:59'],
        ]);

        if ($isMewarnai) {
            $request->validate([
                'rubric.criteria_1' => ['nullable', 'numeric', 'min:0', 'max:40'],
                'rubric.criteria_2' => ['nullable', 'numeric', 'min:0', 'max:40'],
                'rubric.criteria_3' => ['nullable', 'numeric', 'min:0', 'max:20'],
            ]);
        }

        if ($isFavorite) {
            $request->validate([
                'rubric.likes' => ['nullable', 'integer', 'min:0', 'max:5000000'],
                'rubric.stickers' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            ]);
        }

        // Cek jika kategori mewajibkan foto dokumentasi
        if ($category->is_photo_required) {
            $photoCount = CompetitionScorePhoto::where('competition_participant_team_id', $team->id)->count();
            if ($photoCount === 0) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Wajib melampirkan minimal 1 foto dokumentasi untuk cabang lomba ini sebelum nilai disimpan.',
                    ], 422);
                }

                return back()->with('error', 'Wajib melampirkan minimal 1 foto dokumentasi untuk cabang lomba ini sebelum nilai disimpan.');
            }
        }

        $minutes = (int) ($request->filled('manual_minutes') ? $request->input('manual_minutes') : $request->input('minutes', 0));
        $seconds = (int) ($request->filled('manual_seconds') ? $request->input('manual_seconds') : $request->input('seconds', 0));
        $timeRecorded = ($minutes > 0 || $seconds > 0) ? sprintf('%02d:%02d', $minutes, $seconds) : null;
        $rubric = $request->input('rubric', []);
        $subtotals = $request->input('subtotals', []);
        $notes = $request->input('notes');

        $isLKTR = str_contains($categoryName, 'tandu') || str_starts_with($categoryCode, 'LKTR');
        $isOlim = str_contains($categoryName, 'olimpiade')
            || str_contains($categoryName, 'olympiade')
            || str_starts_with($categoryCode, 'OLIM');

        $finalScore = (float) ($request->filled('fallback_score') ? $request->input('fallback_score') : $request->input('final_score'));

        $existingScore = $isJury
            ? CompetitionJuryScore::where('competition_category_id', $category->id)
                ->where('competition_participant_team_id', $team->id)
                ->where('jury_user_id', $user->getKey())
                ->where('round_name', 'Utama')
                ->first()
            : CompetitionScore::where('competition_category_id', $category->id)
                ->where('competition_participant_team_id', $team->id)
                ->where('round_name', 'Utama')
                ->first();

        $scoreDetails = is_array($existingScore?->score_details)
            ? $existingScore->score_details
            : (json_decode($existingScore?->score_details ?? '', true) ?? []);

        if (! empty($rubric)) {
            $scoreDetails['grid_rubric'] = $rubric;
            $scoreDetails['subtotals'] = $subtotals;
            $scoreDetails['practical_time'] = $timeRecorded;
            $scoreDetails['time_recorded'] = $timeRecorded;
            $scoreDetails['notes'] = $notes;

            if ($isLKTR) {
                $techScore = 0;
                foreach ($rubric as $k => $v) {
                    if (str_ends_with((string) $k, '_answer')) {
                        continue;
                    }
                    $techScore += (float) $v;
                }
                $timeScore = CompetitionScoreController::calculateLktrTimeScore($category->level ?? 'Madya', $timeRecorded, $category->gender_category);
                $scoreDetails['technical_score'] = $techScore;
                $scoreDetails['time_score'] = $timeScore;
                $scoreDetails['practical_score'] = $techScore;
                $finalScore = $techScore + $timeScore;
            } elseif ($isOlim) {
                $b = (int) ($rubric['benar'] ?? 0);
                $s = (int) ($rubric['salah'] ?? 0);
                $k = isset($rubric['kosong']) && $rubric['kosong'] !== ''
                    ? max(0, (int) $rubric['kosong'])
                    : max(0, 50 - ($b + $s));
                $scoreDetails['benar'] = $b;
                $scoreDetails['salah'] = $s;
                $scoreDetails['kosong'] = $k;
                $scoreDetails['waktu_tempuh'] = $timeRecorded;
                $scoreDetails['time_seconds'] = CompetitionScoreController::parseTieBreakerSeconds($timeRecorded);
                $scoreDetails['formula_type'] = 'juknis';
                if (isset($rubric['manual_score']) && $rubric['manual_score'] !== '' && is_numeric($rubric['manual_score'])) {
                    $finalScore = (float) $rubric['manual_score'];
                    $scoreDetails['is_manual_score'] = true;
                } else {
                    // Aturan Resmi Juknis Olimpiade: Benar (+1), Salah (-1), Kosong (0)
                    $finalScore = (float) ($b - $s);
                    $scoreDetails['is_manual_score'] = false;
                }
            } elseif ($isFavorite) {
                // PMR Favorite: Total Poin = (Jumlah Like x 1) + (Jumlah Stiker x 2)
                $likes = max(0, (int) ($rubric['likes'] ?? 0));
                $stickers = max(0, (int) ($rubric['stickers'] ?? 0));
                $scoreDetails['likes'] = $likes;
                $scoreDetails['stickers'] = $stickers;
                $scoreDetails['likes_points'] = $likes * 1;
                $scoreDetails['stickers_points'] = $stickers * 2;
                $scoreDetails['grid_rubric'] = [
                    'likes' => $likes,
                    'stickers' => $stickers,
                ];
                $finalScore = (float) (($likes * 1) + ($stickers * 2));
                $timeRecorded = null;
            } else {
                $sumScore = 0;
                foreach ($rubric as $k => $v) {
                    if (str_ends_with((string) $k, '_answer')) {
                        continue;
                    }
                    $sumScore += (float) $v;
                }
                if ($isMewarnai) {
                    $scoreDetails['criteria_1'] = (float) ($rubric['criteria_1'] ?? 0);
                    $scoreDetails['criteria_2'] = (float) ($rubric['criteria_2'] ?? 0);
                    $scoreDetails['criteria_3'] = (float) ($rubric['criteria_3'] ?? 0);
                } elseif (str_contains($catName, 'cuci tangan') || str_contains($catName, 'lkct') || str_starts_with($catCode, 'LKCT')) {
                    $c1 = max(0, min(35, (float) ($rubric['criteria_1'] ?? 0)));
                    $c2 = max(0, min(20, (float) ($rubric['criteria_2'] ?? 0)));
                    $c3 = max(0, min(15, (float) ($rubric['criteria_3'] ?? 0)));
                    $c4 = max(0, min(10, (float) ($rubric['criteria_4'] ?? 0)));
                    $c5 = max(0, min(20, (float) ($rubric['criteria_5'] ?? 0)));
                    $scoreDetails['criteria_1'] = $c1;
                    $scoreDetails['criteria_2'] = $c2;
                    $scoreDetails['criteria_3'] = $c3;
                    $scoreDetails['criteria_4'] = $c4;
                    $scoreDetails['criteria_5'] = $c5;
                    $scoreDetails['time_seconds'] = CompetitionScoreController::parseTieBreakerSeconds($timeRecorded);
                    $sumScore = round($c1 + $c2 + $c3 + $c4 + $c5, 2);
                }
                $scoreDetails['practical_score'] = $sumScore;
                $scoreDetails['score'] = $sumScore;
                $finalScore = $sumScore;
            }
        } else {
            $scoreDetails['score'] = $finalScore;
            $scoreDetails['time_recorded'] = $timeRecorded;
            $scoreDetails['notes'] = $notes;
        }

        [$jurySubmissionCount, $assignedJuryCount] = DB::transaction(function () use (
            $category,
            $team,
            $user,
            $isJury,
            $scoreDetails,
            $finalScore,
            $timeRecorded,
            $notes
        ): array {
            CompetitionParticipantTeam::whereKey($team->getKey())->lockForUpdate()->firstOrFail();

            $jurySubmissionCount = 0;
            $assignedJuryCount = 0;
            $juryUserId = $user->getKey();

            if ($isJury) {
                CompetitionJuryScore::updateOrCreate(
                    [
                        'competition_category_id' => $category->id,
                        'competition_participant_team_id' => $team->id,
                        'jury_user_id' => $user->getKey(),
                        'round_name' => 'Utama',
                    ],
                    [
                        'score_details' => $scoreDetails,
                        'final_score' => $finalScore,
                        'time_recorded' => $timeRecorded,
                        'notes' => $notes,
                    ]
                );

                $assignedJuryIds = $category->assignedJuries()->pluck('users.id');
                abort_unless($assignedJuryIds->contains($user->getKey()), 403);
                $assignedJuryCount = $assignedJuryIds->count();
                $jurySubmissions = CompetitionJuryScore::where('competition_category_id', $category->id)
                    ->where('competition_participant_team_id', $team->id)
                    ->where('round_name', 'Utama')
                    ->whereIn('jury_user_id', $assignedJuryIds)
                    ->get();
                $jurySubmissionCount = $jurySubmissions->count();

                $finalScore = round((float) $jurySubmissions->avg('final_score'), 2);
                $scoreDetails = $this->averageJuryScoreDetails($jurySubmissions, $assignedJuryCount);
                $timeRecorded = $this->averageRecordedTime($jurySubmissions);
                $notes = $assignedJuryCount === 1 ? $jurySubmissions->first()?->notes : null;
                $juryUserId = $assignedJuryCount === 1 ? $user->getKey() : null;
            }

            $score = CompetitionScore::updateOrCreate(
                [
                    'competition_category_id' => $category->id,
                    'competition_participant_team_id' => $team->id,
                    'round_name' => 'Utama',
                ],
                [
                    'jury_user_id' => $juryUserId,
                    'final_score' => $finalScore,
                    'time_recorded' => $timeRecorded,
                    'score_details' => $scoreDetails,
                    'notes' => $notes,
                ]
            );

            CompetitionScorePhoto::where('competition_participant_team_id', $team->id)
                ->whereNull('competition_score_id')
                ->update(['competition_score_id' => $score->id]);

            $this->recalculateOfficialRanks($category, 'Utama');

            return [$jurySubmissionCount, $assignedJuryCount];
        });

        // Cari regu berikutnya yang tampil
        $allTeams = CompetitionParticipantTeam::where('competition_category_id', $category->id)
            ->where('is_active', true)
            ->orderBy('order_number')
            ->get();

        $nextTeam = $allTeams->first(fn ($t) => $t->order_number > $team->order_number);

        $teamDisplayName = $team->order_number
            ? "Regu {$team->order_number} ({$team->school_name})"
            : ($team->team_name ?: 'Regu '.$team->team_label);
        if ($isJury && $jurySubmissionCount < $assignedJuryCount) {
            $savedMessage = "Nilai {$teamDisplayName} tersimpan. {$jurySubmissionCount} dari {$assignedJuryCount} juri sudah mengisi; regu ini belum masuk peringkat resmi sampai semua juri mengisi.";
        } elseif ($isJury && $assignedJuryCount > 1) {
            $savedMessage = "Nilai {$teamDisplayName} tersimpan dan nilai resmi dihitung dari rata-rata {$assignedJuryCount} juri.";
        } else {
            $savedMessage = "Nilai {$teamDisplayName} berhasil disimpan!";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $savedMessage,
                'next_team_id' => $nextTeam?->id,
                'next_url' => $nextTeam ? route('jury.scoring', ['category' => $category->id, 'team_id' => $nextTeam->id]) : null,
            ]);
        }

        if ($nextTeam) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'team_id' => $nextTeam->id])
                ->with('success', $savedMessage.' Menampilkan regu berikutnya.');
        }

        return redirect()->route('jury.scoring', ['category' => $category->id, 'team_id' => $team->id])
            ->with('success', $savedMessage.' Seluruh regu telah dinilai.');
    }

    /**
     * Build the official result from the independently persisted jury submissions.
     *
     * @param  Collection<int, CompetitionJuryScore>  $juryScores
     * @return array<string, mixed>
     */
    private function averageJuryScoreDetails(Collection $juryScores, int $assignedJuryCount): array
    {
        $numericDetails = [];
        $nestedNumericDetails = [];
        $nestedTextDetails = [];

        foreach ($juryScores as $juryScore) {
            foreach ($juryScore->score_details ?? [] as $key => $value) {
                if (is_numeric($value)) {
                    $numericDetails[$key][] = (float) $value;

                    continue;
                }

                if (in_array($key, ['grid_rubric', 'subtotals'], true) && is_array($value)) {
                    foreach ($value as $nestedKey => $nestedValue) {
                        if ($key === 'grid_rubric' && str_ends_with((string) $nestedKey, '_answer') && is_string($nestedValue) && trim($nestedValue) !== '') {
                            $nestedTextDetails[$nestedKey] = $nestedValue;

                            continue;
                        }
                        if (is_numeric($nestedValue)) {
                            $nestedNumericDetails[$key][$nestedKey][] = (float) $nestedValue;
                        }
                    }
                }
            }
        }

        $scoreDetails = [
            'jury_submission_count' => $juryScores->count(),
            'jury_assigned_count' => $assignedJuryCount,
        ];

        foreach ($numericDetails as $key => $values) {
            $scoreDetails[$key] = round(array_sum($values) / count($values), 2);
        }

        foreach ($nestedNumericDetails as $key => $items) {
            foreach ($items as $itemKey => $values) {
                $scoreDetails[$key][$itemKey] = round(array_sum($values) / count($values), 2);
            }
        }

        foreach ($nestedTextDetails as $itemKey => $textValue) {
            $scoreDetails['grid_rubric'][$itemKey] = $textValue;
        }

        return $scoreDetails;
    }

    /**
     * Average recorded times from all juries that have scored the team.
     *
     * @param  Collection<int, CompetitionJuryScore>  $juryScores
     */
    private function averageRecordedTime(Collection $juryScores): ?string
    {
        $times = $juryScores
            ->map(fn (CompetitionJuryScore $juryScore): ?int => CompetitionScoreController::parseTimeToSeconds($juryScore->time_recorded))
            ->filter(fn (?int $seconds): bool => $seconds !== null);

        if ($times->isEmpty()) {
            return null;
        }

        $averageSeconds = (int) round($times->average());

        return sprintf('%02d:%02d', intdiv($averageSeconds, 60), $averageSeconds % 60);
    }

    private function recalculateOfficialRanks(CompetitionCategory $category, string $roundName): void
    {
        $scores = CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', $roundName)
            ->where('is_disqualified', false)
            ->whereHas('team', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sort(function (CompetitionScore $first, CompetitionScore $second): int {
                if ((float) $first->final_score !== (float) $second->final_score) {
                    return (float) $second->final_score <=> (float) $first->final_score;
                }

                $firstTime = CompetitionScoreController::parseTieBreakerSeconds($first->time_recorded, $first->score_details['time_seconds'] ?? null);
                $secondTime = CompetitionScoreController::parseTieBreakerSeconds($second->time_recorded, $second->score_details['time_seconds'] ?? null);

                return $firstTime <=> $secondTime;
            })
            ->values();

        CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', $roundName)
            ->where(function ($q) {
                $q->where('is_disqualified', true)
                    ->orWhereHas('team', fn ($tq) => $tq->where('is_active', false));
            })
            ->update(['rank' => null]);

        foreach ($scores as $index => $score) {
            $score->rank = $index + 1;
            $score->save();
        }
    }

    private function authorizePortalUser(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User && in_array($user->role, ['jury', 'admin', 'superuser'], true),
            403
        );

        return $user;
    }

    /**
     * Upload Foto Dokumentasi Regu (Mendukung Kamera Langsung Base64 & Upload Berkas File)
     */
    public function uploadPhoto(Request $request): JsonResponse
    {
        self::ensureTablesExist();

        $user = $this->authorizePortalUser();
        $teamId = $request->input('team_id');
        $caption = $request->input('caption', 'Dokumentasi Lapangan');

        if (! $teamId) {
            return response()->json(['success' => false, 'message' => 'ID Regu peserta tidak valid.'], 400);
        }

        $team = CompetitionParticipantTeam::find($teamId);
        if (! $team) {
            return response()->json(['success' => false, 'message' => 'Data regu peserta tidak ditemukan.'], 404);
        }

        if (! $team->is_active) {
            return response()->json(['success' => false, 'message' => 'Regu peserta tidak aktif.'], 404);
        }

        if ($user->role === 'jury'
            && ! $user->assignedCategories()->where('competition_categories.id', $team->competition_category_id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak ditugaskan untuk lomba regu ini.'], 403);
        }

        $storageDirectory = "competition_evidences/{$team->competition_category_id}/{$team->id}";
        $filename = 'evidence_'.time().'_'.Str::random(8);
        $fileSizeFormatted = '0 KB';
        $relativeStoragePath = '';

        // Kasus 1: Upload via Base64 (Dari Bidik Kamera HP Langsung Canvas — Depan / Belakang)
        if ($request->filled('image_base64')) {
            $base64Data = trim((string) $request->input('image_base64'));
            if (! preg_match('/^data:image\/([a-zA-Z0-9.+-]+);base64,/', $base64Data, $type)) {
                return response()->json(['success' => false, 'message' => 'Format data foto kamera tidak valid.'], 422);
            }

            $rawBase64 = preg_replace('/\s+/', '', substr($base64Data, strpos($base64Data, ',') + 1));
            $ext = strtolower($type[1]);
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }

            if (! in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) {
                return response()->json(['success' => false, 'message' => 'Format gambar kamera tidak didukung.'], 422);
            }

            $decodedData = base64_decode((string) $rawBase64, true);
            if ($decodedData === false || $decodedData === '') {
                return response()->json(['success' => false, 'message' => 'Gagal memproses data gambar dari kamera.'], 422);
            }

            $filename .= '.'.$ext;
            $relativeStoragePath = $storageDirectory.'/'.$filename;
            if (! Storage::disk('public')->put($relativeStoragePath, $decodedData)) {
                return response()->json(['success' => false, 'message' => 'Foto kamera gagal disimpan ke penyimpanan.'], 500);
            }

            $this->mirrorPublicStorageIfNeeded($relativeStoragePath);

            $fileSize = strlen($decodedData);
            $fileSizeFormatted = $fileSize > 1048576
                ? round($fileSize / 1048576, 1).' MB'
                : max(1, (int) round($fileSize / 1024)).' KB';
        }
        // Kasus 2: Upload via Berkas File (Kamera Bawaan HP / Galeri)
        elseif ($request->hasFile('photo_file') || $request->hasFile('photo')) {
            $inputKey = $request->hasFile('photo_file') ? 'photo_file' : 'photo';
            $request->validate([
                $inputKey => ['required', 'file', 'mimes:jpeg,png,jpg,webp,gif', 'max:15360'],
            ]);

            $file = $request->file($inputKey);
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $filename .= '.'.$ext;
            $fileSize = (int) ($file->getSize() ?: 0);

            $relativeStoragePath = $storageDirectory.'/'.$filename;
            if (! Storage::disk('public')->putFileAs($storageDirectory, $file, $filename)) {
                return response()->json(['success' => false, 'message' => 'Foto gagal disimpan ke penyimpanan.'], 500);
            }

            $this->mirrorPublicStorageIfNeeded($relativeStoragePath);

            if ($fileSize <= 0 && Storage::disk('public')->exists($relativeStoragePath)) {
                $fileSize = (int) Storage::disk('public')->size($relativeStoragePath);
            }

            $fileSizeFormatted = $fileSize > 1048576
                ? round($fileSize / 1048576, 1).' MB'
                : max(1, (int) round($fileSize / 1024)).' KB';
        } else {
            return response()->json(['success' => false, 'message' => 'Tidak ada gambar yang dikirimkan.'], 400);
        }

        // Cari atau buat relasi score
        $existingScore = CompetitionScore::where('competition_participant_team_id', $team->id)->first();

        $photo = CompetitionScorePhoto::create([
            'competition_score_id' => $existingScore?->id,
            'competition_participant_team_id' => $team->id,
            'photo_path' => $relativeStoragePath,
            'caption' => $caption,
            'file_size' => $fileSizeFormatted,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Foto berhasil disimpan sebagai dokumentasi.',
            'photo' => [
                'id' => $photo->id,
                'photo_url' => $photo->photo_url,
                'caption' => $photo->caption,
                'file_size' => $photo->file_size,
                'created_at' => $photo->created_at->format('H:i:s'),
            ],
        ]);
    }

    /**
     * Hapus Foto Dokumentasi
     */
    public function deletePhoto(CompetitionScorePhoto $photo): JsonResponse
    {
        if ($photo->photo_path) {
            Storage::disk('public')->delete($photo->photo_path);

            $publicStorageRoot = public_path('storage');
            if (! is_link($publicStorageRoot) && is_dir($publicStorageRoot)) {
                $publicPath = $publicStorageRoot.'/'.ltrim($photo->photo_path, '/');
                if (File::exists($publicPath)) {
                    @File::delete($publicPath);
                }
            }
        }

        $photo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Foto dokumentasi berhasil dihapus.',
        ]);
    }

    /**
     * Salin berkas ke public/storage hanya bila public/storage adalah direktori fisik terpisah (bukan symlink).
     */
    private function mirrorPublicStorageIfNeeded(string $relativeStoragePath): void
    {
        try {
            $publicStorageRoot = public_path('storage');
            if (is_link($publicStorageRoot) || ! is_dir($publicStorageRoot)) {
                return;
            }

            $realPublic = realpath($publicStorageRoot);
            $realStorage = realpath(storage_path('app/public'));
            if ($realPublic === false || $realPublic === $realStorage) {
                return;
            }

            $sourcePath = Storage::disk('public')->path($relativeStoragePath);
            if (! is_file($sourcePath)) {
                return;
            }

            $targetPath = $publicStorageRoot.'/'.ltrim($relativeStoragePath, '/');
            if (realpath(dirname($targetPath)) === realpath(dirname($sourcePath))) {
                return;
            }

            File::ensureDirectoryExists(dirname($targetPath), 0755, true);
            @File::copy($sourcePath, $targetPath);
        } catch (\Throwable) {
            // Abaikan error mirror: berkas utama sudah tersimpan di Storage::disk('public')
            // dan dapat diakses lewat symlink atau fallback route /storage/{path}.
        }
    }

    /**
     * Deteksi apakah cabang lomba adalah LCT (Lomba Cepat Tepat 3 Tahap).
     */
    private function isLctCategory(CompetitionCategory $category): bool
    {
        $catName = strtolower((string) $category->name);
        $catCode = strtoupper((string) ($category->code ?? ''));

        return str_contains($catName, 'cepat tepat')
            || str_contains($catName, 'cerdas cermat')
            || str_starts_with($catCode, 'LCT');
    }

    /**
     * Otorisasi juri/admin untuk endpoint LCT mobile.
     */
    private function authorizeLctCategory(CompetitionCategory $category): User
    {
        self::ensureTablesExist();
        $user = $this->authorizePortalUser();

        if ($user->role === 'jury') {
            $hasAccess = Schema::hasTable('jury_category_assignments')
                && $user->assignedCategories()->where('competition_categories.id', $category->id)->exists();
            if (! $hasAccess) {
                abort(403, 'Anda tidak ditugaskan untuk menilai cabang lomba '.$category->name.' ('.$category->level.').');
            }
        }

        return $user;
    }

    /**
     * Tampilan Mobile Portal Juri khusus LCT 3 Tahap (Auto-Unlock Tahap 1 -> 2 -> 3).
     */
    private function renderLctScoring(CompetitionCategory $category, Request $request, User $user): View|RedirectResponse
    {
        $teams = CompetitionParticipantTeam::where('competition_category_id', $category->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('registration', fn ($rq) => $rq->where('status', 'verified'))
                    ->orWhereNull('competition_registration_id');
            })
            ->with('registration')
            ->orderBy('order_number')
            ->get();

        // Tahap 1: Penyisihan (termasuk fallback skor lama ber-round 'Utama')
        $prelimScores = CompetitionScore::where('competition_category_id', $category->id)
            ->where(function ($q) {
                $q->where('round_name', 'Penyisihan')
                    ->orWhere('round_name', 'like', '%Penyisihan%')
                    ->orWhere('round_name', 'like', '%Babak 1%')
                    ->orWhere('round_name', 'Utama');
            })
            ->orderByRaw("CASE WHEN round_name = 'Utama' THEN 1 ELSE 0 END ASC")
            ->get()
            ->unique('competition_participant_team_id')
            ->keyBy('competition_participant_team_id');

        $prelimScoredCount = $teams->filter(fn ($t) => $prelimScores->has($t->id))->count();
        $isStage1Complete = $teams->isNotEmpty() && $prelimScoredCount >= $teams->count();

        // Tahap 2: Semi-Final (3 Termin)
        $semiScores = CompetitionScore::where('competition_category_id', $category->id)
            ->where(function ($q) {
                $q->where('round_name', 'Semi Final')
                    ->orWhere('round_name', 'like', '%Semi Final%')
                    ->orWhere('round_name', 'like', '%Semifinal%')
                    ->orWhere('round_name', 'like', '%Babak 2%');
            })
            ->get()
            ->keyBy('competition_participant_team_id');

        $terminTeams = [1 => collect(), 2 => collect(), 3 => collect()];
        foreach ($teams as $team) {
            $sc = $semiScores->get($team->id);
            if (! $sc) {
                continue;
            }
            $details = is_array($sc->score_details) ? $sc->score_details : (json_decode($sc->score_details ?? '', true) ?? []);
            $termin = (int) ($details['termin'] ?? 0);
            if (! in_array($termin, [1, 2, 3], true)) {
                continue;
            }

            $tObj = clone $team;
            $tObj->soal_amplop = (float) ($details['soal_amplop'] ?? 0);
            $tObj->rebutan = (float) ($details['rebutan'] ?? 0);
            $tObj->balon = (float) ($details['balon'] ?? 0);
            $tObj->total_score = (float) $sc->final_score;
            $tObj->termin = $termin;
            $terminTeams[$termin]->push($tObj);
        }

        foreach ([1, 2, 3] as $tNum) {
            $terminTeams[$tNum] = $terminTeams[$tNum]->sortByDesc('total_score')->values();
            $terminTeams[$tNum]->each(function ($t, $idx) {
                $t->termin_rank = $idx + 1;
            });
        }

        $finalistsList = collect([
            $terminTeams[1]->first(),
            $terminTeams[2]->first(),
            $terminTeams[3]->first(),
        ])->filter()->values();

        // Tahap 3: Grand Final (ambil lebih dulu agar finalis pasti dikecualikan dari Harapan 1 & 2)
        $finalScores = CompetitionScore::where('competition_category_id', $category->id)
            ->where(function ($q) {
                $q->where('round_name', 'Final')
                    ->orWhere('round_name', 'like', '%Babak 3%')
                    ->orWhere('round_name', 'like', '%Grand Final%');
            })
            ->get()
            ->keyBy('competition_participant_team_id');

        $nonFinalists = collect();
        foreach ([1, 2, 3] as $tNum) {
            foreach ($terminTeams[$tNum] as $t) {
                if (($t->termin_rank ?? 0) > 1) {
                    $nonFinalists->push($t);
                }
            }
        }
        $sortedNonFinalists = $nonFinalists->sortByDesc('total_score')->values();

        // Fallback ke Penyisihan jika non-finalis di Semi-Final kurang dari 2 regu
        if ($sortedNonFinalists->count() < 2) {
            $usedIds = $finalistsList->pluck('id')
                ->merge($finalScores->keys())
                ->merge($sortedNonFinalists->pluck('id'))
                ->unique()
                ->all();

            $prelimFallback = $teams
                ->filter(fn ($t) => ! in_array($t->id, $usedIds, true) && $prelimScores->has($t->id))
                ->map(function ($t) use ($prelimScores) {
                    $sc = $prelimScores->get($t->id);
                    $c = clone $t;
                    $c->total_score = (float) ($sc?->final_score ?? 0);
                    $c->termin = 'Penyisihan';

                    return $c;
                })
                ->sortByDesc('total_score')
                ->values();

            $sortedNonFinalists = $sortedNonFinalists->concat($prelimFallback)->values();
        }

        $harapan1Team = $sortedNonFinalists->get(0);
        $harapan2Team = $sortedNonFinalists->get(1);

        $finalGrandTeams = collect();
        if ($finalistsList->isNotEmpty()) {
            foreach ($finalistsList as $fTeam) {
                $sc = $finalScores->get($fTeam->id);
                $details = is_array($sc?->score_details) ? $sc->score_details : (json_decode($sc?->score_details ?? '', true) ?? []);
                $fObj = clone $fTeam;
                $fObj->soal_amplop = (float) ($details['soal_amplop'] ?? 0);
                $fObj->rebutan_bertingkat = (float) ($details['rebutan_bertingkat'] ?? 0);
                $fObj->taruh_nilai = (float) ($details['taruh_nilai'] ?? 0);
                $fObj->total_score = (float) ($sc?->final_score ?? 0);
                $fObj->grand_rank = $sc?->rank ?? null;
                $finalGrandTeams->push($fObj);
            }
        } elseif ($finalScores->isNotEmpty()) {
            foreach ($teams->whereIn('id', $finalScores->keys()) as $fTeam) {
                $sc = $finalScores->get($fTeam->id);
                $details = is_array($sc?->score_details) ? $sc->score_details : (json_decode($sc?->score_details ?? '', true) ?? []);
                $fObj = clone $fTeam;
                $fObj->soal_amplop = (float) ($details['soal_amplop'] ?? 0);
                $fObj->rebutan_bertingkat = (float) ($details['rebutan_bertingkat'] ?? 0);
                $fObj->taruh_nilai = (float) ($details['taruh_nilai'] ?? 0);
                $fObj->total_score = (float) ($sc?->final_score ?? 0);
                $fObj->grand_rank = $sc?->rank ?? null;
                $finalGrandTeams->push($fObj);
            }
        }

        $hasFinalResults = $finalGrandTeams->where('total_score', '>', 0)->isNotEmpty();
        if ($hasFinalResults) {
            $finalGrandTeams = $finalGrandTeams->sortByDesc('total_score')->values();
            $finalGrandTeams->each(function ($t, $idx) {
                $t->grand_rank = $idx + 1;
            });
        }

        $isStage2Unlocked = $semiScores->isNotEmpty();
        $hasSemiScoresEntered = $semiScores->where('final_score', '>', 0)->isNotEmpty();
        $isStage3Unlocked = $finalScores->isNotEmpty() && ($hasSemiScoresEntered || $hasFinalResults);

        // Tentukan tahap aktif (default otomatis ke tahap tertinggi yang sudah terbuka jika belum diminta)
        $requestedStage = $request->query('stage');
        if ($requestedStage !== null) {
            $activeStage = (int) $requestedStage;
        } elseif ($isStage3Unlocked) {
            $activeStage = 3;
        } elseif ($isStage2Unlocked) {
            $activeStage = 2;
        } else {
            $activeStage = 1;
        }

        // Kunci alur berurutan di mobile
        if ($activeStage === 2 && ! $isStage2Unlocked) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 1])
                ->with('info', 'Grid Tahap 2 (Semi-Final) masih terkunci. Selesaikan Tahap 1 (Penyisihan) terlebih dahulu.');
        }
        if ($activeStage === 3 && ! $isStage3Unlocked) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => $isStage2Unlocked ? 2 : 1])
                ->with('info', 'Grid Tahap 3 (Grand Final) masih terkunci. Selesaikan Tahap 2 (Semi-Final) terlebih dahulu.');
        }

        // Regu aktif untuk Tahap 1
        $requestedTeamId = $request->query('team_id');
        if ($requestedTeamId) {
            $activeTeam = $teams->firstWhere('id', (int) $requestedTeamId) ?: $teams->first();
        } else {
            $unscored = $teams->first(fn ($t) => ! $prelimScores->has($t->id));
            $activeTeam = $unscored ?: $teams->first();
        }

        $activePrelimScore = $activeTeam ? $prelimScores->get($activeTeam->id) : null;
        $recordedMinutes = '00';
        $recordedSeconds = '00';
        if ($activePrelimScore && $activePrelimScore->time_recorded) {
            $timeParts = explode(':', (string) $activePrelimScore->time_recorded);
            if (count($timeParts) >= 2) {
                $recordedMinutes = str_pad(trim($timeParts[0]), 2, '0', STR_PAD_LEFT);
                $recordedSeconds = str_pad(trim($timeParts[1]), 2, '0', STR_PAD_LEFT);
            }
        }

        $activeTermin = (int) $request->query('termin', 1);
        if (! in_array($activeTermin, [1, 2, 3], true)) {
            $activeTermin = 1;
        }

        $terminCompleted = [];
        foreach ([1, 2, 3] as $tNum) {
            $terminCompleted[$tNum] = $terminTeams[$tNum]->isNotEmpty()
                && $terminTeams[$tNum]->contains(fn ($t) => $t->total_score > 0);
        }

        $activePhotos = $activeTeam && Schema::hasTable('competition_score_photos')
            ? CompetitionScorePhoto::where('competition_participant_team_id', $activeTeam->id)->get()
            : collect();

        return view('jury.lct-scoring', compact(
            'category',
            'user',
            'teams',
            'activeStage',
            'activeTeam',
            'activePhotos',
            'prelimScores',
            'activePrelimScore',
            'prelimScoredCount',
            'isStage1Complete',
            'isStage2Unlocked',
            'isStage3Unlocked',
            'hasFinalResults',
            'recordedMinutes',
            'recordedSeconds',
            'terminTeams',
            'activeTermin',
            'terminCompleted',
            'harapan1Team',
            'harapan2Team',
            'finalGrandTeams'
        ));
    }

    /**
     * Simpan Nilai LCT Tahap 1 (Penyisihan) dari Portal Juri Mobile.
     * Jika seluruh peserta sudah dinilai (>= 3 regu), otomatis membuka Tahap 2 (Semi-Final).
     */
    public function saveLctPrelim(CompetitionCategory $category, CompetitionParticipantTeam $team, Request $request): RedirectResponse
    {
        $user = $this->authorizeLctCategory($category);

        if ((int) $team->competition_category_id !== (int) $category->getKey()) {
            abort(404);
        }

        $validated = $request->validate([
            'prelim_score' => ['required', 'numeric', 'min:0', 'max:2500'],
            'minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:59'],
        ]);

        $minutes = (int) ($validated['minutes'] ?? 0);
        $seconds = (int) ($validated['seconds'] ?? 0);
        $timeRecorded = sprintf('%02d:%02d', $minutes, $seconds);
        $timeSeconds = ($minutes * 60) + $seconds;
        $scoreFloat = (float) $validated['prelim_score'];

        $unlockedCount = 0;

        DB::transaction(function () use ($category, $team, $user, $scoreFloat, $timeRecorded, $timeSeconds, &$unlockedCount): void {
            CompetitionScore::updateOrCreate(
                [
                    'competition_category_id' => $category->id,
                    'competition_participant_team_id' => $team->id,
                    'round_name' => 'Penyisihan',
                ],
                [
                    'jury_user_id' => $user->getKey(),
                    'final_score' => $scoreFloat,
                    'time_recorded' => $timeRecorded,
                    'score_details' => [
                        'score' => $scoreFloat,
                        'time_seconds' => $timeSeconds,
                    ],
                ]
            );

            // Hitung ulang peringkat Penyisihan
            $allPrelim = CompetitionScore::where('competition_category_id', $category->id)
                ->where('round_name', 'Penyisihan')
                ->get()
                ->sort(function (CompetitionScore $a, CompetitionScore $b): int {
                    if ((float) $a->final_score !== (float) $b->final_score) {
                        return (float) $b->final_score <=> (float) $a->final_score;
                    }
                    $secA = $a->score_details['time_seconds'] ?? CompetitionScoreController::parseTimeToSeconds($a->time_recorded) ?? 999999;
                    $secB = $b->score_details['time_seconds'] ?? CompetitionScoreController::parseTimeToSeconds($b->time_recorded) ?? 999999;

                    return $secA <=> $secB;
                })
                ->values();

            foreach ($allPrelim as $idx => $sc) {
                $sc->rank = $idx + 1;
                $sc->save();
            }

            // Cek apakah seluruh peserta aktif sudah selesai dinilai -> auto-unlock Tahap 2!
            $activeTeamCount = CompetitionParticipantTeam::where('competition_category_id', $category->id)
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->whereHas('registration', fn ($rq) => $rq->where('status', 'verified'))
                        ->orWhereNull('competition_registration_id');
                })
                ->count();

            if ($activeTeamCount >= 3 && $allPrelim->count() >= $activeTeamCount) {
                $unlockedCount = CompetitionScoreController::syncLctSemifinalBracket($category, $user->getKey());
            }
        });

        if ($unlockedCount > 0) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => 1])
                ->with('success', "Seluruh peserta Tahap 1 selesai dinilai! {$unlockedCount} regu terbaik otomatis masuk ke Grid Tahap 2 (Semi-Final).");
        }

        // Lanjut ke regu berikutnya yang belum dinilai
        $nextTeam = CompetitionParticipantTeam::where('competition_category_id', $category->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('registration', fn ($rq) => $rq->where('status', 'verified'))
                    ->orWhereNull('competition_registration_id');
            })
            ->where('order_number', '>', $team->order_number)
            ->orderBy('order_number')
            ->first();

        return redirect()->route('jury.scoring', [
            'category' => $category->id,
            'stage' => 1,
            'team_id' => $nextTeam?->id ?? $team->id,
        ])->with('success', 'Nilai Penyisihan regu berhasil disimpan!');
    }

    /**
     * Sahkan Tahap 1 & Buka Grid Tahap 2 (Semi-Final) secara manual jika minimal 3 regu sudah dinilai.
     */
    public function unlockLctStage2(CompetitionCategory $category): RedirectResponse
    {
        $user = $this->authorizeLctCategory($category);

        $unlockedCount = DB::transaction(fn () => CompetitionScoreController::syncLctSemifinalBracket($category, $user->getKey()));

        if ($unlockedCount < 3) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 1])
                ->with('error', 'Minimal 3 regu harus dinilai di Tahap 1 sebelum membuka Grid Tahap 2 (Semi-Final).');
        }

        return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => 1])
            ->with('success', "Tahap 1 disahkan! {$unlockedCount} regu terbaik telah dibagi ke 3 Termin (anti-bentrok) dan Grid Tahap 2 kini terbuka.");
    }

    /**
     * Simpan Nilai LCT Tahap 2 (Semi-Final per Termin) dari Portal Juri Mobile.
     * Jika seluruh termin yang terisi sudah memiliki nilai, otomatis membuka Grid Tahap 3 (Grand Final).
     */
    public function saveLctSemifinal(CompetitionCategory $category, Request $request): RedirectResponse
    {
        $user = $this->authorizeLctCategory($category);

        $terminNum = (int) $request->input('termin', 1);
        $amplop = $request->input('semi_amplop', []);
        $rebutan = $request->input('semi_rebutan', []);
        $balon = $request->input('semi_balon', []);

        if (empty($amplop)) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => $terminNum])
                ->with('error', 'Tidak ada data regu pada termin ini.');
        }

        $allTerminsDone = false;

        DB::transaction(function () use ($category, $user, $terminNum, $amplop, $rebutan, $balon, &$allTerminsDone): void {
            foreach ($amplop as $teamId => $ampVal) {
                $sAmplop = (float) ($ampVal ?? 0);
                $sRebutan = (float) ($rebutan[$teamId] ?? 0);
                $sBalon = (float) ($balon[$teamId] ?? 0);
                $total = $sAmplop + $sRebutan + $sBalon;

                CompetitionScore::updateOrCreate(
                    [
                        'competition_category_id' => $category->id,
                        'competition_participant_team_id' => (int) $teamId,
                        'round_name' => 'Semi Final',
                    ],
                    [
                        'jury_user_id' => $user->getKey(),
                        'final_score' => $total,
                        'score_details' => [
                            'termin' => $terminNum,
                            'soal_amplop' => $sAmplop,
                            'rebutan' => $sRebutan,
                            'balon' => $sBalon,
                            'total' => $total,
                        ],
                    ]
                );
            }

            // Re-rank seluruh termin & sinkronisasi 3 finalis
            $allSemi = CompetitionScore::where('competition_category_id', $category->id)
                ->where('round_name', 'Semi Final')
                ->get();

            $byTermin = $allSemi->groupBy(fn (CompetitionScore $sc) => (int) ($sc->score_details['termin'] ?? 0));
            $finalistIds = [];
            $populatedTerminCount = 0;
            $scoredTerminCount = 0;

            foreach ([1, 2, 3] as $t) {
                $group = $byTermin->get($t, collect());
                if ($group->isEmpty()) {
                    continue;
                }
                $populatedTerminCount++;
                $sorted = $group->sortByDesc('final_score')->values();
                foreach ($sorted as $idx => $sc) {
                    $sc->rank = $idx + 1;
                    $sc->save();
                    if ($idx === 0) {
                        $finalistIds[] = $sc->competition_participant_team_id;
                    }
                }
                if ($sorted->contains(fn (CompetitionScore $sc) => (float) $sc->final_score > 0)) {
                    $scoredTerminCount++;
                }
            }

            if (! empty($finalistIds)) {
                CompetitionScore::where('competition_category_id', $category->id)
                    ->where('round_name', 'Final')
                    ->whereNotIn('competition_participant_team_id', $finalistIds)
                    ->where('final_score', 0)
                    ->delete();

                foreach ($finalistIds as $fId) {
                    CompetitionScore::firstOrCreate(
                        [
                            'competition_category_id' => $category->id,
                            'competition_participant_team_id' => $fId,
                            'round_name' => 'Final',
                        ],
                        [
                            'jury_user_id' => $user->getKey(),
                            'final_score' => 0,
                            'score_details' => [
                                'soal_amplop' => 0,
                                'rebutan_bertingkat' => 0,
                                'taruh_nilai' => 0,
                            ],
                        ]
                    );
                }
            }

            $allTerminsDone = $populatedTerminCount > 0 && $scoredTerminCount >= $populatedTerminCount;
        });

        if ($allTerminsDone) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 3])
                ->with('success', 'Seluruh Termin Tahap 2 selesai! Juara tiap termin lolos ke Final, Harapan 1 & 2 terkunci, dan Grid Tahap 3 (Grand Final) otomatis dibuka.');
        }

        $nextTermin = $terminNum < 3 ? $terminNum + 1 : 1;

        return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 2, 'termin' => $nextTermin])
            ->with('success', "Nilai Termin {$terminNum} berhasil disimpan! Lanjutkan penilaian Termin {$nextTermin}.");
    }

    /**
     * Simpan Nilai LCT Tahap 3 (Grand Final) dari Portal Juri Mobile.
     */
    public function saveLctFinal(CompetitionCategory $category, Request $request): RedirectResponse
    {
        $user = $this->authorizeLctCategory($category);

        $amplop = $request->input('final_amplop', []);
        $rebutan = $request->input('final_rebutan', []);
        $taruh = $request->input('final_taruh', []);

        if (empty($amplop)) {
            return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 3])
                ->with('error', 'Data finalis belum tersedia.');
        }

        DB::transaction(function () use ($category, $user, $amplop, $rebutan, $taruh): void {
            $saved = [];
            foreach ($amplop as $teamId => $ampVal) {
                $sAmplop = (float) ($ampVal ?? 0);
                $sRebutan = (float) ($rebutan[$teamId] ?? 0);
                $sTaruh = (float) ($taruh[$teamId] ?? 0);
                $total = $sAmplop + $sRebutan + $sTaruh;

                $saved[] = CompetitionScore::updateOrCreate(
                    [
                        'competition_category_id' => $category->id,
                        'competition_participant_team_id' => (int) $teamId,
                        'round_name' => 'Final',
                    ],
                    [
                        'jury_user_id' => $user->getKey(),
                        'final_score' => $total,
                        'score_details' => [
                            'soal_amplop' => $sAmplop,
                            'rebutan_bertingkat' => $sRebutan,
                            'taruh_nilai' => $sTaruh,
                            'total' => $total,
                        ],
                    ]
                );
            }

            $semiLookup = CompetitionScore::where('competition_category_id', $category->id)
                ->where('round_name', 'Semi Final')
                ->pluck('final_score', 'competition_participant_team_id');

            usort($saved, function (CompetitionScore $a, CompetitionScore $b) use ($semiLookup): int {
                if ((float) $a->final_score !== (float) $b->final_score) {
                    return (float) $b->final_score <=> (float) $a->final_score;
                }

                return (float) ($semiLookup[$b->competition_participant_team_id] ?? 0)
                    <=> (float) ($semiLookup[$a->competition_participant_team_id] ?? 0);
            });
            foreach ($saved as $idx => $sc) {
                $curRank = $idx + 1;
                $sc->rank = $curRank;
                $details = is_array($sc->score_details) ? $sc->score_details : (json_decode($sc->score_details ?? '', true) ?? []);
                $title = match ($curRank) {
                    1 => 'Juara 1',
                    2 => 'Juara 2',
                    3 => 'Juara 3',
                    default => "Peringkat {$curRank}",
                };
                $details['award_title'] = $title;
                $details['predicate'] = $title;
                $sc->score_details = $details;
                $sc->save();
            }
        });

        return redirect()->route('jury.scoring', ['category' => $category->id, 'stage' => 3])
            ->with('success', 'Nilai Grand Final LCT berhasil disahkan! Juara 1–3 dan Juara Harapan 1–2 otomatis masuk ke Klasemen Juara Umum.');
    }
}

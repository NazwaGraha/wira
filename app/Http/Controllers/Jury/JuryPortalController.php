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
     * Tampilan login khusus juri (100% Mobile-Friendly)
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('jury.dashboard');
        }

        return view('jury.login');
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

        $username = Str::lower(trim((string) $request->input('username')));
        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');

        // Cari user berdasarkan username atau email
        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->first();

        if ($user && $user->password && Hash::check($password, $user->password)) {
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
            || Auth::attempt(['username' => $username, 'password' => $password], $remember)) {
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
            ->withErrors(['username' => 'Username atau PIN juri tidak cocok. Silakan tanyakan ke panitia.']);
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
    public function scoring(CompetitionCategory $category, Request $request): View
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
                    ->where('round_name', 'Utama')
                    ->first();

            if ($activeScore) {
                $details = is_array($activeScore->score_details)
                    ? $activeScore->score_details
                    : (json_decode($activeScore->score_details ?? '', true) ?? []);
                $existingRubric = $details['grid_rubric'] ?? [];
                $existingSubtotals = $details['subtotals'] ?? [];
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

        foreach (['minutes', 'seconds', 'manual_minutes', 'manual_seconds'] as $timeField) {
            $timeValue = $request->input($timeField);

            if (is_string($timeValue) && ctype_digit($timeValue)) {
                $request->merge([$timeField => (int) $timeValue]);
            }
        }

        $request->validate([
            'final_score' => ['required_without:fallback_score', 'numeric', 'min:0', 'max:2500'],
            'minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:59'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rubric' => ['nullable', 'array'],
            'rubric.*' => ['nullable', 'numeric'],
            'subtotals' => ['nullable', 'array'],
            'subtotals.*' => ['nullable', 'numeric'],
            'fallback_score' => ['nullable', 'numeric', 'min:0', 'max:2500'],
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
        $timeRecorded = sprintf('%02d:%02d', $minutes, $seconds);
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
                foreach ($rubric as $v) {
                    $techScore += (float) $v;
                }
                $timeScore = CompetitionScoreController::calculateLktrTimeScore($category->level ?? 'Madya', $timeRecorded);
                $scoreDetails['technical_score'] = $techScore;
                $scoreDetails['time_score'] = $timeScore;
                $scoreDetails['practical_score'] = $techScore;
                $finalScore = $techScore + $timeScore;
            } elseif ($isOlim) {
                $b = (int) ($rubric['benar'] ?? 0);
                $s = (int) ($rubric['salah'] ?? 0);
                $k = max(0, 50 - ($b + $s));
                $scoreDetails['benar'] = $b;
                $scoreDetails['salah'] = $s;
                $scoreDetails['kosong'] = $k;
                $scoreDetails['waktu_tempuh'] = $timeRecorded;
                $scoreDetails['time_seconds'] = CompetitionScoreController::parseTimeToSeconds($timeRecorded) ?? 999999;
                $finalScore = (float) (($b - $s) * 2);
            } else {
                $sumScore = 0;
                foreach ($rubric as $v) {
                    $sumScore += (float) $v;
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

        foreach ($juryScores as $juryScore) {
            foreach ($juryScore->score_details ?? [] as $key => $value) {
                if (is_numeric($value)) {
                    $numericDetails[$key][] = (float) $value;

                    continue;
                }

                if (in_array($key, ['grid_rubric', 'subtotals'], true) && is_array($value)) {
                    foreach ($value as $nestedKey => $nestedValue) {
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
            ->get()
            ->sort(function (CompetitionScore $first, CompetitionScore $second): int {
                if ((float) $first->final_score !== (float) $second->final_score) {
                    return (float) $second->final_score <=> (float) $first->final_score;
                }

                $firstTime = CompetitionScoreController::parseTimeToSeconds($first->time_recorded) ?? PHP_INT_MAX;
                $secondTime = CompetitionScoreController::parseTimeToSeconds($second->time_recorded) ?? PHP_INT_MAX;

                return $firstTime <=> $secondTime;
            })
            ->values();

        CompetitionScore::where('competition_category_id', $category->id)
            ->where('round_name', $roundName)
            ->where('is_disqualified', true)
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
        $publicMirrorDir = public_path("storage/{$storageDirectory}");
        File::ensureDirectoryExists($publicMirrorDir, 0755, true);

        $filename = 'evidence_'.time().'_'.Str::random(8);
        $fileSizeFormatted = '300 KB';
        $relativeStoragePath = '';

        // Kasus 1: Upload via Base64 (Dari Bidik Kamera HP Langsung Canvas)
        if ($request->filled('image_base64')) {
            $base64Data = (string) $request->input('image_base64');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64Data, $type)) {
                $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
                $ext = strtolower($type[1]);
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    return response()->json(['success' => false, 'message' => 'Format gambar kamera tidak didukung.'], 422);
                }

                $decodedData = base64_decode($base64Data, true);
                if ($decodedData === false) {
                    return response()->json(['success' => false, 'message' => 'Gagal memproses data gambar dari kamera.'], 422);
                }

                $filename .= '.'.$ext;
                $relativeStoragePath = $storageDirectory.'/'.$filename;
                if (! Storage::disk('public')->put($relativeStoragePath, $decodedData)) {
                    return response()->json(['success' => false, 'message' => 'Foto kamera gagal disimpan.'], 500);
                }

                $storedPath = Storage::disk('public')->path($relativeStoragePath);
                if (! File::copy($storedPath, $publicMirrorDir.'/'.$filename)) {
                    Storage::disk('public')->delete($relativeStoragePath);

                    return response()->json(['success' => false, 'message' => 'Foto kamera gagal disimpan ke lokasi publik.'], 500);
                }

                $fileSize = strlen($decodedData);
                $fileSizeFormatted = $fileSize > 1048576
                    ? round($fileSize / 1048576, 1).' MB'
                    : round($fileSize / 1024).' KB';

            }
        }
        // Kasus 2: Upload via Berkas File (Pilih dari Galeri)
        elseif ($request->hasFile('photo_file')) {
            $request->validate([
                'photo_file' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:15360'],
            ]);

            $file = $request->file('photo_file');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename .= '.'.$ext;

            $relativeStoragePath = $storageDirectory.'/'.$filename;
            if (! Storage::disk('public')->putFileAs($storageDirectory, $file, $filename)) {
                return response()->json(['success' => false, 'message' => 'Foto gagal disimpan.'], 500);
            }

            $storedPath = Storage::disk('public')->path($relativeStoragePath);
            if (! File::copy($storedPath, $publicMirrorDir.'/'.$filename)) {
                Storage::disk('public')->delete($relativeStoragePath);

                return response()->json(['success' => false, 'message' => 'Foto gagal disimpan ke lokasi publik.'], 500);
            }

            $fileSize = File::size($destinationDir.'/'.$filename);
            $fileSizeFormatted = $fileSize > 1048576
                ? round($fileSize / 1048576, 1).' MB'
                : round($fileSize / 1024).' KB';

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
        $filePath = storage_path('app/public/'.$photo->photo_path);
        if (File::exists($filePath)) {
            File::delete($filePath);
        }

        $publicPath = public_path('storage/'.$photo->photo_path);
        if (File::exists($publicPath)) {
            File::delete($publicPath);
        }

        $photo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Foto dokumentasi berhasil dihapus.',
        ]);
    }
}

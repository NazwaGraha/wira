<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationSubmittedMail;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionInfoMenu;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Models\CompetitionScore;
use App\Models\CompetitionSponsor;
use App\Models\CompetitionTeamMutation;
use App\Models\Gallery;
use App\Models\ParkingFareSetting;
use App\Models\ParkingLocation;
use App\Models\ParkingTicket;
use App\Services\CompetitionMutationService;
use App\Services\CompetitionSpreadsheetService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompetitionController extends Controller
{
    public function index(Request $request)
    {
        $categoryLoader = function ($q) {
            $q->where('is_active', true)
                ->withCount(['teams as registered_teams_count' => function ($sub) {
                    $sub->where(function ($active) {
                        $active->where('is_active', true)->orWhereNull('is_active');
                    })->whereHas('registration', function ($reg) {
                        $reg->where('status', '!=', 'rejected');
                    });
                }])
                ->orderBy('order_position');
        };

        $event = CompetitionEvent::where('is_active', true)->with(['categories' => $categoryLoader])->first();

        $pageState = 'empty';
        $pastEvent = null;

        // Ambil seluruh arsip edisi lomba yang tercatat di database (urut dari yang terbaru)
        $allEvents = CompetitionEvent::orderByDesc('start_date')->orderByDesc('id')->get();

        // Cek apakah pengunjung memilih edisi tertentu melalui dropdown/URL (misal: ?edisi=3 atau ?edisi=sua-bhakti-berkarya-ii-2024)
        $selectedEdition = $request->query('edisi') ?: $request->query('event_id');
        if ($selectedEdition) {
            $pastEvent = CompetitionEvent::where('id', $selectedEdition)
                ->orWhere('slug', $selectedEdition)
                ->first();
        }

        if ($event) {
            $pageState = $event->getDisplayState();
            // Jika pengunjung tidak memilih edisi tertentu, default kilas balik ke event aktif atau edisi terakhir
            if (! $pastEvent) {
                $pastEvent = $event;
            }
        } else {
            // Jika tidak ada lomba aktif, default ke edisi terbaru jika belum dipilih
            if (! $pastEvent) {
                $pastEvent = $allEvents->first();
            }
        }

        // Kategori lomba yang ditampilkan pada kilas balik / aktif (lengkap dengan perhitungan kuota regu)
        $activeTarget = ($pageState === 'empty') ? $pastEvent : $event;
        $categoriesByLevel = $activeTarget ? $activeTarget->categories()
            ->where('is_active', true)
            ->withCount(['teams as registered_teams_count' => function ($sub) {
                $sub->where(function ($active) {
                    $active->where('is_active', true)->orWhereNull('is_active');
                })->whereHas('registration', function ($reg) {
                    $reg->where('status', '!=', 'rejected');
                });
            }])
            ->orderBy('order_position')
            ->get()
            ->groupBy('level') : collect();

        // Load Menu Informasi Lomba (Backoffice Managed)
        $infoMenus = collect();
        $targetEvent = $event ?: $pastEvent;
        try {
            if (Schema::hasTable('competition_info_menus')) {
                $infoMenus = CompetitionInfoMenu::where('is_active', true)
                    ->when($targetEvent, function ($q) use ($targetEvent) {
                        $q->where(function ($sub) use ($targetEvent) {
                            $sub->where('competition_event_id', $targetEvent->id)
                                ->orWhereNull('competition_event_id');
                        });
                    })
                    ->orderBy('order_position')
                    ->orderBy('id')
                    ->get();
            }
        } catch (\Throwable $e) {
            $infoMenus = collect();
        }

        // Fallback to default 8 items if database records are empty
        if ($infoMenus->isEmpty()) {
            $defaultItems = CompetitionInfoMenu::defaultItems();
            $infoMenus = collect(array_map(function ($item) use ($targetEvent) {
                if ($targetEvent && $targetEvent->handbook_file && in_array($item['title'], ['Juklak Juknis', 'Buku Panduan Lomba'])) {
                    $item['action_type'] = 'file';
                    $item['file_path'] = $targetEvent->handbook_file;
                }

                return new CompetitionInfoMenu($item);
            }, $defaultItems));
        }

        // Past galleries / highlight documentation
        $pastGalleries = collect();
        try {
            if (Schema::hasTable('galleries')) {
                $pastGalleries = Gallery::where('is_active', true)
                    ->latest()
                    ->take(6)
                    ->get();
            }
        } catch (\Throwable $e) {
            $pastGalleries = collect();
        }

        // Konfigurasi Penayangan Menu Informasi Lomba di Halaman Publik
        $isInfoMenuVisible = true;
        if ($targetEvent) {
            $isInfoMenuVisible = $targetEvent->isInfoMenuVisible();
        }

        // Load Sponsor Kegiatan Lomba (Backoffice Managed)
        $sponsors = collect();
        try {
            if ($targetEvent && Schema::hasTable('competition_sponsors')) {
                $sponsors = CompetitionSponsor::where('competition_event_id', $targetEvent->id)
                    ->where('is_active', true)
                    ->orderByRaw("CASE tier WHEN 'main' THEN 1 WHEN 'supporting' THEN 2 WHEN 'media_partner' THEN 3 ELSE 4 END")
                    ->orderBy('order_position')
                    ->orderBy('id')
                    ->get();
            }
        } catch (\Throwable $e) {
            $sponsors = collect();
        }

        // Pengaturan Tarif Parkir Umum
        $parkingFareSetting = ParkingFareSetting::current();

        // Data Resmi Hall of Fame (100% sinkron dengan Pengumuman Pemenang Resmi — tanpa data dummy)
        $hallOfFameByLevel = [];
        foreach (['Wira', 'Madya', 'Mula'] as $hofLevel) {
            $hallOfFameByLevel[$hofLevel] = $this->buildLevelWinnersData($pastEvent, $hofLevel);
        }

        return view('pages.lomba.index', compact(
            'event',
            'pastEvent',
            'allEvents',
            'pageState',
            'categoriesByLevel',
            'infoMenus',
            'isInfoMenuVisible',
            'pastGalleries',
            'parkingFareSetting',
            'sponsors',
            'hallOfFameByLevel'
        ));
    }

    public function register()
    {
        $event = CompetitionEvent::where('is_active', true)->with(['categories' => function ($q) {
            $q->where('is_active', true)->orderBy('order_position');
        }])->first();

        if (! $event || ! $event->is_registration_open) {
            return redirect()->route('lomba.index')->with('error', 'Pendaftaran lomba saat ini sedang ditutup.');
        }

        $activeWave = $event->getActiveWave();
        if ($activeWave === 'closed') {
            return redirect()->route('lomba.index')->with('error', 'Pendaftaran lomba saat ini sudah ditutup (Periode pendaftaran telah berakhir).');
        }

        if ($activeWave === 'upcoming') {
            $startDate = $event->wave1_start_date ? $event->wave1_start_date->translatedFormat('d F Y, H:i') : 'segera';

            return redirect()->route('lomba.index')->with('info', "Pendaftaran lomba baru akan dibuka pada {$startDate} WIB.");
        }

        $categoriesByLevel = $event->categories->groupBy('level');
        $waveLabel = $event->getActiveWaveLabel();
        $countdownTarget = $event->getCountdownTarget();
        $bankAccounts = $event->getAllBankAccounts();
        $previewRegistrationCode = CompetitionRegistration::generateRegistrationCode('Madya');

        return view('pages.lomba.register', compact('event', 'categoriesByLevel', 'activeWave', 'waveLabel', 'countdownTarget', 'bankAccounts', 'previewRegistrationCode'));
    }

    /**
     * Normalisasi nama sekolah menjadi format alfanumerik tanpa spasi & tanda baca untuk pencocokan akurat.
     */
    private function normalizeSchoolKey(?string $name): string
    {
        if (! $name) {
            return '';
        }

        return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $name));
    }

    /**
     * Normalisasi nomor telepon menjadi 9 digit terakhir untuk mencocokkan variasi nomor WhatsApp.
     */
    private function normalizePhoneKey(?string $phone): string
    {
        if (! $phone) {
            return '';
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);

        return strlen($digits) >= 9 ? substr($digits, -9) : $digits;
    }

    /**
     * Cek status riwayat pendaftaran sekolah dan ketersediaan kuota cabang lomba secara real-time.
     */
    public function checkSchoolQuota(Request $request)
    {
        $schoolName = trim($request->input('school_name', ''));
        $level = trim($request->input('level', ''));
        $advisorPhone = trim($request->input('advisor_phone', ''));

        if (empty($schoolName) || strlen($schoolName) < 3) {
            return response()->json([
                'has_history' => false,
                'categories' => [],
            ]);
        }

        $event = CompetitionEvent::where('is_active', true)->first();
        if (! $event) {
            return response()->json([
                'has_history' => false,
                'categories' => [],
            ]);
        }

        $targetSchoolKey = $this->normalizeSchoolKey($schoolName);
        $targetPhoneKey = $this->normalizePhoneKey($advisorPhone);

        $query = CompetitionRegistration::where('competition_event_id', $event->id)
            ->where('status', '!=', 'rejected')
            ->with(['teams.category']);

        if (! empty($level) && in_array($level, ['Mula', 'Madya', 'Wira'])) {
            $query->where('level', $level);
        }

        $allRegs = $query->get();

        $matchedRegs = $allRegs->filter(function ($reg) use ($targetSchoolKey, $targetPhoneKey) {
            $regSchoolKey = $this->normalizeSchoolKey($reg->school_name);
            if (! empty($targetSchoolKey) && $regSchoolKey === $targetSchoolKey) {
                return true;
            }
            if (! empty($targetPhoneKey) && strlen($targetPhoneKey) >= 8) {
                $regPhoneKey = $this->normalizePhoneKey($reg->advisor_phone);
                if ($regPhoneKey === $targetPhoneKey) {
                    return true;
                }
            }

            return false;
        });

        if ($matchedRegs->isEmpty()) {
            return response()->json([
                'has_history' => false,
                'school_name' => $schoolName,
                'categories' => [],
            ]);
        }

        // Hitung akumulasi regu dan daftar label regu yang sudah terdaftar per kategori lomba
        $registeredCounts = [];
        $existingTeamLabelsPerCat = [];
        foreach ($matchedRegs as $mReg) {
            foreach ($mReg->teams as $team) {
                $catId = $team->competition_category_id;
                $registeredCounts[$catId] = ($registeredCounts[$catId] ?? 0) + 1;
                $lbl = trim($team->team_label ?? '');
                if ($lbl !== '') {
                    $existingTeamLabelsPerCat[$catId][] = $lbl;
                }
            }
        }

        // Ambil daftar kategori pada level ini
        $categoriesQuery = CompetitionCategory::where('competition_event_id', $event->id);
        if (! empty($level) && in_array($level, ['Mula', 'Madya', 'Wira'])) {
            $categoriesQuery->where('level', $level);
        }
        $categories = $categoriesQuery->get();

        $catStatus = [];
        foreach ($categories as $cat) {
            $alreadyCount = $registeredCounts[$cat->id] ?? 0;
            $maxAllowed = $cat->isUnlimitedTeams() ? 999 : $cat->maxTeamsPerSchool();
            $remainingSlots = max(0, $maxAllowed - $alreadyCount);
            $isFull = (! $cat->isUnlimitedTeams() && $alreadyCount >= $maxAllowed);

            $catStatus[$cat->id] = [
                'category_id' => $cat->id,
                'name' => $cat->name,
                'gender_category' => $cat->gender_category,
                'already_registered' => $alreadyCount,
                'existing_labels' => array_values(array_unique($existingTeamLabelsPerCat[$cat->id] ?? [])),
                'max_allowed' => $cat->isUnlimitedTeams() ? 'Tak Terbatas' : $maxAllowed,
                'remaining_slots' => $remainingSlots,
                'is_full' => $isFull,
                'is_unlimited' => $cat->isUnlimitedTeams(),
            ];
        }

        $primaryReg = $matchedRegs->first();

        return response()->json([
            'has_history' => true,
            'matched_count' => $matchedRegs->count(),
            'primary_code' => $primaryReg->registration_code,
            'registration_codes' => $matchedRegs->pluck('registration_code')->values(),
            'school_name' => $primaryReg->school_name,
            'level' => $level ?: $primaryReg->level,
            'total_teams_registered' => $matchedRegs->sum(fn ($r) => $r->teams->count()),
            'categories' => $catStatus,
        ]);
    }

    public function store(Request $request)
    {
        $event = CompetitionEvent::where('is_active', true)->firstOrFail();

        $activeWave = $event->getActiveWave();
        if ($activeWave === 'closed' || ! $event->is_registration_open) {
            return redirect()->route('lomba.index')->with('error', 'Pendaftaran lomba saat ini sudah ditutup.');
        }
        if ($activeWave === 'upcoming') {
            return redirect()->route('lomba.index')->with('info', 'Pendaftaran lomba belum dibuka.');
        }

        $validated = $request->validate([
            'school_name' => 'required|string',
            'level' => 'required|in:Mula,Madya,Wira',
            'advisor_name' => 'required|string',
            'advisor_phone' => 'required|string',
            'advisor_email' => 'required|email',
            'school_address' => 'nullable|string',
            'categories' => 'required|array|min:1',
            'categories.*' => 'exists:competition_categories,id',
            'registration_code' => 'nullable|string|max:50',
            'mass_participants_file' => 'nullable|file|max:10240',
            'team_labels' => 'nullable|array',
            'team_members' => 'nullable|array',
            'team_files' => 'nullable|array',
            'payment_proof' => 'required|image|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $schoolNameClean = strtoupper(trim($validated['school_name']));
        $categoriesMap = CompetitionCategory::whereIn('id', $validated['categories'])->get()->keyBy('id');

        // 1. Validasi Kuota Global Cabang Lomba & Batasan Kuota per Sekolah
        foreach ($validated['categories'] as $catId) {
            $cat = $categoriesMap->get($catId);
            if (! $cat) {
                continue;
            }

            $genderLabel = $cat->gender_category !== 'Umum' ? " ({$cat->gender_category})" : '';

            // Cek apakah kuota global sudah terpenuhi penuh
            if ($cat->is_quota_enforced && $cat->isQuotaFull()) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'categories' => "Cabang lomba '{$cat->name}{$genderLabel}' sudah ditutup karena kuota peserta ({$cat->getMaxQuota()} regu) telah terpenuhi secara penuh.",
                    ]);
            }

            $labels = $request->input("team_labels.{$catId}");
            $count = is_array($labels) ? count(array_filter($labels, fn ($l) => $l !== null && trim($l) !== '')) : 1;

            // Cek sisa kuota global yang tersedia
            if ($cat->is_quota_enforced) {
                $remainingQuota = $cat->getRemainingQuota();
                if ($count > $remainingQuota) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors([
                            'categories' => "Cabang lomba '{$cat->name}{$genderLabel}' hanya tersisa {$remainingQuota} slot regu. Anda mencoba mendaftarkan {$count} regu. Silakan sesuaikan jumlah regu yang dikirimkan.",
                        ]);
                }
            }

            // Cek kuota maksimal per sekolah
            if (! $cat->isUnlimitedTeams()) {
                $maxAllowed = $cat->maxTeamsPerSchool();
                if ($count > $maxAllowed) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors([
                            'categories' => "Cabang lomba '{$cat->name}{$genderLabel}' dibatasi maksimal {$maxAllowed} regu per sekolah. Anda mencoba mendaftarkan {$count} regu.",
                        ]);
                }
            }

            // Validasi keunikan nama regu dalam form yang sedang didaftarkan
            if (is_array($labels)) {
                $seenInSubmission = [];
                foreach ($labels as $lbl) {
                    $trimmed = trim($lbl ?? '');
                    if ($trimmed === '') {
                        continue;
                    }
                    $normalized = strtoupper(preg_replace('/\s+/', ' ', $trimmed));
                    if (in_array($normalized, $seenInSubmission, true)) {
                        return redirect()->back()
                            ->withInput()
                            ->withErrors([
                                'categories' => "Pendaftaran Ditolak: Nama regu '{$trimmed}' pada cabang '{$cat->name}{$genderLabel}' tidak boleh sama / duplikat dalam satu sekolah. Silakan gunakan nama/label regu yang berbeda (contoh: Regu A, Regu B).",
                            ]);
                    }
                    $seenInSubmission[] = $normalized;
                }
            }
        }

        // Cek apakah sekolah sudah pernah terdaftar di kategori yang sama pada event ini (dengan pencocokan alfanumerik & kontak)
        $targetSchoolKey = $this->normalizeSchoolKey($validated['school_name']);
        $targetPhoneKey = $this->normalizePhoneKey($validated['advisor_phone'] ?? '');

        $existingRegs = CompetitionRegistration::where('competition_event_id', $event->id)
            ->where('level', $validated['level'])
            ->where('status', '!=', 'rejected')
            ->with('teams.category')
            ->get()
            ->filter(function ($reg) use ($targetSchoolKey, $targetPhoneKey) {
                $regSchoolKey = $this->normalizeSchoolKey($reg->school_name);
                if (! empty($targetSchoolKey) && $regSchoolKey === $targetSchoolKey) {
                    return true;
                }
                if (! empty($targetPhoneKey) && strlen($targetPhoneKey) >= 8) {
                    $regPhoneKey = $this->normalizePhoneKey($reg->advisor_phone);
                    if ($regPhoneKey === $targetPhoneKey) {
                        return true;
                    }
                }

                return false;
            });

        if ($existingRegs->isNotEmpty()) {
            foreach ($validated['categories'] as $catId) {
                $cat = $categoriesMap->get($catId);
                if (! $cat || $cat->isUnlimitedTeams()) {
                    continue;
                }

                $labels = $request->input("team_labels.{$catId}");
                $newCount = is_array($labels) ? count(array_filter($labels, fn ($l) => $l !== null && trim($l) !== '')) : 1;

                $previouslyRegisteredCount = 0;
                $existingLabelsInCat = [];
                foreach ($existingRegs as $er) {
                    foreach ($er->teams->where('competition_category_id', $catId) as $existingTeam) {
                        $previouslyRegisteredCount++;
                        if (! empty($existingTeam->team_label)) {
                            $existingLabelsInCat[] = strtoupper(preg_replace('/\s+/', ' ', trim($existingTeam->team_label)));
                        }
                        if (! empty($existingTeam->team_name)) {
                            $existingLabelsInCat[] = strtoupper(preg_replace('/\s+/', ' ', trim($existingTeam->team_name)));
                        }
                    }
                }

                $maxAllowed = $cat->maxTeamsPerSchool();
                $genderLabel = $cat->gender_category !== 'Umum' ? " ({$cat->gender_category})" : '';

                if ($previouslyRegisteredCount >= $maxAllowed) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors([
                            'categories' => "Pendaftaran Ditolak: Sekolah {$validated['school_name']} sebelumnya sudah mendaftarkan {$previouslyRegisteredCount} regu pada cabang '{$cat->name}{$genderLabel}'. Sesuai regulasi panitia, batas kuota cabang ini adalah {$maxAllowed} regu per sekolah (Kuota sekolah Anda sudah penuh).",
                        ]);
                }

                if (($previouslyRegisteredCount + $newCount) > $maxAllowed) {
                    $remainingSlots = max(0, $maxAllowed - $previouslyRegisteredCount);

                    return redirect()->back()
                        ->withInput()
                        ->withErrors([
                            'categories' => "Pendaftaran Ditolak: Sekolah {$validated['school_name']} sebelumnya sudah mendaftarkan {$previouslyRegisteredCount} regu pada cabang '{$cat->name}{$genderLabel}'. Sisa kuota untuk sekolah Anda hanya {$remainingSlots} regu lagi. Anda mencoba mendaftarkan {$newCount} regu (Total menjadi ".($previouslyRegisteredCount + $newCount).' regu).',
                        ]);
                }

                // Cek agar nama regu tidak sama dengan yang sudah terdaftar sebelumnya dari sekolah ini
                if (! empty($existingLabelsInCat)) {
                    $submittedLabels = is_array($labels) ? $labels : [$labels];
                    foreach ($submittedLabels as $nLbl) {
                        $trimmed = trim($nLbl ?? '');
                        if ($trimmed === '') {
                            continue;
                        }
                        $norm = strtoupper(preg_replace('/\s+/', ' ', $trimmed));
                        $fullTeamNameNorm = strtoupper(preg_replace('/\s+/', ' ', $validated['school_name'].' '.$trimmed));
                        if (in_array($norm, $existingLabelsInCat, true) || in_array($fullTeamNameNorm, $existingLabelsInCat, true)) {
                            return redirect()->back()
                                ->withInput()
                                ->withErrors([
                                    'categories' => "Pendaftaran Ditolak: Nama regu '{$trimmed}' pada cabang '{$cat->name}{$genderLabel}' sudah pernah didaftarkan oleh sekolah Anda sebelumnya. Nama regu dalam satu cabang lomba tidak boleh sama. Silakan gunakan nama/label regu yang berbeda (contoh: Regu B).",
                                ]);
                        }
                    }
                }
            }
        }

        $userCode = trim($request->input('registration_code', ''));
        if (! empty($userCode) && ! CompetitionRegistration::where('registration_code', $userCode)->exists()) {
            $code = $userCode;
        } else {
            $code = CompetitionRegistration::generateRegistrationCode($validated['level'] ?? null);
        }

        $proofPath = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $filename = 'proof_'.time().'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
            $proofPath = $file->storeAs('competition_payments', $filename, 'public');

            // Salin fallback jika public/storage adalah folder fisik biasa (bukan symlink) di shared hosting
            try {
                if (file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
                    File::ensureDirectoryExists(public_path('storage/competition_payments'), 0755, true);
                    File::copy(storage_path('app/public/'.$proofPath), public_path('storage/'.$proofPath));
                }
            } catch (\Throwable $e) {
                // Ignore fallback copy exception
            }
        }

        $teamsToCreate = [];
        foreach ($validated['categories'] as $catId) {
            $cat = $categoriesMap->get($catId);
            $labels = $request->input("team_labels.{$catId}");

            // Hitung berapa regu yang sudah terdaftar sebelumnya untuk penomoran huruf default (jika kosong)
            $prevCount = 0;
            if ($existingRegs->isNotEmpty()) {
                foreach ($existingRegs as $er) {
                    $prevCount += $er->teams->where('competition_category_id', $catId)->count();
                }
            }

            if (is_array($labels)) {
                $filtered = array_values(array_filter($labels, fn ($l) => $l !== null && trim($l) !== ''));
                if (empty($filtered)) {
                    $filtered = [''];
                }
                // Batasi jumlah regu sesuai kuota kategori
                $maxAllowed = $cat ? $cat->maxTeamsPerSchool() : 1;
                $filtered = array_slice($filtered, 0, $maxAllowed);

                foreach ($filtered as $idx => $lbl) {
                    $cleanLbl = trim($lbl);
                    if ($cleanLbl === '') {
                        $cleanLbl = 'Regu '.chr(65 + $idx + $prevCount);
                    }
                    $teamsToCreate[] = [
                        'category_id' => $catId,
                        'label' => $cleanLbl,
                        'index' => $idx,
                    ];
                }
            } else {
                $lbl = trim($labels ?? '');
                if ($lbl === '') {
                    $lbl = 'Regu '.chr(65 + $prevCount);
                }
                $teamsToCreate[] = [
                    'category_id' => $catId,
                    'label' => $lbl,
                    'index' => 0,
                ];
            }
        }

        $totalTeams = count($teamsToCreate);
        $totalPayment = 0;
        $waveInt = is_numeric($activeWave) ? intval($activeWave) : 1;
        foreach ($teamsToCreate as $teamData) {
            $cat = $categoriesMap->get($teamData['category_id']);
            $fee = $cat ? $cat->getFeeForWave($waveInt) : floatval($event->registration_fee ?: 150000);
            $totalPayment += $fee;
        }

        $isFollowup = $existingRegs->isNotEmpty();

        if ($isFollowup) {
            $registration = $existingRegs->first();
            $code = $registration->registration_code;

            // Akumulasikan total pembayaran induk
            $registration->total_payment = (float) $registration->total_payment + $totalPayment;

            // Buat entri riwayat pembayaran susulan baru
            $followupEntry = [
                'id' => Str::random(8),
                'registered_at' => now()->toDateTimeString(),
                'amount' => $totalPayment,
                'payment_proof' => $proofPath,
                'teams_count' => count($teamsToCreate),
                'teams_labels' => array_column($teamsToCreate, 'label'),
                'advisor_name' => $validated['advisor_name'],
                'advisor_phone' => $validated['advisor_phone'],
                'status' => 'pending',
                'verified_at' => null,
                'verified_by' => null,
            ];

            $currentHistory = $registration->getFollowupHistory();
            $currentHistory[] = $followupEntry;

            if (Schema::hasColumn('competition_registrations', 'has_pending_followup')) {
                $registration->has_pending_followup = true;
            }
            if (Schema::hasColumn('competition_registrations', 'followup_history')) {
                $registration->followup_history = $currentHistory;
            }

            // Catat di checkin_notes untuk cadangan audit & fallback jika kolom JSON belum termigrasi
            $catatanSusulan = 'Susulan '.now()->format('d/m H:i').': '.count($teamsToCreate).' regu (+Rp '.number_format($totalPayment, 0, ',', '.').')';
            $cleanOldNotes = trim(preg_replace('/\[FOLLOWUP_HISTORY\].*?\[\/FOLLOWUP_HISTORY\]/s', '', $registration->checkin_notes ?? ''));
            $newNotes = trim(($cleanOldNotes ? $cleanOldNotes.' | ' : '')."{$catatanSusulan}");
            $newNotes .= "\n[FOLLOWUP_HISTORY]".json_encode($currentHistory).'[/FOLLOWUP_HISTORY]';
            $registration->checkin_notes = $newNotes;

            $registration->save();
        } else {
            $regInsertData = [
                'competition_event_id' => $event->id,
                'registration_code' => $code,
                'school_name' => strtoupper(trim($validated['school_name'])),
                'level' => $validated['level'],
                'advisor_name' => $validated['advisor_name'],
                'advisor_phone' => $validated['advisor_phone'],
                'advisor_email' => $validated['advisor_email'] ?? null,
                'school_address' => $validated['school_address'] ?? null,
                'payment_proof' => $proofPath,
                'total_payment' => $totalPayment,
                'registration_wave' => $waveInt,
                'status' => 'pending',
            ];

            if (Schema::hasColumn('competition_registrations', 'has_pending_followup')) {
                $regInsertData['has_pending_followup'] = false;
            }
            if (Schema::hasColumn('competition_registrations', 'followup_history')) {
                $regInsertData['followup_history'] = [];
            }

            $registration = CompetitionRegistration::create($regInsertData);
        }

        $spreadsheetService = app(CompetitionSpreadsheetService::class);

        // Pastikan kolom members_file tersedia di database secara aman
        $hasMembersFileColumn = false;
        try {
            $hasMembersFileColumn = Schema::hasColumn('competition_participant_teams', 'members_file');
            if (! $hasMembersFileColumn) {
                Schema::table('competition_participant_teams', function (Blueprint $table) {
                    $table->string('members_file')->nullable()->after('members_list');
                });
                $hasMembersFileColumn = true;
            }
        } catch (\Throwable $e) {
            $hasMembersFileColumn = false;
        }

        // Proses unggah massal jika pendaftar mengunggah 1 file Excel untuk semua regu
        $parsedMass = null;
        $massFilePath = null;
        if ($request->hasFile('mass_participants_file') && $request->file('mass_participants_file')->isValid()) {
            try {
                $massFile = $request->file('mass_participants_file');
                $filename = 'mass_participants_'.time().'_'.Str::random(6).'.'.$massFile->getClientOriginalExtension();
                $massFilePath = $massFile->storeAs('competition_team_files', $filename, 'public');

                if (file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
                    File::ensureDirectoryExists(public_path('storage/competition_team_files'), 0755, true);
                    @copy(storage_path('app/public/'.$massFilePath), public_path('storage/'.$massFilePath));
                }

                $parsedMass = $spreadsheetService->parseMassParticipantFile($massFile);
            } catch (\Throwable $e) {
                Log::warning("Gagal parse berkas Excel peserta massal [{$code}]: ".$e->getMessage());
            }
        }

        foreach ($teamsToCreate as $teamData) {
            $catId = $teamData['category_id'];
            $label = $teamData['label'];
            $idx = $teamData['index'] ?? 0;
            $cat = $categoriesMap->get($catId);
            $teamName = $registration->school_name.($label ? " {$label}" : '');

            $membersList = [];
            $membersFilePath = null;

            // 1. Ekstrak dari file Excel yang diunggah khusus untuk regu ini (jika ada)
            $uploadedFile = $request->file("team_files.{$catId}.{$idx}")
                ?? $request->file("team_files_{$catId}_{$idx}");

            if ($uploadedFile && $uploadedFile->isValid()) {
                try {
                    $filename = 'team_members_'.time().'_'.Str::random(6).'.'.$uploadedFile->getClientOriginalExtension();
                    $membersFilePath = $uploadedFile->storeAs('competition_team_files', $filename, 'public');

                    // Salin fallback jika di shared hosting
                    if (file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
                        File::ensureDirectoryExists(public_path('storage/competition_team_files'), 0755, true);
                        @copy(storage_path('app/public/'.$membersFilePath), public_path('storage/'.$membersFilePath));
                    }

                    $membersList = $spreadsheetService->parseParticipantFile($uploadedFile);
                } catch (\Throwable $e) {
                    Log::warning("Gagal parse file Excel peserta regu {$teamName}: ".$e->getMessage());
                }
            }

            // 2. Jika tidak ada file regu khusus, gunakan hasil parsing dari file unggah massal kolektif
            if (empty($membersList) && ! empty($parsedMass['grouped']) && $cat) {
                foreach ($parsedMass['grouped'] as $grp) {
                    $catMatches = (strcasecmp(trim($grp['category_name']), trim($cat->name)) === 0);
                    $genderMatches = true;
                    if ($cat->gender_category && in_array($cat->gender_category, ['Putra', 'Putri'])) {
                        $genderMatches = (strcasecmp(trim($grp['gender_category']), trim($cat->gender_category)) === 0);
                    }
                    $labelMatches = true;
                    if (! empty($label) && ! empty($grp['team_label'])) {
                        $cleanLbl1 = preg_replace('/^regu\s+/i', '', trim($label));
                        $cleanLbl2 = preg_replace('/^regu\s+/i', '', trim($grp['team_label']));
                        $labelMatches = (strcasecmp($cleanLbl1, $cleanLbl2) === 0);
                    }

                    if ($catMatches && $genderMatches && $labelMatches) {
                        $membersList = $grp['members'];
                        $membersFilePath = $massFilePath;
                        break;
                    }
                }

                // Fallback kedua: Jika label tidak cocok persis tapi kategori cocok dan hanya ada 1 regu pada kategori ini
                if (empty($membersList)) {
                    foreach ($parsedMass['grouped'] as $grp) {
                        $catMatches = (strcasecmp(trim($grp['category_name']), trim($cat->name)) === 0);
                        $genderMatches = true;
                        if ($cat->gender_category && in_array($cat->gender_category, ['Putra', 'Putri'])) {
                            $genderMatches = (strcasecmp(trim($grp['gender_category']), trim($cat->gender_category)) === 0);
                        }

                        if ($catMatches && $genderMatches) {
                            $membersList = $grp['members'];
                            $membersFilePath = $massFilePath;
                            break;
                        }
                    }
                }
            }

            // 3. Jika masih belum ada anggota, cek input JSON/array manual nama anggota
            if (empty($membersList)) {
                $rawMembers = $request->input("team_members.{$catId}.{$idx}")
                    ?? $request->input("team_members_{$catId}_{$idx}");

                if (is_array($rawMembers)) {
                    $membersList = $rawMembers;
                } elseif (is_string($rawMembers) && trim($rawMembers) !== '') {
                    $decoded = json_decode($rawMembers, true);
                    if (is_array($decoded)) {
                        $membersList = $decoded;
                    } else {
                        $lines = explode("\n", str_replace("\r", '', $rawMembers));
                        foreach ($lines as $line) {
                            $t = trim($line);
                            if ($t) {
                                $membersList[] = ['name' => $t, 'role' => 'Anggota'];
                            }
                        }
                    }
                }
            }

            $maxMembersForCat = $cat ? $cat->getRequiredTeamMembers() : 2;
            $needsReinput = false;
            if (! empty($membersList) && count($membersList) !== $maxMembersForCat) {
                $membersList = [];
                $membersFilePath = null;
                $needsReinput = true;
            }

            $orderNumber = $cat ? $cat->generateNextOrderNumber($idx, $label) : null;

            $teamPayload = [
                'competition_registration_id' => $registration->id,
                'competition_category_id' => $catId,
                'order_number' => $orderNumber,
                'team_name' => $teamName,
                'team_label' => $label,
                'members_list' => $membersList,
            ];

            if (Schema::hasColumn('competition_participant_teams', 'needs_member_reinput')) {
                $teamPayload['needs_member_reinput'] = $needsReinput;
            }

            if ($hasMembersFileColumn && ! empty($membersFilePath)) {
                $teamPayload['members_file'] = $membersFilePath;
            }

            CompetitionParticipantTeam::create($teamPayload);
        }

        // Kirim email notifikasi tanda terima registrasi beserta lampiran PDF e-Kwitansi & Kartu Peserta
        if (! empty($registration->advisor_email)) {
            try {
                Mail::to($registration->advisor_email)->send(new RegistrationSubmittedMail($registration));
            } catch (\Throwable $e) {
                Log::warning("Gagal mengirim email konfirmasi pendaftaran [{$code}] ke {$registration->advisor_email}: ".$e->getMessage());
            }
        }

        if ($isFollowup) {
            $successMsg = "Pendaftaran susulan berhasil digabungkan ke nomor pendaftaran utama ({$code})! Sebanyak {$totalTeams} regu baru telah ditambahkan ke kontingen {$registration->school_name}. Bukti pembayaran susulan sedang menunggu verifikasi panitia.";
        } else {
            $successMsg = "Pendaftaran berhasil dikirim untuk {$totalTeams} regu! Kode Pendaftaran Anda: {$code}. Silakan simpan kode ini untuk mengecek status verifikasi panitia.";
        }

        return redirect()->route('lomba.status', ['code' => $code])->with('success', $successMsg);
    }

    public function status(Request $request)
    {
        $code = trim($request->query('code', ''));

        if (strtoupper($code) === 'SBB-TOCSEA') {
            try {
                CompetitionRegistration::where('registration_code', 'SBB-TOCSEA')
                    ->update(['registration_code' => 'SBB-W54342H']);
            } catch (\Throwable $e) {
                // Ignore if already updated or connection issue
            }

            return redirect('/lomba/status?code=SBB-W54342H');
        }

        $registration = null;
        $mutationCategories = collect();
        $mutationTargetWave = 2;
        $mutationBankInfo = [];

        if ($code) {
            $withRelations = ['event', 'teams.category', 'parkingTickets.parkingLocation'];
            if (Schema::hasTable('competition_team_mutations')) {
                $withRelations[] = 'mutations.fromCategory';
                $withRelations[] = 'mutations.toCategory';
                $withRelations[] = 'teams.mutations';
            }

            $registration = CompetitionRegistration::where('registration_code', $code)
                ->with($withRelations)
                ->first();

            if ($registration && $registration->event) {
                $mutationService = app(CompetitionMutationService::class);
                $mutationTargetWave = $mutationService->resolveTargetWave($registration->event);
                $mutationBankInfo = $registration->event->getBankAccountForLevel($registration->level);

                $mutationCategories = $registration->event->categories()
                    ->where('is_active', true)
                    ->where('level', $registration->level)
                    ->orderBy('order_position')
                    ->get()
                    ->map(function (CompetitionCategory $cat) use ($mutationTargetWave) {
                        $remaining = $cat->getRemainingQuota();

                        return [
                            'id' => $cat->id,
                            'name' => $cat->name,
                            'gender_category' => $cat->gender_category,
                            'fee' => (float) $cat->getFeeForWave($mutationTargetWave),
                            'required_members' => $cat->getRequiredTeamMembers(),
                            'remaining_quota' => $remaining,
                            'is_full' => $cat->is_quota_enforced && $cat->isQuotaFull(),
                        ];
                    })
                    ->values();
            }
        }

        $fareSetting = ParkingFareSetting::current();

        return view('pages.lomba.status', compact(
            'registration',
            'code',
            'fareSetting',
            'mutationCategories',
            'mutationTargetWave',
            'mutationBankInfo'
        ));
    }

    /**
     * Pengajuan pindah cabang lomba atau pembatalan regu oleh peserta dari Halaman Cek Status.
     */
    public function submitTeamMutation(Request $request, CompetitionMutationService $mutationService)
    {
        $validated = $request->validate([
            'registration_code' => 'required|string|max:50',
            'team_id' => 'required|integer|exists:competition_participant_teams,id',
            'mutation_type' => 'required|in:switch,cancel',
            'to_category_id' => 'required_if:mutation_type,switch|nullable|integer|exists:competition_categories,id',
            'reason' => 'required|string|max:1000',
            'refund_bank_info' => 'nullable|string|max:500',
            'payment_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        $registration = CompetitionRegistration::where('registration_code', trim($validated['registration_code']))->firstOrFail();

        $team = CompetitionParticipantTeam::where('id', $validated['team_id'])
            ->where('competition_registration_id', $registration->id)
            ->firstOrFail();

        $mutation = $mutationService->createMutationRequest($team, [
            'mutation_type' => $validated['mutation_type'],
            'to_category_id' => $validated['to_category_id'] ?? null,
            'reason' => $validated['reason'],
            'refund_bank_info' => $validated['refund_bank_info'] ?? null,
            'payment_proof' => $request->file('payment_proof'),
            'requested_by' => 'participant',
        ], false);

        $actionLabel = $mutation->mutation_type === CompetitionTeamMutation::TYPE_SWITCH
            ? 'Pengajuan pindah mata lomba'
            : 'Pengajuan pembatalan cabang lomba';

        return redirect()->route('lomba.status', ['code' => $registration->registration_code])
            ->with('success', "{$actionLabel} untuk regu {$team->team_name} berhasil dikirim dan sedang menunggu verifikasi panitia.");
    }

    /**
     * Mendaftarkan data kendaraan kontingen dari Halaman Cek Status
     */
    public function registerVehicles(Request $request)
    {
        $validated = $request->validate([
            'registration_code' => 'required|string|max:50',
            'vehicles' => 'required|array|min:1',
            'vehicles.*.vehicle_type' => 'required|in:r4_car,r4_elf,r4_bus,r2_motor',
            'vehicles.*.license_plate' => 'required|string|max:30',
            'vehicles.*.vehicle_brand' => 'nullable|string|max:100',
            'vehicles.*.vehicle_color' => 'nullable|string|max:50',
            'vehicles.*.driver_name' => 'nullable|string|max:100',
            'vehicles.*.driver_phone' => 'nullable|string|max:30',
            'payment_method' => 'nullable|in:cash,qris',
        ]);

        $code = trim($validated['registration_code']);
        $registration = CompetitionRegistration::where('registration_code', $code)->first();

        if (! $registration) {
            return back()->with('error', 'Nomor pendaftaran tidak ditemukan.');
        }

        if ($registration->status !== 'verified') {
            return back()->with('error', 'Pendaftaran kendaraan hanya dapat dilakukan setelah status pendaftaran dinyatakan TERVERIFIKASI / LUNAS.');
        }

        $vehicles = $validated['vehicles'];
        $isExpired = $registration->is_parking_registration_expired;
        $fareSetting = ParkingFareSetting::current();

        if (! $isExpired) {
            // ================= JALUR 1: SEBELUM BATAS WAKTU (KUOTA GRATIS KONTINGEN RESMI) =================
            $newR4Count = 0;
            $newR2Count = 0;

            foreach ($vehicles as $v) {
                if (str_starts_with($v['vehicle_type'], 'r2')) {
                    $newR2Count++;
                } else {
                    $newR4Count++;
                }
            }

            // Validasi kuota tersisa
            if ($newR4Count > $registration->remaining_quota_r4) {
                return back()->with('error', "Jumlah kendaraan Roda 4 ({$newR4Count}) melebihi sisa kuota gratis yang diizinkan ({$registration->remaining_quota_r4} mobil). Silakan sesuaikan.");
            }

            if ($newR2Count > $registration->remaining_quota_r2) {
                return back()->with('error', "Jumlah kendaraan Roda 2 ({$newR2Count}) melebihi sisa kuota gratis yang diizinkan ({$registration->remaining_quota_r2} motor). Silakan sesuaikan.");
            }

            // Tentukan lokasi parkir yang dialokasikan (sesuai prioritas kontingen)
            $assignedLocationId = $registration->parkingTickets()->whereNotNull('parking_location_id')->value('parking_location_id');
            if (! $assignedLocationId && ! empty($registration->parking_priority_criteria['assigned_location_code'])) {
                $assignedLocationId = ParkingLocation::where('code', $registration->parking_priority_criteria['assigned_location_code'])->value('id');
            }

            $createdCount = 0;
            foreach ($vehicles as $v) {
                ParkingTicket::create([
                    'competition_registration_id' => $registration->id,
                    'parking_location_id' => $assignedLocationId,
                    'vehicle_type' => $v['vehicle_type'],
                    'license_plate' => strtoupper(trim($v['license_plate'])),
                    'vehicle_brand' => trim($v['vehicle_brand'] ?? ''),
                    'vehicle_color' => trim($v['vehicle_color'] ?? ''),
                    'driver_name' => trim($v['driver_name'] ?? ''),
                    'driver_phone' => trim($v['driver_phone'] ?? ''),
                    'is_public' => false,
                    'fee_amount' => 0,
                    'payment_method' => 'free_contingent',
                    'payment_status' => 'free',
                    'status' => 'booked',
                ]);
                $createdCount++;
            }

            return redirect()->route('lomba.status', ['code' => $code])
                ->with('success', "Alhamdulillah! Berhasil mendaftarkan {$createdCount} kendaraan kontingen resmi (Gratis). E-Tiket parkir telah diterbitkan!");
        } else {
            // ================= JALUR 2: SETELAH BATAS WAKTU (TARIF PARKIR UMUM & FLOATING PARKIR) =================
            $paymentMethod = $validated['payment_method'] ?? 'cash';
            $paymentStatus = ($paymentMethod === 'qris') ? 'paid' : 'unpaid';
            $totalFee = 0;
            $createdCount = 0;

            foreach ($vehicles as $v) {
                $vType = $v['vehicle_type'];
                $isR4 = in_array($vType, ['r4_car', 'r4_elf', 'r4_bus']);
                $fare = $fareSetting->getFareForVehicleType($vType);
                $totalFee += $fare;

                // Floating parkir disesuaikan dengan ketersediaan kuota slot di masing-masing kantong parkir
                $floatingLocation = ParkingLocation::where('status', 'open')
                    ->get()
                    ->first(function ($loc) use ($isR4) {
                        return $isR4 ? ($loc->remaining_r4 > 0) : ($loc->remaining_r2 > 0);
                    }) ?: ParkingLocation::where('status', 'open')->first();

                ParkingTicket::create([
                    'competition_registration_id' => $registration->id,
                    'parking_location_id' => $floatingLocation?->id,
                    'vehicle_type' => $vType,
                    'license_plate' => strtoupper(trim($v['license_plate'])),
                    'vehicle_brand' => trim($v['vehicle_brand'] ?? ''),
                    'vehicle_color' => trim($v['vehicle_color'] ?? ''),
                    'driver_name' => trim($v['driver_name'] ?? ''),
                    'driver_phone' => trim($v['driver_phone'] ?? ''),
                    'is_public' => true,
                    'fee_amount' => $fare,
                    'payment_method' => $paymentMethod,
                    'payment_status' => $paymentStatus,
                    'status' => 'booked',
                ]);
                $createdCount++;
            }

            $formattedTotal = 'Rp '.number_format($totalFee, 0, ',', '.');
            $methodLabel = $paymentMethod === 'qris' ? 'QRIS Digital' : 'Tunai saat tiba di gerbang';

            return redirect()->route('lomba.status', ['code' => $code])
                ->with('success', "Pendaftaran kendaraan kontingen berhasil! Karena pendaftaran kendaraan dilakukan setelah batas waktu yang ditentukan (melewati batas waktu 1 hari setelah penutupan pendaftaran lomba Gelombang ke-2), {$createdCount} kendaraan dikenakan Tarif Parkir Umum dengan sistem Floating Parkir sebesar {$formattedTotal} ({$methodLabel}). E-Tiket parkir resmi telah diterbitkan!");
        }
    }

    /**
     * Hapus tiket kendaraan kontingen oleh sekolah (selama belum check-in)
     */
    public function deleteVehicleTicket(Request $request)
    {
        $validated = $request->validate([
            'registration_code' => 'required|string',
            'ticket_id' => 'required|exists:parking_tickets,id',
        ]);

        $registration = CompetitionRegistration::where('registration_code', $validated['registration_code'])->firstOrFail();
        $ticket = ParkingTicket::where('id', $validated['ticket_id'])
            ->where('competition_registration_id', $registration->id)
            ->firstOrFail();

        if ($ticket->status === 'parked') {
            return back()->with('error', 'Tiket tidak dapat dihapus karena kendaraan telah check-in di lokasi parkir.');
        }

        $plate = $ticket->license_plate;
        $ticket->delete();

        return redirect()->route('lomba.status', ['code' => $registration->registration_code])
            ->with('success', "Kendaraan dengan nomor polisi {$plate} berhasil dihapus dari daftar parkir.");
    }

    /**
     * Pembelian E-Tiket Parkir Resmi Pengunjung Umum dari Portal Lomba
     */
    public function storePublicParkingTicket(Request $request)
    {
        $fareSetting = ParkingFareSetting::current();

        if (! $fareSetting->is_public_parking_active) {
            return back()->with('error', 'Mohon maaf, pemesanan tiket parkir umum saat ini sedang ditutup oleh panitia.');
        }

        $validated = $request->validate([
            'vehicle_type' => 'required|in:r2_motor,r4_car,r4_elf,r4_bus',
            'license_plate' => 'required|string|max:30',
            'vehicle_brand' => 'nullable|string|max:100',
            'vehicle_color' => 'nullable|string|max:50',
            'driver_name' => 'required|string|max:100',
            'driver_phone' => 'required|string|max:30',
            'payment_method' => 'required|in:qris,cash',
        ]);

        $validated['license_plate'] = strtoupper(trim($validated['license_plate']));
        $validated['is_public'] = true;
        $validated['fee_amount'] = $fareSetting->getFareForVehicleType($validated['vehicle_type']);
        $validated['payment_status'] = ($validated['payment_method'] === 'qris') ? 'paid' : 'unpaid';
        $validated['status'] = 'booked';

        // Auto-assign ke kantong parkir umum yang tersedia
        $isR4 = in_array($validated['vehicle_type'], ['r4_car', 'r4_elf', 'r4_bus']);
        $location = ParkingLocation::where('status', 'open')
            ->get()
            ->first(function ($loc) use ($isR4) {
                return $isR4 ? ($loc->remaining_r4 > 0) : ($loc->remaining_r2 > 0);
            }) ?: ParkingLocation::where('status', 'open')->first();

        if ($location) {
            $validated['parking_location_id'] = $location->id;
        }

        $ticket = ParkingTicket::create($validated);

        return redirect()->route('parking.public-ticket', $ticket->qr_code_token)
            ->with('success', 'E-Tiket parkir umum Anda berhasil diterbitkan! Silakan simpan atau screenshot tiket ini.');
    }

    /**
     * Lacak / Cek E-Tiket Parkir Pengunjung Umum berdasarkan Plat Nomor atau Kode Tiket
     */
    public function checkPublicParkingTicket(Request $request)
    {
        $query = trim($request->input('ticket_search', ''));

        if (! $query) {
            return back()->with('error', 'Silakan masukkan nomor polisi (plat) atau kode tiket parkir.');
        }

        $cleanQuery = strtoupper(str_replace(' ', '', $query));

        $ticket = ParkingTicket::where(function ($q) use ($query, $cleanQuery) {
            $q->where('ticket_code', 'like', "%{$query}%")
                ->orWhereRaw("UPPER(REPLACE(license_plate, ' ', '')) = ?", [$cleanQuery])
                ->orWhere('driver_phone', 'like', "%{$query}%");
        })->latest()->first();

        if (! $ticket) {
            return back()->with('error', "Tiket parkir untuk '{$query}' tidak ditemukan. Pastikan nomor plat atau kode tiket benar.");
        }

        return redirect()->route('parking.public-ticket', $ticket->qr_code_token);
    }

    /**
     * Download format template Excel untuk upload daftar anggota per regu
     */
    public function downloadParticipantTemplate(CompetitionSpreadsheetService $spreadsheetService)
    {
        $filePath = $spreadsheetService->downloadTemplate();
        $filename = 'Template_Daftar_Peserta_Regu_PMR.xlsx';

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * API AJAX untuk membaca & memvalidasi file Excel daftar anggota regu (Live Preview)
     */
    public function parseExcelPeserta(Request $request, CompetitionSpreadsheetService $spreadsheetService)
    {
        $request->validate([
            'excel_file' => 'required|file|max:5120',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv', 'txt'])) {
            return response()->json([
                'success' => false,
                'message' => 'Format file harus berupa Excel (.xlsx) atau CSV (.csv).',
            ], 422);
        }

        try {
            $members = $spreadsheetService->parseParticipantFile($file);

            return response()->json([
                'success' => true,
                'count' => count($members),
                'members' => $members,
                'filename' => $file->getClientOriginalName(),
                'message' => count($members).' peserta berhasil dibaca dari file Excel.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file Excel: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download format template Excel Massal Kolektif (1 File Seluruh Regu) dengan nomor registrasi & identitas sekolah
     */
    public function downloadMassParticipantTemplate(Request $request, CompetitionSpreadsheetService $spreadsheetService)
    {
        $schoolName = trim($request->input('school_name', ''));
        $level = trim($request->input('level', 'Madya'));
        $advisorName = trim($request->input('advisor_name', ''));
        $advisorPhone = trim($request->input('advisor_phone', ''));
        $advisorEmail = trim($request->input('advisor_email', ''));
        $schoolAddress = trim($request->input('school_address', ''));
        $regCode = trim($request->input('registration_code', ''));

        if (empty($regCode)) {
            $regCode = CompetitionRegistration::generateRegistrationCode($level);
        }

        $categoryIds = (array) $request->input('categories', []);
        $categories = CompetitionCategory::whereIn('id', $categoryIds)->get();
        $categoryNames = $categories->pluck('name')->unique()->values()->toArray();

        $teams = [];
        foreach ($categories as $cat) {
            $labels = $request->input("team_labels.{$cat->id}");
            if (is_array($labels)) {
                $filtered = array_values(array_filter($labels, fn ($l) => $l !== null && trim($l) !== ''));
                if (empty($filtered)) {
                    $filtered = ['Regu A'];
                }
                foreach ($filtered as $lbl) {
                    $teams[] = [
                        'category_name' => $cat->name,
                        'gender' => $cat->gender_category ?: 'Umum',
                        'team_label' => trim($lbl),
                    ];
                }
            } else {
                $teams[] = [
                    'category_name' => $cat->name,
                    'gender' => $cat->gender_category ?: 'Umum',
                    'team_label' => 'Regu A',
                ];
            }
        }

        $filePath = $spreadsheetService->downloadMassTemplate([
            'registration_code' => $regCode,
            'level' => $level,
            'school_name' => $schoolName ?: 'SEKOLAH_PMR',
            'advisor_name' => $advisorName,
            'advisor_phone' => $advisorPhone,
            'advisor_email' => $advisorEmail,
            'school_address' => $schoolAddress,
            'category_names' => $categoryNames,
            'teams' => $teams,
        ]);

        $cleanSchoolSlug = Str::slug($schoolName ?: 'PMR');
        $filename = "Template_Massal_Peserta_{$cleanSchoolSlug}.xlsx";

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Download format template Excel Massal khusus untuk sekolah yang telah terverifikasi
     */
    public function downloadVerifiedSchoolMassTemplate($code, CompetitionSpreadsheetService $spreadsheetService)
    {
        $code = trim($code);
        $registration = CompetitionRegistration::where('registration_code', $code)
            ->orWhere('id', $code)
            ->with(['teams.category'])
            ->firstOrFail();

        $categoryNames = $registration->teams->pluck('category.name')->filter()->unique()->values()->toArray();
        if (empty($categoryNames)) {
            $categoryNames = ['Pertolongan Pertama', 'Ketangkasan Tandu Reguler'];
        }

        $teams = [];
        foreach ($registration->teams as $team) {
            $cat = $team->category;
            $teams[] = [
                'category_name' => $cat?->name ?? 'Cabang Lomba',
                'gender' => $cat?->gender_category ?: 'Umum',
                'team_label' => $team->team_label ?: 'Regu A',
            ];
        }

        $filePath = $spreadsheetService->downloadMassTemplate([
            'registration_code' => $registration->registration_code,
            'level' => $registration->level,
            'school_name' => $registration->school_name,
            'advisor_name' => $registration->advisor_name,
            'advisor_phone' => $registration->advisor_phone,
            'advisor_email' => $registration->advisor_email,
            'school_address' => $registration->school_address,
            'category_names' => $categoryNames,
            'teams' => $teams,
        ]);

        $cleanSchoolSlug = Str::slug($registration->school_name ?: 'PMR');
        $filename = "Template_Massal_Peserta_{$cleanSchoolSlug}.xlsx";

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Mengunggah berkas Excel massal peserta dari Halaman Cek Status (khusus status Terverifikasi)
     */
    public function uploadMassParticipantsStatus(Request $request, CompetitionSpreadsheetService $spreadsheetService)
    {
        $validated = $request->validate([
            'registration_code' => 'required|string|max:50',
            'mass_participants_file' => 'required|file|max:10240',
        ]);

        $code = trim($validated['registration_code']);
        $registration = CompetitionRegistration::where('registration_code', $code)
            ->with('teams.category')
            ->first();

        if (! $registration) {
            return back()->with('error', 'Nomor registrasi tidak ditemukan.');
        }

        if ($registration->status !== 'verified') {
            return back()->with('error', 'Unggah berkas massal peserta hanya dapat dilakukan setelah status pendaftaran dinyatakan TERVERIFIKASI / LUNAS.');
        }

        $file = $request->file('mass_participants_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv', 'txt'])) {
            return back()->with('error', 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV.');
        }

        try {
            $filename = 'mass_participants_'.time().'_'.Str::random(6).'.'.$ext;
            $massFilePath = $file->storeAs('competition_team_files', $filename, 'public');

            if (file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
                File::ensureDirectoryExists(public_path('storage/competition_team_files'), 0755, true);
                @copy(storage_path('app/public/'.$massFilePath), public_path('storage/'.$massFilePath));
            }

            $parsedMass = $spreadsheetService->parseMassParticipantFile($file);

            if (! $parsedMass['success'] || empty($parsedMass['grouped'])) {
                return back()->with('error', 'Berkas Excel berhasil diunggah namun tidak ada data nama peserta yang terbaca. Pastikan Anda mengunduh dan menggunakan Template Excel resmi.');
            }

            $matchedPayloads = [];
            $overQuotaErrors = [];

            foreach ($registration->teams as $team) {
                $cat = $team->category;
                $label = $team->team_label ?? 'Regu A';
                $maxMembers = $cat ? $cat->getRequiredTeamMembers() : 2;

                foreach ($parsedMass['grouped'] as $grp) {
                    $catMatches = (strcasecmp(trim($grp['category_name']), trim($cat?->name ?? '')) === 0);
                    $genderMatches = true;
                    if ($cat?->gender_category && in_array($cat->gender_category, ['Putra', 'Putri'])) {
                        $genderMatches = (strcasecmp(trim($grp['gender_category']), trim($cat->gender_category)) === 0);
                    }
                    $labelMatches = true;
                    if (! empty($label) && ! empty($grp['team_label'])) {
                        $cleanLbl1 = preg_replace('/^regu\s+/i', '', trim($label));
                        $cleanLbl2 = preg_replace('/^regu\s+/i', '', trim($grp['team_label']));
                        $labelMatches = (strcasecmp($cleanLbl1, $cleanLbl2) === 0);
                    }

                    if ($catMatches && $genderMatches && $labelMatches && ! empty($grp['members'])) {
                        $memberCount = count($grp['members']);
                        if ($memberCount !== $maxMembers) {
                            $genderTxt = ($cat?->gender_category && $cat->gender_category !== 'Umum') ? " ({$cat->gender_category})" : '';
                            $statusKet = $memberCount > $maxMembers ? 'melebihi batas' : 'kurang dari batas';
                            $overQuotaErrors[] = "{$cat?->name}{$genderTxt} - {$label}: berisi {$memberCount} orang ({$statusKet}, wajib tepat {$maxMembers} orang/regu)";
                        } else {
                            $matchedPayloads[$team->id] = [
                                'team' => $team,
                                'members' => $grp['members'],
                            ];
                        }
                        break;
                    }
                }
            }

            if (empty($matchedPayloads) && empty($overQuotaErrors)) {
                // Fallback: jika label tidak persis cocok, petakan berdasarkan nama kategori secara berurutan
                $usedGroupIdx = [];
                foreach ($registration->teams as $team) {
                    $cat = $team->category;
                    $label = $team->team_label ?? 'Regu A';
                    $maxMembers = $cat ? $cat->getRequiredTeamMembers() : 2;
                    foreach ($parsedMass['grouped'] as $gIdx => $grp) {
                        if (in_array($gIdx, $usedGroupIdx)) {
                            continue;
                        }
                        if (strcasecmp(trim($grp['category_name']), trim($cat?->name ?? '')) === 0 && ! empty($grp['members'])) {
                            $memberCount = count($grp['members']);
                            if ($memberCount !== $maxMembers) {
                                $genderTxt = ($cat?->gender_category && $cat->gender_category !== 'Umum') ? " ({$cat->gender_category})" : '';
                                $statusKet = $memberCount > $maxMembers ? 'melebihi batas' : 'kurang dari batas';
                                $overQuotaErrors[] = "{$cat?->name}{$genderTxt} - {$label}: berisi {$memberCount} orang ({$statusKet}, wajib tepat {$maxMembers} orang/regu)";
                            } else {
                                $matchedPayloads[$team->id] = [
                                    'team' => $team,
                                    'members' => $grp['members'],
                                ];
                            }
                            $usedGroupIdx[] = $gIdx;
                            break;
                        }
                    }
                }
            }

            if (! empty($overQuotaErrors)) {
                if (Storage::disk('public')->exists($massFilePath)) {
                    Storage::disk('public')->delete($massFilePath);
                }

                return back()->with(
                    'error',
                    'Upload Excel ditolak karena jumlah peserta tidak sesuai kuota regu: '.implode('; ', $overQuotaErrors).'. Pastikan kolom Label Regu (Regu A / Regu B) dibedakan dan jumlah anggota tepat sesuai kuota masing-masing cabang.'
                );
            }

            $updatedTeams = 0;
            $totalParticipants = 0;

            foreach ($matchedPayloads as $payload) {
                $team = $payload['team'];
                $team->members_list = $payload['members'];
                $team->members_file = $massFilePath;
                if (Schema::hasColumn('competition_participant_teams', 'needs_member_reinput')) {
                    $team->needs_member_reinput = false;
                }
                $team->save();
                $updatedTeams++;
                $totalParticipants += count($payload['members']);
            }

            return redirect()->route('lomba.status', ['code' => $registration->registration_code])
                ->with('success', "Berkas Excel massal peserta berhasil diunggah! Sebanyak {$totalParticipants} nama anggota untuk {$updatedTeams} regu berhasil diperbarui.");
        } catch (\Throwable $e) {
            Log::error("Gagal proses berkas massal peserta status [{$code}]: ".$e->getMessage());

            return back()->with('error', 'Terjadi kendala saat memproses berkas Excel: '.$e->getMessage());
        }
    }

    /**
     * Menyimpan data anggota peserta lomba langsung dari formulir web (Status Page)
     */
    public function saveWebParticipantsStatus(Request $request)
    {
        $validated = $request->validate([
            'registration_code' => 'required|string|max:50',
            'target_team_id' => 'nullable|integer',
            'teams' => 'required|array|min:1',
            'teams.*.team_id' => 'required|integer',
            'teams.*.members' => 'nullable|array',
            'teams.*.members.*.name' => 'nullable|string|max:150',
            'teams.*.members.*.nisn' => 'nullable|string|max:30',
            'teams.*.members.*.gender' => 'nullable|string|max:10',
            'teams.*.members.*.class_grade' => 'nullable|string|max:30',
            'teams.*.members.*.role' => 'nullable|string|max:50',
        ]);

        $code = trim($validated['registration_code']);
        $registration = CompetitionRegistration::where('registration_code', $code)
            ->with('teams.category')
            ->first();

        if (! $registration) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Nomor registrasi tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Nomor registrasi tidak ditemukan.');
        }

        if ($registration->status !== 'verified') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Pengisian data peserta hanya dapat dilakukan setelah status terverifikasi.'], 403);
            }

            return back()->with('error', 'Pengisian data peserta hanya dapat dilakukan setelah status terverifikasi.');
        }

        $targetTeamId = ! empty($validated['target_team_id']) ? (int) $validated['target_team_id'] : null;
        $updatedTeams = 0;
        $totalMembers = 0;

        foreach ($validated['teams'] as $teamInput) {
            $teamId = (int) ($teamInput['team_id'] ?? 0);
            if ($targetTeamId && $teamId !== $targetTeamId) {
                continue;
            }

            $team = $registration->teams->firstWhere('id', $teamId);
            if (! $team) {
                continue;
            }

            $members = [];
            $requiredQuota = $team->category ? $team->category->getRequiredTeamMembers() : 2;

            if (! empty($teamInput['members']) && is_array($teamInput['members'])) {
                $idxCount = 0;
                foreach ($teamInput['members'] as $idx => $m) {
                    $name = trim($m['name'] ?? '');
                    if ($name === '') {
                        continue;
                    }

                    $role = trim($m['role'] ?? '');
                    if ($role === '') {
                        if ($requiredQuota === 1) {
                            $role = 'Peserta';
                        } elseif ($idxCount === 0) {
                            $role = 'Ketua Regu';
                        } else {
                            $role = 'Anggota '.$idxCount;
                        }
                    }

                    $gender = strtoupper(trim($m['gender'] ?? ''));
                    if (empty($gender) && $team->category?->gender_category) {
                        $gender = in_array($team->category?->gender_category, ['Putra', 'Putri'], true)
                            ? ($team->category?->gender_category === 'Putra' ? 'L' : 'P')
                            : '';
                    }

                    $members[] = [
                        'name' => ucwords(strtolower($name)),
                        'nisn' => ! empty($m['nisn']) ? trim($m['nisn']) : null,
                        'gender' => $gender ?: null,
                        'class_grade' => ! empty($m['class_grade']) ? trim($m['class_grade']) : null,
                        'role' => $role,
                    ];
                    $idxCount++;
                }
            }

            // Jika regu tidak diisi sama sekali pada mode "Simpan Semua" (bukan target regu spesifik), lewati
            if (! $targetTeamId && count($members) === 0) {
                continue;
            }

            if (count($members) !== $requiredQuota) {
                $errMsg = "Jumlah peserta regu {$team->team_name} ({$team->category?->name}) wajib tepat {$requiredQuota} orang/regu (saat ini terisi ".count($members).' orang).';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }

                return redirect()->route('lomba.status', ['code' => $registration->registration_code])
                    ->with('error', $errMsg);
            }

            $team->members_list = $members;
            if (! empty($members) && Schema::hasColumn('competition_participant_teams', 'needs_member_reinput')) {
                $team->needs_member_reinput = false;
            }
            $team->save();
            $updatedTeams++;
            $totalMembers += count($members);
        }

        $message = "Berhasil menyimpan {$totalMembers} anggota peserta untuk {$updatedTeams} regu!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'updated_teams' => $updatedTeams,
                'total_members' => $totalMembers,
            ]);
        }

        return redirect()->route('lomba.status', ['code' => $registration->registration_code])
            ->with('success', $message);
    }

    /**
     * API AJAX untuk membaca & memvalidasi file Excel Massal Kolektif (Live Preview)
     */
    public function parseMassExcelPeserta(Request $request, CompetitionSpreadsheetService $spreadsheetService)
    {
        $request->validate([
            'excel_file' => 'required|file|max:10240',
        ]);

        $file = $request->file('excel_file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv', 'txt'])) {
            return response()->json([
                'success' => false,
                'message' => 'Format file harus berupa Excel (.xlsx) atau CSV (.csv).',
            ], 422);
        }

        try {
            $result = $spreadsheetService->parseMassParticipantFile($file);

            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca berkas Excel Massal: '.$e->getMessage(),
            ], 500);
        }
    }

    public function receipt($code)
    {
        if (strtoupper($code) === 'SBB-TOCSEA') {
            try {
                CompetitionRegistration::where('registration_code', 'SBB-TOCSEA')
                    ->update(['registration_code' => 'SBB-W54342H']);
            } catch (\Throwable $e) {
                // Ignore if already updated or connection issue
            }

            return redirect('/lomba/kwitansi/SBB-W54342H');
        }

        $registration = CompetitionRegistration::where('registration_code', $code)
            ->orWhere('id', $code)
            ->with(['event', 'teams.category'])
            ->firstOrFail();

        return view('pages.lomba.receipt', compact('registration'));
    }

    public function participantCards($code)
    {
        if (strtoupper($code) === 'SBB-TOCSEA') {
            try {
                CompetitionRegistration::where('registration_code', 'SBB-TOCSEA')
                    ->update(['registration_code' => 'SBB-W54342H']);
            } catch (\Throwable $e) {
                // Ignore if already updated or connection issue
            }

            return redirect('/lomba/kartu-peserta/SBB-W54342H');
        }

        $registration = CompetitionRegistration::where('registration_code', $code)
            ->orWhere('id', $code)
            ->with(['event', 'teams.category'])
            ->firstOrFail();

        return view('pages.lomba.cards', compact('registration'));
    }

    public function liveScoreboard(Request $request)
    {
        $event = CompetitionEvent::where('is_active', true)->first();
        if (! $event) {
            $event = CompetitionEvent::first();
        }

        $level = $request->query('level', 'Madya');
        $categoryId = $request->query('category_id');

        $categories = CompetitionCategory::where('competition_event_id', $event?->id)
            ->where('level', $level)
            ->where('is_active', true)
            ->orderBy('order_position')
            ->get();

        $selectedCategory = null;
        $scores = collect();
        $isLctCategory = false;
        $activeRound = 'resmi';

        if ($categoryId) {
            $selectedCategory = CompetitionCategory::find($categoryId);
        } elseif ($categories->isNotEmpty()) {
            $selectedCategory = $categories->first();
        }

        if ($selectedCategory) {
            $isLctCategory = $selectedCategory->isMultiStageLct();

            if ($isLctCategory) {
                $requestedRound = trim((string) $request->query('round', ''));
                $normalizedRound = strtolower($requestedRound);

                if (in_array($normalizedRound, ['penyisihan', 'babak 1', 'tahap 1'], true)) {
                    $activeRound = 'Penyisihan';
                    $scores = $this->fetchLctStageScores($selectedCategory, 'Penyisihan');
                } elseif (in_array($normalizedRound, ['semifinal', 'semi final', 'babak 2', 'tahap 2'], true)) {
                    $activeRound = 'Semifinal';
                    $scores = $this->fetchLctStageScores($selectedCategory, 'Semifinal');
                } elseif (in_array($normalizedRound, ['final', 'babak 3', 'tahap 3'], true)) {
                    $activeRound = 'Final';
                    $scores = $this->fetchLctStageScores($selectedCategory, 'Final');
                } else {
                    // Default LCT: Klasemen Resmi Juara (Final Juara 1-3 + Semifinal Harapan 1-2/3), bebas duplikat regu
                    $activeRound = 'resmi';
                    $hasKnockout = CompetitionScore::where('competition_category_id', $selectedCategory->id)
                        ->where(function ($q) {
                            $q->where('round_name', 'like', '%Final%')
                                ->orWhere('round_name', 'like', '%Semifinal%')
                                ->orWhere('round_name', 'like', '%Babak 2%')
                                ->orWhere('round_name', 'like', '%Babak 3%');
                        })
                        ->where('final_score', '>', 0)
                        ->exists();

                    if ($hasKnockout) {
                        $scores = $selectedCategory->getWinners();
                    }

                    if ($scores->isEmpty()) {
                        // Jika babak Semifinal/Final belum berjalan, tampilkan Tahap 1 (Penyisihan) secara bersih
                        $activeRound = 'Penyisihan';
                        $scores = $this->fetchLctStageScores($selectedCategory, 'Penyisihan');
                    }
                }
            } else {
                $scores = CompetitionScore::where('competition_category_id', $selectedCategory->id)
                    ->with('team.registration')
                    ->orderByRaw("CASE WHEN round_name = 'Utama' THEN 0 ELSE 1 END ASC")
                    ->orderBy('is_disqualified', 'asc')
                    ->orderByRaw('`rank` IS NULL, `rank` ASC')
                    ->orderBy('final_score', 'desc')
                    ->get()
                    ->unique('competition_participant_team_id')
                    ->values()
                    ->sort(function (CompetitionScore $a, CompetitionScore $b): int {
                        if ((bool) $a->is_disqualified !== (bool) $b->is_disqualified) {
                            return (int) $a->is_disqualified <=> (int) $b->is_disqualified;
                        }
                        $rankA = $a->rank ?? PHP_INT_MAX;
                        $rankB = $b->rank ?? PHP_INT_MAX;
                        if ($rankA !== $rankB) {
                            return $rankA <=> $rankB;
                        }

                        return (float) $b->final_score <=> (float) $a->final_score;
                    })
                    ->values();
            }
        }

        // Juara Umum Calculation per level
        $overallStandings = $this->calculateOverallStandings($event?->id, $level);

        return view('pages.lomba.scoreboard', compact(
            'event',
            'level',
            'categories',
            'selectedCategory',
            'scores',
            'overallStandings',
            'isLctCategory',
            'activeRound'
        ));
    }

    /**
     * Ambil daftar nilai LCT untuk satu tahap tertentu tanpa mencampur babak lain atau menduplikasi regu.
     */
    private function fetchLctStageScores(CompetitionCategory $category, string $stage): Collection
    {
        $query = CompetitionScore::where('competition_category_id', $category->id)
            ->with('team.registration');

        if ($stage === 'Penyisihan') {
            $query->where(function ($q) {
                $q->where('round_name', 'like', '%Penyisihan%')
                    ->orWhere('round_name', 'like', '%Babak 1%')
                    ->orWhere('round_name', 'Utama');
            });
        } elseif ($stage === 'Semifinal') {
            $query->where(function ($q) {
                $q->where('round_name', 'like', '%Semifinal%')
                    ->orWhere('round_name', 'like', '%Semi Final%')
                    ->orWhere('round_name', 'like', '%Babak 2%');
            });
        } elseif ($stage === 'Final') {
            $query->where(function ($q) {
                $q->where('round_name', 'like', '%Final%')
                    ->orWhere('round_name', 'like', '%Babak 3%');
            })->where('round_name', 'not like', '%Semi%');
        }

        $rows = $query
            ->orderBy('is_disqualified', 'asc')
            ->orderBy('final_score', 'desc')
            ->get()
            ->unique('competition_participant_team_id')
            ->values();

        return $rows->sort(function (CompetitionScore $a, CompetitionScore $b): int {
            if ((bool) $a->is_disqualified !== (bool) $b->is_disqualified) {
                return (int) $a->is_disqualified <=> (int) $b->is_disqualified;
            }
            if ((float) $a->final_score !== (float) $b->final_score) {
                return (float) $b->final_score <=> (float) $a->final_score;
            }
            $secA = $a->score_details['time_seconds'] ?? PHP_INT_MAX;
            $secB = $b->score_details['time_seconds'] ?? PHP_INT_MAX;

            return $secA <=> $secB;
        })->values()->map(function (CompetitionScore $score, int $index): CompetitionScore {
            if (! $score->is_disqualified) {
                $score->official_rank = $index + 1;
            }

            return $score;
        });
    }

    private function calculateOverallStandings($eventId, $level)
    {
        if (! $eventId) {
            return collect();
        }

        $categories = CompetitionCategory::where('competition_event_id', $eventId)
            ->where('level', $level)
            ->where('is_active', true)
            ->get();

        $schoolPoints = [];

        foreach ($categories as $cat) {
            $topScores = $cat->getWinners();

            foreach ($topScores as $score) {
                $schoolName = $score->team?->registration?->school_name ?? $score->team?->team_name;
                // Remove team suffix (A), (B) for overall school accumulation
                $schoolNameClean = preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $schoolName);

                if (! isset($schoolPoints[$schoolNameClean])) {
                    $schoolPoints[$schoolNameClean] = [
                        'school_name' => $schoolNameClean,
                        'details' => [],
                        'total_points' => 0,
                        'gold' => 0,
                        'silver' => 0,
                        'bronze' => 0,
                        'trophy_count' => 0,
                    ];
                }

                $effectiveRank = (int) ($score->official_rank ?? $score->rank ?? 0);
                $points = $cat->getPointsForRank($effectiveRank);

                $schoolPoints[$schoolNameClean]['details'][$cat->name.($cat->gender_category !== 'Umum' ? " {$cat->gender_category}" : '')] = $points;
                $schoolPoints[$schoolNameClean]['total_points'] += $points;
                if ($points > 0) {
                    $schoolPoints[$schoolNameClean]['trophy_count']++;
                    if ($effectiveRank === 1) {
                        $schoolPoints[$schoolNameClean]['gold']++;
                    } elseif ($effectiveRank === 2) {
                        $schoolPoints[$schoolNameClean]['silver']++;
                    } elseif ($effectiveRank === 3) {
                        $schoolPoints[$schoolNameClean]['bronze']++;
                    }
                }
            }
        }

        return collect($schoolPoints)->sort(function (array $a, array $b): int {
            if ($b['total_points'] !== $a['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }
            if ($b['gold'] !== $a['gold']) {
                return $b['gold'] <=> $a['gold'];
            }
            if ($b['silver'] !== $a['silver']) {
                return $b['silver'] <=> $a['silver'];
            }
            if ($b['trophy_count'] !== $a['trophy_count']) {
                return $b['trophy_count'] <=> $a['trophy_count'];
            }

            return $b['bronze'] <=> $a['bronze'];
        })->values()->map(function ($item, $index) {
            $item['overall_rank'] = $index + 1;

            return $item;
        });
    }

    /**
     * Halaman Pengumuman Pemenang & Rekap Juara Resmi (Opsi C — High-Contrast Command Center).
     */
    /**
     * Hitung data resmi pemenang & klasemen Juara Umum per tingkatan (sumber tunggal untuk /lomba & /lomba/pengumuman-juara).
     *
     * @return array{categories: Collection<int, CompetitionCategory>, categoryResults: array<int, array<string, mixed>>, overallStandings: Collection<int, array<string, mixed>>, completedCategoriesCount: int}
     */
    private function buildLevelWinnersData(?CompetitionEvent $event, string $level): array
    {
        $categories = $event
            ? CompetitionCategory::where('competition_event_id', $event->id)
                ->where('level', $level)
                ->where('is_active', true)
                ->orderBy('order_position')
                ->get()
            : collect();

        $categoryResults = [];
        $schoolPoints = [];
        $completedCategoriesCount = 0;

        foreach ($categories as $cat) {
            $topScores = $cat->getWinners()->take(5)->values();

            if ($topScores->isNotEmpty()) {
                $completedCategoriesCount++;
            }

            $rows = [];
            foreach ($topScores as $score) {
                $effectiveRank = (int) ($score->official_rank ?? $score->rank ?? 0);
                if ($effectiveRank < 1 || $effectiveRank > 5) {
                    continue;
                }

                $schoolNameRaw = $score->team?->registration?->school_name ?? $score->team?->team_name ?? '-';
                $schoolNameClean = trim((string) preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $schoolNameRaw));
                $teamName = $score->team?->team_name ?? $schoolNameClean;
                $orderNumber = $score->team?->order_number ?: '-';
                $points = $cat->getPointsForRank($effectiveRank);

                $rows[] = [
                    'rank' => $effectiveRank,
                    'award_label' => match ($effectiveRank) {
                        1 => 'Juara 1',
                        2 => 'Juara 2',
                        3 => 'Juara 3',
                        4 => 'Harapan 1',
                        5 => 'Harapan 2',
                        default => "Peringkat {$effectiveRank}",
                    },
                    'school_name' => $schoolNameClean,
                    'team_name' => $teamName,
                    'order_number' => $orderNumber,
                    'final_score' => $score->final_score,
                    'points' => $points,
                    'round_name' => $score->round_name,
                ];

                if (! isset($schoolPoints[$schoolNameClean])) {
                    $schoolPoints[$schoolNameClean] = [
                        'school_name' => $schoolNameClean,
                        'total_points' => 0,
                        'gold' => 0,
                        'silver' => 0,
                        'bronze' => 0,
                        'harapan' => 0,
                        'trophy_count' => 0,
                        'trophies' => [],
                    ];
                }

                $schoolPoints[$schoolNameClean]['total_points'] += $points;
                if ($points > 0) {
                    $schoolPoints[$schoolNameClean]['trophy_count']++;
                    if ($effectiveRank === 1) {
                        $schoolPoints[$schoolNameClean]['gold']++;
                    } elseif ($effectiveRank === 2) {
                        $schoolPoints[$schoolNameClean]['silver']++;
                    } elseif ($effectiveRank === 3) {
                        $schoolPoints[$schoolNameClean]['bronze']++;
                    } else {
                        $schoolPoints[$schoolNameClean]['harapan']++;
                    }
                }

                $catDisplay = $cat->name.($cat->gender_category && $cat->gender_category !== 'Umum' ? " ({$cat->gender_category})" : '');
                $schoolPoints[$schoolNameClean]['trophies'][] = [
                    'category' => $catDisplay,
                    'rank' => $effectiveRank,
                    'points' => $points,
                ];
            }

            $categoryResults[] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'code' => $cat->code,
                'gender' => $cat->gender_category ?: 'Umum',
                'is_lct' => $cat->isMultiStageLct(),
                'point_label' => $cat->getPointsForRank(1).' / '.$cat->getPointsForRank(2).' / '.$cat->getPointsForRank(3).' Poin',
                'winners' => $rows,
            ];
        }

        $overallStandings = collect($schoolPoints)
            ->sort(function (array $a, array $b): int {
                if ($b['total_points'] !== $a['total_points']) {
                    return $b['total_points'] <=> $a['total_points'];
                }
                if ($b['gold'] !== $a['gold']) {
                    return $b['gold'] <=> $a['gold'];
                }
                if ($b['silver'] !== $a['silver']) {
                    return $b['silver'] <=> $a['silver'];
                }
                if ($b['trophy_count'] !== $a['trophy_count']) {
                    return $b['trophy_count'] <=> $a['trophy_count'];
                }

                return $b['bronze'] <=> $a['bronze'];
            })
            ->values()
            ->map(function (array $item, int $index): array {
                $item['overall_rank'] = $index + 1;

                return $item;
            });

        return [
            'categories' => $categories,
            'categoryResults' => $categoryResults,
            'overallStandings' => $overallStandings,
            'completedCategoriesCount' => $completedCategoriesCount,
        ];
    }

    public function winnersAnnouncement(Request $request)
    {
        $event = CompetitionEvent::where('is_active', true)->first() ?: CompetitionEvent::latest('id')->first();

        $requestedLevel = ucfirst(strtolower((string) $request->query('level', 'Madya')));
        $level = in_array($requestedLevel, ['Mula', 'Madya', 'Wira'], true) ? $requestedLevel : 'Madya';

        $data = $this->buildLevelWinnersData($event, $level);
        $categories = $data['categories'];
        $categoryResults = $data['categoryResults'];
        $overallStandings = $data['overallStandings'];
        $completedCategoriesCount = $data['completedCategoriesCount'];

        $podium = [
            1 => $overallStandings->get(0),
            2 => $overallStandings->get(1),
            3 => $overallStandings->get(2),
        ];

        $totalCategoriesCount = $categories->count();

        return view('pages.lomba.winners', compact(
            'event',
            'level',
            'categoryResults',
            'overallStandings',
            'podium',
            'completedCategoriesCount',
            'totalCategoriesCount'
        ));
    }
}

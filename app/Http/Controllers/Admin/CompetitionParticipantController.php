<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionCategory;
use App\Models\CompetitionEvent;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionRegistration;
use App\Services\CompetitionSpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompetitionParticipantController extends Controller
{
    public function index(Request $request)
    {
        // Resolve Event
        $allEvents = CompetitionEvent::orderByDesc('id')->get();
        $selectedEventId = $request->query('event_id');
        if ($selectedEventId) {
            $event = CompetitionEvent::find($selectedEventId) ?: CompetitionEvent::where('is_active', true)->first();
        } else {
            $event = CompetitionEvent::where('is_active', true)->first() ?: $allEvents->first();
        }

        $level = $request->query('level');
        $categoryId = $request->query('category_id');
        $gender = $request->query('gender');
        $search = trim($request->query('q', ''));

        // Query all categories for filter options
        $categoriesQuery = CompetitionCategory::orderBy('order_position');
        if ($event) {
            $categoriesQuery->where(function ($q) use ($event) {
                $q->where('competition_event_id', $event->id)
                    ->orWhereNull('competition_event_id');
            });
        }
        if ($level && in_array($level, ['Mula', 'Madya', 'Wira'])) {
            $categoriesQuery->where('level', $level);
        }
        $categories = $categoriesQuery->get();

        // Main participant teams query (verified only)
        $teamsQuery = CompetitionParticipantTeam::where('is_active', true)
            ->where(function ($q) use ($event) {
                $q->whereHas('registration', function ($rq) use ($event) {
                    $rq->where('status', 'verified');
                    if ($event) {
                        $rq->where('competition_event_id', $event->id);
                    }
                });
                if ($event) {
                    $q->orWhere(function ($sq) use ($event) {
                        $sq->whereNull('competition_registration_id')
                            ->whereHas('category', fn ($cq) => $cq->where('competition_event_id', $event->id));
                    });
                } else {
                    $q->orWhereNull('competition_registration_id');
                }
            })
            ->with(['registration', 'category', 'scores']);

        // Filter by Level
        if ($level && in_array($level, ['Mula', 'Madya', 'Wira'])) {
            $teamsQuery->whereHas('category', function ($q) use ($level) {
                $q->where('level', $level);
            });
        }

        // Filter by specific Category ID
        if ($categoryId) {
            $teamsQuery->where('competition_category_id', $categoryId);
        }

        // Filter by Gender Category (Putra / Putri / Umum)
        if ($gender && in_array($gender, ['Putra', 'Putri', 'Umum', 'Campuran'])) {
            $teamsQuery->whereHas('category', function ($q) use ($gender) {
                $q->where('gender_category', $gender);
            });
        }

        // Search by keyword
        if ($search) {
            $teamsQuery->where(function ($q) use ($search) {
                $q->where('team_name', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhere('team_label', 'like', "%{$search}%")
                    ->orWhereHas('registration', function ($rq) use ($search) {
                        $rq->where('school_name', 'like', "%{$search}%")
                            ->orWhere('registration_code', 'like', "%{$search}%")
                            ->orWhere('advisor_name', 'like', "%{$search}%");
                    });
            });
        }

        // Order by category order, gender, order_number, team_name
        $teams = $teamsQuery->get()->sortBy(function ($team) {
            $catPos = $team->category ? str_pad($team->category->order_position, 3, '0', STR_PAD_LEFT) : '999';
            $genderOrder = $team->category && $team->category->gender_category === 'Putra' ? '1' : ($team->category && $team->category->gender_category === 'Putri' ? '2' : '3');
            $orderNum = $team->order_number ?: 'ZZZZ';

            return "{$catPos}-{$genderOrder}-{$orderNum}-{$team->team_name}";
        });

        // 1. Hitung Seluruh Juara per Cabang Lomba (Juara 1 s/d Juara Harapan 3)
        $allEventCategories = CompetitionCategory::where(function ($q) use ($event) {
            if ($event) {
                $q->where('competition_event_id', $event->id)->orWhereNull('competition_event_id');
            }
        })
            ->where('is_active', true)
            ->orderBy('order_position')
            ->get();

        $categoryWinners = [];
        $teamAwards = []; // Keyed by team_id
        foreach ($allEventCategories as $catItem) {
            $catWins = $catItem->getWinners();
            $categoryWinners[$catItem->id] = $catWins;
            foreach ($catWins as $cw) {
                if ($cw->competition_participant_team_id) {
                    $teamAwards[$cw->competition_participant_team_id] = [
                        'rank' => $cw->official_rank ?? $cw->rank,
                        'award_title' => $cw->award_title ?? ('Juara '.($cw->official_rank ?? $cw->rank)),
                        'category_name' => $catItem->name,
                        'category_code' => $catItem->code,
                        'category_level' => $catItem->level,
                        'final_score' => $cw->final_score,
                        'time_recorded' => $cw->time_recorded,
                        'score_details' => is_array($cw->score_details) ? $cw->score_details : (json_decode($cw->score_details ?? '', true) ?: []),
                    ];
                }
            }
        }

        // 2. Hitung Klasemen Juara Umum untuk 3 Tingkatan PMR (Wira, Madya, Mula)
        $standingsByLevel = [
            'Wira' => [],
            'Madya' => [],
            'Mula' => [],
        ];

        foreach (['Wira', 'Madya', 'Mula'] as $lvl) {
            $lvlCats = $allEventCategories->where('level', $lvl);
            $matrix = [];

            foreach ($lvlCats as $c) {
                $wins = $categoryWinners[$c->id] ?? collect();
                foreach ($wins as $w) {
                    $rawSchool = $w->team?->registration?->school_name ?? $w->team?->team_name;
                    $cleanSchool = preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $rawSchool);
                    $effectiveRank = $w->official_rank ?? $w->rank;
                    $points = $c->getPointsForRank($effectiveRank);

                    if (! isset($matrix[$cleanSchool])) {
                        $matrix[$cleanSchool] = [
                            'school_name' => $cleanSchool,
                            'total_points' => 0,
                            'gold_count' => 0,
                            'silver_count' => 0,
                            'bronze_count' => 0,
                            'trophy_count' => 0,
                            'trophies' => [],
                        ];
                    }

                    if ($points > 0) {
                        $matrix[$cleanSchool]['trophy_count']++;
                        if ($effectiveRank == 1) {
                            $matrix[$cleanSchool]['gold_count']++;
                        } elseif ($effectiveRank == 2) {
                            $matrix[$cleanSchool]['silver_count']++;
                        } elseif ($effectiveRank == 3) {
                            $matrix[$cleanSchool]['bronze_count']++;
                        }
                    }

                    $matrix[$cleanSchool]['total_points'] += $points;
                    $matrix[$cleanSchool]['trophies'][] = [
                        'category' => $c->name,
                        'code' => $c->code,
                        'rank' => $effectiveRank,
                        'award' => $w->award_title ?? "Juara {$effectiveRank}",
                        'score' => $w->final_score,
                        'team_name' => $w->team?->team_name,
                    ];
                }
            }

            uasort($matrix, function ($a, $b) {
                if ($a['total_points'] != $b['total_points']) {
                    return $b['total_points'] <=> $a['total_points'];
                }
                if ($a['gold_count'] != $b['gold_count']) {
                    return $b['gold_count'] <=> $a['gold_count'];
                }
                if ($a['silver_count'] != $b['silver_count']) {
                    return $b['silver_count'] <=> $a['silver_count'];
                }
                if ($a['trophy_count'] != $b['trophy_count']) {
                    return $b['trophy_count'] <=> $a['trophy_count'];
                }

                return $b['bronze_count'] <=> $a['bronze_count'];
            });

            $standingsByLevel[$lvl] = array_values($matrix);
        }

        // 3. Rekap Portofolio Lengkap per Kontingen Sekolah (Lomba yg diikuti, peserta & riwayat nilai)
        $schoolRegistrations = CompetitionRegistration::where(function ($q) use ($event) {
            if ($event) {
                $q->where('competition_event_id', $event->id);
            }
        })
            ->where('status', 'verified')
            ->with(['teams.category', 'teams.scores'])
            ->orderBy('school_name')
            ->get();

        $schoolPortfolios = [];
        foreach ($schoolRegistrations as $sreg) {
            $cleanSchool = preg_replace('/\s*\([A-Za-z0-9\s]+\)$/', '', $sreg->school_name);
            if (! isset($schoolPortfolios[$cleanSchool])) {
                $schoolPortfolios[$cleanSchool] = [
                    'school_name' => $sreg->school_name,
                    'clean_name' => $cleanSchool,
                    'registration_id' => $sreg->id,
                    'registration_code' => $sreg->registration_code,
                    'level' => $sreg->level,
                    'advisor_name' => $sreg->advisor_name,
                    'advisor_phone' => $sreg->advisor_phone,
                    'categories' => collect(),
                    'teams' => collect(),
                    'total_points' => 0,
                    'awards' => collect(),
                ];
            }

            foreach ($sreg->teams as $tm) {
                if (! $tm->is_active) {
                    continue;
                }
                $tmCat = $tm->category;
                if ($tmCat && ! $schoolPortfolios[$cleanSchool]['categories']->contains('id', $tmCat->id)) {
                    $schoolPortfolios[$cleanSchool]['categories']->push($tmCat);
                }

                $aw = $teamAwards[$tm->id] ?? null;
                if ($aw) {
                    $schoolPortfolios[$cleanSchool]['awards']->push(array_merge($aw, [
                        'team_name' => $tm->team_name,
                        'team_label' => $tm->team_label,
                    ]));
                    if ($tmCat) {
                        $schoolPortfolios[$cleanSchool]['total_points'] += $tmCat->getPointsForRank($aw['rank']);
                    }
                }

                $schoolPortfolios[$cleanSchool]['teams']->push($tm);
            }
        }

        // Summary counts
        $allVerifiedTeams = CompetitionParticipantTeam::where('is_active', true)
            ->where(function ($q) use ($event) {
                $q->whereHas('registration', function ($rq) use ($event) {
                    $rq->where('status', 'verified');
                    if ($event) {
                        $rq->where('competition_event_id', $event->id);
                    }
                });
                if ($event) {
                    $q->orWhere(function ($sq) use ($event) {
                        $sq->whereNull('competition_registration_id')
                            ->whereHas('category', fn ($cq) => $cq->where('competition_event_id', $event->id));
                    });
                } else {
                    $q->orWhereNull('competition_registration_id');
                }
            })
            ->with('category')
            ->get();

        $schoolsCountQuery = CompetitionRegistration::where('status', 'verified');
        if ($event) {
            $schoolsCountQuery->where('competition_event_id', $event->id);
        }

        $stats = [
            'total_teams' => $allVerifiedTeams->count(),
            'putra_teams' => $allVerifiedTeams->filter(fn ($t) => $t->category?->gender_category === 'Putra')->count(),
            'putri_teams' => $allVerifiedTeams->filter(fn ($t) => $t->category?->gender_category === 'Putri')->count(),
            'umum_teams' => $allVerifiedTeams->filter(fn ($t) => in_array($t->category?->gender_category, ['Umum', 'Campuran']))->count(),
            'mula_teams' => $allVerifiedTeams->filter(fn ($t) => $t->category?->level === 'Mula')->count(),
            'madya_teams' => $allVerifiedTeams->filter(fn ($t) => $t->category?->level === 'Madya')->count(),
            'wira_teams' => $allVerifiedTeams->filter(fn ($t) => $t->category?->level === 'Wira')->count(),
            'total_schools' => $schoolsCountQuery->count(),
        ];

        $overQuotaOnly = $request->boolean('over_quota');
        $overQuotaTeams = $teams->filter(fn ($t) => $t->isOverMemberQuota())->values();
        $overQuotaTeamsCount = $overQuotaTeams->count();
        $overQuotaBySchool = $overQuotaTeams->groupBy(fn ($t) => $t->competition_registration_id ?: 0);

        if ($overQuotaOnly) {
            $teams = $overQuotaTeams;
        }

        // Audit komprehensif seluruh tingkat (Mula, Madya, Wira) independen dari filter halaman
        $allAuditTeams = CompetitionParticipantTeam::where(function ($q) {
            $q->where('is_active', true)->orWhereNull('is_active');
        })
            ->where(function ($q) use ($event) {
                $q->whereHas('registration', function ($rq) use ($event) {
                    $rq->where('status', '!=', 'rejected');
                    if ($event) {
                        $rq->where('competition_event_id', $event->id);
                    }
                });
            })
            ->with(['registration', 'category'])
            ->get()
            ->sortBy(function ($t) {
                $school = strtolower($t->registration?->school_name ?? 'zzz');
                $catPos = $t->category ? str_pad((string) $t->category->order_position, 3, '0', STR_PAD_LEFT) : '999';

                return "{$school}-{$catPos}-{$t->team_label}";
            });

        $auditDataByLevel = [];
        $globalOverQuotaCount = 0;

        foreach (['Mula', 'Madya', 'Wira'] as $lvlKey) {
            $lvlTeams = $allAuditTeams->filter(fn ($t) => ($t->category?->level ?? $t->registration?->level) === $lvlKey)->values();
            $rows = [];
            $compliantCount = 0;
            $overCount = 0;
            $underCount = 0;
            $schoolIds = [];
            $overSchoolIds = [];

            foreach ($lvlTeams as $t) {
                $reg = $t->registration;
                $cat = $t->category;
                $mCount = $t->members_count;
                $reqCount = $t->required_members_count;

                if ($mCount > $reqCount) {
                    $status = 'over';
                    $overCount++;
                    $globalOverQuotaCount++;
                    if ($reg) {
                        $overSchoolIds[$reg->id] = true;
                    }
                } elseif ($mCount === $reqCount) {
                    $status = 'ok';
                    $compliantCount++;
                } else {
                    $status = 'under';
                    $underCount++;
                }

                if ($reg) {
                    $schoolIds[$reg->id] = true;
                }

                $rawMembers = is_array($t->members_list) ? $t->members_list : (is_string($t->members_list) ? (json_decode($t->members_list, true) ?: []) : []);
                $memberNames = collect($rawMembers)
                    ->map(fn ($m) => is_array($m) ? trim((string) ($m['name'] ?? ($m['nama'] ?? ''))) : trim((string) $m))
                    ->filter()
                    ->values()
                    ->implode(', ');

                $phoneRaw = preg_replace('/[^0-9]/', '', (string) ($reg?->advisor_phone ?? ''));
                $phoneWa = str_starts_with($phoneRaw, '0') ? '62'.substr($phoneRaw, 1) : $phoneRaw;
                $regCode = $reg?->registration_code ?? '-';
                $schoolName = $reg?->school_name ?? 'Kontingen';
                $catName = $cat?->name ?? 'Cabang Lomba';
                $genderCat = $cat?->gender_category ?? 'Umum';
                $teamLbl = $t->team_label ?: $t->team_name;

                $waMsg = $status === 'over'
                    ? "Assalamu'alaikum Pembina {$schoolName} ({$regCode}). Berdasarkan hasil audit panitia, regu {$catName} ({$genderCat}) - {$teamLbl} tercatat {$mCount} anggota (melebihi kuota wajib {$reqCount} orang/regu). Mohon segera sesuaikan/input ulang anggota regu melalui: ".route('lomba.status', ['code' => $regCode])
                    : "Assalamu'alaikum Pembina {$schoolName} ({$regCode}). Mohon melengkapi data anggota regu {$catName} ({$genderCat}) - {$teamLbl} (wajib tepat {$reqCount} orang/regu, saat ini {$mCount} orang) melalui: ".route('lomba.status', ['code' => $regCode]);

                $rows[] = [
                    'team_id' => $t->id,
                    'registration_id' => $reg?->id,
                    'registration_code' => $regCode,
                    'school_name' => $schoolName,
                    'advisor_name' => $reg?->advisor_name ?: '-',
                    'category_name' => $catName,
                    'gender_category' => $genderCat,
                    'team_label' => $teamLbl,
                    'team_name' => $t->team_name,
                    'order_number' => $t->order_number ?: '-',
                    'members_count' => $mCount,
                    'required_count' => $reqCount,
                    'diff' => $mCount - $reqCount,
                    'members_names' => $memberNames,
                    'status' => $status,
                    'detail_url' => $reg ? route('admin.competition-registrations.show', $reg->id) : '#',
                    'wa_url' => $phoneWa !== '' ? 'https://wa.me/'.$phoneWa.'?text='.rawurlencode($waMsg) : null,
                ];
            }

            // Urutkan: Melebihi Kuota paling atas, lalu Kurang/Kosong, lalu Sesuai Kuota
            usort($rows, function ($a, $b) {
                $prio = ['over' => 1, 'under' => 2, 'ok' => 3];
                $pa = $prio[$a['status']] ?? 9;
                $pb = $prio[$b['status']] ?? 9;
                if ($pa !== $pb) {
                    return $pa <=> $pb;
                }

                return strcmp($a['school_name'], $b['school_name']);
            });

            $auditDataByLevel[$lvlKey] = [
                'level' => $lvlKey,
                'total_teams' => count($rows),
                'schools_count' => count($schoolIds),
                'compliant_count' => $compliantCount,
                'over_count' => $overCount,
                'under_count' => $underCount,
                'over_schools_count' => count($overSchoolIds),
                'rows' => $rows,
            ];
        }

        // Group teams by Category for clean accordion/table display
        $teamsByCategory = $teams->groupBy('competition_category_id');

        return view('admin.competition.participants.index', compact(
            'event',
            'allEvents',
            'level',
            'categoryId',
            'gender',
            'search',
            'categories',
            'teams',
            'teamsByCategory',
            'stats',
            'standingsByLevel',
            'categoryWinners',
            'teamAwards',
            'schoolPortfolios',
            'allEventCategories',
            'overQuotaTeamsCount',
            'overQuotaOnly',
            'overQuotaBySchool',
            'auditDataByLevel',
            'globalOverQuotaCount'
        ));
    }

    public function update(Request $request, CompetitionParticipantTeam $team)
    {
        $validated = $request->validate([
            'order_number' => 'nullable|string|max:20',
            'team_name' => 'required|string|max:150',
            'team_label' => 'nullable|string|max:50',
            'members_list' => 'nullable|array',
            'members_raw' => 'nullable|string',
        ]);

        $orderNumber = $validated['order_number'] ? trim($validated['order_number']) : null;
        if ($orderNumber) {
            // Normalisasi otomatis format A-001 jika polanya huruf dan angka
            if (preg_match('/^([a-z])[-]?(\d+)$/i', $orderNumber, $m)) {
                $orderNumber = strtoupper($m[1]).'-'.sprintf('%03d', intval($m[2]));
            }

            // Validasi keunikan no. urut peserta di cabang lomba yang sama
            $duplicate = CompetitionParticipantTeam::where('competition_category_id', $team->competition_category_id)
                ->where('id', '!=', $team->id)
                ->where('order_number', $orderNumber)
                ->first();

            if ($duplicate) {
                $usedBy = $duplicate->registration?->school_name ?: $duplicate->team_name;

                return redirect()->back()
                    ->withInput()
                    ->with('error', "No. Urut Peserta '{$orderNumber}' sudah digunakan oleh regu {$duplicate->team_name} ({$usedBy}) pada cabang lomba ini!");
            }
        }

        $members = [];
        if ($request->filled('members_raw')) {
            $lines = explode("\n", str_replace("\r", '', $request->input('members_raw')));
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed) {
                    $members[] = ['name' => $trimmed];
                }
            }
        } elseif ($request->has('members_list')) {
            $members = $request->input('members_list');
        }

        $team->update([
            'order_number' => $orderNumber,
            'team_name' => $validated['team_name'],
            'team_label' => $validated['team_label'] ?? null,
            'members_list' => $members,
        ]);

        return redirect()->back()->with('success', "Data peserta/regu {$team->team_name} berhasil diperbarui!");
    }

    /**
     * Hapus daftar anggota/peserta regu (members_list & members_file) agar bisa diisi ulang.
     */
    public function clearMembers(CompetitionParticipantTeam $team)
    {
        $teamName = $team->team_name;

        // Hapus berkas Excel peserta jika ada di storage
        if ($team->members_file && Storage::disk('public')->exists($team->members_file)) {
            Storage::disk('public')->delete($team->members_file);
        }

        $team->update([
            'members_list' => null,
            'members_file' => null,
            'needs_member_reinput' => true,
        ]);

        return redirect()->back()->with('success', "Daftar anggota peserta regu {$teamName} berhasil dihapus. Silakan input ulang data peserta.");
    }

    /**
     * Audit & reset otomatis seluruh regu (atau regu terpilih) yang jumlah anggotanya melebihi kuota cabang,
     * lalu menandai needs_member_reinput = true agar sekolah wajib menginput ulang sesuai kuota.
     */
    public function resetOverQuotaMembers(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'nullable|integer|exists:competition_events,id',
            'level' => 'nullable|in:Mula,Madya,Wira',
            'team_ids' => 'nullable|array',
            'team_ids.*' => 'integer|exists:competition_participant_teams,id',
        ]);

        $query = CompetitionParticipantTeam::with(['registration', 'category'])
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->whereHas('registration', fn ($rq) => $rq->where('status', '!=', 'rejected'));

        if (! empty($validated['team_ids'])) {
            $query->whereIn('id', $validated['team_ids']);
        } else {
            if (! empty($validated['event_id'])) {
                $eventId = (int) $validated['event_id'];
                $query->whereHas('registration', fn ($rq) => $rq->where('competition_event_id', $eventId));
            }
            if (! empty($validated['level'])) {
                $lvl = $validated['level'];
                $query->whereHas('category', fn ($cq) => $cq->where('level', $lvl));
            }
        }

        $overQuotaTeams = $query->get()->filter(fn ($t) => $t->isOverMemberQuota());

        if ($overQuotaTeams->isEmpty()) {
            return redirect()->back()->with('info', 'Audit selesai: Tidak ditemukan regu yang jumlah anggotanya melebihi kuota cabang.');
        }

        $resetCount = 0;
        $affectedSchools = [];

        foreach ($overQuotaTeams as $team) {
            if ($team->members_file && Storage::disk('public')->exists($team->members_file)) {
                Storage::disk('public')->delete($team->members_file);
            }

            $team->update([
                'members_list' => null,
                'members_file' => null,
                'needs_member_reinput' => true,
            ]);

            $resetCount++;
            if ($team->registration?->school_name) {
                $affectedSchools[$team->registration->id] = $team->registration->school_name;
            }
        }

        $schoolCount = count($affectedSchools);
        $levelLabel = ! empty($validated['level']) ? " tingkat PMR {$validated['level']}" : '';

        return redirect()->back()->with(
            'success',
            "Audit & Reset berhasil! Sebanyak {$resetCount} regu{$levelLabel} dari {$schoolCount} sekolah yang melebihi kuota anggota telah dikosongkan dan ditandai WAJIB INPUT ULANG sesuai kuota masing-masing cabang."
        );
    }

    /**
     * Export tabel hasil audit kuota anggota per regu ke file CSV/Excel (per tingkat atau semua).
     */
    public function exportAuditExcel(Request $request)
    {
        $eventId = $request->query('event_id');
        $level = $request->query('level');

        $event = $eventId
            ? CompetitionEvent::find($eventId)
            : (CompetitionEvent::where('is_active', true)->first() ?: CompetitionEvent::latest()->first());

        $query = CompetitionParticipantTeam::with(['registration', 'category'])
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->whereHas('registration', function ($rq) use ($event) {
                $rq->where('status', '!=', 'rejected');
                if ($event) {
                    $rq->where('competition_event_id', $event->id);
                }
            });

        if ($level && in_array($level, ['Mula', 'Madya', 'Wira'], true)) {
            $query->whereHas('category', fn ($cq) => $cq->where('level', $level));
        }

        $teams = $query->get()->sortBy(fn ($t) => ($t->category?->level ?? '').'-'.strtolower($t->registration?->school_name ?? ''));

        $filename = 'Audit_Kuota_Anggota_'.($level ?: 'Semua_Tingkat').'_'.date('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($teams) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar terbuka rapi di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No', 'Tingkat', 'Kode Registrasi', 'Nama Sekolah', 'Pembina',
                'Cabang Lomba', 'Gender', 'Label Regu', 'No. Urut',
                'Jumlah Terisi', 'Kuota Wajib', 'Status Audit', 'Daftar Anggota',
            ]);

            $no = 1;
            foreach ($teams as $t) {
                $mCount = $t->members_count;
                $req = $t->required_members_count;
                $status = $mCount > $req
                    ? 'MELEBIHI KUOTA (+'.($mCount - $req).')'
                    : ($mCount === $req ? 'SESUAI KUOTA' : 'KURANG / BELUM DIISI');

                $rawMembers = is_array($t->members_list) ? $t->members_list : [];
                $names = collect($rawMembers)
                    ->map(fn ($m) => is_array($m) ? trim((string) ($m['name'] ?? ($m['nama'] ?? ''))) : trim((string) $m))
                    ->filter()
                    ->implode('; ');

                fputcsv($out, [
                    $no++,
                    $t->category?->level ?? $t->registration?->level ?? '-',
                    $t->registration?->registration_code ?? '-',
                    $t->registration?->school_name ?? '-',
                    $t->registration?->advisor_name ?? '-',
                    $t->category?->name ?? '-',
                    $t->category?->gender_category ?? '-',
                    $t->team_label ?: $t->team_name,
                    $t->order_number ?: '-',
                    $mCount,
                    $req,
                    $status,
                    $names,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function bulkUpdateOrders(Request $request)
    {
        $validated = $request->validate([
            'orders' => 'required|array',
            'orders.*' => 'nullable|string|max:20',
        ]);

        $teamsToUpdate = CompetitionParticipantTeam::whereIn('id', array_keys($validated['orders']))->get()->keyBy('id');
        $categorizedOrders = [];

        // Validasi anti-duplikasi nomor urut per cabang lomba
        foreach ($validated['orders'] as $teamId => $rawOrder) {
            $orderNum = trim((string) $rawOrder);
            if ($orderNum === '') {
                continue;
            }

            if (preg_match('/^([a-z])[-]?(\d+)$/i', $orderNum, $m)) {
                $orderNum = strtoupper($m[1]).'-'.sprintf('%03d', intval($m[2]));
            }

            $team = $teamsToUpdate->get($teamId);
            if (! $team) {
                continue;
            }

            $catId = $team->competition_category_id;
            if (isset($categorizedOrders[$catId][$orderNum])) {
                return redirect()->back()->with('error', "Terdapat nomor urut kembar '{$orderNum}' pada cabang lomba yang sama. Setiap regu harus memiliki nomor urut yang berbeda!");
            }

            // Cek juga terhadap database untuk tim yang tidak ikut di-submit saat ini
            $dbDuplicate = CompetitionParticipantTeam::where('competition_category_id', $catId)
                ->whereNotIn('id', array_keys($validated['orders']))
                ->where('order_number', $orderNum)
                ->first();

            if ($dbDuplicate) {
                $usedBy = $dbDuplicate->registration?->school_name ?: $dbDuplicate->team_name;

                return redirect()->back()->with('error', "No. Urut Peserta '{$orderNum}' sudah digunakan oleh regu {$dbDuplicate->team_name} ({$usedBy}) pada cabang lomba ini!");
            }

            $categorizedOrders[$catId][$orderNum] = $teamId;
        }

        $count = 0;
        foreach ($validated['orders'] as $teamId => $rawOrder) {
            $team = $teamsToUpdate->get($teamId);
            if ($team) {
                $orderNum = trim((string) $rawOrder);
                if ($orderNum !== '') {
                    if (preg_match('/^([a-z])[-]?(\d+)$/i', $orderNum, $m)) {
                        $orderNum = strtoupper($m[1]).'-'.sprintf('%03d', intval($m[2]));
                    }
                    $team->update(['order_number' => $orderNum]);
                } else {
                    $team->update(['order_number' => null]);
                }
                $count++;
            }
        }

        return redirect()->back()->with('success', "No. Urut Peserta untuk {$count} regu berhasil diperbarui!");
    }

    public function autoAssignOrders(Request $request)
    {
        $categoryId = $request->input('category_id');
        $level = $request->input('level');
        $shuffle = (bool) $request->input('shuffle', false);

        $query = CompetitionParticipantTeam::where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('registration', function ($rq) {
                    $rq->where('status', 'verified');
                })->orWhereNull('competition_registration_id');
            });

        if ($categoryId) {
            $query->where('competition_category_id', $categoryId);
        } elseif ($level) {
            $query->whereHas('category', function ($q) use ($level) {
                $q->where('level', $level);
            });
        }

        $teamsByCategory = $query->with(['category', 'registration'])
            ->get()
            ->sort(function (CompetitionParticipantTeam $a, CompetitionParticipantTeam $b): int {
                $timeA = $a->registration?->created_at?->timestamp ?? $a->created_at?->timestamp ?? 0;
                $timeB = $b->registration?->created_at?->timestamp ?? $b->created_at?->timestamp ?? 0;
                if ($timeA !== $timeB) {
                    return $timeA <=> $timeB;
                }

                return (int) $a->id <=> (int) $b->id;
            })
            ->groupBy('competition_category_id');

        $totalAssigned = 0;
        foreach ($teamsByCategory as $catId => $teamsList) {
            // Kelompokkan regu berdasarkan pendaftaran sekolah (urutan waktu daftar tetap terjaga)
            $teamsByRegistration = $teamsList->groupBy(function ($t) {
                return $t->competition_registration_id ? 'reg_'.$t->competition_registration_id : 'ots_'.$t->id;
            });

            // Bagi menjadi slot regu: Slot 0 (Regu A), Slot 1 (Regu B), Slot 2 (Regu C)
            $slots = [];
            foreach ($teamsByRegistration as $regTeams) {
                foreach ($regTeams->values() as $idx => $team) {
                    $slotIdx = $idx;
                    if ($team->team_label && preg_match('/\b(?:regu\s+)?([B-Z])\b/i', $team->team_label, $m)) {
                        $slotIdx = ord(strtoupper($m[1])) - 65;
                    }
                    $slots[$slotIdx][] = $team;
                }
            }

            // Tetapkan nomor urut per slot: Regu A (A-001, A-002...), Regu B (B-001, B-002...), dst
            ksort($slots);
            foreach ($slots as $slotIdx => $teamsInSlot) {
                $prefix = chr(65 + $slotIdx);

                // Jika mode undian / acak aktif
                if ($shuffle) {
                    shuffle($teamsInSlot);
                }

                $num = 1;
                foreach ($teamsInSlot as $team) {
                    $formattedNum = sprintf('%s-%03d', $prefix, $num);
                    $team->update(['order_number' => $formattedNum]);
                    $num++;
                    $totalAssigned++;
                }
            }
        }

        $modeText = $shuffle ? 'Undian TM (Acak)' : 'Sesuai Tanggal & Waktu Pendaftaran';

        return redirect()->back()->with('success', "No. Urut Peserta skema {$modeText} (Regu A: A-001.. Regu B: B-001..) berhasil di-generate secara otomatis untuk {$totalAssigned} regu peserta!");
    }

    /**
     * Berikan nomor urut otomatis (berdasarkan urutan pendaftaran) pada regu yang belum memiliki order_number saat pendaftaran diverifikasi.
     */
    public static function assignOrderNumbersForRegistration(CompetitionRegistration $registration): void
    {
        $teams = $registration->teams()
            ->where('is_active', true)
            ->orderBy('competition_category_id')
            ->orderBy('id')
            ->get()
            ->groupBy('competition_category_id');

        foreach ($teams as $categoryId => $regCategoryTeams) {
            foreach ($regCategoryTeams->values() as $idx => $team) {
                if (! empty($team->order_number)) {
                    continue;
                }

                $slotIdx = $idx;
                if ($team->team_label && preg_match('/\b(?:regu\s+)?([B-Z])\b/i', $team->team_label, $m)) {
                    $slotIdx = ord(strtoupper($m[1])) - 65;
                }
                $prefix = chr(65 + $slotIdx);

                // Cari nomor terbesar yang sudah dipakai pada prefix & cabang lomba ini
                $existingOrders = CompetitionParticipantTeam::where('competition_category_id', $categoryId)
                    ->where('is_active', true)
                    ->where('order_number', 'like', $prefix.'-%')
                    ->pluck('order_number');

                $maxNum = 0;
                foreach ($existingOrders as $ord) {
                    if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/i', trim((string) $ord), $mNum)) {
                        $maxNum = max($maxNum, (int) $mNum[1]);
                    }
                }

                $nextNum = $maxNum + 1;
                $formattedNum = sprintf('%s-%03d', $prefix, $nextNum);
                while (CompetitionParticipantTeam::where('competition_category_id', $categoryId)->where('order_number', $formattedNum)->exists()) {
                    $nextNum++;
                    $formattedNum = sprintf('%s-%03d', $prefix, $nextNum);
                }

                $team->update(['order_number' => $formattedNum]);
            }
        }
    }

    public function printSheet(Request $request)
    {
        $selectedEventId = $request->query('event_id');
        if ($selectedEventId) {
            $event = CompetitionEvent::find($selectedEventId) ?: CompetitionEvent::where('is_active', true)->first();
        } else {
            $event = CompetitionEvent::where('is_active', true)->first() ?: CompetitionEvent::first();
        }

        $level = $request->query('level');
        $categoryId = $request->query('category_id');
        $gender = $request->query('gender');

        $selectedCategory = $categoryId ? CompetitionCategory::find($categoryId) : null;

        $query = CompetitionParticipantTeam::where('is_active', true)
            ->where(function ($q) use ($event) {
                $q->whereHas('registration', function ($rq) use ($event) {
                    $rq->where('status', 'verified');
                    if ($event) {
                        $rq->where('competition_event_id', $event->id);
                    }
                });
                if ($event) {
                    $q->orWhere(function ($sq) use ($event) {
                        $sq->whereNull('competition_registration_id')
                            ->whereHas('category', fn ($cq) => $cq->where('competition_event_id', $event->id));
                    });
                } else {
                    $q->orWhereNull('competition_registration_id');
                }
            })
            ->with(['registration', 'category']);

        if ($categoryId) {
            $query->where('competition_category_id', $categoryId);
        } elseif ($level) {
            $query->whereHas('category', function ($q) use ($level) {
                $q->where('level', $level);
            });
        }

        if ($gender) {
            $query->whereHas('category', function ($q) use ($gender) {
                $q->where('gender_category', $gender);
            });
        }

        $teams = $query->get()->sortBy(function ($team) {
            $catPos = $team->category ? str_pad($team->category->order_position, 3, '0', STR_PAD_LEFT) : '999';
            $genderOrder = $team->category && $team->category->gender_category === 'Putra' ? '1' : ($team->category && $team->category->gender_category === 'Putri' ? '2' : '3');
            $orderNum = $team->order_number ?: 'ZZZZ';

            return "{$catPos}-{$genderOrder}-{$orderNum}-{$team->team_name}";
        });

        return view('admin.competition.participants.print', compact(
            'event',
            'level',
            'selectedCategory',
            'gender',
            'teams'
        ));
    }

    /**
     * Export data peserta & regu lomba terverifikasi ke MS Excel (.xlsx)
     */
    public function exportExcel(Request $request, CompetitionSpreadsheetService $spreadsheetService): BinaryFileResponse
    {
        // Resolve Event
        $selectedEventId = $request->query('event_id');
        if ($selectedEventId) {
            $event = CompetitionEvent::find($selectedEventId) ?: CompetitionEvent::where('is_active', true)->first();
        } else {
            $event = CompetitionEvent::where('is_active', true)->first() ?: CompetitionEvent::orderByDesc('id')->first();
        }

        $level = $request->query('level');
        $categoryId = $request->query('category_id');
        $gender = $request->query('gender');
        $search = trim($request->query('q', ''));

        $query = CompetitionParticipantTeam::where('is_active', true)
            ->where(function ($q) use ($event) {
                $q->whereHas('registration', function ($rq) use ($event) {
                    $rq->where('status', 'verified');
                    if ($event) {
                        $rq->where('competition_event_id', $event->id);
                    }
                });
                if ($event) {
                    $q->orWhere(function ($sq) use ($event) {
                        $sq->whereNull('competition_registration_id')
                            ->whereHas('category', fn ($cq) => $cq->where('competition_event_id', $event->id));
                    });
                } else {
                    $q->orWhereNull('competition_registration_id');
                }
            })
            ->with(['registration', 'category']);

        // Filter by Level
        if ($level && in_array($level, ['Mula', 'Madya', 'Wira'])) {
            $query->whereHas('category', function ($q) use ($level) {
                $q->where('level', $level);
            });
        }

        // Filter by Category
        if ($categoryId) {
            $query->where('competition_category_id', $categoryId);
        }

        // Filter by Gender
        if ($gender && in_array($gender, ['Putra', 'Putri', 'Umum', 'Campuran'])) {
            $query->whereHas('category', function ($q) use ($gender) {
                $q->where('gender_category', $gender);
            });
        }

        // Search by keyword
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('team_name', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhere('team_label', 'like', "%{$search}%")
                    ->orWhereHas('registration', function ($rq) use ($search) {
                        $rq->where('school_name', 'like', "%{$search}%")
                            ->orWhere('registration_code', 'like', "%{$search}%")
                            ->orWhere('advisor_name', 'like', "%{$search}%");
                    });
            });
        }

        $teams = $query->get()->sortBy(function ($team) {
            $catPos = $team->category ? str_pad($team->category->order_position, 3, '0', STR_PAD_LEFT) : '999';
            $genderOrder = $team->category && $team->category->gender_category === 'Putra' ? '1' : ($team->category && $team->category->gender_category === 'Putri' ? '2' : '3');
            $orderNum = $team->order_number ?: 'ZZZZ';

            return "{$catPos}-{$genderOrder}-{$orderNum}-{$team->team_name}";
        });

        $filePath = $spreadsheetService->exportParticipantTeamsXlsx($teams, $event);

        $suffixParts = [];
        if ($level) {
            $suffixParts[] = $level;
        }
        if ($gender) {
            $suffixParts[] = $gender;
        }
        $suffix = ! empty($suffixParts) ? '_'.implode('_', $suffixParts) : '';
        $filename = 'Data_Peserta_Lomba'.$suffix.'_'.date('Ymd_His').'.xlsx';

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}

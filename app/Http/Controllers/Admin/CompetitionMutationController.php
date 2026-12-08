<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionParticipantTeam;
use App\Models\CompetitionTeamMutation;
use App\Services\CompetitionMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompetitionMutationController extends Controller
{
    public function __construct(public CompetitionMutationService $mutationService) {}

    /**
     * Tampilkan antrean pengajuan pindah cabang, pembatalan regu, dan pelacakan refund.
     */
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = CompetitionTeamMutation::with(['registration.event', 'team', 'fromCategory', 'toCategory'])
            ->latest();

        if ($statusFilter === 'pending') {
            $query->where('status', CompetitionTeamMutation::STATUS_PENDING);
        } elseif ($statusFilter === 'approved') {
            $query->where('status', CompetitionTeamMutation::STATUS_APPROVED);
        } elseif ($statusFilter === 'rejected') {
            $query->where('status', CompetitionTeamMutation::STATUS_REJECTED);
        } elseif ($statusFilter === 'refund_pending') {
            $query->where('status', CompetitionTeamMutation::STATUS_APPROVED)
                ->where('refund_policy', CompetitionTeamMutation::REFUND_POLICY_REFUND)
                ->where('refund_status', CompetitionTeamMutation::REFUND_STATUS_PENDING);
        }

        if ($search !== '') {
            $query->whereHas('registration', function ($q) use ($search) {
                $q->where('school_name', 'like', "%{$search}%")
                    ->orWhere('registration_code', 'like', "%{$search}%");
            });
        }

        $mutations = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => CompetitionTeamMutation::count(),
            'pending' => CompetitionTeamMutation::where('status', CompetitionTeamMutation::STATUS_PENDING)->count(),
            'refund_pending' => CompetitionTeamMutation::where('status', CompetitionTeamMutation::STATUS_APPROVED)
                ->where('refund_policy', CompetitionTeamMutation::REFUND_POLICY_REFUND)
                ->where('refund_status', CompetitionTeamMutation::REFUND_STATUS_PENDING)
                ->count(),
            'approved' => CompetitionTeamMutation::where('status', CompetitionTeamMutation::STATUS_APPROVED)->count(),
            'rejected' => CompetitionTeamMutation::where('status', CompetitionTeamMutation::STATUS_REJECTED)->count(),
        ];

        return view('admin.competition.mutations.index', compact('mutations', 'statusFilter', 'search', 'counts'));
    }

    /**
     * Admin memproses langsung pindah cabang atau pembatalan regu dari halaman detail registrasi.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'team_id' => 'required|integer|exists:competition_participant_teams,id',
            'mutation_type' => 'required|in:switch,cancel',
            'to_category_id' => 'required_if:mutation_type,switch|nullable|integer|exists:competition_categories,id',
            'reason' => 'required|string|max:1000',
            'refund_policy' => 'nullable|in:none,non_refundable,refund',
            'refund_amount' => 'nullable|numeric|min:0',
            'refund_bank_info' => 'nullable|string|max:500',
            'mark_refunded' => 'nullable|boolean',
            'payment_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'refund_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $team = CompetitionParticipantTeam::with(['registration', 'category'])->findOrFail($validated['team_id']);
        $adminName = auth()->user()->name ?? 'Admin';

        $mutation = $this->mutationService->createMutationRequest($team, [
            'mutation_type' => $validated['mutation_type'],
            'to_category_id' => $validated['to_category_id'] ?? null,
            'reason' => $validated['reason'],
            'refund_bank_info' => $validated['refund_bank_info'] ?? null,
            'payment_proof' => $request->file('payment_proof'),
            'requested_by' => 'admin',
        ], true);

        $this->mutationService->approveMutation($mutation, $adminName, [
            'refund_policy' => $validated['refund_policy'] ?? null,
            'refund_amount' => $validated['refund_amount'] ?? null,
            'refund_bank_info' => $validated['refund_bank_info'] ?? null,
            'mark_refunded' => $request->boolean('mark_refunded'),
            'refund_proof' => $request->file('refund_proof'),
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        $msg = $validated['mutation_type'] === CompetitionTeamMutation::TYPE_SWITCH
            ? "Regu {$team->team_name} berhasil dipindahkan cabang lombanya. Daftar peserta & nomor urut lama telah di-reset."
            : "Regu {$team->team_name} berhasil dibatalkan dan slot kuota cabang telah dilepas kembali.";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Setujui pengajuan mutasi (pindah / batal) dari peserta.
     */
    public function approve(Request $request, CompetitionTeamMutation $mutation): RedirectResponse
    {
        $validated = $request->validate([
            'refund_policy' => 'nullable|in:none,non_refundable,refund',
            'refund_amount' => 'nullable|numeric|min:0',
            'refund_bank_info' => 'nullable|string|max:500',
            'mark_refunded' => 'nullable|boolean',
            'refund_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $adminName = auth()->user()->name ?? 'Admin';

        $this->mutationService->approveMutation($mutation, $adminName, [
            'refund_policy' => $validated['refund_policy'] ?? null,
            'refund_amount' => $validated['refund_amount'] ?? null,
            'refund_bank_info' => $validated['refund_bank_info'] ?? null,
            'mark_refunded' => $request->boolean('mark_refunded'),
            'refund_proof' => $request->file('refund_proof'),
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        return redirect()->back()->with('success', "Pengajuan {$mutation->type_label} untuk {$mutation->registration?->school_name} berhasil disetujui!");
    }

    /**
     * Tolak pengajuan mutasi dari peserta.
     */
    public function reject(Request $request, CompetitionTeamMutation $mutation): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        $adminName = auth()->user()->name ?? 'Admin';
        $this->mutationService->rejectMutation($mutation, $adminName, $validated['admin_notes']);

        return redirect()->back()->with('success', "Pengajuan {$mutation->type_label} untuk {$mutation->registration?->school_name} telah ditolak.");
    }

    /**
     * Tandai proses refund sebagai sudah selesai ditransfer beserta bukti transfer.
     */
    public function completeRefund(Request $request, CompetitionTeamMutation $mutation): RedirectResponse
    {
        $validated = $request->validate([
            'refund_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $adminName = auth()->user()->name ?? 'Admin';
        $this->mutationService->completeRefund(
            $mutation,
            $adminName,
            $request->file('refund_proof'),
            $validated['admin_notes'] ?? null
        );

        return redirect()->back()->with('success', 'Status refund sebesar Rp '.number_format((float) $mutation->refund_amount, 0, ',', '.')." untuk {$mutation->registration?->school_name} telah ditandai SELESAI.");
    }
}

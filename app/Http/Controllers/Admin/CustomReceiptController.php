<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompetitionEvent;
use App\Models\CustomReceipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CustomReceiptController extends Controller
{
    /**
     * Pastikan hanya Super User dan Pembina PMR yang dapat mengakses menu ini.
     */
    private function authorizeSuperUserOrPembina(): void
    {
        $user = auth()->user();

        if (! $user || ! method_exists($user, 'canManageCustomReceipts') || ! $user->canManageCustomReceipts()) {
            abort(403, 'Akses Ditolak: Menu Kwitansi Custom hanya dapat diakses oleh Super User dan Pembina PMR.');
        }
    }

    /**
     * Tampilkan halaman pembuat kwitansi custom dan riwayat kwitansi tersimpan.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperUserOrPembina();

        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = CustomReceipt::latest('receipt_date')->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('received_from', 'like', "%{$search}%")
                    ->orWhere('document_title', 'like', "%{$search}%");
            });
        }

        if (in_array($statusFilter, [CustomReceipt::STATUS_VERIFIED, CustomReceipt::STATUS_PENDING], true)) {
            $query->where('status', $statusFilter);
        }

        $receipts = $query->paginate(15)->withQueryString();

        $stats = [
            'total_count' => CustomReceipt::count(),
            'verified_total' => (float) CustomReceipt::where('status', CustomReceipt::STATUS_VERIFIED)->sum('total_amount'),
            'pending_count' => CustomReceipt::where('status', CustomReceipt::STATUS_PENDING)->count(),
        ];

        $nextReceiptNumber = CustomReceipt::generateNextReceiptNumber();
        $activeEventTitle = CompetitionEvent::where('is_active', true)->value('title')
            ?: 'SUA BHAKTI BERKARYA IV TAHUN 2026';
        $defaultHeaderTitle = 'PANITIA '.strtoupper($activeEventTitle);

        return view('admin.custom-receipts.index', compact(
            'receipts',
            'stats',
            'nextReceiptNumber',
            'defaultHeaderTitle',
            'search',
            'statusFilter'
        ));
    }

    /**
     * Simpan kwitansi custom baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSuperUserOrPembina();

        $validated = $this->validateReceipt($request);
        $items = $this->normalizeItems($validated['items']);
        $totalAmount = array_sum(array_column($items, 'amount'));

        $receipt = CustomReceipt::create([
            'receipt_number' => trim($validated['receipt_number']),
            'header_title' => ($validated['header_title'] ?? null) ?: 'PMR WIRA SMAN 1 CIAWI KAB. BOGOR',
            'document_title' => trim($validated['document_title']),
            'received_from' => trim($validated['received_from']),
            'institution_address' => $validated['institution_address'] ?? null,
            'receipt_date' => $validated['receipt_date'],
            'payment_method' => ($validated['payment_method'] ?? null) ?: 'Transfer Bank',
            'status' => $validated['status'],
            'items' => $items,
            'total_amount' => $totalAmount,
            'notes' => $validated['notes'] ?? null,
            'signer_label' => ($validated['signer_label'] ?? null) ?: 'Pembina PMR / Penerima,',
            'signer_name' => ($validated['signer_name'] ?? null) ?: 'PEMBINA PMR SMAN 1 CIAWI',
            'signer_subtitle' => ($validated['signer_subtitle'] ?? null) ?: 'PMR Wira SMAN 1 Ciawi Kab. Bogor',
            'created_by' => auth()->user()->name ?? 'Admin',
        ]);

        return redirect()->route('admin.custom-receipts.index')
            ->with('success', "Kwitansi {$receipt->receipt_number} berhasil diterbitkan!")
            ->with('created_receipt_id', $receipt->id);
    }

    /**
     * Perbarui data kwitansi custom yang sudah tersimpan.
     */
    public function update(Request $request, CustomReceipt $customReceipt): RedirectResponse
    {
        $this->authorizeSuperUserOrPembina();

        $validated = $this->validateReceipt($request, $customReceipt->id);
        $items = $this->normalizeItems($validated['items']);
        $totalAmount = array_sum(array_column($items, 'amount'));

        $customReceipt->update([
            'receipt_number' => trim($validated['receipt_number']),
            'header_title' => ($validated['header_title'] ?? null) ?: 'PMR WIRA SMAN 1 CIAWI KAB. BOGOR',
            'document_title' => trim($validated['document_title']),
            'received_from' => trim($validated['received_from']),
            'institution_address' => $validated['institution_address'] ?? null,
            'receipt_date' => $validated['receipt_date'],
            'payment_method' => ($validated['payment_method'] ?? null) ?: 'Transfer Bank',
            'status' => $validated['status'],
            'items' => $items,
            'total_amount' => $totalAmount,
            'notes' => $validated['notes'] ?? null,
            'signer_label' => ($validated['signer_label'] ?? null) ?: 'Pembina PMR / Penerima,',
            'signer_name' => ($validated['signer_name'] ?? null) ?: 'PEMBINA PMR SMAN 1 CIAWI',
            'signer_subtitle' => ($validated['signer_subtitle'] ?? null) ?: 'PMR Wira SMAN 1 Ciawi Kab. Bogor',
        ]);

        return redirect()->route('admin.custom-receipts.index')
            ->with('success', "Kwitansi {$customReceipt->receipt_number} berhasil diperbarui.");
    }

    /**
     * Hapus kwitansi custom.
     */
    public function destroy(CustomReceipt $customReceipt): RedirectResponse
    {
        $this->authorizeSuperUserOrPembina();

        $number = $customReceipt->receipt_number;
        $customReceipt->delete();

        return redirect()->route('admin.custom-receipts.index')
            ->with('success', "Kwitansi {$number} berhasil dihapus.");
    }

    /**
     * Cetak / Unduh PDF e-Kwitansi Custom (header & footer identik dengan e-Kwitansi Lomba).
     */
    public function pdf(CustomReceipt $customReceipt): Response
    {
        $this->authorizeSuperUserOrPembina();

        $pdf = Pdf::loadView('pdf.custom-receipt', [
            'receipt' => $customReceipt,
        ])->setPaper('a4', 'portrait');

        $safeName = preg_replace('/[^A-Za-z0-9\-_]/', '_', $customReceipt->receipt_number);

        return $pdf->stream("e-Kwitansi-{$safeName}.pdf");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateReceipt(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = 'unique:custom_receipts,receipt_number'.($ignoreId ? ",{$ignoreId}" : '');

        return $request->validate([
            'receipt_number' => ['required', 'string', 'max:100', $uniqueRule],
            'header_title' => ['nullable', 'string', 'max:255'],
            'document_title' => ['required', 'string', 'max:255'],
            'received_from' => ['required', 'string', 'max:255'],
            'institution_address' => ['nullable', 'string', 'max:255'],
            'receipt_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:verified,pending'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['nullable', 'string', 'max:100'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'signer_label' => ['nullable', 'string', 'max:150'],
            'signer_name' => ['nullable', 'string', 'max:150'],
            'signer_subtitle' => ['nullable', 'string', 'max:150'],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<int, array{description: string, quantity: string, amount: float}>
     */
    private function normalizeItems(array $rawItems): array
    {
        $normalized = [];
        foreach ($rawItems as $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $normalized[] = [
                'description' => $desc,
                'quantity' => trim((string) ($item['quantity'] ?? '1')),
                'amount' => max(0.0, (float) ($item['amount'] ?? 0)),
            ];
        }

        return $normalized;
    }
}

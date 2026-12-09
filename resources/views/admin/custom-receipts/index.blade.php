@extends('layouts.admin')

@section('title', 'Buat Kwitansi Custom')
@section('page_title', 'Pembuatan e-Kwitansi Custom (Khusus Super User & Pembina)')

@section('content')
<div class="space-y-6" x-data="customReceiptManager()">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-xl flex flex-wrap items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-emerald-500 text-xl"></i>
                <div class="text-sm font-semibold">{{ session('success') }}</div>
            </div>
            @if(session('created_receipt_id'))
                <a href="{{ route('admin.custom-receipts.pdf', session('created_receipt_id')) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition">
                    <i class="fa-solid fa-print"></i>
                    <span>Buka &amp; Cetak PDF Sekarang</span>
                </a>
            @endif
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-xl shadow-xs">
            <div class="font-bold text-xs uppercase mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Gagal Menyimpan Kwitansi:</div>
            <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Access Notice -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black uppercase tracking-wider mb-1.5">
                <i class="fa-solid fa-lock text-amber-600"></i>
                <span>Akses Eksklusif: Super User &amp; Pembina PMR</span>
            </div>
            <h2 class="text-lg font-black text-slate-900">Pembuatan e-Kwitansi Custom</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Terbitkan kwitansi resmi dengan kop surat &amp; footer identik kwitansi lomba untuk sponsorship, donasi, iuran, atau transaksi lainnya.
            </p>
        </div>

        <button type="button" @click="resetToNew()" class="inline-flex items-center justify-center gap-2 bg-pmr-primary hover:bg-pmr-dark text-white font-extrabold text-xs px-4 py-2.5 rounded-xl shadow-sm transition shrink-0">
            <i class="fa-solid fa-plus"></i>
            <span>Buat Kwitansi Baru</span>
        </button>
    </div>

    <!-- 3 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-4 shadow-2xs">
            <div class="w-12 h-12 rounded-xl bg-red-50 text-pmr-primary flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div>
                <div class="text-xl font-black font-mono text-slate-900">{{ $stats['total_count'] }}</div>
                <div class="text-xs font-semibold text-slate-500">Total Kwitansi Custom Terbit</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-4 shadow-2xs">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <div class="text-xl font-black font-mono text-slate-900">Rp {{ number_format($stats['verified_total'], 0, ',', '.') }}</div>
                <div class="text-xs font-semibold text-slate-500">Total Nominal Status Lunas</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-4 shadow-2xs">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <div>
                <div class="text-xl font-black font-mono text-slate-900">{{ $stats['pending_count'] }}</div>
                <div class="text-xs font-semibold text-slate-500">Status DP / Belum Lunas</div>
            </div>
        </div>
    </div>

    <!-- Form Builder Kwitansi Custom -->
    <div id="custom-receipt-form-card" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-extrabold text-sm text-slate-900" x-text="isEditing ? 'Edit Kwitansi Custom: ' + form.receipt_number : 'Form Buat Kwitansi Custom Baru'"></h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Kop surat &amp; footer otomatis mengikuti template resmi e-Kwitansi Lomba PMR Wira SMAN 1 Ciawi.</p>
            </div>
            <button type="button" x-show="isEditing" @click="resetToNew()" class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                Batal Edit
            </button>
        </div>

        <form :action="formAction" method="POST" class="p-6 space-y-5">
            @csrf
            <template x-if="isEditing">
                <input type="hidden" name="_method" value="PUT">
            </template>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Nomor Kwitansi <span class="text-rose-500">*</span></label>
                    <input type="text" name="receipt_number" x-model="form.receipt_number" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Judul Dokumen <span class="text-rose-500">*</span></label>
                    <input type="text" name="document_title" x-model="form.document_title" required placeholder="e-Kwitansi Penerimaan Sponsorship" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Tanggal Kwitansi <span class="text-rose-500">*</span></label>
                    <input type="date" name="receipt_date" x-model="form.receipt_date" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Status Pembayaran <span class="text-rose-500">*</span></label>
                    <select name="status" x-model="form.status" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-pmr-primary">
                        <option value="verified">LUNAS / SAH</option>
                        <option value="pending">DP / BELUM LUNAS</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Telah Diterima Dari <span class="text-rose-500">*</span></label>
                    <input type="text" name="received_from" x-model="form.received_from" required placeholder="Nama perorangan / instansi / perusahaan sponsor" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Instansi / Alamat (Opsional)</label>
                    <input type="text" name="institution_address" x-model="form.institution_address" placeholder="Kota / Kabupaten Bogor" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Metode Pembayaran</label>
                    <input type="text" name="payment_method" x-model="form.payment_method" placeholder="Transfer Bank BJB / Tunai / QRIS" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Judul Kop Surat (Baris 1)</label>
                    <input type="text" name="header_title" x-model="form.header_title" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Jabatan Penandatangan</label>
                    <input type="text" name="signer_label" x-model="form.signer_label" placeholder="Pembina PMR / Penerima," class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Nama Penandatangan (Footer)</label>
                    <input type="text" name="signer_name" x-model="form.signer_name" placeholder="PEMBINA PMR SMAN 1 CIAWI" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>
            </div>

            <!-- Dynamic Line Items -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600">Rincian Item Pembayaran <span class="text-rose-500">*</span></label>
                    <button type="button" @click="addItem()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 font-bold text-xs transition">
                        <i class="fa-solid fa-plus"></i> Tambah Baris Item
                    </button>
                </div>

                <div class="border border-slate-200 rounded-2xl overflow-hidden">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] font-extrabold">
                            <tr>
                                <th class="px-3 py-2.5 text-center w-10">No</th>
                                <th class="px-3 py-2.5 text-left">Uraian / Keterangan Pembayaran</th>
                                <th class="px-3 py-2.5 text-left w-36">Qty / Satuan</th>
                                <th class="px-3 py-2.5 text-right w-44">Nominal (Rp)</th>
                                <th class="px-3 py-2.5 text-center w-12"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, idx) in form.items" :key="idx">
                                <tr class="bg-white">
                                    <td class="px-3 py-2 text-center font-bold text-slate-400" x-text="idx + 1"></td>
                                    <td class="px-3 py-2">
                                        <input type="text" :name="`items[${idx}][description]`" x-model="item.description" required placeholder="Contoh: Paket Sponsorship Utama Kegiatan SBB IV 2026" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="text" :name="`items[${idx}][quantity]`" x-model="item.quantity" placeholder="1 Paket" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                                    </td>
                                    <td class="px-3 py-2">
                                        <input type="number" :name="`items[${idx}][amount]`" x-model.number="item.amount" required min="0" step="100" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs font-mono font-bold text-right text-slate-900 focus:bg-white focus:outline-none focus:border-pmr-primary">
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" @click="removeItem(idx)" x-show="form.items.length > 1" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg transition" title="Hapus baris">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Catatan Tambahan (Opsional)</label>
                <textarea name="notes" x-model="form.notes" rows="2" placeholder="Catatan ucapan terima kasih atau keterangan tambahan di bawah tabel..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary"></textarea>
            </div>

            <!-- Total & Submit Bar -->
            <div class="bg-red-50/80 border border-red-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-pmr-primary">Total Nominal Otomatis:</div>
                    <div class="text-2xl font-black font-mono text-pmr-primary mt-0.5" x-text="'Rp ' + Math.round(totalAmount()).toLocaleString('id-ID')"></div>
                </div>
                <div class="flex items-center gap-2.5">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md transition">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span x-text="isEditing ? 'Simpan Perubahan Kwitansi' : 'Simpan & Terbitkan Kwitansi'"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Riwayat Kwitansi Tersimpan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-extrabold text-sm text-slate-900">Riwayat Kwitansi Custom Tersimpan</h3>
                <p class="text-[11px] text-slate-500">Klik tombol PDF untuk mencetak atau mengunduh kwitansi kapan saja.</p>
            </div>

            <form method="GET" action="{{ route('admin.custom-receipts.index') }}" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor / penerima / judul..." class="bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:border-pmr-primary min-w-[200px]">
                <select name="status" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="verified" {{ $statusFilter === 'verified' ? 'selected' : '' }}>Lunas</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>DP / Belum Lunas</option>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-extrabold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 text-left">No. Kwitansi</th>
                        <th class="px-5 py-3 text-left">Diterima Dari</th>
                        <th class="px-5 py-3 text-left">Judul / Keperluan</th>
                        <th class="px-5 py-3 text-left">Tanggal</th>
                        <th class="px-5 py-3 text-right">Nominal</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $rec)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 font-mono font-extrabold text-slate-900 whitespace-nowrap">{{ $rec->receipt_number }}</td>
                            <td class="px-5 py-3.5 font-bold text-slate-800">
                                <div>{{ $rec->received_from }}</div>
                                @if($rec->institution_address)
                                    <div class="text-[10px] text-slate-400 font-normal">{{ $rec->institution_address }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $rec->document_title }}</td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $rec->receipt_date?->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3.5 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">Rp {{ number_format((float) $rec->total_amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                @if($rec->status === 'verified')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">LUNAS</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200">DP / PENDING</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.custom-receipts.pdf', $rec->id) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px] transition">
                                        <i class="fa-solid fa-file-pdf text-rose-400"></i> PDF
                                    </a>
                                    <button type="button"
                                            @click="loadForEdit({{ Js::from([
                                                'id' => $rec->id,
                                                'update_url' => route('admin.custom-receipts.update', $rec->id),
                                                'receipt_number' => $rec->receipt_number,
                                                'header_title' => $rec->header_title,
                                                'document_title' => $rec->document_title,
                                                'received_from' => $rec->received_from,
                                                'institution_address' => $rec->institution_address ?? '',
                                                'receipt_date' => $rec->receipt_date?->format('Y-m-d') ?? date('Y-m-d'),
                                                'payment_method' => $rec->payment_method ?? '',
                                                'status' => $rec->status,
                                                'items' => $rec->items ?: [['description' => '', 'quantity' => '1', 'amount' => 0]],
                                                'notes' => $rec->notes ?? '',
                                                'signer_label' => $rec->signer_label ?? 'Pembina PMR / Penerima,',
                                                'signer_name' => $rec->signer_name ?? 'PEMBINA PMR SMAN 1 CIAWI',
                                                'signer_subtitle' => $rec->signer_subtitle ?? 'PMR Wira SMAN 1 Ciawi Kab. Bogor',
                                            ]) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form action="{{ route('admin.custom-receipts.destroy', $rec->id) }}" method="POST" onsubmit="return confirm('Hapus kwitansi {{ addslashes($rec->receipt_number) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                Belum ada kwitansi custom yang diterbitkan. Silakan isi form di atas untuk membuat kwitansi baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($receipts->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $receipts->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    function customReceiptManager() {
        const defaultForm = () => ({
            receipt_number: '{{ $nextReceiptNumber }}',
            header_title: '{{ addslashes($defaultHeaderTitle) }}',
            document_title: 'e-Kwitansi Pembayaran Resmi',
            received_from: '',
            institution_address: '',
            receipt_date: '{{ date('Y-m-d') }}',
            payment_method: 'Transfer Bank BJB',
            status: 'verified',
            items: [
                { description: '', quantity: '1 Paket', amount: 0 }
            ],
            notes: '',
            signer_label: 'Pembina PMR / Penerima,',
            signer_name: 'PEMBINA PMR SMAN 1 CIAWI',
            signer_subtitle: 'PMR Wira SMAN 1 Ciawi Kab. Bogor',
        });

        return {
            isEditing: false,
            formAction: '{{ route('admin.custom-receipts.store') }}',
            form: defaultForm(),
            addItem() {
                this.form.items.push({ description: '', quantity: '1', amount: 0 });
            },
            removeItem(idx) {
                if (this.form.items.length > 1) {
                    this.form.items.splice(idx, 1);
                }
            },
            totalAmount() {
                return this.form.items.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);
            },
            resetToNew() {
                this.isEditing = false;
                this.formAction = '{{ route('admin.custom-receipts.store') }}';
                this.form = defaultForm();
                document.getElementById('custom-receipt-form-card')?.scrollIntoView({ behavior: 'smooth' });
            },
            loadForEdit(data) {
                this.isEditing = true;
                this.formAction = data.update_url;
                this.form = {
                    receipt_number: data.receipt_number,
                    header_title: data.header_title,
                    document_title: data.document_title,
                    received_from: data.received_from,
                    institution_address: data.institution_address,
                    receipt_date: data.receipt_date,
                    payment_method: data.payment_method,
                    status: data.status,
                    items: JSON.parse(JSON.stringify(data.items)),
                    notes: data.notes,
                    signer_label: data.signer_label,
                    signer_name: data.signer_name,
                    signer_subtitle: data.signer_subtitle,
                };
                document.getElementById('custom-receipt-form-card')?.scrollIntoView({ behavior: 'smooth' });
            }
        };
    }
</script>
@endsection

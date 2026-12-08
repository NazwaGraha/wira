@extends('layouts.admin')

@section('title', 'Mutasi & Refund Lomba')
@section('page_title', 'Verifikasi Pindah Cabang, Pembatalan & Refund Lomba')

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-xl flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-500 text-xl"></i>
            <div class="text-sm font-semibold">{{ session('success') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-xl shadow-xs">
            <div class="font-bold text-xs uppercase mb-1"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Terjadi Kesalahan:</div>
            <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Filter Tabs & Search -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    'all' => ['label' => 'Semua', 'count' => $counts['all'], 'color' => 'bg-slate-800 text-white'],
                    'pending' => ['label' => 'Menunggu Verifikasi', 'count' => $counts['pending'], 'color' => 'bg-amber-500 text-white'],
                    'refund_pending' => ['label' => 'Perlu Transfer Refund', 'count' => $counts['refund_pending'], 'color' => 'bg-rose-600 text-white'],
                    'approved' => ['label' => 'Disetujui', 'count' => $counts['approved'], 'color' => 'bg-emerald-600 text-white'],
                    'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected'], 'color' => 'bg-slate-600 text-white'],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
                <a href="{{ route('admin.competition-mutations.index', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $statusFilter === $key ? $tab['color'].' shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $statusFilter === $key ? 'bg-white/25 text-white' : 'bg-white text-slate-700' }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.competition-mutations.index') }}" class="flex items-center gap-2">
            @if($statusFilter !== 'all')
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama sekolah / kode..." class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary min-w-[220px]">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>
    </div>

    <!-- List Cards -->
    @if($mutations->isEmpty())
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-right-left"></i>
            </div>
            <h3 class="text-base font-extrabold text-slate-800">Belum Ada Pengajuan Mutasi / Pembatalan</h3>
            <p class="text-xs text-slate-500 mt-1">Pengajuan pindah cabang atau pembatalan dari peserta maupun admin akan tampil di sini.</p>
        </div>
    @else
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            @foreach($mutations as $mut)
                @php
                    $isSwitch = $mut->mutation_type === 'switch';
                    $isPending = $mut->status === 'pending';
                    $feeDiff = (float) $mut->fee_difference;
                    $hasRefundCase = $mut->hasOverpaymentOrCancelValue();
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col {{ $isSwitch ? 'border-t-4 border-t-blue-600' : 'border-t-4 border-t-rose-600' }}">
                    <div class="p-5 space-y-4 flex-grow">
                        <!-- Top Header -->
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <a href="{{ route('admin.competition-registrations.show', $mut->competition_registration_id) }}" class="font-black text-base text-slate-900 hover:text-pmr-primary transition">
                                        {{ $mut->registration?->school_name ?? 'Sekolah' }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $isSwitch ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $mut->type_label }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 font-mono">
                                    {{ $mut->registration?->registration_code }} &bull; PMR {{ $mut->registration?->level }} &bull; {{ $mut->created_at->translatedFormat('d M Y, H:i') }} WIB
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase shrink-0 {{ $mut->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($mut->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $mut->status_label }}
                            </span>
                        </div>

                        <!-- From -> To Box -->
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 flex items-center justify-between gap-3 text-xs">
                            <div class="flex-1 min-w-0">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Cabang Asal (Slot +1)</div>
                                <div class="font-extrabold text-slate-900 truncate mt-0.5">{{ $mut->fromCategory?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">Rp {{ number_format((float) $mut->old_fee, 0, ',', '.') }}</div>
                            </div>

                            @if($isSwitch)
                                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-[10px] font-bold uppercase text-slate-400">Cabang Tujuan</div>
                                    <div class="font-extrabold text-blue-900 truncate mt-0.5">{{ $mut->toCategory?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-blue-700 font-mono font-bold">Rp {{ number_format((float) $mut->new_fee, 0, ',', '.') }}</div>
                                </div>
                            @else
                                <div class="text-right shrink-0">
                                    <div class="text-[10px] font-bold uppercase text-rose-500">Nominal Dibatalkan</div>
                                    <div class="text-base font-black text-rose-700 font-mono">Rp {{ number_format((float) $mut->old_fee, 0, ',', '.') }}</div>
                                </div>
                            @endif
                        </div>

                        <!-- Financial Summary & Proof -->
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-100/80 rounded-xl px-3.5 py-2.5 text-xs">
                            <div>
                                @if($feeDiff > 0)
                                    <span class="text-slate-600">Kurang Bayar:</span>
                                    <strong class="text-rose-700 font-mono text-sm ml-1">+Rp {{ number_format($feeDiff, 0, ',', '.') }}</strong>
                                @elseif($hasRefundCase)
                                    <span class="text-slate-600">Potensi Refund:</span>
                                    <strong class="text-amber-800 font-mono text-sm ml-1">Rp {{ number_format($mut->potential_refund_amount, 0, ',', '.') }}</strong>
                                @else
                                    <span class="text-slate-600">Selisih Biaya:</span>
                                    <strong class="text-emerald-700 font-mono text-sm ml-1">Rp 0 (Impas)</strong>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if($mut->payment_proof_url)
                                    <a href="{{ $mut->payment_proof_url }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 font-bold text-[11px] transition">
                                        <i class="fa-solid fa-receipt"></i> Bukti Bayar
                                    </a>
                                @endif
                                @if($mut->refund_proof_url)
                                    <a href="{{ $mut->refund_proof_url }}" target="_blank" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] transition">
                                        <i class="fa-solid fa-file-invoice-dollar"></i> Bukti Refund
                                    </a>
                                @endif
                            </div>
                        </div>

                        <!-- Reason & Refund Bank Info -->
                        <div class="text-xs text-slate-600 space-y-1">
                            <div><strong>Alasan:</strong> {{ $mut->reason ?: '-' }}</div>
                            @if($mut->refund_bank_info)
                                <div><strong>Rekening Refund:</strong> <span class="font-mono text-slate-800">{{ $mut->refund_bank_info }}</span></div>
                            @endif
                            @if($mut->admin_notes)
                                <div><strong>Catatan Panitia:</strong> <em>{{ $mut->admin_notes }}</em></div>
                            @endif
                        </div>

                        <!-- Pending Approval Controls -->
                        @if($isPending)
                            <form action="{{ route('admin.competition-mutations.approve', $mut->id) }}" method="POST" enctype="multipart/form-data" class="pt-3 border-t border-slate-100 space-y-3">
                                @csrf

                                @if($hasRefundCase)
                                    <div class="p-3 bg-rose-50/60 border border-rose-200 rounded-xl space-y-2.5 text-xs">
                                        <div class="font-extrabold text-rose-900">Kebijakan Penyelesaian Dana:</div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <label class="flex items-start gap-2 p-2.5 bg-white border border-rose-200 rounded-lg cursor-pointer">
                                                <input type="radio" name="refund_policy" value="refund" checked class="mt-0.5 text-rose-600">
                                                <span><strong class="text-slate-900">Catat Refund</strong><br><span class="text-[10px] text-slate-500">Pengembalian dana ke sekolah</span></span>
                                            </label>
                                            <label class="flex items-start gap-2 p-2.5 bg-white border border-slate-200 rounded-lg cursor-pointer">
                                                <input type="radio" name="refund_policy" value="non_refundable" class="mt-0.5 text-slate-600">
                                                <span><strong class="text-slate-900">Hangus (Non-Refundable)</strong><br><span class="text-[10px] text-slate-500">Tetap masuk kas sesuai juknis</span></span>
                                            </label>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Nominal Refund (Rp)</label>
                                                <input type="number" name="refund_amount" value="{{ (int) $mut->potential_refund_amount }}" min="0" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-mono font-bold">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Upload Bukti Refund (Opsional)</label>
                                                <input type="file" name="refund_proof" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-[11px] bg-white border border-slate-200 rounded-lg p-1">
                                            </div>
                                        </div>
                                        <label class="inline-flex items-center gap-2 cursor-pointer text-[11px] font-bold text-slate-700">
                                            <input type="checkbox" name="mark_refunded" value="1" class="rounded text-emerald-600">
                                            <span>Tandai refund sudah langsung ditransfer sekarang</span>
                                        </label>
                                    </div>
                                @endif

                                <input type="text" name="admin_notes" placeholder="Catatan panitia (opsional)..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">

                                <div class="flex items-center justify-end gap-2">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                        <i class="fa-solid fa-check"></i>
                                        <span>{{ $isSwitch ? 'Setujui & Pindahkan' : 'Setujui Pembatalan' }}</span>
                                    </button>
                                </div>
                            </form>

                            <form action="{{ route('admin.competition-mutations.reject', $mut->id) }}" method="POST" class="flex items-center gap-2 pt-2 border-t border-slate-100">
                                @csrf
                                <input type="text" name="admin_notes" required placeholder="Alasan penolakan (wajib jika menolak)..." class="flex-grow bg-rose-50/50 border border-rose-200 rounded-xl px-3 py-1.5 text-xs">
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold text-xs transition shrink-0">
                                    <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                </button>
                            </form>
                        @elseif($mut->status === 'approved' && $mut->refund_policy === 'refund' && $mut->refund_status === 'pending')
                            <!-- Complete Pending Refund Form -->
                            <form action="{{ route('admin.competition-mutations.complete-refund', $mut->id) }}" method="POST" enctype="multipart/form-data" class="pt-3 border-t border-rose-200 bg-rose-50/40 -mx-5 -mb-5 p-4 space-y-2.5">
                                @csrf
                                <div class="text-xs font-extrabold text-rose-900 flex items-center justify-between">
                                    <span><i class="fa-solid fa-money-bill-transfer mr-1"></i> Menunggu Transfer Refund: Rp {{ number_format((float) $mut->refund_amount, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                    <input type="file" name="refund_proof" accept=".jpg,.jpeg,.png,.pdf" class="flex-grow text-[11px] bg-white border border-slate-200 rounded-xl p-1.5">
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition shrink-0">
                                        <i class="fa-solid fa-check-double mr-1"></i> Tandai Sudah Direfund
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                <span>Diproses oleh: <strong class="text-slate-700">{{ $mut->processed_by ?: '-' }}</strong></span>
                                @if($mut->refund_policy === 'refund' && $mut->refund_status === 'completed')
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">
                                        <i class="fa-solid fa-check-circle mr-1"></i> Refund Rp {{ number_format((float) $mut->refund_amount, 0, ',', '.') }} Selesai
                                    </span>
                                @elseif($mut->refund_policy === 'non_refundable')
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold">Hangus / Non-Refundable</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $mutations->links() }}
        </div>
    @endif
</div>
@endsection

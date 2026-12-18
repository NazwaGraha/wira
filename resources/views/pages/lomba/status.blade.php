@extends('layouts.app')

@section('title', 'Cek Status Pendaftaran & Unduh Dokumen - ' . ($registration ? $registration->school_name : 'PMR SMAN 1 Ciawi'))

@section('content')
<!-- Header & Pencarian Kompak (Slim & Modern Header) -->
<div class="bg-gradient-to-b from-slate-950 via-slate-900 to-slate-900 text-white pt-28 pb-8 border-b border-slate-800">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="text-center md:text-left space-y-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-600/30 text-rose-300 border border-rose-500/40">
                    <i class="fa-solid fa-id-card-clip"></i> PORTAL RESMI KONTINGEN SUA BHAKTI BERKARYA IV 2026
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Cek Status & Unduh Dokumen</h1>
                <p class="text-xs text-slate-400 max-w-xl">
                    Periksa status verifikasi pendaftaran, unduh e-Kwitansi resmi, cetak kartu peserta, dan kelola e-tiket parkir kontingen Anda.
                </p>
            </div>

            <!-- Compact Search Bar -->
            <form action="{{ route('lomba.status') }}" method="GET" class="w-full md:w-auto shrink-0 flex items-center bg-slate-800/90 border border-slate-700 focus-within:border-red-500 rounded-2xl p-1.5 shadow-lg">
                <div class="relative flex-1 md:w-56">
                    <input type="text" name="code" value="{{ $code }}" placeholder="KODE REGISTRASI..." required class="w-full bg-transparent text-white px-3 py-2 text-center font-mono font-black tracking-widest text-sm focus:outline-none uppercase placeholder:normal-case placeholder:font-sans placeholder:font-normal placeholder:tracking-normal placeholder:text-slate-500">
                </div>
                <button type="submit" class="bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white px-5 py-2.5 rounded-xl font-bold text-xs shadow-md transition flex items-center gap-1.5 cursor-pointer shrink-0">
                    <i class="fa-solid fa-magnifying-glass"></i> Cek
                </button>
            </form>
        </div>
    </div>
</div>

<div class="bg-slate-50 min-h-screen py-8 sm:py-10">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl flex items-center gap-3 shadow-xs">
                <i class="fa-solid fa-circle-check text-emerald-500 text-xl shrink-0"></i>
                <div class="text-xs sm:text-sm font-semibold">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl flex items-center gap-3 shadow-xs">
                <i class="fa-solid fa-circle-exclamation text-rose-500 text-xl shrink-0"></i>
                <div class="text-xs sm:text-sm font-semibold">{{ session('error') }}</div>
            </div>
        @endif

        @if($registration)
            @php
                $isVerified = ($registration->status === 'verified');
                $isPending = ($registration->status === 'pending');
                $isRejected = ($registration->status === 'rejected');
                $stages = $registration->getRegistrationStages();
                $hasFollowup = count($stages) > 1;
                $hasPendingFollowup = $registration->hasPendingFollowup();
                $parkingTickets = $registration->parkingTickets;
                $hasTickets = $parkingTickets->isNotEmpty();
                $criteria = $registration->parking_priority_criteria ?? [];
                $isTopPriority = $criteria['is_top_priority'] ?? ($parkingTickets->first()?->location?->is_priority ?? false);
                $assignedLocation = $parkingTickets->first()?->location ?? null;
                $assignedLocName = $assignedLocation?->name ?? ($criteria['assigned_location_name'] ?? null);
                $r4Remaining = $registration->remaining_quota_r4;
                $r2Remaining = $registration->remaining_quota_r2;
                $r4Allocated = $registration->allocated_quota_r4;
                $r2Allocated = $registration->allocated_quota_r2;
                $isExpired = $registration->is_parking_registration_expired;
                $parkingDeadline = $registration->parking_registration_deadline;
                $fareSetting = $fareSetting ?? \App\Models\ParkingFareSetting::current();
                $hasRemainingQuota = ($r4Remaining + $r2Remaining) > 0;
                $autoOpenModal = $isVerified && $parkingTickets->isEmpty() && !session()->has('hide_vehicle_modal');
            @endphp

            <div x-data="statusPortalApp({
                autoOpenModal: {{ $autoOpenModal ? 'true' : 'false' }},
                r4Remaining: {{ $r4Remaining }},
                r2Remaining: {{ $r2Remaining }},
                isExpired: {{ $isExpired ? 'true' : 'false' }},
                fares: {
                    r2_motor: {{ $fareSetting->fare_r2_motor ?? 5000 }},
                    r4_car: {{ $fareSetting->fare_r4_car ?? 10000 }},
                    r4_elf: {{ $fareSetting->fare_r4_minibus ?? 25000 }},
                    r4_bus: {{ $fareSetting->fare_r6_bus ?? 50000 }}
                }
            })" class="space-y-6">

                <!-- ================= 1. KARTU UTAMA RANGKUMAN KONTINGEN (HERO DASHBOARD CARD) ================= -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <!-- Top Bar: Identitas Sekolah & Lencana Status -->
                    <div class="p-6 sm:p-7 bg-gradient-to-r from-slate-50 via-white to-slate-50 border-b border-slate-200 flex flex-col md:flex-row justify-between md:items-center gap-5">
                        <div class="space-y-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <!-- Salin Kode Registrasi -->
                                <button type="button" @click="copyCode('{{ $registration->registration_code }}')" class="font-mono text-xs font-black text-slate-800 bg-white hover:bg-slate-100 border border-slate-300 px-2.5 py-1 rounded-lg inline-flex items-center gap-1.5 shadow-2xs transition cursor-pointer" title="Klik untuk menyalin kode registrasi">
                                    <i class="fa-regular fa-copy text-slate-400"></i>
                                    <span>{{ $registration->registration_code }}</span>
                                    <span class="text-[10px] text-emerald-600 font-bold" x-show="copied" x-cloak>(Tersalin!)</span>
                                </button>

                                @php
                                    $levelColorClass = match($registration->level) {
                                        'Mula' => 'text-emerald-800 bg-emerald-100 border-emerald-300',
                                        'Madya' => 'text-blue-800 bg-blue-100 border-blue-300',
                                        default => 'text-amber-900 bg-amber-100 border-amber-300',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-md font-black text-xs border {{ $levelColorClass }}">
                                    PMR {{ $registration->level }}
                                </span>

                                <span class="px-2.5 py-0.5 rounded-md font-bold text-xs {{ ($registration->registration_wave ?? 1) == 2 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                                    {{ ($registration->registration_wave ?? 1) == 2 ? ($registration->event?->wave2_name ?: 'Gelombang 2') : ($registration->event?->wave1_name ?: 'Gelombang 1 - Early Bird') }}
                                </span>
                            </div>

                            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 uppercase tracking-tight">
                                {{ $registration->school_name }}
                            </h2>

                            <p class="text-xs text-slate-500 flex items-center gap-3 flex-wrap">
                                <span><i class="fa-solid fa-user-tie text-slate-400"></i> Pembina: <strong class="text-slate-700">{{ $registration->advisor_name }}</strong></span>
                                <span>&bull;</span>
                                <span><i class="fa-brands fa-whatsapp text-emerald-600"></i> <strong class="text-slate-700 font-mono">{{ $registration->advisor_phone }}</strong></span>
                                @if($registration->advisor_email)
                                    <span>&bull;</span>
                                    <span><i class="fa-solid fa-envelope text-slate-400"></i> {{ $registration->advisor_email }}</span>
                                @endif
                            </p>
                        </div>

                        <!-- Status Badge Prestisius -->
                        <div class="shrink-0">
                            @if($hasFollowup)
                                @if($hasPendingFollowup)
                                    <div class="bg-gradient-to-br from-amber-500/10 via-amber-50 to-orange-50 border-2 border-amber-400 text-amber-950 px-5 py-3.5 rounded-2xl shadow-sm text-left">
                                        <div class="inline-flex items-center gap-2 font-black text-xs sm:text-sm text-amber-900">
                                            <span class="relative flex h-2.5 w-2.5">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-500 opacity-75"></span>
                                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-600"></span>
                                            </span>
                                            <span>SUSULAN MENUNGGU VERIFIKASI</span>
                                        </div>
                                        <div class="text-[11px] text-slate-700 font-semibold mt-1.5 flex flex-col gap-1 border-t border-amber-200/80 pt-1.5">
                                            @foreach($stages as $stg)
                                                <div class="flex items-center justify-between gap-3 text-[10px]">
                                                    <span class="font-bold text-slate-800">{{ $stg['stage_name'] }}:</span>
                                                    @if($stg['is_verified'])
                                                        <span class="px-2 py-0.5 rounded-md font-black bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1">
                                                            <i class="fa-solid fa-circle-check text-emerald-600"></i> Lunas
                                                        </span>
                                                    @elseif($stg['is_pending'])
                                                        <span class="px-2 py-0.5 rounded-md font-black bg-amber-200 text-amber-950 border border-amber-300 animate-pulse flex items-center gap-1">
                                                            <i class="fa-solid fa-clock text-amber-600"></i> Menunggu Verifikasi
                                                        </span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded-md font-black bg-rose-100 text-rose-800 border border-rose-300 flex items-center gap-1">
                                                            <i class="fa-solid fa-circle-xmark text-rose-600"></i> Ditolak
                                                        </span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50 border-2 border-emerald-400 text-emerald-800 px-5 py-3.5 rounded-2xl shadow-sm text-center">
                                        <div class="inline-flex items-center gap-2 font-black text-xs sm:text-sm text-emerald-700">
                                            <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i> TERVERIFIKASI / LUNAS (LENGKAP)
                                        </div>
                                        <span class="block text-[10px] text-emerald-600 font-bold mt-0.5">
                                            Pendaftaran Ke-1 s/d Ke-{{ count($stages) }} Seluruhnya Sah &amp; Diterima
                                        </span>
                                    </div>
                                @endif
                            @else
                                @if($isVerified)
                                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50 border-2 border-emerald-400 text-emerald-800 px-5 py-3 rounded-2xl shadow-sm text-center">
                                        <div class="inline-flex items-center gap-2 font-black text-sm text-emerald-700">
                                            <i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i> TERVERIFIKASI / LUNAS
                                        </div>
                                        <span class="block text-[10px] text-emerald-600 font-bold mt-0.5">Berkas & Pembayaran Resmi Diterima</span>
                                    </div>
                                @elseif($isPending)
                                    <div class="bg-gradient-to-br from-amber-50 to-yellow-50 border-2 border-amber-400 text-amber-800 px-5 py-3 rounded-2xl shadow-sm text-center">
                                        <div class="inline-flex items-center gap-2 font-black text-sm text-amber-700">
                                            <i class="fa-solid fa-clock-rotate-left text-amber-500 text-lg"></i> MENUNGGU VERIFIKASI
                                        </div>
                                        <span class="block text-[10px] text-amber-600 font-bold mt-0.5">Sedang Dalam Pemeriksaan Panitia</span>
                                    </div>
                                @else
                                    <div class="bg-gradient-to-br from-rose-50 to-red-50 border-2 border-rose-400 text-rose-800 px-5 py-3 rounded-2xl shadow-sm text-center">
                                        <div class="inline-flex items-center gap-2 font-black text-sm text-rose-700">
                                            <i class="fa-solid fa-circle-xmark text-rose-500 text-lg"></i> DITOLAK
                                        </div>
                                        <span class="block text-[10px] text-rose-600 font-bold mt-0.5">Perlu Konfirmasi Perbaikan Data</span>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>

                    <!-- Milestone Progress Tracker Bar (4 Langkah Menuju Hari-H) -->
                    <div class="px-6 py-4 bg-slate-900 text-white">
                        <div class="flex items-center justify-between text-[11px] font-bold text-slate-400 mb-2">
                            <span class="text-rose-400 font-black uppercase tracking-wider text-[10px]">
                                <i class="fa-solid fa-route"></i> ALUR PROGRES KONTINGEN
                            </span>
                            <span>Total Terdaftar: <strong class="text-white">{{ $registration->teams->count() }} Regu Lomba</strong></span>
                        </div>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                            <!-- Step 1 -->
                            <div class="p-2.5 rounded-xl bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 flex items-center gap-2">
                                <i class="fa-solid fa-circle-check text-emerald-400"></i>
                                <div>
                                    <span class="block font-black text-[11px]">1. Formulir Terkirim</span>
                                    <span class="text-[9px] text-emerald-200/80">{{ $hasFollowup ? count($stages) . 'x Pendaftaran Masuk' : 'Data tersimpan di sistem' }}</span>
                                </div>
                            </div>

                            <!-- Step 2 -->
                            <div class="p-2.5 rounded-xl {{ ($isVerified && !$hasPendingFollowup) ? 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-300' : 'bg-amber-500/15 border border-amber-500/40 text-amber-300' }} flex items-center gap-2">
                                <i class="fa-solid {{ ($isVerified && !$hasPendingFollowup) ? 'fa-circle-check text-emerald-400' : 'fa-hourglass-half text-amber-400 animate-pulse' }}"></i>
                                <div>
                                    <span class="block font-black text-[11px]">2. Verifikasi & Kwitansi</span>
                                    <span class="text-[9px] {{ ($isVerified && !$hasPendingFollowup) ? 'text-emerald-200/80' : 'text-amber-200/80' }}">
                                        @if($hasFollowup && $hasPendingFollowup)
                                            Ke-1 Lunas &bull; Susulan Dicek
                                        @elseif($isVerified)
                                            {{ $hasFollowup ? 'Lunas Seluruh Tahap' : 'Lunas & Sah' }}
                                        @else
                                            Sedang diverifikasi
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <!-- Step 3 -->
                            <div class="p-2.5 rounded-xl {{ $hasTickets ? 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-300' : ($isVerified ? 'bg-blue-500/15 border border-blue-500/40 text-blue-300' : 'bg-slate-800 text-slate-500 border border-slate-700') }} flex items-center gap-2">
                                <i class="fa-solid {{ $hasTickets ? 'fa-circle-check text-emerald-400' : ($isVerified ? 'fa-car text-blue-400' : 'fa-lock') }}"></i>
                                <div>
                                    <span class="block font-black text-[11px]">3. E-Tiket Parkir</span>
                                    <span class="text-[9px] {{ $hasTickets ? 'text-emerald-200/80' : ($isVerified ? 'text-blue-200/80' : 'text-slate-500') }}">{{ $hasTickets ? 'Tiket Terbit' : ($isVerified ? 'Siap Didaftarkan' : 'Menunggu verifikasi') }}</span>
                                </div>
                            </div>

                            <!-- Step 4 -->
                            <div class="p-2.5 rounded-xl bg-slate-800/80 text-slate-400 border border-slate-700/80 flex items-center gap-2">
                                <i class="fa-solid fa-flag-checkered text-slate-500"></i>
                                <div>
                                    <span class="block font-black text-[11px]">4. Technical Meeting</span>
                                    <span class="text-[9px] text-slate-400">Jadwal & Hari-H Lomba</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($hasPendingFollowup)
                        <!-- Catatan Pendaftaran Susulan Sedang Ditinjau -->
                        <div class="p-5 sm:p-6 bg-gradient-to-r from-amber-50 via-yellow-50 to-amber-50 border-t border-amber-200 text-amber-950 flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-lg shrink-0 shadow-2xs mt-0.5">
                                <i class="fa-solid fa-bell"></i>
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-amber-500 text-white shadow-2xs">Pemberitahuan Pendaftaran Susulan</span>
                                    <span class="text-xs text-amber-800 font-bold">Total Terdaftar: {{ count($stages) }}x Pendaftaran</span>
                                </div>
                                <h4 class="font-black text-sm text-amber-950">Pendaftaran Awal Telah Lunas &bull; Pendaftaran Susulan Sedang Diperiksa Panitia</h4>
                                <p class="text-xs text-amber-800 leading-relaxed">
                                    Pendaftaran awal kontingen Anda (Pendaftaran Ke-1) telah <strong>LUNAS</strong>. Sistem mencatat adanya penambahan regu susulan dengan tambahan pembayaran sebesar <strong>Rp {{ number_format($registration->getPendingFollowupAmount(), 0, ',', '.') }}</strong> yang sedang diperiksa oleh bendahara panitia. Dokumen e-Kwitansi &amp; Kartu Peserta resmi akan otomatis diperbarui memuat seluruh <strong>{{ $registration->teams->count() }} regu</strong> setelah verifikasi selesai.
                                </p>
                            </div>
                        </div>
                    @elseif($isRejected)
                        <!-- Catatan Penolakan -->
                        <div class="p-6 bg-rose-50 border-t border-rose-200 text-rose-800">
                            <h3 class="font-bold text-sm flex items-center gap-2">
                                <i class="fa-solid fa-circle-exclamation text-rose-600"></i> Catatan Penolakan dari Panitia:
                            </h3>
                            <p class="text-xs mt-2 bg-white p-3 rounded-xl border border-rose-200 font-medium">
                                {{ $registration->rejection_reason ?? 'Bukti transfer tidak valid atau belum sesuai nominal pendaftaran lomba.' }}
                            </p>
                            <p class="text-[11px] text-slate-500 mt-2">Mohon segera hubungi panitia melalui kontak WhatsApp untuk konfirmasi dan perbaikan berkas.</p>
                        </div>
                    @elseif($isPending)
                        <!-- Catatan Sedang Ditinjau -->
                        <div class="p-6 bg-amber-50/60 border-t border-amber-200 text-amber-800 flex items-start gap-3">
                            <i class="fa-solid fa-circle-info text-amber-600 text-xl mt-0.5 shrink-0"></i>
                            <div>
                                <h3 class="font-bold text-sm">Pembayaran Anda Sedang Diperiksa Panitia</h3>
                                <p class="text-xs text-amber-700 mt-0.5 leading-relaxed">
                                    Panitia sedang memeriksa mutasi bukti transfer dan kelengkapan regu Anda. Begitu dinyatakan lunas, e-Kwitansi resmi, Kartu Peserta, dan formulir pendaftaran parkir akan otomatis aktif di halaman ini.
                                </p>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- ================= 1.5 DETAIL RIWAYAT TAHAPAN PENDAFTARAN (JIKA LEBIH DARI 1 KALI) ================= -->
                @if($hasFollowup)
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="p-5 sm:p-6 bg-gradient-to-r from-slate-50 via-white to-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg font-black shrink-0">
                                    <i class="fa-solid fa-layer-group"></i>
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 text-base">Riwayat Tahapan Pendaftaran Kontingen</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Rincian status verifikasi pendaftaran Ke-1, Ke-2, Ke-3, dst. untuk kontingen {{ $registration->school_name }}</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-slate-900 text-white self-start sm:self-auto shadow-2xs">
                                <i class="fa-solid fa-calendar-check text-rose-400"></i> Total {{ count($stages) }}x Pendaftaran
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-{{ min(3, count($stages)) }} gap-4">
                                @foreach($stages as $stg)
                                    <div class="rounded-2xl p-4 sm:p-5 border transition flex flex-col justify-between space-y-3 {{ $stg['is_verified'] ? 'bg-emerald-50/50 border-emerald-300' : ($stg['is_pending'] ? 'bg-amber-50/60 border-amber-300 ring-2 ring-amber-400/40' : 'bg-rose-50/50 border-rose-300') }}">
                                        <div>
                                            <div class="flex items-center justify-between gap-2 mb-2">
                                                <span class="font-black text-sm text-slate-900 flex items-center gap-1.5">
                                                    <i class="fa-solid {{ $stg['stage_number'] === 1 ? 'fa-flag text-blue-600' : 'fa-plus-circle text-amber-600' }}"></i>
                                                    {{ $stg['stage_name'] }}
                                                </span>
                                                @if($stg['is_verified'])
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-600 text-white shadow-2xs flex items-center gap-1">
                                                        <i class="fa-solid fa-circle-check text-[9px]"></i> Lunas
                                                    </span>
                                                @elseif($stg['is_pending'])
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500 text-white shadow-2xs animate-pulse flex items-center gap-1">
                                                        <i class="fa-solid fa-clock text-[9px]"></i> Menunggu Verif
                                                    </span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-600 text-white shadow-2xs flex items-center gap-1">
                                                        <i class="fa-solid fa-circle-xmark text-[9px]"></i> Ditolak
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="text-[11px] text-slate-500 flex items-center gap-1.5 mb-3">
                                                <i class="fa-regular fa-clock text-slate-400"></i>
                                                <span>{{ $stg['date_formatted'] }} WIB</span>
                                            </div>

                                            <div class="bg-white rounded-xl p-3 border border-slate-200/80 space-y-1.5 text-xs shadow-2xs">
                                                <div class="flex items-center justify-between text-slate-600">
                                                    <span>Regu Terdaftar:</span>
                                                    <strong class="text-slate-900 font-bold">{{ $stg['teams_count'] }} Regu</strong>
                                                </div>
                                                <div class="flex items-center justify-between text-slate-600 border-t border-slate-100 pt-1.5">
                                                    <span>Nominal Pembayaran:</span>
                                                    <strong class="text-slate-900 font-mono font-bold">Rp {{ number_format($stg['amount'], 0, ',', '.') }}</strong>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="pt-2 border-t border-slate-200/60 text-[11px]">
                                            @if($stg['is_verified'])
                                                <span class="text-emerald-700 font-semibold flex items-center gap-1">
                                                    <i class="fa-solid fa-check-double text-emerald-600"></i> Berkas &amp; pembayaran telah diverifikasi panitia.
                                                </span>
                                            @elseif($stg['is_pending'])
                                                <span class="text-amber-800 font-semibold flex items-center gap-1">
                                                    <i class="fa-solid fa-hourglass-half text-amber-600"></i> Sedang menunggu konfirmasi mutasi panitia.
                                                </span>
                                            @else
                                                <span class="text-rose-700 font-semibold flex items-center gap-1">
                                                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i> Pembayaran tahap ini ditolak panitia.
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Footer Rekap Total Akumulasi -->
                            <div class="p-4 rounded-2xl bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center text-rose-400 font-bold shrink-0">
                                        <i class="fa-solid fa-calculator"></i>
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-300">Total Akumulasi Seluruh Pendaftaran</div>
                                        <div class="text-[11px] text-slate-400">Total gabungan seluruh regu dari Pendaftaran Ke-1 s/d Ke-{{ count($stages) }}</div>
                                    </div>
                                </div>
                                <div class="text-right sm:text-right">
                                    <div class="font-mono text-base sm:text-lg font-black text-yellow-300">
                                        Rp {{ number_format($registration->total_payment, 0, ',', '.') }}
                                    </div>
                                    <div class="text-[10px] text-slate-300 font-semibold">
                                        Total: <strong>{{ $registration->teams->count() }} Regu Lomba</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- ================= 2. PUSAT AKSI CEPAT 3 KOLOM (QUICK ACTION HUB) ================= -->
                @if($isVerified)
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <!-- Action Card 1: Berkas Resmi Lomba (Official Downloads) -->
                        <div class="bg-gradient-to-br from-emerald-500/10 via-emerald-50/60 to-white rounded-3xl p-5 border-2 border-emerald-400/80 shadow-xs flex flex-col justify-between space-y-4">
                            <div>
                                <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-lg shadow-sm mb-3">
                                    <i class="fa-solid fa-file-invoice"></i>
                                </div>
                                <h3 class="font-black text-slate-900 text-base leading-tight">Berkas Resmi Lomba</h3>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                    Unduh dokumen wajib untuk dibawa saat registrasi ulang / Technical Meeting (TM).
                                </p>
                            </div>

                            <div class="space-y-2 pt-2 border-t border-emerald-200/60">
                                <a href="{{ url('/lomba/kwitansi/' . ($registration->registration_code ?: $registration->id)) }}" target="_blank" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-4 py-2.5 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-receipt"></i> Cetak e-Kwitansi (PDF)
                                </a>
                                <a href="{{ url('/lomba/kartu-peserta/' . ($registration->registration_code ?: $registration->id)) }}" target="_blank" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs px-4 py-2.5 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-id-card"></i> Cetak Kartu Peserta ({{ $registration->teams->count() }} Regu)
                                </a>
                                <button type="button" @click="activeTab = 'teams'; $nextTick(() => document.getElementById('section-cabang-regu')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))" class="w-full bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 font-extrabold text-xs px-4 py-2.5 rounded-xl transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-right-left"></i> Ajukan Pindah / Batal Lomba
                                </button>
                                @if($hasPendingFollowup)
                                    <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[10px] text-amber-900 leading-relaxed">
                                        <i class="fa-solid fa-circle-info text-amber-600"></i> <strong>Catatan:</strong> Dokumen saat ini memuat regu Pendaftaran Ke-1 (Lunas). Regu pendaftaran susulan akan otomatis masuk setelah diverifikasi panitia.
                                    </div>
                                @endif
                                @if($registration->advisor_email)
                                    <span class="block text-[10px] text-emerald-800 font-semibold text-center truncate" title="{{ $registration->advisor_email }}">
                                        <i class="fa-solid fa-envelope-circle-check"></i> Email: {{ $registration->advisor_email }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Action Card 2: Wadah Resmi Komunikasi (WhatsApp Channel) -->
                        <div class="bg-gradient-to-br from-green-600 to-emerald-700 text-white rounded-3xl p-5 shadow-md flex flex-col justify-between space-y-4">
                            <div>
                                <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-xs text-white flex items-center justify-center text-xl shadow-sm mb-3">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </div>
                                <span class="bg-white/20 text-white text-[9px] font-black uppercase px-2 py-0.5 rounded tracking-wider inline-block">
                                    WADAH RESMI PMR {{ $registration->level }}
                                </span>
                                <h3 class="font-black text-white text-base mt-1.5 leading-tight">
                                    Grup WhatsApp Pembina
                                </h3>
                                <p class="text-xs text-emerald-100 mt-1 leading-relaxed">
                                    Wajib diikuti pembina/pendamping untuk update nomor undian, arahan juri, dan jadwal TM.
                                </p>
                            </div>

                            <div class="pt-2">
                                <a href="{{ $registration->whatsapp_group_url }}" target="_blank" class="w-full bg-white hover:bg-emerald-50 text-emerald-800 font-black text-xs px-4 py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                                    <i class="fa-brands fa-whatsapp text-emerald-600 text-base"></i> Gabung Grup WhatsApp &rarr;
                                </a>
                            </div>
                        </div>

                        <!-- Action Card 3: Fasilitas Parkir Kontingen (Parking E-Tickets) -->
                        <div class="bg-gradient-to-br from-amber-500/10 via-yellow-50/50 to-white rounded-3xl p-5 border-2 border-amber-300 shadow-xs flex flex-col justify-between space-y-4">
                            <div>
                                <div class="w-10 h-10 rounded-2xl bg-amber-500 text-slate-950 flex items-center justify-center text-lg shadow-sm mb-3">
                                    <i class="fa-solid fa-square-parking"></i>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-800 bg-amber-100 px-2 py-0.5 rounded">
                                        FASILITAS PARKIR KONTINGEN RESMI
                                    </span>
                                </div>
                                <h3 class="font-black text-slate-900 text-base mt-1.5 leading-tight">Fasilitas Parkir Kontingen</h3>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                    Kuota: <strong>{{ $r4Allocated }} Mobil</strong> & <strong>{{ $r2Allocated }} Motor</strong>
                                    @if($hasTickets)
                                        <br><span class="text-emerald-700 font-bold"><i class="fa-solid fa-check-circle"></i> {{ $parkingTickets->count() }} Kendaraan Terdaftar</span>
                                    @else
                                        <br><span class="text-amber-700 font-bold"><i class="fa-solid fa-clock"></i> Belum Didaftarkan</span>
                                    @endif
                                </p>
                            </div>

                            <div class="space-y-2 pt-2 border-t border-amber-200/60">
                                @if($hasTickets)
                                    <a href="{{ route('parking.school-tickets', $registration->registration_code) }}" target="_blank" class="w-full bg-slate-900 hover:bg-slate-800 text-yellow-300 font-extrabold text-xs px-4 py-2.5 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-print"></i> Cetak Semua E-Tiket Sekaligus (PDF)
                                    </a>
                                    <button type="button" @click="activeTab = 'parking'" class="w-full bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs px-4 py-2 rounded-xl border border-slate-300 transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-qrcode text-rose-500"></i> Kelola / Lihat Tiket &rarr;
                                    </button>
                                @else
                                    <button type="button" @click="openModal()" class="w-full bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white font-black text-xs px-4 py-3 rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                                        <i class="fa-solid fa-ticket text-yellow-300"></i> Daftarkan Kendaraan Sekarang &rarr;
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- ================= 2.5 SECTION PENGELOLAAN DATA ANGGOTA PESERTA LOMBA (KHUSUS STATUS TERVERIFIKASI) ================= -->
                    @php
                        $totalRequiredQuota = $registration->teams->sum(fn($t) => $t->category ? $t->category->getRequiredTeamMembers() : 2);
                        $totalFilledMembers = $registration->teams->sum(function($t) {
                            $m = is_array($t->members_list) ? $t->members_list : (is_string($t->members_list) ? json_decode($t->members_list, true) : []);
                            return is_array($m) ? count(array_filter($m, fn($item) => !empty(is_array($item) ? ($item['name'] ?? '') : $item))) : 0;
                        });
                        $teamsWithMembers = $registration->teams->filter(function($t) {
                            $m = is_array($t->members_list) ? $t->members_list : (is_string($t->members_list) ? json_decode($t->members_list, true) : []);
                            return is_array($m) && count(array_filter($m, fn($item) => !empty(is_array($item) ? ($item['name'] ?? '') : $item))) > 0;
                        })->count();
                        $totalTeamsCount = $registration->teams->count();
                        $hasCompletedAllMembers = ($totalTeamsCount > 0 && $teamsWithMembers === $totalTeamsCount && $totalFilledMembers >= $totalRequiredQuota);
                        $percentFilled = $totalRequiredQuota > 0 ? min(100, round(($totalFilledMembers / $totalRequiredQuota) * 100)) : 0;
                    @endphp

                    <div id="mass-upload-verified-card" x-data="{ participantInputMode: 'web', targetSavingId: null, isSaving: false }" class="bg-gradient-to-br from-emerald-50/90 via-white to-teal-50/60 border-2 border-emerald-400 rounded-3xl p-5 sm:p-7 shadow-sm transition space-y-6">
                        
                        <!-- Header Card & Status Keterisian -->
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-emerald-200/80 pb-5">
                            <div class="flex items-start sm:items-center gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#107c41] to-emerald-700 text-white flex items-center justify-center text-2xl shadow-md shrink-0">
                                    <i class="fa-solid fa-users-gear"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Pengisian Data Anggota Peserta Lomba</h3>
                                        <span class="bg-[#107c41] text-white text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full shadow-2xs">Kontingen Resmi</span>
                                        @if($hasCompletedAllMembers)
                                            <span class="bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full border border-emerald-300">
                                                <i class="fa-solid fa-circle-check text-emerald-600"></i> Kuota Lengkap ({{ $totalFilledMembers }}/{{ $totalRequiredQuota }} Peserta)
                                            </span>
                                        @else
                                            <span class="bg-amber-100 text-amber-900 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full border border-amber-300">
                                                <i class="fa-solid fa-clock text-amber-600"></i> Terisi {{ $totalFilledMembers }}/{{ $totalRequiredQuota }} Peserta ({{ $percentFilled }}%)
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                        Status pendaftaran sekolah Anda telah <strong>TERVERIFIKASI</strong>. Silakan isi seluruh nama anggota peserta lomba langsung melalui <strong>Form Web</strong> di bawah (jumlah anggota otomatis disesuaikan kuota resmi regu) atau melalui <strong>Unggah File Excel Massal</strong>.
                                    </p>
                                </div>
                            </div>

                            <!-- Dual-Method Switcher Buttons (Pill Toggle) -->
                            <div class="shrink-0 flex items-center bg-emerald-100/70 p-1.5 rounded-2xl border border-emerald-300/80 gap-1.5 self-start lg:self-auto">
                                <button type="button" @click="participantInputMode = 'web'" :class="participantInputMode === 'web' ? 'bg-gradient-to-r from-emerald-600 to-[#107c41] text-white shadow-xs font-black' : 'text-emerald-900 hover:bg-emerald-200/50 font-bold'" class="px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition cursor-pointer">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    <span>Form Web Langsung</span>
                                </button>
                                <button type="button" @click="participantInputMode = 'excel'" :class="participantInputMode === 'excel' ? 'bg-gradient-to-r from-emerald-600 to-[#107c41] text-white shadow-xs font-black' : 'text-emerald-900 hover:bg-emerald-200/50 font-bold'" class="px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition cursor-pointer">
                                    <i class="fa-solid fa-file-excel"></i>
                                    <span>Unggah File Excel</span>
                                </button>
                            </div>
                        </div>

                        <!-- Progress Bar Keterisian Kuota Kontingen -->
                        @php
                            $overQuotaTeams = $registration->teams->filter(fn ($t) => $t->is_active !== false && $t->isOverMemberQuota());
                            $reinputTeams = $registration->teams->filter(fn ($t) => $t->is_active !== false && ! empty($t->needs_member_reinput));
                        @endphp
                        @if($reinputTeams->isNotEmpty())
                            <div class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 shadow-xs space-y-2 text-xs text-amber-950">
                                <div class="font-black text-amber-900 flex items-center gap-2 text-sm">
                                    <i class="fa-solid fa-rotate-left text-amber-600"></i>
                                    <span>Wajib Input Ulang Anggota Peserta ({{ $reinputTeams->count() }} Regu)</span>
                                </div>
                                <p class="text-amber-900/90 leading-relaxed">
                                    Data anggota regu berikut telah di-reset oleh panitia (karena sebelumnya melebihi kuota cabang atau hasil perpindahan cabang). Silakan input ulang anggota regu <strong>tepat sesuai kuota masing-masing cabang</strong> di bawah ini:
                                </p>
                                <ul class="list-disc list-inside space-y-0.5 font-bold text-amber-950">
                                    @foreach($reinputTeams as $riTeam)
                                        <li>
                                            {{ $riTeam->category?->name }} ({{ $riTeam->category?->gender_category }}) &mdash; {{ $riTeam->team_label ?: $riTeam->team_name }}:
                                            <span class="font-mono bg-amber-100 px-1.5 py-0.5 rounded">Wajib Tepat {{ $riTeam->required_members_count }} Orang</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if($overQuotaTeams->isNotEmpty())
                            <div class="bg-rose-50 border-2 border-rose-300 rounded-2xl p-4 shadow-xs space-y-2 text-xs text-rose-900">
                                <div class="font-black text-rose-800 flex items-center gap-2 text-sm">
                                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                                    <span>Perhatian: {{ $overQuotaTeams->count() }} Regu Memiliki Jumlah Peserta Melebihi Kuota Cabang!</span>
                                </div>
                                <p class="text-rose-800/90 leading-relaxed">
                                    Sistem mendeteksi unggahan peserta sebelumnya melebihi batas anggota per regu. Mohon periksa kembali nama anggota resmi pada form di bawah ini lalu klik <strong>Simpan</strong> (atau unggah ulang file Excel yang sudah diperbaiki):
                                </p>
                                <ul class="list-disc list-inside space-y-0.5 font-bold text-rose-900">
                                    @foreach($overQuotaTeams as $oqTeam)
                                        <li>
                                            {{ $oqTeam->category?->name }} ({{ $oqTeam->category?->gender_category }}) &mdash; {{ $oqTeam->team_label ?: $oqTeam->team_name }}:
                                            <span class="font-mono bg-rose-100 px-1.5 py-0.5 rounded">Terisi {{ $oqTeam->members_count }} / Maks {{ $oqTeam->required_members_count }} Orang</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="bg-white/90 border border-emerald-200 rounded-2xl p-4 shadow-2xs space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-slate-800">Progress Keterisian Anggota Kontingen:</span>
                                    <span class="font-bold text-emerald-700 font-mono">{{ $totalFilledMembers }} dari {{ $totalRequiredQuota }} Peserta ({{ $percentFilled }}%)</span>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-500">
                                    {{ $teamsWithMembers }}/{{ $totalTeamsCount }} Regu Terisi
                                </span>
                            </div>
                            <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden border border-slate-200/80">
                                <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-600 rounded-full transition-all duration-500" style="width: {{ $percentFilled }}%"></div>
                            </div>
                        </div>

                        <!-- ================= METODE 1: FORM INPUT LANGSUNG DI WEB ================= -->
                        <div x-show="participantInputMode === 'web'" x-cloak class="space-y-6">
                            <form action="{{ route('lomba.status.save-web-participants') }}" method="POST" id="form-web-participants" @submit="isSaving = true">
                                @csrf
                                <input type="hidden" name="registration_code" value="{{ $registration->registration_code }}">
                                <input type="hidden" name="target_team_id" id="target_team_id_input" value="">

                                <div class="space-y-5">
                                    @forelse($registration->teams as $tIdx => $team)
                                        @php
                                            $quota = $team->category ? $team->category->getRequiredTeamMembers() : 2;
                                            $existingMembers = is_array($team->members_list) 
                                                ? $team->members_list 
                                                : (is_string($team->members_list) ? json_decode($team->members_list, true) : []);
                                            if (!is_array($existingMembers)) $existingMembers = [];
                                            $filledCount = count(array_filter($existingMembers, fn($item) => !empty(is_array($item) ? ($item['name'] ?? '') : $item)));
                                            $isTeamOverQuota = ($filledCount > $quota);
                                            $isTeamComplete = ($filledCount === $quota);
                                        @endphp

                                        <input type="hidden" name="teams[{{ $team->id }}][team_id]" value="{{ $team->id }}">

                                        <!-- Kartu Per Regu -->
                                        <div class="bg-white border-2 {{ $isTeamOverQuota ? 'border-rose-400 shadow-xs' : ($isTeamComplete ? 'border-emerald-300 shadow-2xs' : 'border-slate-200 hover:border-slate-300') }} rounded-2xl overflow-hidden transition space-y-0">
                                            @if($isTeamOverQuota)
                                                <div class="px-4 py-2 bg-rose-600 text-white text-[11px] font-bold flex items-center justify-between gap-2">
                                                    <span><i class="fa-solid fa-circle-exclamation mr-1"></i> Regu ini tercatat {{ $filledCount }} peserta (maksimal {{ $quota }} orang). Form di bawah menampilkan {{ $quota }} slot resmi &mdash; sesuaikan lalu klik Simpan.</span>
                                                </div>
                                            @endif
                                            
                                            <!-- Team Card Header -->
                                            <div class="p-4 bg-gradient-to-r from-slate-50 via-emerald-50/40 to-slate-50 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                                <div class="space-y-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-black text-slate-900 text-sm sm:text-base">
                                                            {{ $tIdx + 1 }}. {{ $team->category?->name ?? '-' }}
                                                        </span>
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $team->category?->gender_category === 'Putra' ? 'bg-blue-100 text-blue-800 border border-blue-200' : ($team->category?->gender_category === 'Putri' ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-200 text-slate-700 border border-slate-300') }}">
                                                            {{ $team->category?->gender_category ?? 'Umum' }}
                                                        </span>
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                                            {{ $team->team_label ?: $team->team_name }}
                                                        </span>
                                                        @if($team->order_number)
                                                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono bg-amber-100 text-amber-900 border border-amber-300">
                                                                No. Tampil: {{ $team->order_number }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="flex items-center gap-3 text-xs text-slate-600">
                                                        <span class="inline-flex items-center gap-1 font-semibold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                                            <i class="fa-solid fa-user-check text-emerald-600"></i> Kuota Resmi: <strong>{{ $quota }} Orang Anggota</strong>
                                                        </span>
                                                        @if($isTeamComplete)
                                                            <span class="text-emerald-700 font-bold inline-flex items-center gap-1">
                                                                <i class="fa-solid fa-circle-check text-emerald-600"></i> Lengkap ({{ $filledCount }}/{{ $quota }})
                                                            </span>
                                                        @else
                                                            <span class="text-amber-700 font-bold inline-flex items-center gap-1">
                                                                <i class="fa-solid fa-circle-exclamation text-amber-500"></i> Terisi {{ $filledCount }}/{{ $quota }} Anggota
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Tombol Simpan Regu Ini -->
                                                <button type="button" @click="saveSpecificTeam({{ $team->id }})" class="shrink-0 px-4 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 self-start md:self-auto cursor-pointer">
                                                    <i class="fa-solid fa-floppy-disk text-emerald-400"></i>
                                                    <span>Simpan Regu Ini</span>
                                                </button>
                                            </div>

                                            <!-- Form Baris Anggota Sesuai Kuota Resmi -->
                                            <div class="p-4 sm:p-5 space-y-3 bg-slate-50/30">
                                                <div class="hidden md:grid grid-cols-12 gap-3 text-[11px] font-extrabold text-slate-600 uppercase tracking-wider px-2">
                                                    <div class="col-span-2">Posisi / Slot</div>
                                                    <div class="col-span-4">Nama Lengkap Siswa <span class="text-rose-500">*</span></div>
                                                    <div class="col-span-2">NISN</div>
                                                    <div class="col-span-2">Jenis Kelamin</div>
                                                    <div class="col-span-2">Kelas</div>
                                                </div>

                                                @for($slot = 0; $slot < $quota; $slot++)
                                                    @php
                                                        $member = $existingMembers[$slot] ?? null;
                                                        $mName = is_array($member) ? ($member['name'] ?? ($member['nama'] ?? '')) : ($member ?? '');
                                                        $mNisn = is_array($member) ? ($member['nisn'] ?? '') : '';
                                                        $mGender = is_array($member) ? ($member['gender'] ?? '') : '';
                                                        $mClass = is_array($member) ? ($member['class_grade'] ?? ($member['kelas'] ?? '')) : '';
                                                        $mRole = is_array($member) ? ($member['role'] ?? ($member['peran'] ?? '')) : '';
                                                        if (empty($mRole)) {
                                                            if ($quota === 1) {
                                                                $mRole = 'Peserta';
                                                            } elseif ($slot === 0) {
                                                                $mRole = 'Ketua Regu';
                                                            } else {
                                                                $mRole = 'Anggota ' . $slot;
                                                            }
                                                        }
                                                        if (empty($mGender) && $team->category?->gender_category) {
                                                            if ($team->category?->gender_category === 'Putra') $mGender = 'L';
                                                            elseif ($team->category?->gender_category === 'Putri') $mGender = 'P';
                                                        }
                                                    @endphp

                                                    <div class="bg-white p-3 rounded-xl border border-slate-200/90 shadow-2xs space-y-2 md:space-y-0 md:grid md:grid-cols-12 md:gap-3 md:items-center">
                                                        
                                                        <!-- Posisi & Slot -->
                                                        <div class="md:col-span-2 flex items-center gap-2">
                                                            <span class="w-6 h-6 rounded-full {{ $slot === 0 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700' }} flex items-center justify-center text-xs font-black shrink-0">
                                                                {{ $slot + 1 }}
                                                            </span>
                                                            <div class="flex-1">
                                                                <input type="text" name="teams[{{ $team->id }}][members][{{ $slot }}][role]" value="{{ $mRole }}" class="w-full text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 focus:ring-1 focus:ring-emerald-500 focus:outline-none" placeholder="Jabatan">
                                                            </div>
                                                        </div>

                                                        <!-- Nama Lengkap Siswa -->
                                                        <div class="md:col-span-4">
                                                            <label class="block md:hidden text-[10px] font-bold text-slate-500 mb-0.5">Nama Lengkap Siswa *</label>
                                                            <input type="text" name="teams[{{ $team->id }}][members][{{ $slot }}][name]" value="{{ $mName }}" placeholder="Nama lengkap siswa (Wajib)" class="w-full text-xs font-semibold text-slate-900 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 focus:outline-none placeholder:text-slate-400">
                                                        </div>

                                                        <!-- NISN -->
                                                        <div class="md:col-span-2">
                                                            <label class="block md:hidden text-[10px] font-bold text-slate-500 mb-0.5">NISN (10 Digit)</label>
                                                            <input type="text" name="teams[{{ $team->id }}][members][{{ $slot }}][nisn]" value="{{ $mNisn }}" placeholder="NISN siswa" maxlength="20" class="w-full text-xs font-mono text-slate-700 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 focus:outline-none placeholder:text-slate-400">
                                                        </div>

                                                        <!-- Jenis Kelamin -->
                                                        <div class="md:col-span-2">
                                                            <label class="block md:hidden text-[10px] font-bold text-slate-500 mb-0.5">Jenis Kelamin</label>
                                                            <select name="teams[{{ $team->id }}][members][{{ $slot }}][gender]" class="w-full text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg px-2.5 py-2 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 focus:outline-none cursor-pointer">
                                                                <option value="">Pilih Gender</option>
                                                                <option value="L" {{ strtoupper($mGender) === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                                                <option value="P" {{ strtoupper($mGender) === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                                                            </select>
                                                        </div>

                                                        <!-- Kelas -->
                                                        <div class="md:col-span-2">
                                                            <label class="block md:hidden text-[10px] font-bold text-slate-500 mb-0.5">Kelas</label>
                                                            <input type="text" name="teams[{{ $team->id }}][members][{{ $slot }}][class_grade]" value="{{ $mClass }}" placeholder="Misal: 5A, 6B" class="w-full text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg px-3 py-2 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 focus:outline-none placeholder:text-slate-400">
                                                        </div>
                                                    </div>
                                                @endfor
                                            </div>
                                        </div>
                                    @empty
                                        <div class="bg-white rounded-2xl p-8 text-center text-slate-500">
                                            Belum ada regu yang terdaftar pada kontingen ini.
                                        </div>
                                    @endforelse
                                </div>

                                <!-- Action Footer Web Form: Simpan Seluruh Regu -->
                                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-emerald-300 shadow-md flex flex-col sm:flex-row items-center justify-between gap-4 mt-6">
                                    <div class="text-xs text-slate-600 flex items-center gap-2">
                                        <i class="fa-solid fa-shield-halved text-emerald-600 text-lg"></i>
                                        <span>Data yang disimpan akan otomatis memperbarui <strong>Kartu Peserta Resmi</strong> seluruh regu.</span>
                                    </div>
                                    <button type="submit" @click="saveAllTeams()" class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-gradient-to-r from-[#107c41] to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white font-black text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 active:scale-95 cursor-pointer">
                                        <i class="fa-solid fa-floppy-disk text-base"></i>
                                        <span>Simpan &amp; Perbarui Seluruh Anggota Peserta</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- ================= METODE 2: UNGGAH FILE EXCEL MASSAL ================= -->
                        <div x-show="participantInputMode === 'excel'" x-cloak class="space-y-6">
                            
                            <!-- Header & Download Template Box -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white/95 border border-emerald-200 rounded-2xl p-4 sm:p-5 shadow-2xs">
                                <div>
                                    <h4 class="font-extrabold text-slate-800 text-sm flex items-center gap-2">
                                        <i class="fa-solid fa-file-excel text-emerald-600"></i>
                                        <span>Unggah Massal Berkas Peserta Lomba (Excel)</span>
                                    </h4>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Unduh template resmi kontingen Anda yang sudah memuat seluruh cabang lomba dan kategori regu yang Anda ikuti.
                                    </p>
                                </div>
                                <a href="{{ route('lomba.status.download-template', $registration->registration_code) }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-[#107c41] to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white font-extrabold text-xs rounded-xl shadow-xs transition cursor-pointer">
                                    <i class="fa-solid fa-cloud-arrow-down"></i>
                                    <span>Unduh Template Excel Massal (.xlsx)</span>
                                </a>
                            </div>

                            <!-- 3 Langkah Alur Pengisian & Unggah -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                                <div class="bg-white/95 border border-emerald-200 rounded-2xl p-4 shadow-2xs space-y-1.5">
                                    <div class="flex items-center gap-2 font-bold text-slate-800">
                                        <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">1</span>
                                        <span>Unduh Template Excel</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Klik tombol hijau di atas untuk mengunduh template Excel massal khusus kontingen Anda (No. Reg: <strong class="text-slate-700 font-mono">{{ $registration->registration_code }}</strong>).
                                    </p>
                                </div>

                                <div class="bg-white/95 border border-emerald-200 rounded-2xl p-4 shadow-2xs space-y-1.5">
                                    <div class="flex items-center gap-2 font-bold text-slate-800">
                                        <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">2</span>
                                        <span>Lengkapi Nama Peserta</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Buka file Excel, isi Nama Lengkap Siswa, NISN, Jenis Kelamin, Kelas, dan Jabatan untuk seluruh cabang lomba yang diikuti.
                                    </p>
                                </div>

                                <div class="bg-white/95 border border-emerald-200 rounded-2xl p-4 shadow-2xs space-y-1.5">
                                    <div class="flex items-center gap-2 font-bold text-slate-800">
                                        <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">3</span>
                                        <span>Unggah Berkas di Bawah</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Pilih file Excel yang telah selesai diisi, periksa ringkasan pratinjau peserta, lalu klik <strong>Unggah &amp; Simpan</strong>.
                                    </p>
                                </div>
                            </div>

                            <!-- Form Unggah Berkas Massal -->
                            <form action="{{ route('lomba.status.upload-mass-participants') }}" method="POST" enctype="multipart/form-data" class="space-y-4" id="form-upload-mass-status">
                                @csrf
                                <input type="hidden" name="registration_code" value="{{ $registration->registration_code }}">

                                <!-- File Upload Dropzone Area -->
                                <div class="relative bg-white border-2 border-dashed border-emerald-300 hover:border-emerald-500 rounded-2xl p-6 sm:p-8 text-center transition cursor-pointer group shadow-2xs" onclick="document.getElementById('status_mass_file_input').click()">
                                    <input type="file" name="mass_participants_file" id="status_mass_file_input" accept=".xlsx,.xls,.csv" class="hidden" onchange="handleStatusMassExcelUpload(this)" required>

                                    <div class="flex flex-col items-center justify-center gap-2.5">
                                        <div class="w-14 h-14 rounded-2xl bg-emerald-50 group-hover:bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl transition">
                                            <i class="fa-solid fa-cloud-arrow-up"></i>
                                        </div>
                                        <div>
                                            <span class="text-sm font-bold text-slate-800 group-hover:text-emerald-700 transition">Klik untuk Memilih Berkas Excel Massal</span>
                                            <span class="text-xs text-slate-500 block mt-0.5">atau seret dan lepas berkas (.xlsx, .xls) yang telah Anda lengkapi ke area ini</span>
                                        </div>
                                        <div id="status-mass-file-badge" class="hidden inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-300 mt-1 shadow-2xs">
                                            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                                            <span id="status-mass-file-name">Template_Massal.xlsx</span>
                                            <span id="status-mass-file-size" class="text-emerald-700/70 text-[10px]"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Live AJAX Preview Container -->
                                <div id="status-mass-preview-container" class="hidden bg-emerald-50/80 border border-emerald-300 rounded-2xl p-4 sm:p-5 text-xs space-y-3.5 shadow-2xs">
                                    <div class="flex items-center justify-between gap-2 border-b border-emerald-200/90 pb-3">
                                        <div class="flex items-center gap-2 font-bold text-emerald-950 text-sm">
                                            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                                            <span id="status-mass-preview-title">0 Peserta Berhasil Terdeteksi</span>
                                        </div>
                                        <span class="text-[11px] text-emerald-700 font-semibold">Pratinjau Data Excel</span>
                                    </div>

                                    <div id="status-mass-preview-teams-list" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 max-h-72 overflow-y-auto pr-1">
                                        <!-- Dynamic Cards for each detected team -->
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
                                    <span class="text-xs text-slate-500">
                                        <i class="fa-solid fa-shield-halved text-emerald-600"></i> File Excel yang diunggah akan otomatis memutakhirkan form web di atas dan Kartu Peserta resmi.
                                    </span>
                                    <button type="submit" id="btn-submit-status-mass" class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-gradient-to-r from-[#107c41] to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white font-extrabold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2 active:scale-95 cursor-pointer">
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                        <span>Unggah &amp; Simpan Berkas Peserta Seluruh Regu</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- ================= 3. TAB NAVIGASI KONTEN (TABS VIEW SWITCHER) ================= -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <!-- Tab Header Bar -->
                    <div class="px-6 pt-4 border-b border-slate-200 flex items-center gap-3 overflow-x-auto bg-slate-50/70">
                        <button type="button" @click="activeTab = 'teams'" :class="activeTab === 'teams' ? 'border-red-600 text-red-600 bg-white font-black shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-bold'" class="px-4 py-3 border-b-2 rounded-t-xl text-xs sm:text-sm flex items-center gap-2 transition shrink-0">
                            <i class="fa-solid fa-people-group"></i>
                            <span>Cabang Lomba & Regu ({{ $registration->teams->count() }})</span>
                        </button>

                        @if($isVerified)
                            <button type="button" @click="activeTab = 'parking'" :class="activeTab === 'parking' ? 'border-red-600 text-red-600 bg-white font-black shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-bold'" class="px-4 py-3 border-b-2 rounded-t-xl text-xs sm:text-sm flex items-center gap-2 transition shrink-0">
                                <i class="fa-solid fa-square-parking"></i>
                                <span>Tiket Parkir & Alokasi ({{ $parkingTickets->count() }})</span>
                            </button>
                        @endif

                        <button type="button" @click="activeTab = 'guide'" :class="activeTab === 'guide' ? 'border-red-600 text-red-600 bg-white font-black shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 font-bold'" class="px-4 py-3 border-b-2 rounded-t-xl text-xs sm:text-sm flex items-center gap-2 transition shrink-0">
                            <i class="fa-solid fa-circle-question"></i>
                            <span>Panduan & Kontak Panitia</span>
                        </button>
                    </div>

                    <!-- TAB CONTENT BODY -->
                    <div class="p-6 sm:p-8">

                        <!-- TAB 1: CABANG LOMBA & REGU PESERTA -->
                        <div id="section-cabang-regu" x-show="activeTab === 'teams'" class="space-y-4 scroll-mt-24">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                                <div>
                                    <h3 class="font-black text-slate-900 text-base">Rincian Cabang Lomba & Regu Kontingen</h3>
                                    <p class="text-xs text-slate-500">Daftar regu yang telah terdaftar resmi beserta nomor urut tampil.</p>
                                </div>
                                <span class="text-xs font-bold text-slate-600 bg-slate-100 px-3 py-1 rounded-full self-start sm:self-auto">
                                    Total: {{ $registration->teams->count() }} Regu
                                </span>
                            </div>

                            <!-- Grid Kartu Regu (Modern 2-Column Responsive Cards) -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                                @forelse($registration->teams as $tIdx => $team)
                                    <div class="bg-slate-50/70 hover:bg-white border border-slate-200 hover:border-slate-300 rounded-2xl p-4 shadow-2xs hover:shadow-xs transition space-y-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="font-black text-slate-900 text-sm">
                                                        {{ $team->category?->name ?? '-' }}
                                                    </span>
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase {{ $team->category?->gender_category === 'Putra' ? 'bg-blue-100 text-blue-800' : ($team->category?->gender_category === 'Putri' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700') }}">
                                                        {{ $team->category?->gender_category ?? 'Umum' }}
                                                    </span>
                                                    @if($hasFollowup)
                                                        @php
                                                            $isFollowupTeam = $team->created_at && $registration->created_at && $team->created_at->gt($registration->created_at->addMinutes(1));
                                                        @endphp
                                                        @if($isFollowupTeam)
                                                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider {{ $hasPendingFollowup ? 'bg-amber-100 text-amber-900 border border-amber-300 animate-pulse' : 'bg-indigo-100 text-indigo-900 border border-indigo-200' }}">
                                                                <i class="fa-solid fa-plus-circle text-amber-600"></i> Pendaftaran Susulan
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 text-slate-700 border border-slate-200">
                                                                Pendaftaran Ke-1
                                                            </span>
                                                        @endif
                                                    @endif
                                                </div>
                                                <div class="text-xs font-bold text-slate-700 mt-1">
                                                    {{ $team->team_name }}
                                                    @if($team->full_order_code)
                                                        &bull; <span class="font-mono text-slate-500 text-[11px] font-semibold">{{ $team->full_order_code }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <!-- Nomor Urut Tampil Badge Emas -->
                                            @if($team->order_number)
                                                <div class="shrink-0 text-right">
                                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-black font-mono bg-amber-100 text-amber-950 border border-amber-300 shadow-2xs">
                                                        <i class="fa-solid fa-flag-checkered text-amber-600"></i> No. Urut: {{ $team->order_number }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Members List / Roster -->
                                        @php
                                            $members = is_array($team->members_list) ? $team->members_list : (is_string($team->members_list) ? json_decode($team->members_list, true) : []);
                                        @endphp
                                        <div class="bg-white rounded-xl p-3 border border-slate-200/80 text-xs space-y-2">
                                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-700">
                                                <span class="flex items-center gap-1.5">
                                                    <i class="fa-solid fa-users text-rose-600"></i>
                                                    <span>Anggota Regu ({{ count($members) }} Orang):</span>
                                                </span>
                                                @if($team->members_file_url)
                                                    <a href="{{ $team->members_file_url }}" target="_blank" class="text-emerald-700 hover:text-emerald-900 inline-flex items-center gap-1 font-semibold text-[10px]">
                                                        <i class="fa-solid fa-file-excel"></i> File Excel
                                                    </a>
                                                @endif
                                            </div>

                                            @if(!empty($members))
                                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                                    @foreach($members as $mIdx => $m)
                                                        @php
                                                            $mName = is_array($m) ? ($m['name'] ?? ($m['nama'] ?? 'Peserta')) : $m;
                                                            $mRole = is_array($m) && !empty($m['role'] ?? ($m['peran'] ?? '')) ? ' (' . ($m['role'] ?? $m['peran']) . ')' : '';
                                                        @endphp
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-medium bg-slate-50 border border-slate-200 text-slate-800">
                                                            <span class="font-bold text-slate-400">{{ $mIdx + 1 }}.</span>
                                                            <span>{{ $mName }}{{ $mRole }}</span>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-[11px] text-slate-400 italic">Daftar nama anggota regu belum diunggah.</p>
                                            @endif
                                        </div>

                                        <!-- Footer card: Scoring Type & Mutation Actions -->
                                        @php
                                            $isTeamActive = $team->is_active !== false;
                                            $pendingMutation = $team->relationLoaded('mutations')
                                                ? $team->mutations->firstWhere('status', 'pending')
                                                : null;
                                            $oldWaveForTeam = (int) ($registration->registration_wave ?: 1);
                                            $teamCurrentFee = $team->category
                                                ? (float) ($team->category?->getFeeForWave($oldWaveForTeam) ?? 0)
                                                : (float) ($registration->event?->registration_fee ?: 0);
                                        @endphp

                                        @if(! $isTeamActive)
                                            <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-800 flex items-center gap-2">
                                                <i class="fa-solid fa-ban text-rose-600"></i>
                                                <div>
                                                    <strong>Regu Dibatalkan</strong>
                                                    @if($team->cancellation_reason)
                                                        &mdash; {{ $team->cancellation_reason }}
                                                    @endif
                                                </div>
                                            </div>
                                        @elseif($team->needs_member_reinput)
                                            <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-[11px] text-amber-900 flex items-center justify-between gap-2">
                                                <span class="font-bold flex items-center gap-1.5">
                                                    <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                                                    Wajib Input Ulang {{ $team->category?->getRequiredTeamMembers() ?? 2 }} Anggota Peserta!
                                                </span>
                                                <a href="#form-web-participants" class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold text-[10px] shrink-0 transition">
                                                    Isi Peserta
                                                </a>
                                            </div>
                                        @endif

                                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500 pt-2 border-t border-slate-100">
                                            <span>
                                                Format Uji:
                                                <strong class="text-slate-700">
                                                    {{ $team->category?->scoring_type == 'standard_time' ? 'Ketangkasan / Waktu' : 'Penilaian Rubrik' }}
                                                </strong>
                                            </span>

                                            @if($isTeamActive && $registration->status !== 'rejected')
                                                @if($registration->is_checked_in)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 font-bold text-[10px]">
                                                        <i class="fa-solid fa-lock"></i> Sudah Check-In (Hubungi Panitia)
                                                    </span>
                                                @elseif($pendingMutation)
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 font-bold text-[10px]">
                                                        <i class="fa-solid fa-clock"></i>
                                                        Menunggu Verifikasi {{ $pendingMutation->type_label }}
                                                    </span>
                                                @else
                                                    <div class="flex items-center gap-1.5">
                                                        <button type="button"
                                                                onclick="openMutationModal({{ Js::from([
                                                                    'team_id' => $team->id,
                                                                    'team_name' => $team->team_name,
                                                                    'from_category_id' => $team->competition_category_id,
                                                                    'from_category_name' => ($team->category?->name ?? '-') . ($team->category?->gender_category && $team->category?->gender_category !== 'Umum' ? ' (' . $team->category?->gender_category . ')' : ''),
                                                                    'from_required_members' => $team->category?->getRequiredTeamMembers() ?? 2,
                                                                    'old_fee' => $teamCurrentFee,
                                                                    'old_wave' => $oldWaveForTeam,
                                                                    'default_type' => 'switch',
                                                                ]) }})"
                                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 font-bold text-[10px] transition">
                                                            <i class="fa-solid fa-right-left"></i> Pindah Lomba
                                                        </button>
                                                        <button type="button"
                                                                onclick="openMutationModal({{ Js::from([
                                                                    'team_id' => $team->id,
                                                                    'team_name' => $team->team_name,
                                                                    'from_category_id' => $team->competition_category_id,
                                                                    'from_category_name' => ($team->category?->name ?? '-') . ($team->category?->gender_category && $team->category?->gender_category !== 'Umum' ? ' (' . $team->category?->gender_category . ')' : ''),
                                                                    'from_required_members' => $team->category?->getRequiredTeamMembers() ?? 2,
                                                                    'old_fee' => $teamCurrentFee,
                                                                    'old_wave' => $oldWaveForTeam,
                                                                    'default_type' => 'cancel',
                                                                ]) }})"
                                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[10px] transition">
                                                            <i class="fa-solid fa-xmark"></i> Batal
                                                        </button>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-2 text-center py-8 text-slate-400">
                                        <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300"></i>
                                        <p class="font-bold text-sm text-slate-600">Belum ada regu yang didaftarkan</p>
                                    </div>
                                @endforelse
                            </div>

                            @if($registration->relationLoaded('mutations') && $registration->mutations->isNotEmpty())
                                <div class="mt-6 pt-5 border-t border-slate-200 space-y-3">
                                    <h4 class="font-extrabold text-xs uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                        <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
                                        Riwayat Pengajuan Pindah / Pembatalan Cabang Lomba ({{ $registration->mutations->count() }})
                                    </h4>
                                    <div class="space-y-2.5">
                                        @foreach($registration->mutations as $mut)
                                            <div class="p-3.5 rounded-2xl border {{ $mut->status === 'approved' ? 'bg-emerald-50/40 border-emerald-200' : ($mut->status === 'rejected' ? 'bg-rose-50/40 border-rose-200' : 'bg-blue-50/40 border-blue-200') }} text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                <div class="space-y-0.5">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase {{ $mut->mutation_type === 'switch' ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800' }}">
                                                            {{ $mut->type_label }}
                                                        </span>
                                                        <strong class="text-slate-900">
                                                            {{ $mut->fromCategory?->name ?? '-' }}
                                                            @if($mut->mutation_type === 'switch' && $mut->toCategory)
                                                                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400 mx-1"></i>
                                                                {{ $mut->toCategory->name }}
                                                            @endif
                                                        </strong>
                                                    </div>
                                                    <div class="text-[11px] text-slate-600">
                                                        @if((float) $mut->fee_difference > 0)
                                                            Kekurangan Biaya: <strong class="text-rose-700 font-mono">+Rp {{ number_format($mut->fee_difference, 0, ',', '.') }}</strong>
                                                        @elseif($mut->refund_policy === 'refund' && (float) $mut->refund_amount > 0)
                                                            Refund: <strong class="text-emerald-700 font-mono">Rp {{ number_format($mut->refund_amount, 0, ',', '.') }}</strong>
                                                            ({{ $mut->refund_status === 'completed' ? 'Sudah Ditransfer' : 'Menunggu Transfer Bendahara' }})
                                                        @elseif($mut->refund_policy === 'non_refundable')
                                                            Kebijakan Dana: <strong>Hangus / Non-Refundable</strong>
                                                        @else
                                                            Selisih Biaya: <strong class="font-mono">Rp 0</strong>
                                                        @endif
                                                        @if($mut->admin_notes)
                                                            &bull; Catatan Panitia: <em>{{ $mut->admin_notes }}</em>
                                                        @endif
                                                    </div>
                                                </div>
                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase shrink-0 self-start sm:self-center {{ $mut->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($mut->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                                    {{ $mut->status_label }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- MODAL PENGAJUAN PINDAH / BATAL CABANG LOMBA -->
                        <div id="participantMutationModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs overflow-y-auto">
                            <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-xl w-full overflow-hidden my-6">
                                <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                                    <div>
                                        <h3 class="font-black text-base text-slate-900">Pengajuan Pindah / Batal Mata Lomba</h3>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Tarif cabang tujuan mengikuti <strong>Gelombang {{ $mutationTargetWave ?? 2 }}</strong> (gelombang berjalan).</p>
                                    </div>
                                    <button type="button" onclick="closeMutationModal()" class="w-8 h-8 rounded-xl hover:bg-slate-200 text-slate-500 flex items-center justify-center transition">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>

                                <form action="{{ route('lomba.status.mutations.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                                    @csrf
                                    <input type="hidden" name="registration_code" value="{{ $registration->registration_code }}">
                                    <input type="hidden" name="team_id" id="mut_team_id">
                                    <input type="hidden" name="mutation_type" id="mut_type_input" value="switch">

                                    <!-- Mode Switch Tabs -->
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <button type="button" id="tabBtnSwitch" onclick="setMutationType('switch')" class="py-2.5 px-3 rounded-xl border-2 text-xs font-extrabold transition flex items-center justify-center gap-2 border-blue-600 bg-blue-50 text-blue-700">
                                            <i class="fa-solid fa-right-left"></i> Pindah Mata Lomba
                                        </button>
                                        <button type="button" id="tabBtnCancel" onclick="setMutationType('cancel')" class="py-2.5 px-3 rounded-xl border-2 text-xs font-extrabold transition flex items-center justify-center gap-2 border-slate-200 bg-slate-50 text-slate-600">
                                            <i class="fa-solid fa-ban"></i> Batal Ikut Lomba Ini
                                        </button>
                                    </div>

                                    <!-- Cabang Asal -->
                                    <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Cabang Lomba Asal</div>
                                        <div class="flex items-center justify-between gap-2 mt-1">
                                            <strong id="mut_from_label" class="text-slate-900 text-sm"></strong>
                                            <span id="mut_old_fee_label" class="font-mono font-bold text-slate-700"></span>
                                        </div>
                                    </div>

                                    <!-- Cabang Tujuan (khusus mode switch) -->
                                    <div id="mut_target_wrap">
                                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Cabang Lomba Tujuan (PMR {{ $registration->level }}) <span class="text-rose-500">*</span></label>
                                        <select name="to_category_id" id="mut_to_category" onchange="recalcMutationFee()" class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-none focus:border-blue-500">
                                            <option value="">-- Pilih Cabang Lomba Tujuan --</option>
                                            @foreach(($mutationCategories ?? collect()) as $mc)
                                                <option value="{{ $mc['id'] }}"
                                                        data-fee="{{ $mc['fee'] }}"
                                                        data-members="{{ $mc['required_members'] }}"
                                                        data-name="{{ $mc['name'] }}"
                                                        {{ $mc['is_full'] ? 'disabled' : '' }}>
                                                    {{ $mc['name'] }}{{ $mc['gender_category'] && $mc['gender_category'] !== 'Umum' ? ' ('.$mc['gender_category'].')' : '' }} — Rp {{ number_format($mc['fee'], 0, ',', '.') }} ({{ $mc['required_members'] }} Org • {{ $mc['is_full'] ? 'PENUH' : 'Sisa '.$mc['remaining_quota'].' Slot' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Ringkasan Kalkulasi Biaya -->
                                    <div id="mut_fee_box" class="p-4 rounded-2xl bg-amber-50/80 border border-amber-300 text-xs space-y-1.5">
                                        <div class="flex justify-between text-slate-600">
                                            <span id="mut_calc_new_label">Tarif Cabang Baru (Gel. {{ $mutationTargetWave ?? 2 }}):</span>
                                            <strong id="mut_calc_new_val" class="font-mono text-slate-900">Rp 0</strong>
                                        </div>
                                        <div class="flex justify-between text-slate-600">
                                            <span>Pembayaran Cabang Lama:</span>
                                            <strong id="mut_calc_old_val" class="font-mono text-emerald-700">- Rp 0</strong>
                                        </div>
                                        <div class="pt-2 mt-1 border-t border-amber-300/80 flex items-center justify-between font-black text-sm">
                                            <span id="mut_calc_diff_label" class="text-slate-900">SELISIH BIAYA:</span>
                                            <span id="mut_calc_diff_val" class="font-mono text-pmr-primary">Rp 0</span>
                                        </div>
                                    </div>

                                    <!-- Upload Bukti Transfer Kekurangan (tampil jika fee_difference > 0) -->
                                    <div id="mut_payment_proof_wrap" class="hidden space-y-2 p-3.5 bg-red-50/60 border border-red-200 rounded-xl text-xs">
                                        <div class="font-bold text-red-900">Upload Bukti Transfer Kekurangan Biaya <span class="text-rose-600">*</span></div>
                                        @if(! empty($mutationBankInfo['bank_name']))
                                            <div class="text-[11px] text-slate-700 bg-white px-3 py-2 rounded-lg border border-red-100">
                                                Transfer ke: <strong>{{ $mutationBankInfo['bank_name'] }}</strong> &bull;
                                                <span class="font-mono font-bold">{{ $mutationBankInfo['account_number'] ?? '-' }}</span>
                                                a.n. <strong>{{ $mutationBankInfo['account_holder'] ?? 'Panitia SBB' }}</strong>
                                            </div>
                                        @endif
                                        <input type="file" name="payment_proof" id="mut_payment_proof_input" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-pmr-primary file:text-white bg-white border border-slate-200 rounded-xl p-1.5">
                                    </div>

                                    <!-- Info Rekening Refund (tampil jika cancel atau lebih bayar) -->
                                    <div id="mut_refund_bank_wrap" class="hidden space-y-1.5">
                                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Rekening Tujuan Pengembalian / Refund (Opsional)</label>
                                        <input type="text" name="refund_bank_info" placeholder="Contoh: Bank BJB 0123456789 a.n. Nama Pembina" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-blue-500">
                                        <p class="text-[11px] text-slate-500">Persetujuan &amp; status pengembalian dana (Refund / Non-Refundable) akan diproses oleh bendahara panitia.</p>
                                    </div>

                                    <!-- Alasan -->
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alasan Pengajuan <span class="text-rose-500">*</span></label>
                                        <textarea name="reason" rows="2" required placeholder="Tuliskan alasan pindah cabang atau pembatalan regu..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-blue-500"></textarea>
                                    </div>

                                    <!-- Warning Reset Peserta -->
                                    <div id="mut_reinput_warning" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                                        <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i>
                                        <strong>Penting:</strong> Setelah disetujui panitia, daftar nama anggota &amp; nomor urut regu lama akan otomatis di-reset dan Anda wajib menginput ulang anggota peserta sesuai cabang lomba baru.
                                    </div>

                                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                                        <button type="button" onclick="closeMutationModal()" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">Batal</button>
                                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-black bg-pmr-primary hover:bg-pmr-dark text-white shadow-md transition flex items-center gap-2">
                                            <i class="fa-solid fa-paper-plane"></i>
                                            <span>Kirim Pengajuan ke Panitia</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <script>
                            let currentMutData = null;

                            function formatRupiahMut(val) {
                                return 'Rp ' + Math.round(Math.abs(val)).toLocaleString('id-ID');
                            }

                            function openMutationModal(data) {
                                currentMutData = data;
                                document.getElementById('mut_team_id').value = data.team_id;
                                document.getElementById('mut_from_label').textContent = data.from_category_name + ' (' + data.from_required_members + ' Org/Regu)';
                                document.getElementById('mut_old_fee_label').textContent = formatRupiahMut(data.old_fee) + ' (Gel. ' + data.old_wave + ')';

                                const select = document.getElementById('mut_to_category');
                                if (select) {
                                    select.value = '';
                                    Array.from(select.options).forEach(opt => {
                                        if (!opt.value) return;
                                        const isSame = parseInt(opt.value) === parseInt(data.from_category_id);
                                        opt.hidden = isSame;
                                    });
                                }

                                setMutationType(data.default_type || 'switch');
                                const modal = document.getElementById('participantMutationModal');
                                modal.classList.remove('hidden');
                                modal.classList.add('flex');
                            }

                            function closeMutationModal() {
                                const modal = document.getElementById('participantMutationModal');
                                modal.classList.add('hidden');
                                modal.classList.remove('flex');
                            }

                            function setMutationType(type) {
                                document.getElementById('mut_type_input').value = type;
                                const btnSwitch = document.getElementById('tabBtnSwitch');
                                const btnCancel = document.getElementById('tabBtnCancel');
                                const targetWrap = document.getElementById('mut_target_wrap');
                                const targetSelect = document.getElementById('mut_to_category');
                                const reinputWarn = document.getElementById('mut_reinput_warning');

                                if (type === 'switch') {
                                    btnSwitch.className = 'py-2.5 px-3 rounded-xl border-2 text-xs font-extrabold transition flex items-center justify-center gap-2 border-blue-600 bg-blue-50 text-blue-700';
                                    btnCancel.className = 'py-2.5 px-3 rounded-xl border-2 text-xs font-extrabold transition flex items-center justify-center gap-2 border-slate-200 bg-slate-50 text-slate-600';
                                    targetWrap.classList.remove('hidden');
                                    targetSelect.required = true;
                                    reinputWarn.classList.remove('hidden');
                                } else {
                                    btnCancel.className = 'py-2.5 px-3 rounded-xl border-2 text-xs font-extrabold transition flex items-center justify-center gap-2 border-rose-600 bg-rose-50 text-rose-700';
                                    btnSwitch.className = 'py-2.5 px-3 rounded-xl border-2 text-xs font-extrabold transition flex items-center justify-center gap-2 border-slate-200 bg-slate-50 text-slate-600';
                                    targetWrap.classList.add('hidden');
                                    targetSelect.required = false;
                                    targetSelect.value = '';
                                    reinputWarn.classList.add('hidden');
                                }

                                recalcMutationFee();
                            }

                            function recalcMutationFee() {
                                if (!currentMutData) return;
                                const type = document.getElementById('mut_type_input').value;
                                const oldFee = parseFloat(currentMutData.old_fee || 0);
                                let newFee = 0;

                                if (type === 'switch') {
                                    const select = document.getElementById('mut_to_category');
                                    const opt = select.options[select.selectedIndex];
                                    newFee = opt && opt.value ? parseFloat(opt.getAttribute('data-fee') || 0) : 0;
                                }

                                const diff = type === 'cancel' ? -oldFee : (newFee - oldFee);

                                document.getElementById('mut_calc_new_val').textContent = type === 'cancel' ? 'Rp 0 (Dibatalkan)' : formatRupiahMut(newFee);
                                document.getElementById('mut_calc_old_val').textContent = '- ' + formatRupiahMut(oldFee);

                                const diffLabel = document.getElementById('mut_calc_diff_label');
                                const diffVal = document.getElementById('mut_calc_diff_val');
                                const proofWrap = document.getElementById('mut_payment_proof_wrap');
                                const proofInput = document.getElementById('mut_payment_proof_input');
                                const refundWrap = document.getElementById('mut_refund_bank_wrap');

                                if (type === 'switch' && !document.getElementById('mut_to_category').value) {
                                    diffLabel.textContent = 'SELISIH BIAYA:';
                                    diffVal.textContent = 'Pilih cabang tujuan';
                                    proofWrap.classList.add('hidden');
                                    proofInput.required = false;
                                    refundWrap.classList.add('hidden');
                                    return;
                                }

                                if (diff > 0) {
                                    diffLabel.textContent = 'KEKURANGAN BIAYA (TRANSFER):';
                                    diffVal.textContent = '+ ' + formatRupiahMut(diff);
                                    proofWrap.classList.remove('hidden');
                                    proofInput.required = true;
                                    refundWrap.classList.add('hidden');
                                } else if (diff < 0) {
                                    diffLabel.textContent = type === 'cancel' ? 'NOMINAL DIBATALKAN (OPSI REFUND):' : 'LEBIH BAYAR (OPSI REFUND):';
                                    diffVal.textContent = formatRupiahMut(diff);
                                    proofWrap.classList.add('hidden');
                                    proofInput.required = false;
                                    refundWrap.classList.remove('hidden');
                                } else {
                                    diffLabel.textContent = 'SELISIH BIAYA (IMPAS):';
                                    diffVal.textContent = 'Rp 0';
                                    proofWrap.classList.add('hidden');
                                    proofInput.required = false;
                                    refundWrap.classList.add('hidden');
                                }
                            }
                        </script>

                        <!-- TAB 2: TIKET PARKIR & ALOKASI KANTONG -->
                        @if($isVerified)
                            <div x-show="activeTab === 'parking'" x-cloak class="space-y-6">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-rose-600 bg-rose-50 px-2.5 py-0.5 rounded border border-rose-100">
                                            PENGELOLAAN PARKIR RESMI
                                        </span>
                                        <h3 class="font-black text-slate-900 text-base mt-1 flex items-center gap-2">
                                            <i class="fa-solid fa-square-parking text-rose-600"></i> Status Tiket Parkir & Alokasi Prioritas
                                        </h3>
                                        <p class="text-xs text-slate-500">
                                            Tunjukkan e-tiket kepada petugas di gerbang kantong parkir saat kedatangan hari-H lomba.
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2 flex-wrap">
                                        @if($hasTickets)
                                            <a href="{{ route('parking.school-tickets', $registration->registration_code) }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-sm transition flex items-center gap-1.5">
                                                <i class="fa-solid fa-print"></i> Cetak Semua E-Tiket Sekaligus (PDF)
                                            </a>
                                        @endif
                                        @if(!$isExpired && $hasRemainingQuota)
                                            <button type="button" @click="openModal()" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                                                <i class="fa-solid fa-plus text-rose-400"></i> Tambah Kendaraan (Gratis)
                                            </button>
                                        @elseif($isExpired)
                                            <button type="button" @click="openModal()" class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-amber-600 to-yellow-600 hover:from-amber-700 hover:to-yellow-700 text-white font-black text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                                                <i class="fa-solid fa-ticket text-yellow-200"></i> Tambah Kendaraan (Tarif Umum Floating)
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <!-- POLICY NOTICE: DEADLINE & FLOATING PARKIR -->
                                @if(!$isExpired && $parkingDeadline)
                                    <div class="bg-blue-50/90 border border-blue-200 rounded-2xl p-4 flex items-start gap-3 text-xs text-blue-900">
                                        <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 text-sm">
                                            <i class="fa-solid fa-clock"></i>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-black uppercase tracking-wider text-[10px] bg-blue-200 text-blue-800 px-2 py-0.5 rounded">KETENTUAN PENDAFTARAN PARKIR KONTINGEN</span>
                                                <span class="text-blue-700 font-bold">Batas Akhir Kuota Gratis: {{ $parkingDeadline->translatedFormat('l, d F Y - H:i') }} WIB</span>
                                            </div>
                                            <p class="text-[11px] text-blue-800 mt-1 leading-relaxed">
                                                Pendaftaran kendaraan untuk parkir paling lambat dilakukan <strong>1 hari setelah penutupan pendaftaran lomba Gelombang ke-2</strong>. Bila pendaftaran dilakukan sebelum batas waktu tersebut, sekolah berhak atas <strong>fasilitas kuota parkir kontingen resmi gratis</strong>. Namun bila pendaftaran kendaraan dilakukan <strong>setelah batas waktu yang ditentukan (melewati batas waktu 1 hari setelah penutupan Gelombang 2)</strong>, maka akan dikenakan <strong>Tarif Parkir Umum</strong> dan penempatan lokasi menggunakan sistem <strong>Floating Parkir</strong> (disesuaikan dengan ketersediaan kuota parkir di masing-masing kantong parkir).
                                            </p>
                                        </div>
                                    </div>
                                @elseif($isExpired)
                                    <div class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 flex items-start gap-3 text-xs text-amber-950 shadow-2xs">
                                        <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 text-sm">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-black uppercase tracking-wider text-[10px] bg-amber-200 text-amber-900 px-2 py-0.5 rounded">KETENTUAN SETELAH BATAS WAKTU</span>
                                                <span class="text-amber-800 font-bold">Batas Waktu Ditutup: {{ $parkingDeadline?->translatedFormat('d F Y, H:i') ?? 'H+1 Gelombang 2' }} WIB</span>
                                            </div>
                                            <p class="text-[11px] text-amber-900 mt-1 leading-relaxed">
                                                Pendaftaran kendaraan parkir kontingen dilakukan <strong>setelah batas waktu yang ditentukan (melewati batas waktu 1 hari setelah penutupan pendaftaran lomba Gelombang ke-2)</strong>. Sesuai ketentuan panitia, pendaftaran kendaraan kini dikenakan <strong>Tarif Parkir Umum</strong> dan alokasi kantong parkir dialihkan ke sistem <strong>Floating Parkir</strong> (disesuaikan secara otomatis dengan ketersediaan kuota parkir di masing-masing kantong parkir).
                                            </p>
                                        </div>
                                    </div>
                                @endif

                                <!-- PRIORITY ALLOCATION HIGHLIGHT BANNER -->
                                @if($isTopPriority || (isset($criteria['is_top_priority']) && $criteria['is_top_priority']))
                                    <!-- Golden Award Priority Banner -->
                                    <div class="bg-gradient-to-r from-amber-500/20 via-yellow-500/15 to-amber-500/20 border-2 border-amber-400 rounded-3xl p-6 shadow-sm relative overflow-hidden">
                                        <div class="absolute -right-12 -top-12 w-40 h-40 bg-yellow-400/20 rounded-full blur-2xl pointer-events-none"></div>
                                        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                                            <div class="space-y-2">
                                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500 text-slate-950 shadow-sm">
                                                    <i class="fa-solid fa-star"></i> PRIORITAS PARKIR UTAMA DISETUJUI
                                                </div>
                                                <h4 class="text-xl font-black text-slate-950 tracking-tight uppercase">
                                                    {{ $assignedLocName ?: 'KANTONG PARKIR A (AREA KAMPUS UTAMA SMAN 1 CIAWI)' }}
                                                </h4>
                                                <p class="text-xs text-amber-950 font-medium leading-relaxed">
                                                    Selamat! Berdasarkan evaluasi 3 kriteria prioritas, kontingen Anda berhasil mendapatkan fasilitas parkir prioritas utama di area kampus depan SMAN 1 Ciawi.
                                                </p>

                                                <!-- 3-Pill Breakdown -->
                                                <div class="pt-2 flex flex-wrap gap-2 text-[11px] font-bold">
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-slate-900 border border-amber-300 shadow-2xs">
                                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                                        Semua Cabang Diikuti ({{ $criteria['categories_count'] ?? $registration->teams->pluck('competition_category_id')->unique()->count() }}/{{ $criteria['categories_total'] ?? 5 }} Cabang)
                                                    </span>
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-slate-900 border border-amber-300 shadow-2xs">
                                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                                        Kuota Regu Maksimal ({{ $registration->total_teams_count }} Regu Lengkap)
                                                    </span>
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-slate-900 border border-amber-300 shadow-2xs">
                                                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                                        Pendaftaran Tercepat (Peringkat #{{ $registration->parking_priority_rank ?? 1 }} Early Bird)
                                                    </span>
                                                </div>
                                            </div>

                                            @if($assignedLocation && $assignedLocation->gmaps_url)
                                                <a href="{{ $assignedLocation->gmaps_url }}" target="_blank" class="shrink-0 px-4 py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-yellow-300 font-extrabold text-xs shadow-md transition flex items-center gap-2">
                                                    <i class="fa-solid fa-location-dot text-rose-400"></i> Rute Maps SMANIC &rarr;
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @elseif($assignedLocation)
                                    <!-- Regular Location Banner -->
                                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-3xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                        <div>
                                            <span class="text-[10px] font-black uppercase tracking-wider text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full">
                                                LOKASI PARKIR RESMI DISETUJUI
                                            </span>
                                            <h4 class="text-base font-black text-slate-900 mt-1 uppercase">
                                                {{ $assignedLocation->name }}
                                            </h4>
                                            <p class="text-xs text-slate-600 mt-0.5">{{ $assignedLocation->address }}</p>
                                        </div>
                                        @if($assignedLocation->gmaps_url)
                                            <a href="{{ $assignedLocation->gmaps_url }}" target="_blank" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
                                                <i class="fa-solid fa-map-location-dot"></i> Buka Petunjuk Rute &rarr;
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <!-- Pending Notice -->
                                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 flex items-start gap-3 text-slate-700">
                                        <i class="fa-solid fa-clock-rotate-left text-amber-500 text-xl mt-0.5"></i>
                                        <div>
                                            <h4 class="font-bold text-sm text-slate-900">Data Kendaraan Terdaftar — Menunggu Penetapan Lokasi</h4>
                                            <p class="text-xs text-slate-600 mt-0.5">
                                                Panitia sedang memproses penempatan kantong parkir berdasarkan skor prioritas kontingen. Peringkat skor prioritas sekolah Anda: <strong>#{{ $registration->parking_priority_rank ?? '-' }}</strong>.
                                            </p>
                                        </div>
                                    </div>
                                @endif

                                <!-- Vehicle Cards Grid -->
                                @if($hasTickets)
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        @foreach($parkingTickets as $ticket)
                                            <div class="bg-white border border-slate-200 hover:border-slate-300 rounded-2xl p-4 shadow-2xs transition flex flex-col justify-between">
                                                <div>
                                                    <div class="flex items-center justify-between gap-2 mb-2">
                                                        @php
                                                            $vBadgeColor = match($ticket->vehicle_type) {
                                                                'r2_motor' => 'bg-purple-100 text-purple-800 border-purple-200',
                                                                'r4_elf' => 'bg-amber-100 text-amber-800 border-amber-200',
                                                                'r4_bus' => 'bg-rose-100 text-rose-800 border-rose-200',
                                                                default => 'bg-blue-100 text-blue-800 border-blue-200',
                                                            };
                                                        @endphp
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $vBadgeColor }}">
                                                                {{ $ticket->vehicle_type_label }}
                                                            </span>
                                                            @if($ticket->is_public)
                                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-amber-100 text-amber-900 border border-amber-200">
                                                                    Tarif Umum: {{ $ticket->formatted_fee }} (Floating)
                                                                </span>
                                                            @else
                                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-emerald-100 text-emerald-900 border border-emerald-200">
                                                                    Gratis (Kuota Resmi)
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <span class="font-mono text-xs font-black text-slate-600 bg-slate-100 px-2 py-0.5 rounded">
                                                            {{ $ticket->ticket_code }}
                                                        </span>
                                                    </div>

                                                    <div class="w-full h-4 barcode-strip rounded-xs mb-3 opacity-80"></div>

                                                    <div class="flex items-start justify-between gap-3 mb-2">
                                                        <div>
                                                            <span class="font-mono text-base font-black text-slate-900 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-300 inline-block shadow-2xs">
                                                                {{ $ticket->license_plate }}
                                                            </span>
                                                            <div class="text-xs font-bold text-slate-800 mt-1.5">
                                                                {{ $ticket->vehicle_brand ?: 'Kendaraan Kontingen' }}
                                                                @if($ticket->vehicle_color)
                                                                    <span class="text-slate-500 font-normal">({{ $ticket->vehicle_color }})</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="p-1 bg-white border border-slate-200 rounded-lg shrink-0">
                                                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=60x60&data={{ urlencode(route('parking.public-ticket', $ticket->qr_code_token)) }}" alt="QR" class="w-12 h-12">
                                                        </div>
                                                    </div>

                                                    <div class="text-[11px] text-slate-600 space-y-0.5 mb-3 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                                        <div>Pengemudi: <strong class="text-slate-800">{{ $ticket->driver_name ?: '-' }}</strong></div>
                                                        @if($ticket->driver_phone)
                                                            <div>WhatsApp: <strong class="text-slate-800 font-mono">{{ $ticket->driver_phone }}</strong></div>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <a href="{{ route('parking.public-ticket', $ticket->qr_code_token) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition flex items-center gap-1.5">
                                                            <i class="fa-solid fa-qrcode text-[10px] text-yellow-400"></i> Buka E-Tiket
                                                        </a>
                                                        @if($ticket->location && $ticket->location->gmaps_url)
                                                            <a href="{{ $ticket->location->gmaps_url }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1">
                                                                <i class="fa-solid fa-location-arrow text-rose-500"></i> Maps
                                                            </a>
                                                        @endif
                                                    </div>

                                                    @if($ticket->status === 'booked')
                                                        <form action="{{ route('lomba.delete-vehicle-ticket') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pendaftaran kendaraan {{ $ticket->license_plate }}?')">
                                                            @csrf
                                                            <input type="hidden" name="registration_code" value="{{ $registration->registration_code }}">
                                                            <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
                                                            <button type="submit" class="text-slate-400 hover:text-rose-600 p-1.5 text-xs transition" title="Hapus Kendaraan Ini">
                                                                <i class="fa-solid fa-trash-can"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center py-10 bg-slate-50 rounded-2xl border border-dashed border-slate-300">
                                        <i class="fa-solid fa-car-side text-4xl text-slate-300 mb-2"></i>
                                        <h4 class="font-bold text-sm text-slate-700">Belum Ada Kendaraan yang Didaftarkan</h4>
                                        @if(!$isExpired)
                                            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                                Sekolah Anda memiliki kuota resmi {{ $r4Allocated }} Mobil dan {{ $r2Allocated }} Motor. Daftarkan sebelum batas akhir ({{ $parkingDeadline?->translatedFormat('d F Y, H:i') ?? 'H+1 Gelombang 2' }} WIB) untuk mendapatkan tiket gratis.
                                            </p>
                                            <button type="button" @click="openModal()" class="mt-4 px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-black text-xs rounded-xl shadow transition cursor-pointer">
                                                <i class="fa-solid fa-plus mr-1"></i> Daftarkan Kendaraan Sekarang (Gratis)
                                            </button>
                                        @else
                                            <p class="text-xs text-amber-800 font-medium mt-1 max-w-md mx-auto leading-relaxed">
                                                Batas waktu pendaftaran kuota gratis resmi telah berakhir pada {{ $parkingDeadline?->translatedFormat('d F Y, H:i') ?? 'H+1 Gelombang 2' }} WIB. Anda dapat mendaftarkan kendaraan kontingen dengan <strong>Tarif Parkir Umum</strong> dan penempatan sistem <strong>Floating Parkir</strong>.
                                            </p>
                                            <button type="button" @click="openModal()" class="mt-4 px-5 py-2.5 bg-gradient-to-r from-amber-600 to-yellow-600 hover:from-amber-700 hover:to-yellow-700 text-white font-black text-xs rounded-xl shadow transition cursor-pointer">
                                                <i class="fa-solid fa-ticket mr-1"></i> Daftarkan Kendaraan (Tarif Umum Floating)
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- TAB 3: PANDUAN & KONTAK PANITIA -->
                        <div x-show="activeTab === 'guide'" x-cloak class="space-y-5">
                            <div class="pb-3 border-b border-slate-100">
                                <h3 class="font-black text-slate-900 text-base">Panduan Teknis & Bantuan Panitia</h3>
                                <p class="text-xs text-slate-500">Informasi penting pelaksanaan lomba Sua Bhakti Berkarya IV 2026.</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50 space-y-2">
                                    <div class="flex items-center gap-2 font-bold text-sm text-slate-900">
                                        <i class="fa-solid fa-book-bookmark text-rose-600"></i>
                                        <span>Buku Petunjuk Pelaksanaan (Juklak-Juknis)</span>
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        Pelajari tata tertib lomba, kriteria penilaian juri, dan ketentuan teknis tiap cabang lomba.
                                    </p>
                                    <a href="{{ route('lomba.index') }}#juklak" class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-600 hover:text-rose-700 pt-1">
                                        Lihat Juklak Juknis &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- ================= 4. MODAL POPUP REGISTRASI KENDARAAN ================= -->
                @if($isVerified)
                    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-xs transition-opacity" style="display: none;">
                        <div @click.away="closeModal()" class="bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] overflow-y-auto shadow-2xl border border-slate-200">
                            <!-- Modal Header -->
                            <div class="bg-gradient-to-r from-red-600 to-rose-700 text-white p-5 rounded-t-3xl relative">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="bg-white p-1 rounded-lg">
                                            <img src="{{ asset('images/logo_pmi_sman1ciawi_official.png') }}" alt="Logo PMI" class="h-7 w-auto">
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-black uppercase tracking-widest text-rose-200 block">SUA BHAKTI BERKARYA IV 2026</span>
                                            <h3 class="font-black text-base text-white leading-tight">
                                                {{ $isExpired ? 'Pendaftaran Kendaraan Kontingen (Tarif Umum Floating)' : 'Registrasi Kendaraan & E-Tiket Parkir' }}
                                            </h3>
                                        </div>
                                    </div>
                                    <button type="button" @click="closeModal()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition">✕</button>
                                </div>
                                <div class="mt-3 flex items-center gap-2 text-xs text-rose-100">
                                    <span class="font-mono bg-white/20 px-2 py-0.5 rounded font-bold">{{ $registration->registration_code }}</span>
                                    <span>&bull;</span>
                                    <span class="font-bold text-white uppercase">{{ $registration->school_name }}</span>
                                </div>
                            </div>

                            <form action="{{ route('lomba.register-vehicles') }}" method="POST" class="p-6 space-y-5">
                                @csrf
                                <input type="hidden" name="registration_code" value="{{ $registration->registration_code }}">

                                <!-- Quota Alert (Sebelum Batas Waktu) vs Policy Banner (Setelah Batas Waktu) -->
                                @if(!$isExpired)
                                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                        <div>
                                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">HAK KUOTA PARKIR RESMI KONTINGEN:</span>
                                            <p class="text-xs text-slate-700 mt-0.5">
                                                Berdasarkan <strong>{{ $registration->total_teams_count }} regu</strong> yang terdaftar, kuota gratis Anda:
                                            </p>
                                            @if($parkingDeadline)
                                                <p class="text-[11px] text-amber-700 font-bold mt-1">
                                                    <i class="fa-regular fa-clock"></i> Batas Klaim Gratis: {{ $parkingDeadline->translatedFormat('d F Y, H:i') }} WIB (H+1 Gelombang 2)
                                                </p>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="px-3 py-1.5 rounded-xl bg-blue-100 text-blue-900 border border-blue-200 font-bold text-xs flex items-center gap-1.5">
                                                <i class="fa-solid fa-car"></i> Sisa Mobil: <span class="font-black text-sm" x-text="dynamicR4Remaining"></span>
                                            </span>
                                            <span class="px-3 py-1.5 rounded-xl bg-purple-100 text-purple-900 border border-purple-200 font-bold text-xs flex items-center gap-1.5">
                                                <i class="fa-solid fa-motorcycle"></i> Sisa Motor: <span class="font-black text-sm" x-text="dynamicR2Remaining"></span>
                                            </span>
                                        </div>
                                    </div>
                                @else
                                    <div class="bg-amber-500/10 border-2 border-amber-400 rounded-2xl p-4 space-y-3">
                                        <div class="flex items-start gap-2.5 text-amber-950">
                                            <i class="fa-solid fa-triangle-exclamation text-amber-600 text-base mt-0.5 shrink-0"></i>
                                            <div>
                                                <h4 class="font-black text-xs uppercase tracking-wide text-amber-950">
                                                    Pendaftaran Melewati Batas Waktu (H+1 Penutupan Gelombang 2)
                                                </h4>
                                                <p class="text-[11px] text-amber-900 mt-0.5 leading-relaxed">
                                                    Pendaftaran kendaraan dilakukan setelah batas waktu yang ditentukan (melewati batas waktu 1 hari setelah penutupan pendaftaran lomba Gelombang ke-2 pada <strong>{{ $parkingDeadline?->translatedFormat('d F Y, H:i') ?? 'H+1 Gelombang 2' }} WIB</strong>). Maka pendaftaran dikenakan <strong>Tarif Parkir Umum</strong> dan penempatan lokasi menggunakan sistem <strong>Floating Parkir</strong> (disesuaikan dengan ketersediaan kuota parkir di masing-masing kantong parkir).
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Tarif Parkir Singkat -->
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                                            <div class="bg-white/90 p-2 rounded-xl border border-amber-200 text-center">
                                                <span class="text-slate-500 block text-[10px]">Motor (R2)</span>
                                                <span class="font-mono font-black text-slate-800">Rp {{ number_format($fareSetting->fare_r2_motor, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="bg-white/90 p-2 rounded-xl border border-amber-200 text-center">
                                                <span class="text-slate-500 block text-[10px]">Mobil (R4)</span>
                                                <span class="font-mono font-black text-slate-800">Rp {{ number_format($fareSetting->fare_r4_car, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="bg-white/90 p-2 rounded-xl border border-amber-200 text-center">
                                                <span class="text-slate-500 block text-[10px]">Minibus (Elf)</span>
                                                <span class="font-mono font-black text-slate-800">Rp {{ number_format($fareSetting->fare_r4_minibus, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="bg-white/90 p-2 rounded-xl border border-amber-200 text-center">
                                                <span class="text-slate-500 block text-[10px]">Bus Pariwisata</span>
                                                <span class="font-mono font-black text-slate-800">Rp {{ number_format($fareSetting->fare_r6_bus, 0, ',', '.') }}</span>
                                            </div>
                                        </div>

                                        <!-- Pilihan Metode Pembayaran -->
                                        <div class="pt-2 border-t border-amber-200/80">
                                            <span class="text-[10px] font-black uppercase text-amber-950 block mb-1.5">Pilih Metode Pembayaran:</span>
                                            <div class="grid grid-cols-2 gap-2 text-xs">
                                                <label class="flex items-center gap-2 p-2.5 bg-white rounded-xl border border-amber-200 cursor-pointer hover:border-amber-400">
                                                    <input type="radio" name="payment_method" value="cash" checked class="text-amber-600 focus:ring-amber-500">
                                                    <div>
                                                        <span class="font-bold text-slate-800 block text-xs">Tunai (Cash)</span>
                                                        <span class="text-[10px] text-slate-500">Bayar saat tiba di gerbang</span>
                                                    </div>
                                                </label>
                                                <label class="flex items-center gap-2 p-2.5 bg-white rounded-xl border border-amber-200 cursor-pointer hover:border-amber-400">
                                                    <input type="radio" name="payment_method" value="qris" class="text-amber-600 focus:ring-amber-500">
                                                    <div>
                                                        <span class="font-bold text-slate-800 block text-xs">QRIS Digital</span>
                                                        <span class="text-[10px] text-slate-500">Scan QRIS panitia di lokasi</span>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <!-- Dynamic Vehicle Rows -->
                                <div class="space-y-4">
                                    <template x-for="(veh, index) in vehicles" :key="index">
                                        <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/60 relative space-y-3">
                                            <div class="flex items-center justify-between">
                                                <span class="font-black text-xs text-slate-800 flex items-center gap-1.5">
                                                    <i class="fa-solid fa-car-side text-rose-600"></i>
                                                    <span x-text="'Kendaraan Kontingen #' + (index + 1)"></span>
                                                </span>
                                                <button type="button" x-show="vehicles.length > 1" @click="removeVehicle(index)" class="text-xs text-rose-600 hover:text-rose-800 font-bold flex items-center gap-1">
                                                    <i class="fa-solid fa-trash-can text-[10px]"></i> Hapus
                                                </button>
                                            </div>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <!-- Jenis Kendaraan -->
                                                <div>
                                                    <label class="text-[11px] font-bold text-slate-700 block mb-1">Jenis Kendaraan *</label>
                                                    <select :name="'vehicles[' + index + '][vehicle_type]'" x-model="veh.vehicle_type" required class="w-full text-xs font-bold bg-white border border-slate-300 rounded-xl px-3 py-2.5 text-slate-800 focus:outline-none focus:border-red-500 focus:ring-1 focus:ring-red-500">
                                                        <option value="r2_motor">Roda 2 Sepeda Motor</option>
                                                        <option value="r4_car">Roda 4 Mobil Pribadi / MPV / SUV</option>
                                                        <option value="r4_elf">Roda 4+ Minibus (Elf / HiAce)</option>
                                                        <option value="r4_bus">Roda 6+ Bus Besar Pariwisata</option>
                                                    </select>
                                                </div>

                                                <!-- Plat Nomor -->
                                                <div>
                                                    <label class="text-[11px] font-bold text-slate-700 block mb-1">Nomor Polisi (Plat) *</label>
                                                    <input type="text" :name="'vehicles[' + index + '][license_plate]'" x-model="veh.license_plate" required placeholder="Contoh: F 1845 EA" class="w-full text-xs font-mono font-black uppercase bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-red-500">
                                                </div>

                                                <!-- Merek & Tipe -->
                                                <div>
                                                    <label class="text-[11px] font-bold text-slate-700 block mb-1">Merek & Tipe Kendaraan</label>
                                                    <input type="text" :name="'vehicles[' + index + '][vehicle_brand]'" x-model="veh.vehicle_brand" placeholder="Contoh: Toyota Avanza / Isuzu Elf / Vario" class="w-full text-xs bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-red-500">
                                                </div>

                                                <!-- Warna Kendaraan -->
                                                <div>
                                                    <label class="text-[11px] font-bold text-slate-700 block mb-1">Warna Kendaraan</label>
                                                    <input type="text" :name="'vehicles[' + index + '][vehicle_color]'" x-model="veh.vehicle_color" placeholder="Contoh: Putih Metalik" class="w-full text-xs bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-red-500">
                                                </div>

                                                <!-- Nama Sopir -->
                                                <div>
                                                    <label class="text-[11px] font-bold text-slate-700 block mb-1">Nama Sopir / Pembina PJ</label>
                                                    <input type="text" :name="'vehicles[' + index + '][driver_name]'" x-model="veh.driver_name" placeholder="Contoh: Pak Hendra / Kak Rian" class="w-full text-xs bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-red-500">
                                                </div>

                                                <!-- No WA Sopir -->
                                                <div>
                                                    <label class="text-[11px] font-bold text-slate-700 block mb-1">No. WhatsApp Sopir (Koordinasi Hari-H)</label>
                                                    <input type="text" :name="'vehicles[' + index + '][driver_phone]'" x-model="veh.driver_phone" placeholder="Contoh: 08123456789" class="w-full text-xs font-mono bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-red-500">
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex items-center justify-between pt-2">
                                    <button type="button" @click="addVehicle()" :disabled="!canAddMore" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-700 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                                        <i class="fa-solid fa-plus text-rose-500"></i> Tambah Kendaraan Lainnya
                                    </button>
                                    <span class="text-[11px] text-slate-400 italic" x-show="!canAddMore">
                                        {{ $isExpired ? 'Maksimal 10 kendaraan per pengajuan.' : 'Maksimal sesuai sisa kuota resmi.' }}
                                    </span>
                                </div>

                                @if($isExpired)
                                    <div class="p-3.5 bg-amber-50 rounded-2xl border border-amber-200 flex items-center justify-between text-xs font-bold text-amber-950">
                                        <div>
                                            <span class="block text-[11px] text-amber-800">Total Tarif Parkir Umum (<span x-text="vehicles.length"></span> Kendaraan):</span>
                                            <span class="text-[10px] text-slate-500 font-normal">Penempatan: Floating Parkir (sesuai slot kantong tersedia)</span>
                                        </div>
                                        <span class="font-mono font-black text-base text-amber-900" x-text="formattedTotalFare"></span>
                                    </div>
                                @endif

                                <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                                    <button type="button" @click="closeModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">
                                        Tutup
                                    </button>
                                    <button type="submit" class="px-6 py-2.5 rounded-xl {{ $isExpired ? 'bg-gradient-to-r from-amber-600 to-yellow-600 hover:from-amber-700 hover:to-yellow-700' : 'bg-rose-600 hover:bg-rose-700' }} text-white font-extrabold text-xs shadow-md transition flex items-center gap-2 cursor-pointer">
                                        <i class="fa-solid fa-paper-plane"></i>
                                        <span>{{ $isExpired ? 'Kirim Pendaftaran (Tarif Umum Floating)' : 'Kirim Pendaftaran Kendaraan (Klaim Kuota Gratis)' }}</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

            </div>
        @elseif($code)
            <div class="bg-white rounded-3xl p-12 text-center border border-slate-200 shadow-sm max-w-lg mx-auto">
                <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-3xl mx-auto mb-4 border border-rose-100">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <h3 class="text-lg font-black text-slate-900">Kode Pendaftaran Tidak Ditemukan</h3>
                <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                    Kode registrasi <code class="font-mono font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded">{{ $code }}</code> tidak terdaftar dalam sistem. Mohon periksa kembali kode Anda (contoh: <code>SBB-U76922B</code>).
                </p>
                <div class="mt-6">
                    <a href="{{ route('lomba.status') }}" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-xs transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-arrow-rotate-left"></i> Coba Kode Lain
                    </a>
                </div>
            </div>
        @else
            <!-- State awal saat baru membuka /lomba/status tanpa parameter kode -->
            <div class="bg-white rounded-3xl p-10 sm:p-12 text-center border border-slate-200 shadow-sm max-w-xl mx-auto space-y-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-red-500/10 to-rose-500/20 text-rose-600 flex items-center justify-center text-3xl mx-auto border border-rose-200/60 shadow-inner">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <div>
                    <h3 class="text-lg font-black text-slate-900">Periksa Status Kontingen Anda</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
                        Masukkan kode pendaftaran resmi yang Anda terima saat mengirimkan formulir lomba untuk memeriksa status verifikasi, mengunduh e-Kwitansi resmi, dan mencetak Kartu Peserta.
                    </p>
                </div>
            </div>
        @endif

    </div>
</div>

@push('styles')
<style>
    .barcode-strip {
        background: repeating-linear-gradient(
            90deg,
            #000,
            #000 2px,
            #fff 2px,
            #fff 4px,
            #000 4px,
            #000 7px,
            #fff 7px,
            #fff 9px
        );
    }
</style>
@endpush

@push('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
<script>
    function statusPortalApp(config) {
        return {
            activeTab: 'teams',
            showModal: config.autoOpenModal || false,
            r4Remaining: config.r4Remaining || 0,
            r2Remaining: config.r2Remaining || 0,
            isExpired: config.isExpired || false,
            fares: config.fares || { r2_motor: 5000, r4_car: 10000, r4_elf: 25000, r4_bus: 50000 },
            copied: false,
            vehicles: [
                {
                    vehicle_type: (config.isExpired ? 'r4_car' : (config.r4Remaining > 0 ? 'r4_car' : 'r2_motor')),
                    license_plate: '',
                    vehicle_brand: '',
                    vehicle_color: '',
                    driver_name: '',
                    driver_phone: ''
                }
            ],
            copyCode(text) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2500);
                    });
                }
            },
            get r4Count() {
                return this.vehicles.filter(v => v.vehicle_type && v.vehicle_type !== 'r2_motor').length;
            },
            get r2Count() {
                return this.vehicles.filter(v => v.vehicle_type === 'r2_motor').length;
            },
            get dynamicR4Remaining() {
                return Math.max(0, this.r4Remaining - this.r4Count);
            },
            get dynamicR2Remaining() {
                return Math.max(0, this.r2Remaining - this.r2Count);
            },
            get totalFare() {
                return this.vehicles.reduce((sum, v) => sum + (this.fares[v.vehicle_type] || 0), 0);
            },
            get formattedTotalFare() {
                return 'Rp ' + this.totalFare.toLocaleString('id-ID');
            },
            get canAddMore() {
                if (this.isExpired) {
                    return this.vehicles.length < 10;
                }
                return (this.dynamicR4Remaining + this.dynamicR2Remaining) > 0;
            },
            openModal() {
                this.showModal = true;
            },
            closeModal() {
                this.showModal = false;
            },
            addVehicle() {
                if (this.canAddMore) {
                    let defaultType = 'r4_car';
                    if (!this.isExpired) {
                        defaultType = (this.dynamicR4Remaining > 0 ? 'r4_car' : 'r2_motor');
                    }
                    this.vehicles.push({
                        vehicle_type: defaultType,
                        license_plate: '',
                        vehicle_brand: '',
                        vehicle_color: '',
                        driver_name: '',
                        driver_phone: ''
                    });
                }
            },
            removeVehicle(index) {
                if (this.vehicles.length > 1) {
                    this.vehicles.splice(index, 1);
                }
            }
        };
    }

    function handleStatusMassExcelUpload(input) {
        const file = input.files && input.files[0];
        if (!file) return;

        const badge = document.getElementById('status-mass-file-badge');
        const nameEl = document.getElementById('status-mass-file-name');
        const sizeEl = document.getElementById('status-mass-file-size');
        const previewContainer = document.getElementById('status-mass-preview-container');
        const previewTitle = document.getElementById('status-mass-preview-title');
        const teamsList = document.getElementById('status-mass-preview-teams-list');

        if (badge && nameEl) {
            badge.classList.remove('hidden');
            nameEl.textContent = `Membaca ${file.name}...`;
            if (sizeEl) sizeEl.textContent = `(${(file.size / 1024).toFixed(1)} KB)`;
        }

        const formData = new FormData();
        formData.append('excel_file', file);
        formData.append('_token', '{{ csrf_token() }}');

        fetch('{{ route("lomba.parse-mass-excel") }}', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
            }
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(e => { throw new Error(e.message || 'Gagal membaca berkas Excel.'); });
            }
            return res.json();
        })
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Gagal membaca format Excel.');
            }

            if (nameEl) {
                nameEl.textContent = `${file.name} (${data.total_participants} Peserta, ${data.teams_count} Regu)`;
            }

            if (previewContainer && previewTitle && teamsList) {
                previewContainer.classList.remove('hidden');
                previewTitle.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i> ${data.total_participants} Peserta Terdeteksi (${data.teams_count} Regu)`;
                teamsList.innerHTML = '';

                if (Array.isArray(data.grouped) && data.grouped.length > 0) {
                    data.grouped.forEach(grp => {
                        const card = document.createElement('div');
                        card.className = 'bg-white rounded-xl p-3 border border-emerald-200/80 shadow-2xs space-y-1.5';
                        let membersHtml = '';
                        if (Array.isArray(grp.members)) {
                            membersHtml = grp.members.map((m, idx) => `
                                <div class="flex items-center justify-between text-[11px] text-slate-700">
                                    <span><strong>${idx + 1}.</strong> ${escapeStatusHtml(m.name || 'Peserta')}</span>
                                    <span class="text-[10px] text-slate-400">${escapeStatusHtml(m.role || '')}</span>
                                </div>
                            `).join('');
                        }

                        card.innerHTML = `
                            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                <span class="font-bold text-slate-800 text-xs">${escapeStatusHtml(grp.category_name)}</span>
                                <span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 px-1.5 py-0.5 rounded">${escapeStatusHtml(grp.team_label || 'Regu')}</span>
                            </div>
                            <div class="space-y-1 pt-1 max-h-36 overflow-y-auto">
                                ${membersHtml || '<span class="text-slate-400 italic">Tidak ada nama anggota</span>'}
                            </div>
                        `;
                        teamsList.appendChild(card);
                    });
                }
            }
        })
        .catch(err => {
            console.warn('Preview Excel Massal error:', err);
            if (nameEl) {
                nameEl.textContent = file.name;
            }
            if (previewContainer) {
                previewContainer.classList.add('hidden');
            }
        });
    }

    function saveSpecificTeam(teamId) {
        const targetInput = document.getElementById('target_team_id_input');
        const form = document.getElementById('form-web-participants');
        if (targetInput && form) {
            targetInput.value = teamId;
            form.submit();
        }
    }

    function saveAllTeams() {
        const targetInput = document.getElementById('target_team_id_input');
        const form = document.getElementById('form-web-participants');
        if (targetInput && form) {
            targetInput.value = '';
            form.submit();
        }
    }

    function escapeStatusHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }
</script>
@endpush
@endsection

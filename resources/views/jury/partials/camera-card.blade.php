@php
    $cameraTeam = $cameraTeam ?? $activeTeam ?? null;
    $cameraPhotos = $cameraPhotos ?? $activePhotos ?? collect();
@endphp

@if ($cameraTeam)
<div class="px-3 pt-3">
    <div class="bg-slate-900 rounded-2xl p-3 border border-slate-800 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold text-slate-200 flex items-center gap-1.5">
                <i class="fa-solid fa-camera text-sky-400"></i> Dokumentasi Foto Regu:
            </span>
            <span id="photo-count-badge" class="text-[9px] font-bold text-emerald-400 bg-emerald-950/60 px-2 py-0.5 rounded-full border border-emerald-500/30 shrink-0">
                <span id="photo-count-text">{{ $cameraPhotos->count() }} Foto Terlampir</span>
            </span>
        </div>

        <!-- Baris 1: Kamera Live (Depan/Belakang) & Pilih Galeri -->
        <div class="grid grid-cols-2 gap-2">
            <button type="button" onclick="openCameraModal()" class="py-2.5 px-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow flex items-center justify-center gap-1.5 active:scale-95 transition">
                <i class="fa-solid fa-camera"></i> Buka Kamera
            </button>
            <label for="gallery-file-input" class="py-2.5 px-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs rounded-xl border border-slate-700 flex items-center justify-center gap-1.5 active:scale-95 transition cursor-pointer">
                <i class="fa-solid fa-images text-slate-400"></i> Pilih Galeri
            </label>
        </div>

        <!-- Baris 2: Mode Cepat HP Jadul (Langsung Kamera Bawaan OS — Belakang & Depan) -->
        <div class="grid grid-cols-2 gap-2">
            <label for="fallback-camera-input" class="py-2 px-2 bg-emerald-950/70 hover:bg-emerald-900/70 text-emerald-300 font-bold text-[11px] rounded-xl border border-emerald-500/40 flex items-center justify-center gap-1.5 active:scale-95 transition cursor-pointer">
                <i class="fa-solid fa-mobile-screen-button text-emerald-400"></i>
                <span>Kamera Belakang (HP)</span>
            </label>
            <label for="native-camera-front-input" class="py-2 px-2 bg-sky-950/70 hover:bg-sky-900/70 text-sky-300 font-bold text-[11px] rounded-xl border border-sky-500/40 flex items-center justify-center gap-1.5 active:scale-95 transition cursor-pointer">
                <i class="fa-solid fa-camera-rotate text-sky-400"></i>
                <span>Kamera Depan (HP)</span>
            </label>
        </div>

        <div class="text-[9.5px] text-slate-400 leading-snug flex items-center gap-1.5">
            <i class="fa-solid fa-circle-info text-slate-500 shrink-0"></i>
            <span>Untuk HP jadul / RAM kecil, gunakan tombol <strong>Kamera Belakang (HP)</strong> atau <strong>Kamera Depan (HP)</strong> agar langsung memotret ringan.</span>
        </div>

        <!-- Status Upload Inline (Ramah HP Jadul) -->
        <div id="inline-upload-status" class="hidden rounded-xl bg-blue-950/70 border border-blue-500/40 px-3 py-2 text-[11px] text-blue-200 font-bold flex items-center gap-2">
            <i class="fa-solid fa-spinner fa-spin text-blue-400"></i>
            <span id="inline-upload-status-text">Mengompresi &amp; mengunggah foto...</span>
        </div>

        <!-- Native File Inputs (Label-bound agar 100% jalan di Android lama & iOS) -->
        <input type="file" id="gallery-file-input" accept="image/*" multiple class="sr-only" onchange="handleNativeFileUpload(this, 'Dokumentasi Galeri')">
        <input type="file" id="fallback-camera-input" accept="image/*" capture="environment" class="sr-only" onchange="handleNativeFileUpload(this, 'Kamera Belakang HP')">
        <input type="file" id="native-camera-front-input" accept="image/*" capture="user" class="sr-only" onchange="handleNativeFileUpload(this, 'Kamera Depan HP')">

        <div id="photos-grid" class="grid grid-cols-2 gap-2">
            @forelse ($cameraPhotos as $idx => $photo)
                <div id="photo-card-{{ $photo->id }}" class="relative rounded-xl overflow-hidden border border-slate-700 bg-slate-800 aspect-[4/3] group">
                    <img src="{{ $photo->photo_url }}" alt="{{ $photo->caption }}" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-transparent to-transparent flex flex-col justify-between p-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[8px] font-mono bg-black/70 text-emerald-400 px-1 py-0.5 rounded font-bold">
                                Foto {{ $idx + 1 }}
                            </span>
                            <button type="button" onclick="deletePhoto({{ $photo->id }})" class="w-5 h-5 bg-red-600 text-white rounded-full flex items-center justify-center text-[9px] font-bold">✕</button>
                        </div>
                        <div class="text-[8px] font-bold text-white truncate">{{ $photo->caption ?: 'Dokumentasi' }}</div>
                    </div>
                </div>
            @empty
                <div id="empty-photos-notice" class="col-span-2 text-center py-2 bg-slate-950/60 border border-dashed border-slate-800 rounded-xl text-slate-500 text-[10px]">
                    Belum ada foto. Tekan <strong>"Buka Kamera"</strong> atau <strong>"Kamera Belakang / Depan (HP)"</strong> untuk lampiran bukti fisik.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endif

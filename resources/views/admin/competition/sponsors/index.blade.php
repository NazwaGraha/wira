@extends('layouts.admin')

@section('title', 'Sponsor & Mitra Lomba')
@section('page_title', 'Manajemen Logo Sponsor & Mitra Kegiatan Lomba')

@section('top_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('home') }}#pengumuman-lomba" target="_blank" class="bg-slate-800 hover:bg-slate-900 text-white px-3 sm:px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-2 shadow-xs">
            <i class="fa-solid fa-arrow-up-right-from-square text-amber-400"></i>
            <span>Lihat di Beranda Publik</span>
        </a>
    </div>
@endsection

@section('content')
<div class="space-y-6" x-data="sponsorManager()">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-xl flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-circle-check text-emerald-500 text-xl"></i>
            <div class="text-sm font-semibold">{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-xl flex items-center gap-3 shadow-xs">
            <i class="fa-solid fa-circle-xmark text-rose-500 text-xl"></i>
            <div class="text-sm font-semibold">{{ session('error') }}</div>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-xl shadow-xs">
            <div class="font-bold text-xs uppercase mb-1 flex items-center gap-1.5 text-rose-700">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Gagal Menyimpan Data Sponsor:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-600">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Event Selector & Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-pmr-primary mb-1">
                <i class="fa-solid fa-handshake"></i> Relasi Kegiatan Lomba
            </div>
            <h2 class="text-lg font-extrabold text-slate-900">Logo Sponsor & Mitra Pendukung</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Kelola logo sponsor untuk setiap edisi kegiatan lomba. Logo sponsor yang berstatus <strong>Aktif</strong> akan otomatis tampil di section pengumuman lomba pada halaman beranda.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
            @if($events->isNotEmpty())
                <form method="GET" action="{{ route('admin.competition-sponsors.index') }}" class="flex items-center gap-2">
                    <label for="event_id" class="text-xs font-bold text-slate-600 whitespace-nowrap">Pilih Event:</label>
                    <select id="event_id" name="event_id" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 focus:outline-none focus:border-pmr-primary min-w-[240px]">
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}" {{ $selectedEvent && $selectedEvent->id === $ev->id ? 'selected' : '' }}>
                                {{ $ev->title }} {{ $ev->is_active ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </form>

                <button type="button" @click="openAddModal()" class="inline-flex items-center justify-center gap-2 bg-pmr-primary hover:bg-pmr-dark text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Sponsor</span>
                </button>
            @endif
        </div>
    </div>

    @if(! $selectedEvent)
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-2xl">
                <i class="fa-solid fa-trophy"></i>
            </div>
            <h3 class="text-base font-extrabold text-slate-800">Belum Ada Kegiatan Lomba</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                Buat kegiatan lomba terlebih dahulu pada menu <strong>Pengaturan Event Lomba</strong> sebelum menambahkan logo sponsor.
            </p>
            <a href="{{ route('admin.competition-event.index') }}" class="inline-flex items-center gap-2 mt-4 bg-pmr-primary hover:bg-pmr-dark text-white text-xs font-bold px-4 py-2.5 rounded-xl transition">
                <i class="fa-solid fa-sliders"></i> Buka Pengaturan Event Lomba
            </a>
        </div>
    @else
        <!-- Summary Stats -->
        @php
            $mainCount = $sponsors->where('tier', 'main')->count();
            $supportingCount = $sponsors->where('tier', 'supporting')->count();
            $mediaCount = $sponsors->where('tier', 'media_partner')->count();
            $activeCount = $sponsors->where('is_active', true)->count();
        @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-3.5 shadow-2xs">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-crown"></i>
                </div>
                <div>
                    <div class="text-xl font-black text-slate-900">{{ $mainCount }}</div>
                    <div class="text-[11px] font-semibold text-slate-500">Sponsor Utama</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-3.5 shadow-2xs">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-handshake"></i>
                </div>
                <div>
                    <div class="text-xl font-black text-slate-900">{{ $supportingCount }}</div>
                    <div class="text-[11px] font-semibold text-slate-500">Sponsor Pendukung</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-3.5 shadow-2xs">
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <div class="text-xl font-black text-slate-900">{{ $mediaCount }}</div>
                    <div class="text-[11px] font-semibold text-slate-500">Media Partner</div>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-3.5 shadow-2xs">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-eye"></i>
                </div>
                <div>
                    <div class="text-xl font-black text-slate-900">{{ $activeCount }} / {{ $sponsors->count() }}</div>
                    <div class="text-[11px] font-semibold text-slate-500">Tampil di Beranda</div>
                </div>
            </div>
        </div>

        <!-- Sponsors Grid -->
        @if($sponsors->isEmpty())
            <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center mx-auto mb-3 text-2xl">
                    <i class="fa-solid fa-award"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Belum Ada Sponsor untuk "{{ $selectedEvent->title }}"</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                    Tambahkan logo sponsor utama, sponsor pendukung, atau media partner untuk ditampilkan pada section pengumuman lomba di beranda.
                </p>
                <button type="button" @click="openAddModal()" class="inline-flex items-center gap-2 mt-4 bg-pmr-primary hover:bg-pmr-dark text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-xs">
                    <i class="fa-solid fa-plus"></i> Tambah Sponsor Pertama
                </button>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach($sponsors as $sponsor)
                    <div class="bg-white rounded-2xl border {{ $sponsor->tier === 'main' ? 'border-amber-300 ring-1 ring-amber-200/60' : 'border-slate-200' }} shadow-xs overflow-hidden flex flex-col {{ ! $sponsor->is_active ? 'opacity-65' : '' }}">
                        <!-- Logo Preview Area -->
                        <div class="relative h-36 bg-slate-50 border-b border-slate-100 flex items-center justify-center p-5">
                            <img src="{{ $sponsor->logo_url }}" alt="{{ $sponsor->name }}" class="max-h-24 max-w-full object-contain">

                            <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                                @if($sponsor->tier === 'main')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500 text-white shadow-2xs">
                                        Sponsor Utama
                                    </span>
                                @elseif($sponsor->tier === 'media_partner')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-100 text-rose-700 border border-rose-200">
                                        Media Partner
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-blue-100 text-blue-700 border border-blue-200">
                                        Pendukung
                                    </span>
                                @endif
                            </div>

                            <div class="absolute top-2.5 right-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sponsor->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $sponsor->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                        </div>

                        <!-- Info -->
                        <div class="p-4 flex flex-col flex-grow">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-extrabold text-sm text-slate-900 truncate">{{ $sponsor->name }}</h3>
                                    @if($sponsor->subtitle)
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $sponsor->subtitle }}</p>
                                    @endif
                                </div>
                                <span class="text-[10px] font-mono font-bold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded shrink-0" title="Urutan tampil">
                                    #{{ $sponsor->order_position }}
                                </span>
                            </div>

                            @if($sponsor->website_url)
                                <a href="{{ $sponsor->website_url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-blue-600 hover:underline truncate mt-2 inline-flex items-center gap-1">
                                    <i class="fa-solid fa-link text-[10px]"></i>
                                    <span class="truncate">{{ $sponsor->website_url }}</span>
                                </a>
                            @endif

                            <!-- Actions -->
                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                                <button type="button"
                                        @click="openEditModal({{ Js::from([
                                            'id' => $sponsor->id,
                                            'competition_event_id' => $sponsor->competition_event_id,
                                            'name' => $sponsor->name,
                                            'subtitle' => $sponsor->subtitle ?? '',
                                            'tier' => $sponsor->tier,
                                            'website_url' => $sponsor->website_url ?? '',
                                            'order_position' => $sponsor->order_position,
                                            'is_active' => $sponsor->is_active,
                                            'logo_url' => $sponsor->logo_url,
                                            'update_url' => route('admin.competition-sponsors.update', $sponsor->id),
                                        ]) }})"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                                    <i class="fa-solid fa-pen-to-square text-blue-600"></i> Edit
                                </button>

                                <form action="{{ route('admin.competition-sponsors.destroy', $sponsor->id) }}" method="POST" onsubmit="return confirm('Hapus sponsor {{ addslashes($sponsor->name) }}? Logo juga akan dihapus dari penyimpanan.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition">
                                        <i class="fa-solid fa-trash-can"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    <!-- Modal Tambah / Edit Sponsor -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.away="modalOpen = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-lg w-full overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="font-extrabold text-base text-slate-900" x-text="isEditing ? 'Edit Sponsor Lomba' : 'Tambah Sponsor Baru'"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Unggah logo berformat PNG/SVG/JPG/WebP (disarankan latar transparan).</p>
                </div>
                <button type="button" @click="modalOpen = false" class="w-8 h-8 rounded-lg hover:bg-slate-200 text-slate-500 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <template x-if="isEditing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kegiatan Lomba <span class="text-rose-500">*</span></label>
                    <select name="competition_event_id" x-model="form.competition_event_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Sponsor / Instansi <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="form.name" required placeholder="cth: PMI Kabupaten Bogor" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Kategori / Tier <span class="text-rose-500">*</span></label>
                        <select name="tier" x-model="form.tier" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                            @foreach($tierOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Subjudul / Peran (Opsional)</label>
                        <input type="text" name="subtitle" x-model="form.subtitle" placeholder="cth: Official Banking Partner" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Urutan Tampil</label>
                        <input type="number" name="order_position" x-model="form.order_position" min="0" max="999" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tautan Website / Sosmed (Opsional)</label>
                    <input type="url" name="website_url" x-model="form.website_url" placeholder="https://contoh-sponsor.co.id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-pmr-primary">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        File Logo Sponsor <span class="text-rose-500" x-show="!isEditing">*</span>
                    </label>
                    <template x-if="isEditing && form.logo_url">
                        <div class="mb-2 p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex items-center gap-3">
                            <img :src="form.logo_url" alt="Logo saat ini" class="h-10 w-auto object-contain">
                            <span class="text-[11px] text-slate-500">Logo saat ini. Kosongkan input di bawah jika tidak ingin mengganti logo.</span>
                        </div>
                    </template>
                    <input type="file" name="logo_file" accept=".png,.jpg,.jpeg,.webp,.svg" :required="!isEditing" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-red-50 file:text-pmr-primary hover:file:bg-red-100 border border-slate-200 rounded-xl bg-slate-50 p-1.5">
                </div>

                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="w-4 h-4 rounded text-pmr-primary border-slate-300 focus:ring-pmr-primary">
                        <span class="text-xs font-bold text-slate-700">Tampilkan sponsor ini di halaman Beranda publik</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-black bg-pmr-primary hover:bg-pmr-dark text-white shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span x-text="isEditing ? 'Simpan Perubahan' : 'Simpan Sponsor'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function sponsorManager() {
        return {
            modalOpen: false,
            isEditing: false,
            formAction: '{{ route('admin.competition-sponsors.store') }}',
            form: {
                competition_event_id: '{{ $selectedEvent?->id ?? '' }}',
                name: '',
                subtitle: '',
                tier: 'supporting',
                website_url: '',
                order_position: 0,
                is_active: true,
                logo_url: '',
            },
            openAddModal() {
                this.isEditing = false;
                this.formAction = '{{ route('admin.competition-sponsors.store') }}';
                this.form = {
                    competition_event_id: '{{ $selectedEvent?->id ?? '' }}',
                    name: '',
                    subtitle: '',
                    tier: 'supporting',
                    website_url: '',
                    order_position: {{ $sponsors->count() }},
                    is_active: true,
                    logo_url: '',
                };
                this.modalOpen = true;
            },
            openEditModal(data) {
                this.isEditing = true;
                this.formAction = data.update_url;
                this.form = {
                    competition_event_id: String(data.competition_event_id),
                    name: data.name,
                    subtitle: data.subtitle,
                    tier: data.tier,
                    website_url: data.website_url,
                    order_position: data.order_position,
                    is_active: Boolean(data.is_active),
                    logo_url: data.logo_url,
                };
                this.modalOpen = true;
            }
        };
    }
</script>
@endsection

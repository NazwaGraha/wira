@extends('jury.layout')

@section('title', 'Login Juri Lapangan')

@section('content')
<div class="flex-1 flex flex-col justify-between p-6 bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 text-white min-h-screen">
    
    <!-- Top Brand Header -->
    <div class="pt-6 text-center space-y-3">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-red-500/20 text-red-400 border border-red-500/30 text-xs font-bold uppercase tracking-wider">
            <i class="fa-solid fa-gavel"></i> Portal Khusus Juri
        </div>
        <div class="w-16 h-16 rounded-3xl bg-gradient-to-tr from-red-600 to-rose-500 mx-auto flex items-center justify-center text-white text-2xl shadow-xl shadow-red-900/40 border border-white/20">
            <i class="fa-solid fa-scale-balanced"></i>
        </div>
        <h1 class="text-2xl font-black tracking-tight text-white">
            Penilaian Lomba PMR
        </h1>
        <p class="text-slate-400 text-xs max-w-xs mx-auto leading-relaxed">
            Sua Bhakti Berkarya &bull; Masukkan kredensial akun juri yang diberikan oleh panitia.
        </p>
    </div>

    <!-- Login Form Card -->
    <div class="my-auto py-6">
        <div class="jury-fallback-card bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4">

            @if ($errors->any())
                <div class="p-3.5 rounded-2xl bg-rose-950/80 border border-rose-800 text-rose-200 text-xs flex items-start gap-2.5 shadow-md" style="background:#4c0519;border:1px solid #9f1239;color:#fecdd3;padding:12px;border-radius:12px;margin-bottom:12px;">
                    <i class="fa-solid fa-circle-exclamation text-rose-400 text-sm mt-0.5 shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="p-3.5 rounded-2xl bg-rose-950/80 border border-rose-800 text-rose-200 text-xs flex items-start gap-2.5 shadow-md" style="background:#4c0519;border:1px solid #9f1239;color:#fecdd3;padding:12px;border-radius:12px;margin-bottom:12px;">
                    <i class="fa-solid fa-circle-exclamation text-rose-400 text-sm mt-0.5 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if (session('info'))
                <div class="p-3.5 rounded-2xl bg-sky-950/80 border border-sky-700 text-sky-200 text-xs flex items-start gap-2.5 shadow-md" style="background:#082f49;border:1px solid #0369a1;color:#bae6fd;padding:12px;border-radius:12px;margin-bottom:12px;">
                    <i class="fa-solid fa-circle-info text-sky-400 text-sm mt-0.5 shrink-0"></i>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if (session('success'))
                <div class="p-3.5 rounded-2xl bg-emerald-950/80 border border-emerald-800 text-emerald-200 text-xs flex items-start gap-2.5 shadow-md" style="background:#022c22;border:1px solid #065f46;color:#a7f3d0;padding:12px;border-radius:12px;margin-bottom:12px;">
                    <i class="fa-solid fa-circle-check text-emerald-400 text-sm mt-0.5 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <form id="jury-login-form" action="{{ route('jury.login.submit') }}" method="POST" class="space-y-4" onsubmit="return handleJuryLoginSubmit(this)">
                @csrf

                <!-- Username Input -->
                <div style="margin-bottom:14px;">
                    <label for="jury-username-input" class="block text-xs font-bold uppercase text-slate-400 mb-1.5" style="display:block;margin-bottom:6px;color:#cbd5e1;font-size:12px;font-weight:700;">
                        Username / Kode Juri
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-4 top-3.5 text-slate-500 text-sm"></i>
                        <input type="text" id="jury-username-input" name="username" value="{{ old('username') }}" required
                            autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" inputmode="text"
                            placeholder="Contoh: juri_tandu1"
                            class="jury-fallback-input w-full bg-slate-950 border border-slate-700 focus:border-red-500 focus:outline-none rounded-2xl pl-11 pr-4 py-3 text-sm text-white font-bold placeholder-slate-600 transition shadow-inner">
                    </div>
                </div>

                <!-- Password / PIN Input -->
                <div style="margin-bottom:14px;">
                    <label for="jury-password-input" class="block text-xs font-bold uppercase text-slate-400 mb-1.5" style="display:block;margin-bottom:6px;color:#cbd5e1;font-size:12px;font-weight:700;">
                        PIN / Kata Sandi
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-3.5 text-slate-500 text-sm"></i>
                        <input type="password" id="jury-password-input" name="password" required
                            autocomplete="current-password" autocapitalize="none" autocorrect="off" spellcheck="false"
                            placeholder="Masukkan PIN / Password"
                            class="jury-fallback-input w-full bg-slate-950 border border-slate-700 focus:border-red-500 focus:outline-none rounded-2xl pl-11 pr-14 py-3 text-sm font-mono text-white placeholder-slate-600 transition shadow-inner">
                        <button type="button" id="btn-toggle-jury-pass" onclick="toggleJuryPassword()"
                            class="absolute right-3 top-2.5 px-2 py-1 rounded-lg bg-slate-800 text-slate-300 text-xs font-bold border border-slate-700"
                            style="position:absolute;right:10px;top:9px;padding:4px 8px;background:#1e293b;color:#e2e8f0;border:1px solid #475569;border-radius:8px;font-size:11px;cursor:pointer;"
                            aria-label="Lihat atau sembunyikan kata sandi">
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400 pt-1" style="margin-bottom:16px;">
                    <label class="flex items-center gap-2 cursor-pointer" style="color:#cbd5e1;font-size:13px;">
                        <input type="checkbox" name="remember" value="1" checked class="w-4 h-4 rounded text-red-600 bg-slate-950 border-slate-700">
                        <span>Ingat di perangkat ini</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="btn-jury-login-submit" class="jury-fallback-btn w-full py-4 bg-gradient-to-r from-red-600 via-rose-600 to-red-700 hover:from-red-700 hover:to-rose-800 text-white font-black text-sm rounded-2xl shadow-xl shadow-red-900/40 transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-arrow-right-to-bracket text-base"></i>
                    <span id="jury-login-btn-text">Masuk ke Dashboard Juri</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleJuryPassword() {
            var input = document.getElementById('jury-password-input');
            var btn = document.getElementById('btn-toggle-jury-pass');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (btn) btn.innerText = 'Tutup';
            } else {
                input.type = 'password';
                if (btn) btn.innerText = 'Lihat';
            }
        }

        function handleJuryLoginSubmit(form) {
            var userEl = document.getElementById('jury-username-input');
            if (userEl && userEl.value) {
                userEl.value = userEl.value.replace(/^\s+|\s+$/g, '');
            }
            var btn = document.getElementById('btn-jury-login-submit');
            var txt = document.getElementById('jury-login-btn-text');
            if (btn) {
                btn.disabled = true;
                btn.style.opacity = '0.7';
            }
            if (txt) {
                txt.innerText = 'Memproses Login...';
            }
            return true;
        }
    </script>

    <!-- Footer Note -->
    <div class="text-center pb-4 text-[11px] text-slate-500 space-y-1">
        <div>PMR Wira SMAN 1 Ciawi Kabupaten Bogor</div>
        <div class="text-[10px] text-slate-600">Butuh bantuan akun? Hubungi meja panitia sekretariat lomba.</div>
    </div>

</div>
@endsection

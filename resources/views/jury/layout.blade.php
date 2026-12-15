<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="theme-color" content="#0f172a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Penilaian Juri Lapangan') - PMR Wira SMAN 1 Ciawi</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@600;700;800&family=Fredoka:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/legacy-browser-compat.js') }}"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
            margin: 0;
            padding: 0;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
            min-height: 100dvh;
            -webkit-tap-highlight-color: transparent;
            -webkit-font-smoothing: antialiased;
        }
        /* Fallback CSS murni untuk HP/browser jadul (Android 5-7, UC Browser, Opera Mini) jika Tailwind CDN gagal jalan */
        .jury-shell {
            width: 100%;
            max-width: 480px;
            margin: 0 auto;
            min-height: 100vh;
            background-color: #0f172a;
            color: #f8fafc;
            display: -webkit-box;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-orient: vertical;
            -webkit-box-direction: normal;
            -ms-flex-direction: column;
            flex-direction: column;
        }
        .jury-fallback-card {
            background-color: #1e293b;
            border: 1px solid #334155;
            border-radius: 20px;
            padding: 20px;
        }
        .jury-fallback-input {
            width: 100%;
            display: block;
            background-color: #020617;
            color: #ffffff;
            border: 1px solid #475569;
            border-radius: 14px;
            padding: 12px 14px;
            font-size: 16px;
            line-height: 1.4;
        }
        .jury-fallback-btn {
            width: 100%;
            display: block;
            background-color: #dc2626;
            color: #ffffff;
            border: 0;
            border-radius: 14px;
            padding: 14px 16px;
            font-size: 15px;
            font-weight: 800;
            text-align: center;
            cursor: pointer;
        }
        button, a, input, select, textarea {
            touch-action: manipulation;
        }
        @media screen and (max-width: 768px) {
            input:not([type="checkbox"]):not([type="radio"]):not([type="range"]),
            select,
            textarea {
                font-size: 16px !important;
            }
        }
        .font-mono-num { font-family: 'JetBrains Mono', monospace; }
        .scroll-hidden::-webkit-scrollbar { display: none; }
        .scroll-hidden { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-900 flex justify-center min-h-screen">

    <!-- Container Terpusat Mobile-First (Maksimal Lebar Layar Smartphone 480px) -->
    <div class="jury-shell w-full max-w-[480px] bg-slate-950 min-h-screen flex flex-col shadow-2xl relative overflow-x-hidden">
        @yield('content')
    </div>

    @stack('scripts')
</body>
</html>

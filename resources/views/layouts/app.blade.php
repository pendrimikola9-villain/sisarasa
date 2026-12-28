<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SisaRasa') — Selamatkan Pangan, Pulihkan Ekonomi UMKM</title>

    {{-- Anti-flash: pasang class .dark sebelum halaman dirender --}}
    <script>
        (function () {
            try {
                const saved = localStorage.getItem('sisarasa-theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        plum: {
                            DEFAULT: '#6D28D9',
                            dark: '#5B21B6',
                            deep: '#2E1065',
                            soft: '#EDE9FE',
                        },
                        amberx: {
                            DEFAULT: '#F59E0B',
                            dark: '#D97706',
                            soft: '#FEF3C7',
                        },
                    },
                },
            },
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        html.dark { color-scheme: dark; }

        /* ===== GLOBAL DARK MODE FALLBACK (untuk halaman tanpa class dark: eksplisit) ===== */
        html.dark .bg-\[\#FAF8FF\]:not([class*="dark:bg-"]) { background-color: #020617; }
        html.dark .bg-\[\#efeae2\]:not([class*="dark:bg-"]) { background-color: #0b141a; }

        /* Permukaan kartu putih & semi-transparan */
        html.dark .bg-white:not([class*="dark:bg-"]) { background-color: #0f172a; }
        html.dark [class^="bg-white/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-white/"]:not([class*="dark:bg-"]) { background-color: rgba(15, 23, 42, 0.94); }

        /* Tombol, pill, input putih dibuat sedikit lebih terang (elevated) agar jelas di atas kartu */
        html.dark :where(a, button, span, label, input, select, textarea).bg-white:not([class*="dark:bg-"]) {
            background-color: #1e293b;
        }
        html.dark :where(a, button, span, label)[class^="bg-white/"]:not([class*="dark:bg-"]),
        html.dark :where(a, button, span, label)[class*=" bg-white/"]:not([class*="dark:bg-"]) {
            background-color: rgba(30, 41, 59, 0.95);
        }

        /* Background pastel (-50 / -100) tanpa menabrak warna solid (-500) */
        html.dark .bg-slate-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-slate-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-slate-50/"]:not([class*="dark:bg-"]) { background-color: rgba(30, 41, 59, 0.72); }
        html.dark .bg-slate-100:not([class*="dark:bg-"]),
        html.dark [class^="bg-slate-100/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-slate-100/"]:not([class*="dark:bg-"]) { background-color: #1e293b; }
        html.dark .bg-slate-200:not([class*="dark:bg-"]),
        html.dark [class^="bg-slate-200/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-slate-200/"]:not([class*="dark:bg-"]) { background-color: #334155; }

        html.dark .bg-violet-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-violet-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-violet-50/"]:not([class*="dark:bg-"]) { background-color: rgba(109, 40, 217, 0.16); }
        html.dark .bg-violet-100:not([class*="dark:bg-"]),
        html.dark [class^="bg-violet-100/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-violet-100/"]:not([class*="dark:bg-"]) { background-color: rgba(109, 40, 217, 0.28); }
        html.dark [class^="bg-[#6D28D9]/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-[#6D28D9]/"]:not([class*="dark:bg-"]) { background-color: rgba(139, 92, 246, 0.22); }

        html.dark .bg-purple-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-purple-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-purple-50/"]:not([class*="dark:bg-"]),
        html.dark .bg-purple-100:not([class*="dark:bg-"]) { background-color: rgba(126, 34, 206, 0.20); }

        html.dark .bg-indigo-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-indigo-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-indigo-50/"]:not([class*="dark:bg-"]),
        html.dark .bg-indigo-100:not([class*="dark:bg-"]) { background-color: rgba(67, 56, 202, 0.20); }

        html.dark .bg-emerald-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-emerald-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-emerald-50/"]:not([class*="dark:bg-"]) { background-color: rgba(16, 185, 129, 0.14); }
        html.dark .bg-emerald-100:not([class*="dark:bg-"]),
        html.dark [class^="bg-emerald-100/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-emerald-100/"]:not([class*="dark:bg-"]) { background-color: rgba(16, 185, 129, 0.24); }

        html.dark .bg-teal-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-teal-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-teal-50/"]:not([class*="dark:bg-"]),
        html.dark .bg-teal-100:not([class*="dark:bg-"]) { background-color: rgba(20, 184, 166, 0.16); }

        html.dark .bg-amber-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-amber-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-amber-50/"]:not([class*="dark:bg-"]) { background-color: rgba(245, 158, 11, 0.14); }
        html.dark .bg-amber-100:not([class*="dark:bg-"]),
        html.dark [class^="bg-amber-100/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-amber-100/"]:not([class*="dark:bg-"]) { background-color: rgba(245, 158, 11, 0.24); }

        html.dark .bg-orange-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-orange-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-orange-50/"]:not([class*="dark:bg-"]),
        html.dark .bg-orange-100:not([class*="dark:bg-"]) { background-color: rgba(249, 115, 22, 0.16); }

        html.dark .bg-rose-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-rose-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-rose-50/"]:not([class*="dark:bg-"]) { background-color: rgba(244, 63, 94, 0.14); }
        html.dark .bg-rose-100:not([class*="dark:bg-"]),
        html.dark [class^="bg-rose-100/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-rose-100/"]:not([class*="dark:bg-"]) { background-color: rgba(244, 63, 94, 0.24); }

        html.dark .bg-blue-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-blue-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-blue-50/"]:not([class*="dark:bg-"]),
        html.dark .bg-blue-100:not([class*="dark:bg-"]) { background-color: rgba(59, 130, 246, 0.16); }

        html.dark .bg-sky-50:not([class*="dark:bg-"]),
        html.dark [class^="bg-sky-50/"]:not([class*="dark:bg-"]),
        html.dark [class*=" bg-sky-50/"]:not([class*="dark:bg-"]),
        html.dark .bg-sky-100:not([class*="dark:bg-"]) { background-color: rgba(14, 165, 233, 0.16); }

        /* Gradasi pastel */
        html.dark .from-white:not([class*="dark:from-"]),
        html.dark [class^="from-white/"]:not([class*="dark:from-"]),
        html.dark [class*=" from-white/"]:not([class*="dark:from-"]),
        html.dark .from-slate-50:not([class*="dark:from-"]),
        html.dark [class^="from-slate-50/"]:not([class*="dark:from-"]),
        html.dark [class*=" from-slate-50/"]:not([class*="dark:from-"]) {
            --tw-gradient-from: rgba(15, 23, 42, 0.96) var(--tw-gradient-from-position);
            --tw-gradient-to: rgba(15, 23, 42, 0) var(--tw-gradient-to-position);
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);
        }
        html.dark .from-violet-50:not([class*="dark:from-"]),
        html.dark [class^="from-violet-50/"]:not([class*="dark:from-"]),
        html.dark [class*=" from-violet-50/"]:not([class*="dark:from-"]),
        html.dark .from-violet-100:not([class*="dark:from-"]) {
            --tw-gradient-from: rgba(109, 40, 217, 0.24) var(--tw-gradient-from-position);
            --tw-gradient-to: rgba(15, 23, 42, 0) var(--tw-gradient-to-position);
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);
        }
        html.dark .from-emerald-50:not([class*="dark:from-"]),
        html.dark [class^="from-emerald-50/"]:not([class*="dark:from-"]),
        html.dark [class*=" from-emerald-50/"]:not([class*="dark:from-"]),
        html.dark .from-emerald-100:not([class*="dark:from-"]) {
            --tw-gradient-from: rgba(16, 185, 129, 0.20) var(--tw-gradient-from-position);
            --tw-gradient-to: rgba(15, 23, 42, 0) var(--tw-gradient-to-position);
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);
        }
        html.dark .from-amber-50:not([class*="dark:from-"]),
        html.dark [class^="from-amber-50/"]:not([class*="dark:from-"]),
        html.dark [class*=" from-amber-50/"]:not([class*="dark:from-"]),
        html.dark .from-amber-100:not([class*="dark:from-"]) {
            --tw-gradient-from: rgba(245, 158, 11, 0.20) var(--tw-gradient-from-position);
            --tw-gradient-to: rgba(15, 23, 42, 0) var(--tw-gradient-to-position);
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);
        }
        html.dark .from-rose-50:not([class*="dark:from-"]),
        html.dark [class^="from-rose-50/"]:not([class*="dark:from-"]),
        html.dark [class*=" from-rose-50/"]:not([class*="dark:from-"]) {
            --tw-gradient-from: rgba(244, 63, 94, 0.18) var(--tw-gradient-from-position);
            --tw-gradient-to: rgba(15, 23, 42, 0) var(--tw-gradient-to-position);
            --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to);
        }

        html.dark .via-white:not([class*="dark:via-"]),
        html.dark [class^="via-white/"]:not([class*="dark:via-"]),
        html.dark [class*=" via-white/"]:not([class*="dark:via-"]),
        html.dark .via-slate-50:not([class*="dark:via-"]),
        html.dark .via-violet-50:not([class*="dark:via-"]),
        html.dark .via-purple-50:not([class*="dark:via-"]),
        html.dark .via-teal-50:not([class*="dark:via-"]) {
            --tw-gradient-via-position: ;
            --tw-gradient-stops: var(--tw-gradient-from), rgba(15, 23, 42, 0.92) var(--tw-gradient-via-position), var(--tw-gradient-to);
        }

        html.dark .to-white:not([class*="dark:to-"]),
        html.dark [class^="to-white/"]:not([class*="dark:to-"]),
        html.dark [class*=" to-white/"]:not([class*="dark:to-"]),
        html.dark .to-slate-50:not([class*="dark:to-"]),
        html.dark [class^="to-slate-50/"]:not([class*="dark:to-"]),
        html.dark [class*=" to-slate-50/"]:not([class*="dark:to-"]),
        html.dark .to-violet-50:not([class*="dark:to-"]),
        html.dark [class^="to-violet-50/"]:not([class*="dark:to-"]),
        html.dark [class*=" to-violet-50/"]:not([class*="dark:to-"]),
        html.dark .to-orange-50:not([class*="dark:to-"]),
        html.dark .to-fuchsia-100:not([class*="dark:to-"]) {
            --tw-gradient-to: rgba(15, 23, 42, 0.96) var(--tw-gradient-to-position);
        }
        html.dark .to-emerald-50:not([class*="dark:to-"]),
        html.dark [class^="to-emerald-50/"]:not([class*="dark:to-"]),
        html.dark [class*=" to-emerald-50/"]:not([class*="dark:to-"]) {
            --tw-gradient-to: rgba(16, 185, 129, 0.14) var(--tw-gradient-to-position);
        }
        html.dark .to-amber-50:not([class*="dark:to-"]),
        html.dark [class^="to-amber-50/"]:not([class*="dark:to-"]),
        html.dark [class*=" to-amber-50/"]:not([class*="dark:to-"]) {
            --tw-gradient-to: rgba(245, 158, 11, 0.14) var(--tw-gradient-to-position);
        }

        /* Border & divider */
        html.dark .border-slate-100:not([class*="dark:border-"]) { border-color: #1e293b; }
        html.dark .border-slate-200:not([class*="dark:border-"]),
        html.dark [class^="border-slate-200/"]:not([class*="dark:border-"]),
        html.dark [class*=" border-slate-200/"]:not([class*="dark:border-"]) { border-color: #273449; }
        html.dark .border-slate-300:not([class*="dark:border-"]) { border-color: #334155; }
        html.dark .border-violet-100:not([class*="dark:border-"]),
        html.dark .border-violet-200:not([class*="dark:border-"]),
        html.dark [class^="border-violet-200/"]:not([class*="dark:border-"]),
        html.dark [class*=" border-violet-200/"]:not([class*="dark:border-"]) { border-color: rgba(139, 92, 246, 0.30); }
        html.dark .border-emerald-100:not([class*="dark:border-"]),
        html.dark .border-emerald-200:not([class*="dark:border-"]),
        html.dark [class^="border-emerald-200/"]:not([class*="dark:border-"]),
        html.dark [class*=" border-emerald-200/"]:not([class*="dark:border-"]) { border-color: rgba(52, 211, 153, 0.30); }
        html.dark .border-amber-100:not([class*="dark:border-"]),
        html.dark .border-amber-200:not([class*="dark:border-"]),
        html.dark [class^="border-amber-200/"]:not([class*="dark:border-"]),
        html.dark [class*=" border-amber-200/"]:not([class*="dark:border-"]) { border-color: rgba(251, 191, 36, 0.30); }
        html.dark .border-rose-100:not([class*="dark:border-"]),
        html.dark .border-rose-200:not([class*="dark:border-"]),
        html.dark [class^="border-rose-200/"]:not([class*="dark:border-"]),
        html.dark [class*=" border-rose-200/"]:not([class*="dark:border-"]) { border-color: rgba(251, 113, 133, 0.30); }
        html.dark [class^="border-[#6D28D9]/"]:not([class*="dark:border-"]),
        html.dark [class*=" border-[#6D28D9]/"]:not([class*="dark:border-"]) { border-color: rgba(167, 139, 250, 0.35); }

        html.dark .divide-slate-100:not([class*="dark:divide-"]) > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-slate-200:not([class*="dark:divide-"]) > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-violet-100:not([class*="dark:divide-"]) > :not([hidden]) ~ :not([hidden]) {
            border-color: #1e293b;
        }

        /* Teks kontras tinggi */
        html.dark .text-black:not([class*="dark:text-"]),
        html.dark .text-gray-900:not([class*="dark:text-"]),
        html.dark .text-slate-950:not([class*="dark:text-"]),
        html.dark .text-slate-900:not([class*="dark:text-"]) { color: #f8fafc; }
        html.dark .text-gray-800:not([class*="dark:text-"]),
        html.dark .text-slate-800:not([class*="dark:text-"]) { color: #e2e8f0; }
        html.dark .text-gray-700:not([class*="dark:text-"]),
        html.dark .text-slate-700:not([class*="dark:text-"]) { color: #cbd5e1; }
        html.dark .text-gray-600:not([class*="dark:text-"]),
        html.dark .text-slate-600:not([class*="dark:text-"]) { color: #a3b1c6; }
        html.dark .text-gray-500:not([class*="dark:text-"]),
        html.dark .text-slate-500:not([class*="dark:text-"]) { color: #94a3b8; }
        html.dark .text-gray-400:not([class*="dark:text-"]),
        html.dark .text-slate-400:not([class*="dark:text-"]) { color: #8192a6; }

        html.dark .text-\[\#6D28D9\]:not([class*="dark:text-"]),
        html.dark .text-violet-500:not([class*="dark:text-"]) { color: #a78bfa; }
        html.dark .text-\[\#5B21B6\]:not([class*="dark:text-"]),
        html.dark .text-violet-600:not([class*="dark:text-"]),
        html.dark .text-violet-700:not([class*="dark:text-"]),
        html.dark .text-violet-800:not([class*="dark:text-"]),
        html.dark .text-violet-900:not([class*="dark:text-"]) { color: #c4b5fd; }

        html.dark .text-\[\#F59E0B\]:not([class*="dark:text-"]),
        html.dark .text-amber-600:not([class*="dark:text-"]) { color: #fbbf24; }
        html.dark .text-amber-700:not([class*="dark:text-"]),
        html.dark .text-amber-800:not([class*="dark:text-"]),
        html.dark .text-amber-900:not([class*="dark:text-"]) { color: #fcd34d; }

        html.dark .text-emerald-600:not([class*="dark:text-"]) { color: #34d399; }
        html.dark .text-emerald-700:not([class*="dark:text-"]),
        html.dark .text-emerald-800:not([class*="dark:text-"]),
        html.dark .text-emerald-900:not([class*="dark:text-"]) { color: #6ee7b7; }

        html.dark .text-rose-600:not([class*="dark:text-"]) { color: #fb7185; }
        html.dark .text-rose-700:not([class*="dark:text-"]),
        html.dark .text-rose-800:not([class*="dark:text-"]),
        html.dark .text-rose-900:not([class*="dark:text-"]) { color: #fda4af; }

        html.dark .text-purple-700:not([class*="dark:text-"]),
        html.dark .text-purple-800:not([class*="dark:text-"]) { color: #d8b4fe; }
        html.dark .text-indigo-700:not([class*="dark:text-"]),
        html.dark .text-indigo-800:not([class*="dark:text-"]) { color: #a5b4fc; }
        html.dark .text-teal-700:not([class*="dark:text-"]),
        html.dark .text-teal-800:not([class*="dark:text-"]) { color: #5eead4; }
        html.dark .text-blue-700:not([class*="dark:text-"]),
        html.dark .text-blue-800:not([class*="dark:text-"]) { color: #93c5fd; }
        html.dark .text-orange-700:not([class*="dark:text-"]),
        html.dark .text-orange-800:not([class*="dark:text-"]) { color: #fdba74; }

        /* Form input, select, textarea */
        html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([class*="dark:bg-"]),
        html.dark select:not([class*="dark:bg-"]),
        html.dark textarea:not([class*="dark:bg-"]) {
            background-color: #1e293b;
            color: #f1f5f9;
            border-color: #334155;
        }
        html.dark input::placeholder,
        html.dark textarea::placeholder { color: #64748b; }
        html.dark [class*="focus:bg-white"]:focus:not([class*="dark:focus:bg-"]) { background-color: #1e293b; }

        /* Hover states agar tombol & baris tabel tetap responsif */
        html.dark .hover\:bg-violet-50:hover:not([class*="dark:hover:bg-"]),
        html.dark [class*="hover:bg-violet-50/"]:hover:not([class*="dark:hover:bg-"]) { background-color: rgba(109, 40, 217, 0.18); }
        html.dark .hover\:bg-violet-100:hover:not([class*="dark:hover:bg-"]) { background-color: rgba(109, 40, 217, 0.34); }
        html.dark .hover\:bg-slate-50:hover:not([class*="dark:hover:bg-"]),
        html.dark .hover\:bg-slate-100:hover:not([class*="dark:hover:bg-"]) { background-color: #1e293b; }
        html.dark .hover\:bg-slate-200:hover:not([class*="dark:hover:bg-"]) { background-color: #334155; }
        html.dark .hover\:bg-emerald-100:hover:not([class*="dark:hover:bg-"]) { background-color: rgba(16, 185, 129, 0.28); }
        html.dark .hover\:bg-rose-100:hover:not([class*="dark:hover:bg-"]) { background-color: rgba(244, 63, 94, 0.28); }
        html.dark .hover\:bg-rose-600:hover { background-color: #e11d48; }
        html.dark .hover\:bg-\[\#6D28D9\]:hover { background-color: #6d28d9; }
        html.dark .hover\:bg-\[\#5B21B6\]:hover { background-color: #5b21b6; }
        html.dark .hover\:text-white:hover { color: #ffffff; }
        html.dark .hover\:text-\[\#6D28D9\]:hover:not([class*="dark:hover:text-"]) { color: #c4b5fd; }
        html.dark .hover\:border-\[\#6D28D9\]:hover:not([class*="dark:hover:border-"]),
        html.dark .hover\:border-violet-300:hover:not([class*="dark:hover:border-"]) { border-color: #7c3aed; }
    </style>
    @stack('styles')
</head>
<body class="bg-[#FAF8FF] dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen transition-colors duration-200">

@if(auth()->check() && ! request()->routeIs('home'))
    @php
        $currentUser = auth()->user();
        $sellerStore = $currentUser->isSeller() ? $currentUser->store : null;
        $sellerVerified = ! $currentUser->isSeller() || ($sellerStore && $sellerStore->is_active);
    @endphp

    {{-- MODE SUDAH LOGIN (SELAIN LANDING PAGE): SIDEBAR KIRI STICKY --}}
    <div class="flex min-h-screen">
        <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/40 dark:bg-black/60 z-30 hidden lg:hidden"></div>

        <aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-40 h-screen w-64 shrink-0 bg-white dark:bg-slate-900 border-r border-violet-100 dark:border-slate-800 flex flex-col justify-between transition-transform duration-200 -translate-x-full lg:translate-x-0">
            <div class="flex flex-col flex-1 overflow-y-auto">
                <div class="h-20 px-5 flex items-center justify-between border-b border-violet-100 dark:border-slate-800 shrink-0">
                    <a href="{{ route('home') }}" class="flex items-center gap-3">
                        <img src="{{ asset('images/sr-logo.jpg') }}" alt="Logo SisaRasa" class="w-12 h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                        <div class="leading-tight">
                            <span class="font-extrabold text-xl tracking-tight text-[#6D28D9] dark:text-violet-400">Sisa<span class="text-[#F59E0B] dark:text-amber-400">Rasa</span></span>
                            <span class="block text-[10px] font-medium text-slate-500 dark:text-slate-400 -mt-0.5">Penyelamat Surplus UMKM</span>
                        </div>
                    </a>
                    <button type="button" onclick="toggleSidebar()" aria-label="Tutup menu" class="lg:hidden text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 text-xl leading-none">×</button>
                </div>

                <nav class="p-3 space-y-1 text-sm font-semibold">
                    <p class="px-3 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Jelajah</p>
                    <a href="{{ route('impact') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('impact') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Dampak</a>
                    <a href="{{ route('catalog.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('catalog.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Katalog</a>
                    <a href="{{ route('reviews.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('reviews.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Ulasan & Saran</a>

                    <p class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Menu Utama</p>

                    @if($sellerVerified)
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Dashboard</a>
                    @endif

                    @if($currentUser->isBuyer())
                        <a href="{{ route('buyer.reservations') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('buyer.reservations*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Riwayat Klaim</a>
                        <a href="{{ route('buyer.pantry') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('buyer.pantry*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">
                            <span>Smart Pantry</span>
                            <span class="ml-auto px-1.5 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 text-[9px] font-extrabold uppercase">AI</span>
                        </a>
                        <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('reports.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Laporan Anomali</a>
                    @elseif($currentUser->isSeller())
                        @if($sellerVerified)
                            <a href="{{ route('seller.items.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('seller.items.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Kelola Stok</a>
                            <a href="{{ route('seller.sales') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('seller.sales') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Penjualan</a>
                            <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('reports.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Laporan Anomali</a>
                        @else
                            <a href="{{ route($sellerStore ? 'partner.pending' : 'partner.onboarding') }}"
                               class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300">
                                {{ $sellerStore ? 'Menunggu Verifikasi' : 'Lengkapi Profil Toko' }}
                            </a>
                        @endif
                    @elseif($currentUser->isAdmin())
                        @php
                            $pendingStoreCount = \App\Models\Store::where('is_active', false)->count();
                        @endphp
                        <a href="{{ route('admin.verifications') }}" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.verifications*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">
                            <span>Verifikasi Mitra</span>
                            @if($pendingStoreCount > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 text-[10px] font-extrabold">{{ $pendingStoreCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.stores') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.stores*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Kelola Toko</a>
                        <a href="{{ route('admin.users') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Kelola User</a>
                        <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.reports.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Laporan Anomali</a>
                        <a href="{{ route('admin.transactions') }}" class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.transactions') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Transaksi</a>
                    @endif
                </nav>
            </div>

            <div class="p-3 border-t border-violet-100 dark:border-slate-800 bg-violet-50/40 dark:bg-slate-800/50 shrink-0 space-y-2.5">
                <button type="button" onclick="toggleTheme()" aria-label="Ganti tema tampilan"
                        class="btn-theme-toggle w-full flex items-center justify-between px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-violet-100 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-[#6D28D9] dark:hover:border-violet-400 transition">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#6D28D9] dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                        </svg>
                        <svg class="w-4 h-4 text-amber-400 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                        </svg>
                        <span class="dark:hidden">Mode Gelap</span>
                        <span class="hidden dark:inline">Mode Terang</span>
                    </span>
                    <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-violet-50 dark:bg-slate-800 text-[#6D28D9] dark:text-violet-300">
                        <span class="dark:hidden">Light</span>
                        <span class="hidden dark:inline">Dark</span>
                    </span>
                </button>

                @php
                    $roleLabel = match($currentUser->role) {
                        'admin' => 'Admin',
                        'seller' => 'Penjual UMKM',
                        default => 'Pembeli',
                    };
                @endphp
                <div class="flex items-center justify-between gap-2 px-1">
                    <div class="min-w-0 leading-tight">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $currentUser->name }}</p>
                        <span class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-full bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300 mt-0.5">{{ $roleLabel }}</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="shrink-0" onsubmit="return confirm('Yakin ingin keluar dari akun?')">
                        @csrf
                        <button type="submit" class="px-2.5 py-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800/60 rounded-lg transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="lg:hidden sticky top-0 z-20 h-16 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-violet-100 dark:border-slate-800 px-4 flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-extrabold text-lg tracking-tight text-[#6D28D9] dark:text-violet-400">
                    <img src="{{ asset('images/sr-logo.jpg') }}" alt="Logo SisaRasa" class="w-10 h-10 rounded-xl object-cover shrink-0 shadow-sm">
                    <span>Sisa<span class="text-[#F59E0B] dark:text-amber-400">Rasa</span></span>
                </a>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleTheme()" aria-label="Ganti tema tampilan"
                            class="btn-theme-toggle p-2 rounded-lg bg-violet-50 dark:bg-slate-800 text-[#6D28D9] dark:text-amber-400 hover:bg-violet-100 dark:hover:bg-slate-700 transition">
                        <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                        </svg>
                        <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                        </svg>
                    </button>
                    <button type="button" onclick="toggleSidebar()" aria-label="Buka menu navigasi" class="p-2 rounded-lg bg-violet-50 dark:bg-slate-800 text-[#6D28D9] dark:text-violet-300 hover:bg-violet-100 dark:hover:bg-slate-700 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </header>

            @if(session('success') || session('error') || session('info') || $errors->any())
                <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 mt-4">
                    @if(session('success'))
                        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 text-sm font-medium">{{ session('success') }}</div>
                    @endif
                    @if(session('info'))
                        <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 px-4 py-3 text-sm font-medium">{{ session('info') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3 text-sm font-medium">{{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3 text-sm">
                            <ul class="list-disc list-inside space-y-0.5">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                        </div>
                    @endif
                </div>
            @endif

            <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
                @yield('content')
            </main>

            <footer class="border-t border-violet-100 dark:border-slate-800 bg-white dark:bg-slate-900 mt-8">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <p><span class="font-bold text-[#6D28D9] dark:text-violet-400">SisaRasa</span> © 2026 — Platform Penyelamatan Surplus Pangan UMKM (Banjarmasin).</p>
                    <p>IT Competition 2026 • Subtema Ekonomi dan Kewirausahaan</p>
                </div>
            </footer>
        </div>
    </div>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('sidebar-overlay').classList.toggle('hidden');
        }
    </script>
@else
    {{-- MODE PUBLIK / LANDING PAGE: NAVBAR ATAS BIASA (TANPA SIDEBAR) --}}
    <div class="min-h-screen flex flex-col">
        <header class="sticky top-0 z-30 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-violet-100 dark:border-slate-800">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset('images/sr-logo.jpg') }}" alt="Logo SisaRasa" class="w-12 h-12 rounded-2xl object-cover shrink-0 shadow-sm">
                    <span class="font-extrabold text-xl tracking-tight text-[#6D28D9] dark:text-violet-400">Sisa<span class="text-[#F59E0B] dark:text-amber-400">Rasa</span></span>
                </a>
                <nav class="hidden sm:flex items-center gap-1 text-sm font-semibold">
                    <a href="{{ route('impact') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('impact') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">Dampak</a>
                    <a href="{{ route('catalog.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('catalog.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">Katalog</a>
                    <a href="{{ route('reviews.index') }}" class="px-3 py-2 rounded-lg {{ request()->routeIs('reviews.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">Ulasan & Saran</a>
                </nav>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleTheme()" aria-label="Ganti tema tampilan" title="Mode Gelap / Terang"
                            class="btn-theme-toggle p-2 rounded-xl bg-violet-50 dark:bg-slate-800 text-[#6D28D9] dark:text-amber-400 hover:bg-violet-100 dark:hover:bg-slate-700 border border-violet-100 dark:border-slate-700 transition">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                        </svg>
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                        </svg>
                    </button>

                    @auth
                        @php
                            $pubUser = auth()->user();
                            $pubStore = $pubUser->isSeller() ? $pubUser->store : null;
                            $pubPending = $pubUser->isSeller() && ! ($pubStore && $pubStore->is_active);
                            $pubRoute = $pubPending ? ($pubStore ? 'partner.pending' : 'partner.onboarding') : 'dashboard';
                            $pubLabel = $pubPending ? ($pubStore ? 'Cek Verifikasi' : 'Lengkapi Toko') : 'Buka Dashboard';
                        @endphp
                        <a href="{{ route($pubRoute) }}" class="px-4 py-2 text-xs sm:text-sm font-bold bg-[#6D28D9] hover:bg-[#5B21B6] text-white rounded-xl shadow-sm transition">
                            {{ $pubLabel }}
                        </a>
                        <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Yakin ingin keluar dari akun?')">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 text-xs sm:text-sm font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 dark:hover:bg-rose-900/50 rounded-xl transition">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-2 text-xs sm:text-sm font-bold text-[#6D28D9] dark:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800 rounded-xl transition">Masuk</a>
                        <a href="{{ route('register') }}" class="px-4 py-2 text-xs sm:text-sm font-bold bg-[#6D28D9] hover:bg-[#5B21B6] text-white rounded-xl shadow-sm transition">Daftar</a>
                    @endauth
                    <button type="button" onclick="togglePublicNav()" aria-label="Buka menu navigasi" class="sm:hidden p-2 rounded-lg bg-violet-50 dark:bg-slate-800 text-[#6D28D9] dark:text-violet-300 hover:bg-violet-100 dark:hover:bg-slate-700 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div id="public-mobile-nav" class="sm:hidden hidden border-t border-violet-100 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-2.5 space-y-1 text-sm font-semibold">
                <a href="{{ route('impact') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('impact') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Dampak</a>
                <a href="{{ route('catalog.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('catalog.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Katalog</a>
                <a href="{{ route('reviews.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('reviews.*') ? 'bg-violet-100 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300' : 'text-slate-600 dark:text-slate-300 hover:bg-violet-50 dark:hover:bg-slate-800' }}">Ulasan & Saran</a>
            </div>
        </header>

        @if(session('success') || session('error') || session('info') || $errors->any())
            <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 mt-4">
                @if(session('success'))
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 text-sm font-medium">{{ session('success') }}</div>
                @endif
                @if(session('info'))
                    <div class="rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 px-4 py-3 text-sm font-medium">{{ session('info') }}</div>
                @endif
                @if(session('error'))
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3 text-sm font-medium">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3 text-sm">
                        <ul class="list-disc list-inside space-y-0.5">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        @endif

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8">
            @yield('content')
        </main>

        <footer class="border-t border-violet-100 dark:border-slate-800 bg-white dark:bg-slate-900 mt-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <p><span class="font-bold text-[#6D28D9] dark:text-violet-400">SisaRasa</span> © 2026 — Platform Penyelamatan Surplus Pangan UMKM (Banjarmasin).</p>
                <p>IT Competition 2026 • Subtema Ekonomi dan Kewirausahaan</p>
            </div>
        </footer>
    </div>
    <script>
        function togglePublicNav() {
            document.getElementById('public-mobile-nav')?.classList.toggle('hidden');
        }
    </script>
@endif

<script>
    function syncChartsTheme() {
        if (typeof window.Chart === 'undefined') return;
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#cbd5e1' : '#475569';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(15, 23, 42, 0.08)';

        Chart.defaults.color = textColor;
        Chart.defaults.borderColor = gridColor;

        const instances = Chart.instances ? Object.values(Chart.instances) : [];
        instances.forEach((chart) => {
            if (!chart || !chart.options) return;
            if (chart.options.plugins && chart.options.plugins.legend) {
                chart.options.plugins.legend.labels = chart.options.plugins.legend.labels || {};
                chart.options.plugins.legend.labels.color = textColor;
            }
            if (chart.options.scales) {
                Object.values(chart.options.scales).forEach((scale) => {
                    if (!scale) return;
                    scale.ticks = scale.ticks || {};
                    scale.ticks.color = textColor;
                    if (!scale.grid || scale.grid.display !== false) {
                        scale.grid = scale.grid || {};
                        scale.grid.color = gridColor;
                    }
                });
            }
            try { chart.update('none'); } catch (e) {}
        });
    }

    function toggleTheme() {
        const html = document.documentElement;
        const isDark = html.classList.toggle('dark');
        try {
            localStorage.setItem('sisarasa-theme', isDark ? 'dark' : 'light');
        } catch (e) {}
        document.querySelectorAll('.btn-theme-toggle').forEach((btn) => {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        });
        syncChartsTheme();
        window.dispatchEvent(new CustomEvent('sisarasa:theme-change', { detail: { dark: isDark } }));
    }

    document.addEventListener('DOMContentLoaded', () => {
        const isDark = document.documentElement.classList.contains('dark');
        document.querySelectorAll('.btn-theme-toggle').forEach((btn) => {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        });
        syncChartsTheme();
    });
    window.addEventListener('load', () => {
        syncChartsTheme();
        setTimeout(syncChartsTheme, 250);
    });
</script>

@stack('scripts')
</body>
</html>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SisaRasa</title>

    {{-- Anti-flash: sinkron dengan tema SisaRasa --}}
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
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        html.dark { color-scheme: dark; }
    </style>
</head>
<body class="min-h-screen bg-[#F4F3FA] dark:bg-slate-950 text-slate-800 dark:text-slate-100 flex items-center justify-center p-4 sm:p-6 transition-colors duration-200">

    <div class="w-full max-w-4xl bg-white dark:bg-slate-900 rounded-3xl shadow-xl overflow-hidden grid grid-cols-1 md:grid-cols-12 border border-violet-100 dark:border-slate-800">
        {{-- Panel Kiri Branding (Modern Plum) --}}
        <div class="md:col-span-5 bg-gradient-to-br from-[#2E1065] via-[#4C1D95] to-[#6D28D9] text-white p-7 sm:p-8 flex flex-col justify-between">
            <div>
                <a href="{{ route('home') }}" class="flex items-center gap-3 mb-8 w-fit">
                    <img src="{{ asset('images/sr-logo.jpg') }}" alt="Logo SisaRasa" class="w-11 h-11 rounded-2xl object-cover shrink-0 shadow-md ring-2 ring-white/20">
                    <div class="leading-tight">
                        <p class="font-extrabold text-lg tracking-tight">Sisa<span class="text-[#F59E0B]">Rasa</span></p>
                        <p class="text-[11px] text-violet-200">Penyelamat Surplus UMKM</p>
                    </div>
                </a>

                <h1 class="text-2xl font-extrabold leading-snug">
                    Panel Kendali Surplus & Omzet UMKM
                </h1>
                <p class="text-xs text-violet-200 mt-3 leading-relaxed">
                    Masuk atau daftarkan akun untuk mengelola stok harian, klaim kode ambil tanpa ongkir, serta memantau rekomendasi penjualan otomatis.
                </p>

                <div class="mt-6 rounded-2xl bg-white/10 backdrop-blur p-4 border border-white/10">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-amber-300 mb-3">Keunggulan Sistem</p>
                    <ul class="space-y-2.5 text-xs text-violet-50">
                        <li class="flex items-start gap-2"><span class="text-emerald-300 font-bold">✓</span> Harga dinamis otomatis & proteksi floor price</li>
                        <li class="flex items-start gap-2"><span class="text-emerald-300 font-bold">✓</span> Klaim self-pickup dengan kode unik SR-XXXX</li>
                        <li class="flex items-start gap-2"><span class="text-emerald-300 font-bold">✓</span> Grafik penjualan 7 hari & analisa AI UMKM</li>
                    </ul>
                </div>
            </div>

            <p class="text-[11px] text-violet-300 mt-8">© 2026 SisaRasa • IT Competition 2026</p>
        </div>

        {{-- Panel Kanan Form Login --}}
        <div class="md:col-span-7 p-7 sm:p-9 flex flex-col justify-center">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-[#6D28D9] dark:hover:text-violet-400 transition">
                    ← Kembali ke Beranda
                </a>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleTheme()" aria-label="Ganti tema tampilan" title="Mode Gelap / Terang"
                            class="p-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-[#6D28D9] dark:text-amber-400 hover:bg-violet-50 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition">
                        <svg class="w-4 h-4 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                        </svg>
                        <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                        </svg>
                    </button>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1 text-xs font-bold">
                        <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg bg-[#6D28D9] text-white shadow-sm">Masuk</a>
                        <a href="{{ route('register') }}" class="px-3 py-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:text-[#6D28D9] dark:hover:text-violet-300">Daftar Akun</a>
                    </div>
                </div>
            </div>

            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white">Masuk ke Dasbor SisaRasa</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-5">Gunakan akun demo cepat di bawah ini atau masukkan email Anda.</p>

            @if(session('error') || $errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 px-3.5 py-2.5 text-xs font-medium">
                    {{ session('error') ?? $errors->first() }}
                </div>
            @endif

            {{-- Akun Demo Cepat (1 Klik) --}}
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-2">Akun Demo Cepat (1 Klik):</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-5">
                <form action="{{ route('demo.login', 'admin') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left rounded-xl border border-violet-200 dark:border-violet-800/70 bg-violet-50/70 dark:bg-violet-950/40 hover:bg-violet-100 dark:hover:bg-violet-900/50 px-3 py-2 transition">
                        <p class="text-xs font-extrabold text-[#6D28D9] dark:text-violet-300">Admin</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">admin@sisarasa.test</p>
                    </button>
                </form>
                <form action="{{ route('demo.login', 'seller') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/70 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/50 px-3 py-2 transition">
                        <p class="text-xs font-extrabold text-amber-700 dark:text-amber-300">Penjual UMKM</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">penjual@sisarasa.test</p>
                    </button>
                </form>
                <form action="{{ route('demo.login', 'buyer') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50/70 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 px-3 py-2 transition">
                        <p class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300">Pembeli</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">pembeli@sisarasa.test</p>
                    </button>
                </form>
            </div>

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="contoh@sisarasa.test"
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/25 focus:border-[#6D28D9]">
                </div>
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kata Sandi</label>
                    <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi"
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/25 focus:border-[#6D28D9]">
                </div>

                <button type="submit" class="w-full bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-bold text-sm py-2.5 rounded-xl shadow-sm transition">
                    Masuk ke Dasbor
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('sisarasa-theme', isDark ? 'dark' : 'light');
            } catch (e) {}
        }
    </script>
</body>
</html>
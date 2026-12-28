@extends('layouts.app')

@section('title', 'Dampak Sosial & Ekonomi')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-100 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 text-[11px] font-bold mb-2">
            ● Pilot Area: Kalimantan Selatan (Banjarmasin)
        </span>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Dampak Sosial &amp; Ekonomi SisaRasa</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Transparansi penyelamatan pangan, emisi karbon yang dicegah, dan kontribusi ekonomi sirkular untuk UMKM lokal.</p>
    </div>
    <a href="{{ route('catalog.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition shrink-0 shadow-sm">
        Ikut Selamatkan Pangan →
    </a>
</div>

{{-- 1. 4 Kartu KPI Utama (Data Riil DB) --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Pangan Diselamatkan</span>
        <p class="text-2xl font-extrabold text-[#F59E0B] mt-1">{{ number_format($totalKg, 1, ',', '.') }} kg</p>
        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Dari transaksi selesai</p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Emisi CO₂ Dicegah</span>
        <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($co2Prevented, 1, ',', '.') }} kg</p>
        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Estimasi 1 kg ≈ 2,5 kg CO₂e</p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Omzet UMKM Terjaga</span>
        <p class="text-2xl font-extrabold text-[#6D28D9] dark:text-violet-400 mt-1">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</p>
        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Mencegah kerugian stok</p>
    </div>
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Mitra UMKM Aktif</span>
        <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $activeStoresCount }} Toko</p>
        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Terverifikasi di platform</p>
    </div>
</div>

{{-- 2. Mini Strip: Engagement & Dampak Ekonomi Pembeli --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-violet-50/70 dark:bg-violet-950/35 border border-violet-100 dark:border-violet-900/60 rounded-2xl px-5 py-3.5 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Active Claim Rate</p>
            <p class="text-lg font-extrabold text-[#6D28D9] dark:text-violet-300">{{ $activeClaimRate }}%</p>
        </div>
        <span class="text-[11px] font-semibold text-violet-700 dark:text-violet-300 bg-white dark:bg-slate-900 px-2.5 py-1 rounded-full border border-violet-100 dark:border-violet-800/70">User Aktif</span>
    </div>
    <div class="bg-emerald-50/70 dark:bg-emerald-950/35 border border-emerald-100 dark:border-emerald-900/60 rounded-2xl px-5 py-3.5 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Rata-rata Hemat / Pembeli</p>
            <p class="text-lg font-extrabold text-emerald-700 dark:text-emerald-300">Rp{{ number_format($avgSavingsPerBuyer, 0, ',', '.') }}</p>
        </div>
        <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-900 px-2.5 py-1 rounded-full border border-emerald-100 dark:border-emerald-800/70">Daya Beli</span>
    </div>
    <div class="bg-amber-50/70 dark:bg-amber-950/35 border border-amber-100 dark:border-amber-900/60 rounded-2xl px-5 py-3.5 flex items-center justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Pengguna Terdaftar</p>
            <p class="text-lg font-extrabold text-amber-700 dark:text-amber-300">{{ $totalUsers }} Akun</p>
        </div>
        <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-300 bg-white dark:bg-slate-900 px-2.5 py-1 rounded-full border border-amber-100 dark:border-amber-800/70">Komunitas</span>
    </div>
</div>

{{-- 3. Grid 2x2 Grafik Chart.js --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
    {{-- Grafik 1: Tren Pertumbuhan --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Tren Pertumbuhan &amp; Transaksi</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Momentum adopsi pengguna &amp; klaim selesai (2026)</p>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">Proyeksi</span>
        </div>
        <div class="relative h-56">
            <canvas id="growthChart"></canvas>
        </div>
    </div>

    {{-- Grafik 2: Sebaran Provinsi --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Sebaran Pengguna per Provinsi (%)</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilot Kalimantan Selatan &amp; ekspansi beta nasional</p>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-violet-100 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300">Beta Nasional</span>
        </div>
        <div class="relative h-56">
            <canvas id="provinceChart"></canvas>
        </div>
    </div>

    {{-- Grafik 3: Kategori Makanan Terselamatkan --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Kategori Pangan Terselamatkan</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Distribusi porsi berdasarkan jenis surplus</p>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300">Data Riil</span>
        </div>
        <div class="relative h-56 flex items-center justify-center">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    {{-- Grafik 4: Top Mitra UMKM --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Top Mitra UMKM Penyelamat Pangan</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Perbandingan jumlah porsi terselamatkan per toko</p>
            </div>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300">Data Riil</span>
        </div>
        <div class="relative h-56">
            <canvas id="storeChart"></canvas>
        </div>
    </div>
</div>

{{-- 4. Daftar Mitra UMKM & Misi Inovasi --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 dark:text-white mb-3">Mitra UMKM yang Sudah Bergabung</h2>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($stores as $store)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-bold text-sm text-slate-900 dark:text-white truncate">{{ $store->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $store->address ?? 'Banjarmasin, Kalimantan Selatan' }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-block text-xs font-extrabold text-[#6D28D9] dark:text-violet-300 bg-violet-50 dark:bg-violet-900/50 px-3 py-1 rounded-full">
                            {{ $store->saved_portions }} porsi ({{ $store->saved_kg }} kg)
                        </span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400 py-4">Belum ada mitra toko terdaftar.</p>
            @endforelse
        </div>
    </div>

    <div class="lg:col-span-5 bg-gradient-to-br from-[#6D28D9] to-[#4C1D95] text-white rounded-2xl p-6 shadow-sm flex flex-col justify-between">
        <div>
            <span class="inline-block text-[11px] font-bold uppercase tracking-wider bg-white/15 px-2.5 py-1 rounded-full mb-3">
                Didukung Oleh &amp; Misi Inovasi
            </span>
            <h2 class="text-lg font-extrabold leading-snug mb-3">Mendorong Ekonomi Sirkular UMKM &amp; Zero Food Waste</h2>
            <ul class="space-y-2.5 text-sm text-violet-100">
                <li class="flex items-start gap-2">
                    <span class="text-amber-300 font-bold">✓</span>
                    <span><strong>Dynamic Pricing Otomatis:</strong> Menurunkan harga secara bertahap mendekati batas aman agar stok tetap terserap.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-amber-300 font-bold">✓</span>
                    <span><strong>Ketahanan Pangan Lokal:</strong> Membuka akses makanan layak konsumsi dengan harga ramah kantong mahasiswa &amp; masyarakat.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-amber-300 font-bold">✓</span>
                    <span><strong>Validasi Transparan:</strong> Setiap transaksi diverifikasi kode unik <span class="font-mono text-white">SR-XXXX</span> tanpa perantara.</span>
                </li>
            </ul>
        </div>
        <div class="mt-5 pt-4 border-t border-white/15 text-[11px] text-violet-200">
            Catatan transparansi: KPI utama, kategori, dan mitra UMKM bersumber langsung dari database real-time; grafik tren &amp; sebaran provinsi menggunakan data simulasi beta nasional.
        </div>
    </div>
</div>

{{-- Chart.js CDN --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const commonFont = { family: 'inherit', size: 11 };

    function getChartTheme() {
        const isDark = document.documentElement.classList.contains('dark');
        return {
            tickColor: isDark ? '#94a3b8' : '#475569',
            gridColor: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.08)',
            legendColor: isDark ? '#cbd5e1' : '#334155',
            donutBorder: isDark ? '#0f172a' : '#ffffff',
        };
    }

    const initialTheme = getChartTheme();

    // 1. Line Chart: Tren Pertumbuhan
    const growthChart = new Chart(document.getElementById('growthChart'), {
        type: 'line',
        data: {
            labels: @json($growthLabels),
            datasets: [
                {
                    label: 'Pengguna Terdaftar',
                    data: @json($growthUsers),
                    borderColor: '#6D28D9',
                    backgroundColor: 'rgba(109, 40, 217, 0.12)',
                    tension: 0.35,
                    fill: true,
                    borderWidth: 2.5
                },
                {
                    label: 'Transaksi Selesai',
                    data: @json($growthTx),
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.35,
                    fill: true,
                    borderWidth: 2.5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { font: commonFont, boxWidth: 12, color: initialTheme.legendColor } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, font: commonFont, color: initialTheme.tickColor },
                    grid: { color: initialTheme.gridColor }
                },
                x: {
                    ticks: { font: commonFont, color: initialTheme.tickColor },
                    grid: { color: initialTheme.gridColor }
                }
            }
        }
    });

    // 2. Horizontal Bar Chart: Sebaran Provinsi
    const provinceChart = new Chart(document.getElementById('provinceChart'), {
        type: 'bar',
        data: {
            labels: @json($provinceLabels),
            datasets: [{
                label: 'Persentase Pengguna (%)',
                data: @json($provinceValues),
                backgroundColor: ['#6D28D9', '#8B5CF6', '#A78BFA', '#C4B5FD', '#DDD6FE'],
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: {
                    beginAtZero: true,
                    max: 60,
                    ticks: { callback: v => v + '%', font: commonFont, color: initialTheme.tickColor },
                    grid: { color: initialTheme.gridColor }
                },
                y: {
                    ticks: { font: commonFont, color: initialTheme.tickColor },
                    grid: { color: initialTheme.gridColor }
                }
            }
        }
    });

    // 3. Doughnut Chart: Kategori Makanan
    const categoryChart = new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: @json(array_keys($categoryCounts)),
            datasets: [{
                data: @json(array_values($categoryCounts)),
                backgroundColor: ['#6D28D9', '#F59E0B', '#10B981', '#0EA5E9'],
                borderWidth: 2,
                borderColor: initialTheme.donutBorder
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { font: commonFont, boxWidth: 12, color: initialTheme.legendColor } }
            }
        }
    });

    // 4. Bar Chart: Top Mitra UMKM
    const storeChart = new Chart(document.getElementById('storeChart'), {
        type: 'bar',
        data: {
            labels: @json($stores->pluck('name')->values()),
            datasets: [{
                label: 'Porsi Diselamatkan',
                data: @json($stores->pluck('saved_portions')->values()),
                backgroundColor: '#10B981',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, font: commonFont, color: initialTheme.tickColor },
                    grid: { color: initialTheme.gridColor }
                },
                x: {
                    ticks: { font: { size: 10 }, color: initialTheme.tickColor },
                    grid: { color: initialTheme.gridColor }
                }
            }
        }
    });

    // Sinkronisasi otomatis saat toggle Dark/Light Mode ditekan
    function syncChartsTheme() {
        const theme = getChartTheme();

        [growthChart, provinceChart, storeChart].forEach((chart) => {
            if (chart.options.plugins?.legend?.labels) {
                chart.options.plugins.legend.labels.color = theme.legendColor;
            }
            if (chart.options.scales?.x) {
                chart.options.scales.x.ticks.color = theme.tickColor;
                chart.options.scales.x.grid.color = theme.gridColor;
            }
            if (chart.options.scales?.y) {
                chart.options.scales.y.ticks.color = theme.tickColor;
                chart.options.scales.y.grid.color = theme.gridColor;
            }
            chart.update('none');
        });

        categoryChart.data.datasets[0].borderColor = theme.donutBorder;
        categoryChart.options.plugins.legend.labels.color = theme.legendColor;
        categoryChart.update('none');
    }

    new MutationObserver(syncChartsTheme).observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class']
    });
</script>
@endsection
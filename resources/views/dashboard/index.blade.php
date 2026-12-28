@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $user = auth()->user();
    $roleLabel = match($user->role) {
        'admin' => 'Admin',
        'seller' => 'Penjual UMKM',
        default => 'Pembeli',
    };

    $buyerStatsView = $buyerStats ?? [
        'active_count' => $stats['pending_claims'] ?? 0,
        'completed_count' => $stats['completed_claims'] ?? 0,
        'saved_money' => $stats['total_savings'] ?? 0,
        'saved_kg' => 0,
        'unreviewed_count' => 0,
    ];
    $buyerStatsView['total_claims'] = $stats['total_claims']
        ?? (($buyerStatsView['active_count'] ?? 0) + ($buyerStatsView['completed_count'] ?? 0));

    $sellerStatsView = $sellerStats ?? [
        'revenue_total' => $stats['revenue'] ?? 0,
        'portions_sold' => 0,
        'active_stock' => $stats['active_items'] ?? 0,
        'pending_pickup' => $stats['pending_pickups'] ?? 0,
        'saved_kg' => 0,
    ];

    $adminStatsView = $adminStats ?? $stats ?? [];
    $adminTotalStores = $adminStatsView['total_stores'] ?? \App\Models\Store::count();
    $adminTotalUsers = $adminStatsView['total_users'] ?? \App\Models\User::count();
    $adminCompletedClaims = $adminStatsView['completed_claims']
        ?? $adminStatsView['total_transactions']
        ?? \App\Models\Reservation::where('status', 'completed')->count();
    $adminTotalKg = $adminStatsView['total_kg']
        ?? $adminStatsView['saved_kg']
        ?? round(((int) \App\Models\Reservation::where('status', 'completed')->sum('saved_weight_grams')) / 1000, 1);

    $buyerRecent = $activeClaims ?? ($recentReservations ?? collect());
    $sellerRecent = $pendingReservations ?? ($recentReservations ?? collect());
    $adminRecent = $recentTransactions ?? ($recentReservations ?? collect());

    $sellerChartLabels = $chartLabels ?? [];
    $sellerChartValues = $chartValues ?? $chartPortions ?? $chartRevenue ?? [];
@endphp

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Dashboard {{ $roleLabel }}</h1>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-violet-100 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300">{{ $user->name }}</span>
        </div>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Ringkasan aktivitas &amp; penyelamatan surplus pangan SisaRasa.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if($user->isSeller())
            <a href="{{ route('seller.items.index') }}" class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold shadow-sm transition">+ Kelola Stok</a>
            <a href="{{ route('seller.sales') }}" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-violet-200 dark:border-slate-700 text-[#6D28D9] dark:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800 text-sm font-bold transition">Rekap Penjualan</a>
        @elseif($user->isBuyer())
            <a href="{{ route('catalog.index') }}" class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold shadow-sm transition">Cari Surplus</a>
            <a href="{{ route('buyer.reservations') }}" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-violet-200 dark:border-slate-700 text-[#6D28D9] dark:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800 text-sm font-bold transition">Riwayat Klaim</a>
        @elseif($user->isAdmin())
            <a href="{{ route('admin.verifications') }}" class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold shadow-sm transition">Verifikasi Mitra</a>
            <a href="{{ route('admin.transactions') }}" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-violet-200 dark:border-slate-700 text-[#6D28D9] dark:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-800 text-sm font-bold transition">Semua Transaksi</a>
        @endif
    </div>
</div>

@if($user->isBuyer())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Total Klaim</p>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $buyerStatsView['total_claims'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Semua reservasi Anda</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Menunggu Diambil</p>
            <p class="text-2xl font-extrabold text-[#F59E0B] mt-1">{{ $buyerStatsView['active_count'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Tunjukkan kode / QR SR-XXXX</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-emerald-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Selesai Diambil</p>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $buyerStatsView['completed_count'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Pangan berhasil diselamatkan</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Total Penghematan</p>
            <p class="text-2xl font-extrabold text-[#6D28D9] dark:text-violet-400 mt-1">Rp{{ number_format((int) $buyerStatsView['saved_money'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Dari selisih harga normal</p>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-violet-50 dark:border-slate-800 flex items-center justify-between">
            <h2 class="font-bold text-slate-800 dark:text-slate-100">Klaim Terbaru</h2>
            <a href="{{ route('buyer.reservations') }}" class="text-xs font-bold text-[#6D28D9] dark:text-violet-400 hover:underline">Lihat semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-violet-50/60 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Menu</th>
                        <th class="px-5 py-3">Toko</th>
                        <th class="px-5 py-3">Qty</th>
                        <th class="px-5 py-3">Total</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">QR Pickup</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($buyerRecent as $res)
                        <tr>
                            <td class="px-5 py-3 font-mono font-bold text-[#6D28D9] dark:text-violet-300">{{ $res->pickup_code }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">{{ $res->foodItem->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $res->store->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-700 dark:text-slate-300">{{ $res->quantity }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">Rp{{ number_format((int) $res->total_price, 0, ',', '.') }}</td>
                            <td class="px-5 py-3">
                                @if($res->status === 'completed')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300">Selesai</span>
                                @elseif($res->status === 'expired')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300">Kedaluwarsa</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">Menunggu</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                @if($res->status === 'pending')
                                    <button type="button"
                                            class="btn-show-buyer-qr px-3 py-1 rounded-lg bg-violet-100 dark:bg-violet-900/50 hover:bg-violet-200 dark:hover:bg-violet-900/70 text-[#6D28D9] dark:text-violet-300 text-xs font-bold transition"
                                            data-code="{{ $res->pickup_code }}"
                                            data-item="{{ $res->foodItem->name ?? 'Menu Surplus' }}"
                                            data-store="{{ $res->store->name ?? 'Mitra UMKM' }}">
                                        Tampilkan QR
                                    </button>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada klaim. Yuk <a href="{{ route('catalog.index') }}" class="text-[#6D28D9] dark:text-violet-400 font-semibold underline">cari makanan surplus</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal QR Code Pembeli --}}
    <div id="buyer-qr-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-200 dark:border-slate-700 shadow-2xl w-full max-w-sm overflow-hidden">
            <div class="px-4 py-3 bg-[#6D28D9] text-white flex items-center justify-between">
                <div>
                    <p class="text-sm font-extrabold">QR Kode Ambil</p>
                    <p id="buyer-qr-store" class="text-[11px] text-violet-100">Tunjukkan ke kasir toko</p>
                </div>
                <button type="button" id="buyer-qr-close" class="text-white/90 hover:text-white text-lg font-bold leading-none">×</button>
            </div>
            <div class="p-6 text-center space-y-3">
                <p id="buyer-qr-item" class="text-sm font-bold text-slate-800 dark:text-slate-100"></p>
                <div class="inline-flex items-center justify-center p-4 bg-white rounded-2xl border border-slate-200 shadow-inner mx-auto">
                    <div id="buyer-qr-canvas" class="w-48 h-48 flex items-center justify-center"></div>
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wider font-bold text-slate-400">Kode Pickup</p>
                    <p id="buyer-qr-code" class="text-2xl font-mono font-extrabold tracking-widest text-[#6D28D9] dark:text-violet-300 mt-0.5"></p>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Penjual dapat memindai QR ini atau mengetik kode di atas.</p>
            </div>
        </div>
    </div>

@elseif($user->isSeller())
    @if($store)
        <div class="mb-5 rounded-2xl bg-gradient-to-r from-[#2E1065] to-[#6D28D9] text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-sm">
            <div>
                <p class="text-xs uppercase tracking-wider text-violet-200 font-semibold">Toko Terdaftar</p>
                <p class="text-lg font-extrabold">{{ $store->name }} <span class="text-sm font-normal text-violet-200">• {{ $store->address }}</span></p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/15 self-start sm:self-auto">Pickup: {{ substr($store->pickup_start,0,5) }} - {{ substr($store->pickup_end,0,5) }} WITA</span>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Stok Aktif</p>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $sellerStatsView['active_stock'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Item surplus tayang</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Menunggu Pickup</p>
            <p class="text-2xl font-extrabold text-[#F59E0B] mt-1">{{ $sellerStatsView['pending_pickup'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Perlu verifikasi kode</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-emerald-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Porsi Terjual</p>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $sellerStatsView['portions_sold'] }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Transaksi tuntas</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Omzet Terselamatkan</p>
            <p class="text-2xl font-extrabold text-[#6D28D9] dark:text-violet-400 mt-1">Rp{{ number_format((int) $sellerStatsView['revenue_total'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Akumulasi klaim selesai</p>
        </div>
    </div>

    @if(!empty($aiInsight))
        <div class="mb-6 rounded-2xl bg-gradient-to-r from-violet-50 via-white to-amber-50 dark:from-violet-950/50 dark:via-slate-900 dark:to-amber-950/40 border border-violet-200/80 dark:border-slate-700 p-5 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1.5 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-extrabold uppercase tracking-wider">AI Bisnis UMKM</span>
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $aiInsight['headline'] }}</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">• Sell-through 7 hari: <strong>{{ $aiInsight['sell_through_rate'] }}%</strong></span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $aiInsight['summary'] }}</p>
                    @if(!empty($aiInsight['recommendations']))
                        <ul class="pt-1 space-y-1 text-xs text-slate-700 dark:text-slate-200">
                            @foreach($aiInsight['recommendations'] as $rec)
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-[#F59E0B] shrink-0"></span>
                                    <span>{{ $rec }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="flex sm:flex-row lg:flex-col gap-2 shrink-0">
                    <a href="{{ route('seller.items.index') }}" class="px-3.5 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold text-center transition">Atur Stok Hari Ini</a>
                    <a href="{{ route('seller.sales') }}" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-violet-200 dark:border-slate-700 text-[#6D28D9] dark:text-violet-300 hover:bg-violet-50 dark:hover:bg-slate-700 text-xs font-bold text-center transition">Detail Analisa</a>
                </div>
            </div>
        </div>
    @elseif(!empty($aiRecommendations))
        <div class="mb-6 rounded-2xl bg-gradient-to-r from-violet-50 via-white to-amber-50 dark:from-violet-950/50 dark:via-slate-900 dark:to-amber-950/40 border border-violet-200/80 dark:border-slate-700 p-5 shadow-sm">
            <div class="flex items-center gap-2 mb-2.5">
                <span class="px-2.5 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-extrabold uppercase tracking-wider">AI Bisnis UMKM</span>
                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Rekomendasi Operasional Stok</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($aiRecommendations as $rec)
                    <div class="rounded-xl bg-white/80 dark:bg-slate-800/80 border border-violet-100 dark:border-slate-700 p-3">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-violet-100 dark:bg-violet-900/60 text-[#6D28D9] dark:text-violet-300">{{ $rec['badge'] ?? 'Info' }}</span>
                            <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100">{{ $rec['title'] ?? '' }}</p>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300">{{ $rec['action'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-violet-50 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold text-slate-800 dark:text-slate-100">Verifikasi Pickup Pelanggan</h2>
                <button type="button" id="btn-open-qr-scanner"
                        class="px-3 py-1.5 rounded-xl bg-violet-100 dark:bg-violet-900/50 hover:bg-violet-200 dark:hover:bg-violet-900/70 text-[#6D28D9] dark:text-violet-300 text-xs font-bold transition">
                    Scan QR Pickup
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-violet-50/60 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Pembeli</th>
                            <th class="px-4 py-3">Menu</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($sellerRecent as $res)
                            @php $buyerName = $res->buyer->name ?? $res->user->name ?? '-'; @endphp
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-[#6D28D9] dark:text-violet-300">{{ $res->pickup_code }}</td>
                                <td class="px-4 py-3 text-slate-800 dark:text-slate-100">{{ $buyerName }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $res->foodItem->name ?? '-' }} ({{ $res->quantity }})</td>
                                <td class="px-4 py-3">
                                    @if($res->status === 'completed')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300">Selesai</span>
                                    @elseif($res->status === 'expired')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300">Expired</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($res->status === 'pending')
                                        <form action="{{ route('seller.verify') }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="pickup_code" value="{{ $res->pickup_code }}">
                                            <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Konfirmasi Ambil</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada reservasi masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <h2 class="font-bold text-slate-800 dark:text-slate-100 mb-3">Grafik Klaim 7 Hari</h2>
            <canvas id="sellerChart" height="220"></canvas>
        </div>
    </div>

    {{-- Modal QR Scanner Kamera (#12 - html5-qrcode lintas browser) --}}
    <div id="qr-scanner-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-200 dark:border-slate-700 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-4 py-3 bg-[#6D28D9] text-white flex items-center justify-between">
                <div>
                    <p class="text-sm font-extrabold">Scan QR Pickup Pelanggan</p>
                    <p class="text-[11px] text-violet-100">Arahkan kamera ke QR atau ketik kode SR-XXXX</p>
                </div>
                <button type="button" id="qr-scanner-close" class="text-white/90 hover:text-white text-lg font-bold leading-none">×</button>
            </div>
            <div class="p-4 space-y-3">
                <div class="relative rounded-xl overflow-hidden bg-slate-950 min-h-[220px] flex flex-col items-center justify-center border border-slate-800 p-2">
                    <div id="dashboard-qr-reader" class="w-full max-w-[320px] mx-auto rounded-lg overflow-hidden"></div>
                    <p id="qr-scanner-status" class="text-xs text-slate-300 px-4 py-2 text-center">Menyiapkan kamera...</p>
                </div>
                <div class="flex items-center gap-2">
                    <input id="qr-manual-code" type="text" placeholder="Contoh: SR-4821"
                           class="flex-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm font-mono uppercase focus:outline-none focus:border-[#6D28D9]">
                    <button type="button" id="qr-manual-verify" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        Verifikasi
                    </button>
                </div>
                <p id="qr-scanner-feedback" class="text-xs text-slate-500 dark:text-slate-400"></p>
            </div>
        </div>
    </div>

@elseif($user->isAdmin())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Total Toko</p>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $adminTotalStores }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Total User</p>
            <p class="text-2xl font-extrabold text-[#6D28D9] dark:text-violet-400 mt-1">{{ $adminTotalUsers }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-emerald-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Klaim Selesai</p>
            <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $adminCompletedClaims }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-100 dark:border-slate-800 p-5 shadow-sm">
            <p class="text-xs font-semibold text-slate-400">Pangan Diselamatkan</p>
            <p class="text-2xl font-extrabold text-[#F59E0B] mt-1">{{ number_format((float) $adminTotalKg, 1, ',', '.') }} kg</p>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-violet-50 dark:border-slate-800 flex items-center justify-between">
            <h2 class="font-bold text-slate-800 dark:text-slate-100">Transaksi Terbaru</h2>
            <a href="{{ route('admin.transactions') }}" class="text-xs font-bold text-[#6D28D9] dark:text-violet-400 hover:underline">Lihat semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-violet-50/60 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Pembeli</th>
                        <th class="px-5 py-3">Toko</th>
                        <th class="px-5 py-3">Total</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($adminRecent as $res)
                        @php $buyerName = $res->buyer->name ?? $res->user->name ?? '-'; @endphp
                        <tr>
                            <td class="px-5 py-3 font-mono font-bold text-[#6D28D9] dark:text-violet-300">{{ $res->pickup_code }}</td>
                            <td class="px-5 py-3 text-slate-800 dark:text-slate-100">{{ $buyerName }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ $res->store->name ?? '-' }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800 dark:text-slate-100">Rp{{ number_format((int) $res->total_price, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 capitalize text-slate-700 dark:text-slate-300">{{ $res->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if($user->isBuyer())
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('buyer-qr-modal');
    const closeBtn = document.getElementById('buyer-qr-close');
    const canvasEl = document.getElementById('buyer-qr-canvas');
    const codeEl = document.getElementById('buyer-qr-code');
    const itemEl = document.getElementById('buyer-qr-item');
    const storeEl = document.getElementById('buyer-qr-store');

    let qrGenPromise = null;
    function loadQrGenerator() {
        if (window.QRCode) return Promise.resolve();
        if (qrGenPromise) return qrGenPromise;
        qrGenPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js';
            script.onload = resolve;
            script.onerror = () => reject(new Error('Gagal memuat generator QR.'));
            document.head.appendChild(script);
        });
        return qrGenPromise;
    }

    async function openBuyerQr(code, item, store) {
        const cleanCode = String(code || '').trim().toUpperCase();
        codeEl.textContent = cleanCode;
        itemEl.textContent = item || '';
        storeEl.textContent = store || 'Tunjukkan ke kasir toko';
        canvasEl.innerHTML = '<span class="text-xs text-slate-400">Membuat QR...</span>';

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        try {
            await loadQrGenerator();
            canvasEl.innerHTML = '';
            new window.QRCode(canvasEl, {
                text: cleanCode,
                width: 192,
                height: 192,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: window.QRCode.CorrectLevel.M,
            });
        } catch (e) {
            canvasEl.innerHTML = '<span class="text-xs text-rose-500">Gagal memuat QR. Tunjukkan kode teks di bawah.</span>';
        }
    }

    function closeBuyerQr() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.querySelectorAll('.btn-show-buyer-qr').forEach((btn) => {
        btn.addEventListener('click', () => {
            openBuyerQr(btn.dataset.code, btn.dataset.item, btn.dataset.store);
        });
    });

    closeBtn?.addEventListener('click', closeBuyerQr);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeBuyerQr(); });
});
</script>
@endif

@if($user->isSeller())
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('sellerChart');
    if (ctx && typeof Chart !== 'undefined') {
        const isDark = document.documentElement.classList.contains('dark');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($sellerChartLabels),
                datasets: [{
                    label: 'Klaim',
                    data: @json($sellerChartValues),
                    backgroundColor: '#6D28D9',
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, color: isDark ? '#cbd5e1' : '#475569' },
                        grid: { color: isDark ? 'rgba(148,163,184,0.16)' : 'rgba(15,23,42,0.08)' },
                    },
                    x: {
                        ticks: { color: isDark ? '#cbd5e1' : '#475569' },
                        grid: { display: false },
                    },
                }
            }
        });

        window.addEventListener('sisarasa:theme-change', (e) => {
            const dark = Boolean(e.detail?.dark);
            const tickColor = dark ? '#cbd5e1' : '#475569';
            const gridColor = dark ? 'rgba(148,163,184,0.16)' : 'rgba(15,23,42,0.08)';
            chart.options.scales.y.ticks.color = tickColor;
            chart.options.scales.y.grid.color = gridColor;
            chart.options.scales.x.ticks.color = tickColor;
            chart.update('none');
        });
    }

    // QR Scanner Modal (#12 - html5-qrcode) -> submit ke route('seller.verify')
    const verifyEndpoint = @json(route('seller.verify'));
    const modal = document.getElementById('qr-scanner-modal');
    const openBtn = document.getElementById('btn-open-qr-scanner');
    const closeBtn = document.getElementById('qr-scanner-close');
    const statusEl = document.getElementById('qr-scanner-status');
    const feedbackEl = document.getElementById('qr-scanner-feedback');
    const inputEl = document.getElementById('qr-manual-code');
    const verifyBtn = document.getElementById('qr-manual-verify');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());

    let qrScanner = null;
    let isScannerRunning = false;
    let qrLibPromise = null;

    function loadQrLibrary() {
        if (window.Html5Qrcode) return Promise.resolve();
        if (qrLibPromise) return qrLibPromise;
        qrLibPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            script.onload = resolve;
            script.onerror = () => reject(new Error('Gagal memuat library pemindai QR.'));
            document.head.appendChild(script);
        });
        return qrLibPromise;
    }

    function extractPickupCode(rawText) {
        const cleaned = String(rawText || '').trim().toUpperCase();
        const match = cleaned.match(/SR-[A-Z0-9-]+/);
        return match ? match[0] : cleaned;
    }

    async function stopCamera() {
        if (qrScanner && isScannerRunning) {
            try {
                await qrScanner.stop();
                qrScanner.clear();
            } catch (e) {}
        }
        isScannerRunning = false;
    }

    async function submitCode(rawCode) {
        const code = extractPickupCode(rawCode);
        if (!code) {
            feedbackEl.className = 'text-xs text-rose-500 font-semibold';
            feedbackEl.textContent = 'Masukkan kode pickup terlebih dahulu.';
            return;
        }
        await stopCamera();
        feedbackEl.className = 'text-xs text-emerald-500 font-semibold';
        feedbackEl.textContent = `Memverifikasi kode ${code}...`;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = verifyEndpoint;

        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;

        const codeInput = document.createElement('input');
        codeInput.type = 'hidden';
        codeInput.name = 'pickup_code';
        codeInput.value = code;

        form.appendChild(tokenInput);
        form.appendChild(codeInput);
        document.body.appendChild(form);
        form.submit();
    }

    async function startCamera() {
        feedbackEl.className = 'text-xs text-slate-500 dark:text-slate-400';
        feedbackEl.textContent = '';
        statusEl.textContent = 'Menyiapkan kamera...';

        try {
            await loadQrLibrary();
            if (!qrScanner) {
                qrScanner = new window.Html5Qrcode('dashboard-qr-reader');
            }
            isScannerRunning = true;
            await qrScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decodedText) => {
                    const code = extractPickupCode(decodedText);
                    if (!code) return;
                    inputEl.value = code;
                    submitCode(code);
                },
                () => {}
            );
            statusEl.textContent = 'Arahkan kamera ke QR kode ambil pembeli.';
        } catch (e) {
            isScannerRunning = false;
            statusEl.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera aktif (HTTPS/localhost), atau ketik kode SR-XXXX manual.';
        }
    }

    openBtn?.addEventListener('click', () => {
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        inputEl?.focus();
        startCamera();
    });

    async function closeModal() {
        await stopCamera();
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
    }

    closeBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    verifyBtn?.addEventListener('click', () => submitCode(inputEl?.value));
    inputEl?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            submitCode(inputEl.value);
        }
    });
});
</script>
@endif
@endpush
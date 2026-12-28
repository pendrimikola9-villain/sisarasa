@extends('layouts.app')

@section('title', 'Dampak Komunitas')

@section('content')
{{-- Hero Center ala Referensi --}}
<section class="text-center max-w-3xl mx-auto pt-4 pb-8">
    <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-100 px-3.5 py-1 text-xs font-bold text-[#6D28D9] mb-4">
        Ekonomi & Kewirausahaan • UMKM Banjarmasin
    </span>
    <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight text-slate-900">
        Surplus Pangan UMKM <span class="text-[#6D28D9]">Terpantau Real-Time</span>
    </h1>
    <p class="mt-3 text-sm sm:text-base text-slate-500 leading-relaxed max-w-2xl mx-auto">
        Platform penyelamatan stok harian berbasis harga dinamis & <em>floor price</em>, sistem <em>self-pickup</em> tanpa ongkir, dan analisa penjualan otomatis untuk membantu UMKM memulihkan omzet.
    </p>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        <a href="{{ route('catalog.index') }}" class="px-6 py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-bold text-sm shadow-sm transition">
            Jelajahi Katalog Surplus →
        </a>
        <a href="{{ route('login') }}" class="px-6 py-2.5 rounded-xl bg-white hover:bg-violet-50 border border-slate-200 text-slate-700 font-bold text-sm transition">
            Coba Demo Sandbox
        </a>
    </div>
</section>

{{-- Hologram Stacked Card Carousel --}}
<section class="mt-2 mb-12">
    <div class="relative h-[220px] sm:h-[200px] max-w-4xl mx-auto flex items-center justify-center overflow-hidden" id="holo-stage">
        @php
            $holoCards = [
                ['tag' => 'LIVE COUNTDOWN', 'badge' => 'AUTO-LOCK', 'title' => 'Diskon Dinamis & Floor Price', 'desc' => 'Harga turun otomatis mendekati batas aman konsumsi tanpa merusak modal dasar UMKM.', 'color' => 'from-violet-600 to-purple-500'],
                ['tag' => 'PREDIKSI BISNIS AI', 'badge' => 'AI ENGINE', 'title' => 'Rekomendasi Restock & Promosi', 'desc' => 'Analisa omzet 7 hari terakhir untuk mencegah stok berlebih di produksi berikutnya.', 'color' => 'from-[#6D28D9] to-[#F59E0B]'],
                ['tag' => 'GAMIFIKASI PENJUALAN', 'badge' => 'MISTERI', 'title' => 'Mode Paket Misteri (Surprise Bag)', 'desc' => 'Habiskan stok surplus beragam lebih cepat dengan kejutan isi setelah klaim.', 'color' => 'from-amber-500 to-orange-500'],
                ['tag' => 'TANPA ONGKIR', 'badge' => 'SELF-PICKUP', 'title' => 'Klaim Cepat Kode SR-XXXX', 'desc' => 'Pembeli mengambil langsung ke toko dengan kode unik yang divalidasi penjual.', 'color' => 'from-emerald-500 to-teal-500'],
                ['tag' => 'KEPERCAYAAN', 'badge' => 'VERIFIED', 'title' => 'Ulasan & Rating Terverifikasi', 'desc' => 'Hanya transaksi selesai yang mendapat label hijau Terverifikasi di katalog publik.', 'color' => 'from-indigo-600 to-violet-500'],
            ];
        @endphp

        @foreach($holoCards as $idx => $card)
            <div class="holo-card absolute w-[88%] sm:w-[430px] rounded-2xl bg-white/95 backdrop-blur border-2 border-violet-200/80 shadow-lg p-5 transition-all duration-500 cursor-pointer"
                 data-index="{{ $idx }}" onclick="setHolo({{ $idx }})">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 shrink-0 rounded-xl bg-gradient-to-br {{ $card['color'] }} text-white flex flex-col items-center justify-center shadow-sm px-1">
                        <span class="text-[8px] font-extrabold leading-tight text-center tracking-wide">{{ $card['badge'] }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] font-extrabold tracking-wider text-[#6D28D9] uppercase">{{ $card['tag'] }}</p>
                        <h3 class="text-base font-extrabold text-slate-900 mt-0.5 leading-snug">{{ $card['title'] }}</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $card['desc'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Kontrol Carousel --}}
    <div class="flex items-center justify-center gap-3 mt-4">
        <button type="button" onclick="moveHolo(-1)" class="w-8 h-8 rounded-full bg-white border border-slate-200 hover:border-[#6D28D9] text-slate-600 hover:text-[#6D28D9] font-bold flex items-center justify-center transition">‹</button>
        <div class="flex items-center gap-1.5" id="holo-dots">
            @foreach($holoCards as $idx => $card)
                <button type="button" onclick="setHolo({{ $idx }})" class="holo-dot h-2 rounded-full transition-all duration-300 {{ $idx === 1 ? 'w-6 bg-[#6D28D9]' : 'w-2 bg-slate-300' }}"></button>
            @endforeach
        </div>
        <button type="button" onclick="moveHolo(1)" class="w-8 h-8 rounded-full bg-white border border-slate-200 hover:border-[#6D28D9] text-slate-600 hover:text-[#6D28D9] font-bold flex items-center justify-center transition">›</button>
    </div>
    <p class="text-center text-[11px] text-slate-400 mt-2">Klik kartu samping atau panah untuk melihat fitur unggulan SisaRasa</p>
</section>

{{-- Metrik Dampak Komunitas --}}
<section class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-10">
    <div class="bg-white rounded-2xl border border-violet-100 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Nilai Ekonomi Pulih</p>
        <p class="mt-1 text-xl font-extrabold text-[#6D28D9]">Rp{{ number_format($totalRecoveredRp, 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-violet-100 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Porsi Terselamatkan</p>
        <p class="mt-1 text-xl font-extrabold text-slate-900">{{ number_format($totalPortions) }} porsi</p>
    </div>
    <div class="bg-white rounded-2xl border border-violet-100 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Pangan Terselamatkan</p>
        <p class="mt-1 text-xl font-extrabold text-emerald-600">{{ $totalWeightKg }} kg</p>
    </div>
    <div class="bg-white rounded-2xl border border-violet-100 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Est. CO₂e Terhindar</p>
        <p class="mt-1 text-xl font-extrabold text-amber-600">{{ $totalCo2Kg }} kg</p>
    </div>
    <div class="bg-white rounded-2xl border border-violet-100 p-4 shadow-sm col-span-2 lg:col-span-1">
        <p class="text-xs font-semibold text-slate-500">Mitra UMKM Aktif</p>
        <p class="mt-1 text-xl font-extrabold text-slate-900">{{ $activeStores }} toko</p>
    </div>
</section>

{{-- Cuplikan Katalog --}}
<section class="mb-10">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Segera Diselamatkan Hari Ini</h2>
            <p class="text-xs text-slate-500">Harga turun otomatis mendekati batas aman konsumsi (WITA).</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="text-sm font-bold text-[#6D28D9] hover:underline">Lihat semua →</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($featuredItems as $item)
            <div class="bg-white rounded-2xl border border-violet-100 shadow-sm p-4 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $item->is_mystery ? 'bg-violet-100 text-[#6D28D9]' : ($item->is_donation ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700') }}">
                            {{ $item->is_mystery ? 'Paket Misteri' : ($item->is_donation ? 'Donasi Gratis' : 'Surplus Harian') }}
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500">Stok {{ $item->stock }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm line-clamp-2">
                        {{ $item->is_mystery ? 'Kotak Kejutan ' . $item->store->name : $item->name }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $item->store->name }}</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-end justify-between">
                    <div>
                        @if($item->current_price < $item->original_price)
                            <p class="text-[11px] line-through text-slate-400">Rp{{ number_format($item->original_price, 0, ',', '.') }}</p>
                        @endif
                        <p class="text-base font-extrabold text-[#6D28D9]">
                            {{ $item->is_donation ? 'GRATIS' : 'Rp' . number_format($item->current_price, 0, ',', '.') }}
                        </p>
                    </div>
                    <span class="text-[11px] font-bold text-rose-600">
                        s/d {{ $item->expires_at->setTimezone('Asia/Makassar')->format('H:i') }} WITA
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection

@push('scripts')
<script>
    const cards = Array.from(document.querySelectorAll('.holo-card'));
    const dots = Array.from(document.querySelectorAll('.holo-dot'));
    let activeHolo = 1;

    function renderHolo() {
        const total = cards.length;
        cards.forEach((card, i) => {
            let diff = i - activeHolo;
            if (diff > total / 2) diff -= total;
            if (diff < -total / 2) diff += total;

            if (diff === 0) {
                card.style.transform = 'translateX(0) scale(1)';
                card.style.opacity = '1';
                card.style.zIndex = '30';
                card.style.borderColor = '#6D28D9';
            } else if (diff === -1) {
                card.style.transform = 'translateX(-62%) scale(0.88)';
                card.style.opacity = '0.55';
                card.style.zIndex = '20';
                card.style.borderColor = '#DDD6FE';
            } else if (diff === 1) {
                card.style.transform = 'translateX(62%) scale(0.88)';
                card.style.opacity = '0.55';
                card.style.zIndex = '20';
                card.style.borderColor = '#DDD6FE';
            } else {
                card.style.transform = `translateX(${diff < 0 ? -115 : 115}%) scale(0.75)`;
                card.style.opacity = '0';
                card.style.zIndex = '10';
            }
        });

        dots.forEach((dot, i) => {
            dot.classList.toggle('w-6', i === activeHolo);
            dot.classList.toggle('bg-[#6D28D9]', i === activeHolo);
            dot.classList.toggle('w-2', i !== activeHolo);
            dot.classList.toggle('bg-slate-300', i !== activeHolo);
        });
    }

    function setHolo(idx) {
        activeHolo = (idx + cards.length) % cards.length;
        renderHolo();
    }

    function moveHolo(step) {
        setHolo(activeHolo + step);
    }

    renderHolo();
    setInterval(() => moveHolo(1), 5000);
</script>
@endpush
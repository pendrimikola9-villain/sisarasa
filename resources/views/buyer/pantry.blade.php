@extends('layouts.app')

@section('title', 'Smart Pantry AI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-100 text-[#6D28D9] text-[11px] font-bold mb-2">
            AI Pendukung • FR-09
        </span>
        <h1 class="text-2xl font-extrabold text-slate-900">Smart Pantry</h1>
        <p class="text-sm text-slate-500 mt-1">Catat bahan makanan di rumah, pantau batas konsumsinya, dan temukan <strong>Saran Olahan Cepat</strong> sekaligus menu aktif yang cocok di katalog.</p>
    </div>

    <div class="grid grid-cols-3 gap-2.5 shrink-0">
        <div class="bg-white border border-violet-100 rounded-2xl px-3.5 py-2.5 text-center shadow-sm">
            <p class="text-[10px] font-bold uppercase text-slate-400">Disimpan</p>
            <p class="text-lg font-extrabold text-slate-900">{{ $summary['stored'] }}</p>
        </div>
        <div class="bg-white border border-amber-100 rounded-2xl px-3.5 py-2.5 text-center shadow-sm">
            <p class="text-[10px] font-bold uppercase text-amber-600">Segera Habis</p>
            <p class="text-lg font-extrabold text-[#F59E0B]">{{ $summary['urgent'] }}</p>
        </div>
        <div class="bg-white border border-emerald-100 rounded-2xl px-3.5 py-2.5 text-center shadow-sm">
            <p class="text-[10px] font-bold uppercase text-emerald-600">Terolah</p>
            <p class="text-lg font-extrabold text-emerald-600">{{ $summary['used'] }}</p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri: Form Tambah Bahan --}}
    <div class="lg:col-span-1">
        <div class="bg-white rounded-2xl border border-violet-100 shadow-sm p-5 sticky top-20">
            <h2 class="text-base font-extrabold text-slate-900 mb-1">Tambah Bahan Makanan</h2>
            <p class="text-xs text-slate-500 mb-4">Urutan daftar otomatis memprioritaskan bahan yang paling cepat basi.</p>

            <form action="{{ route('buyer.pantry.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 mb-1">Nama Bahan / Makanan</label>
                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name') }}"
                           required
                           placeholder="Contoh: Roti Tawar, Nasi Putih, Sawi..."
                           class="w-full px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                </div>

                <div>
                    <label for="category" class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
                    <select name="category"
                            id="category"
                            class="w-full px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                        <option value="Roti & Bakery" @selected(old('category') === 'Roti & Bakery')>Roti & Bakery</option>
                        <option value="Makanan Berat" @selected(old('category') === 'Makanan Berat')>Makanan Berat</option>
                        <option value="Sayur & Buah" @selected(old('category') === 'Sayur & Buah')>Sayur & Buah</option>
                        <option value="Lauk Pauk" @selected(old('category') === 'Lauk Pauk')>Lauk Pauk</option>
                        <option value="Lainnya" @selected(old('category') === 'Lainnya')>Lainnya</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="quantity" class="block text-xs font-bold text-slate-700 mb-1">Jumlah</label>
                        <input type="number"
                               name="quantity"
                               id="quantity"
                               min="1"
                               value="{{ old('quantity', 1) }}"
                               required
                               class="w-full px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                    </div>
                    <div>
                        <label for="unit" class="block text-xs font-bold text-slate-700 mb-1">Satuan</label>
                        <input type="text"
                               name="unit"
                               id="unit"
                               value="{{ old('unit', 'porsi') }}"
                               required
                               placeholder="porsi / pcs / ikat"
                               class="w-full px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                    </div>
                </div>

                <div>
                    <label for="expires_at" class="block text-xs font-bold text-slate-700 mb-1">Perkiraan Tanggal Habis</label>
                    <input type="date"
                           name="expires_at"
                           id="expires_at"
                           value="{{ old('expires_at', now()->addDays(2)->format('Y-m-d')) }}"
                           required
                           class="w-full px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold shadow-sm transition">
                    + Simpan ke Smart Pantry
                </button>
            </form>
        </div>
    </div>

    {{-- Kolom Kanan: Rekomendasi Katalog Aktif + Daftar Bahan --}}
    <div class="lg:col-span-2 space-y-4">

        {{-- Blok Baru: Smart Pantry <-> Katalog Aktif (Fitur #1) --}}
        <div class="bg-gradient-to-br from-violet-50 via-white to-amber-50/40 rounded-2xl border border-violet-200 shadow-sm p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3.5">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-bold uppercase">
                            Terhubung ke Katalog
                        </span>
                        <span class="text-[11px] font-semibold text-slate-500">
                            {{ $recommendationMode === 'matched' ? 'Cocok dengan bahan tersimpan' : 'Menu segera berakhir' }}
                        </span>
                    </div>
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                        @if($recommendationMode === 'matched')
                            Menu Aktif yang Cocok dengan Pantry Kamu
                        @elseif($hasStoredItems)
                            Belum Ada Kecocokan Persis — Selamatkan Menu Ini!
                        @else
                            Rekomendasi Menu Aktif Terdekat di Katalog
                        @endif
                    </h2>
                </div>

                <a href="{{ route('catalog.index') }}"
                   class="text-xs font-bold text-[#6D28D9] hover:text-[#5B21B6] shrink-0">
                    Lihat Semua Katalog →
                </a>
            </div>

            @if($recommendedItems->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach($recommendedItems as $food)
                        <div class="bg-white rounded-xl border border-violet-100 p-3.5 flex flex-col justify-between shadow-sm">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1.5">
                                    @if($food->is_mystery)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold uppercase">
                                            Paket Misteri
                                        </span>
                                    @elseif($food->matched_keyword)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                            Cocok: {{ ucfirst($food->matched_keyword) }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-violet-50 text-[#6D28D9] text-[10px] font-bold">
                                            Segera Habis
                                        </span>
                                    @endif

                                    @if($food->discount_percent > 0 && ! $food->is_donation)
                                        <span class="text-[10px] font-extrabold text-[#E11D48]">
                                            -{{ $food->discount_percent }}%
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-sm font-extrabold text-slate-900 leading-snug">
                                    {{ $food->is_mystery ? 'Paket Misteri' : $food->name }}
                                </h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $food->store?->name ?? 'Toko Mitra' }}
                                </p>

                                @if($food->is_mystery)
                                    <p class="text-[11px] text-amber-700 mt-1.5">
                                        Isi kejutan dibuka setelah klaim berhasil.
                                    </p>
                                @endif

                                <div class="mt-2.5 flex items-baseline gap-1.5">
                                    @if($food->is_donation || $food->current_price == 0)
                                        <span class="text-sm font-extrabold text-emerald-600">Gratis (Rp0)</span>
                                    @else
                                        <span class="text-sm font-extrabold text-[#6D28D9]">
                                            Rp{{ number_format($food->current_price, 0, ',', '.') }}
                                        </span>
                                        @if($food->current_price < $food->original_price)
                                            <span class="text-[10px] text-slate-400 line-through">
                                                Rp{{ number_format($food->original_price, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    @endif
                                </div>

                                <p class="text-[10px] text-slate-400 mt-1">
                                    Sisa {{ $food->stock }} porsi • Batas {{ $food->expires_label }}
                                </p>
                            </div>

                            <a href="{{ $food->is_mystery ? route('catalog.index', ['filter' => 'mystery']) : route('catalog.index', ['q' => $food->name]) }}"
                               class="mt-3 block w-full text-center py-1.5 rounded-lg bg-violet-50 hover:bg-[#6D28D9] text-[#6D28D9] hover:text-white border border-violet-200 text-[11px] font-bold transition">
                                Lihat & Klaim
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white/80 rounded-xl border border-dashed border-violet-200 p-4 text-center">
                    <p class="text-xs font-semibold text-slate-600">Saat ini belum ada menu aktif yang tersedia di katalog.</p>
                </div>
            @endif
        </div>

        {{-- Daftar Bahan Smart Pantry --}}
        @forelse($items as $item)
            @php
                $isUrgent = $item->status === 'stored' && ($item->expires_at->isPast() || $item->expires_at->diffInDays(now()) <= 2);
                $statusBadge = match($item->status) {
                    'used' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'discarded' => 'bg-slate-100 text-slate-500 border-slate-200',
                    default => $isUrgent ? 'bg-rose-50 text-[#E11D48] border-rose-200' : 'bg-violet-50 text-[#6D28D9] border-violet-200',
                };
                $statusLabel = match($item->status) {
                    'used' => 'Sudah Diolah',
                    'discarded' => 'Terbuang',
                    default => $isUrgent ? 'Prioritas Masak!' : 'Tersimpan',
                };
                $quickSearch = collect(preg_split('/\s+/', trim($item->name)) ?: [])
                    ->first(fn ($word) => strlen($word) >= 3) ?? $item->name;
            @endphp

            <div class="bg-white rounded-2xl border {{ $isUrgent ? 'border-rose-200' : 'border-violet-100' }} shadow-sm p-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <h3 class="text-base font-extrabold text-slate-900">{{ $item->name }}</h3>
                            <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase {{ $statusBadge }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            <span class="font-semibold text-slate-700">{{ $item->quantity }} {{ $item->unit }}</span>
                            • {{ $item->category ?? 'Lainnya' }}
                            • Batas aman:
                            <span class="font-semibold {{ $isUrgent ? 'text-[#E11D48]' : 'text-slate-700' }}">
                                {{ $item->expires_at->format('d M Y') }}
                            </span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($item->status === 'stored')
                            <a href="{{ route('catalog.index', ['q' => $quickSearch]) }}"
                               class="px-3 py-1.5 rounded-xl bg-violet-50 hover:bg-violet-100 text-[#6D28D9] border border-violet-200 text-xs font-bold transition">
                                Cari di Katalog
                            </a>

                            <form action="{{ route('buyer.pantry.suggest', $item) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition">
                                    Saran Olahan Cepat (AI)
                                </button>
                            </form>

                            <form action="{{ route('buyer.pantry.status', $item) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="used">
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition">
                                    Sudah Diolah
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('buyer.pantry.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus bahan ini dari Smart Pantry?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600 text-xs font-bold transition">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>

                @if($item->notes)
                    <div class="mt-4 rounded-xl bg-violet-50/70 border border-violet-100 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#6D28D9] mb-1.5">
                            Ide Olahan Cepat
                        </p>
                        <div class="text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed">{{ $item->notes }}</div>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-violet-100 shadow-sm p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Smart Pantry kamu masih kosong.</p>
                <p class="text-xs text-slate-400 mt-1">Tambahkan bahan makanan di formulir sebelah kiri untuk mendapatkan ide olahan cepat berbasis AI.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
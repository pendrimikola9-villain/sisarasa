@extends('layouts.app')

@section('title', 'Kelola Stok UMKM')

@section('content')
@php
    $countAll = $items->count();
    $countAvailable = $items->where('status', 'available')->count();
    $countSoldOut = $items->where('status', 'sold_out')->count();
    $countExpired = $countAll - $countAvailable - $countSoldOut;
    $countMystery = $items->where('is_mystery', true)->count();
    $countDonation = $items->where('is_donation', true)->count();

    $dietLabels = [
        'halal' => 'Halal',
        'vegetarian' => 'Vegetarian',
        'vegan' => 'Vegan',
        'pedas_ringan' => 'Pedas Ringan',
    ];
    $allergenLabels = [
        'kacang' => 'Kacang',
        'susu' => 'Susu',
        'telur' => 'Telur',
        'gluten' => 'Gluten',
        'seafood' => 'Seafood',
    ];
@endphp

{{-- Header Halaman --}}
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-5">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Kelola Stok — {{ $store->name }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Kelola katalog surplus harian, foto menu, <em>floor price</em>, atau aktifkan mode Paket Misteri &amp; Donasi Gratis.
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <a href="{{ route('seller.sales') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 hover:bg-violet-50 dark:hover:bg-slate-800 text-[#6D28D9] dark:text-violet-300 border border-violet-200 dark:border-slate-700 text-xs sm:text-sm font-bold shadow-sm transition">
            Validasi Kode Ambil →
        </a>
        <button type="button" id="btn-open-modal"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs sm:text-sm font-bold shadow-sm transition">
            <span>+ Tambah Stok Surplus</span>
        </button>
    </div>
</div>

{{-- Bar Filter & Urutan Horizontal --}}
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-3 sm:p-4 mb-5">
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" data-filter="all"
                    class="filter-tab px-3 py-1.5 rounded-xl text-xs font-bold transition bg-[#6D28D9] text-white border border-[#6D28D9]">
                Semua ({{ $countAll }})
            </button>
            <button type="button" data-filter="available"
                    class="filter-tab px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300">
                Tersedia ({{ $countAvailable }})
            </button>
            <button type="button" data-filter="sold_out"
                    class="filter-tab px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300">
                Habis ({{ $countSoldOut }})
            </button>
            <button type="button" data-filter="expired"
                    class="filter-tab px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300">
                Kedaluwarsa ({{ $countExpired }})
            </button>
            <button type="button" data-filter="mystery"
                    class="filter-tab px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300">
                Misteri ({{ $countMystery }})
            </button>
            <button type="button" data-filter="donation"
                    class="filter-tab px-3 py-1.5 rounded-xl text-xs font-bold transition bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300">
                Donasi ({{ $countDonation }})
            </button>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0">
            <input type="text" id="stock-search" placeholder="Cari nama menu..."
                   class="w-full sm:w-52 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800 text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 px-3 py-1.5 text-xs focus:outline-none focus:bg-white dark:focus:bg-slate-900 focus:border-[#6D28D9]">
            <select id="stock-sort"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:bg-white dark:focus:bg-slate-900 focus:border-[#6D28D9]">
                <option value="newest">Urut: Terbaru</option>
                <option value="expires">Urut: Batas Terdekat</option>
                <option value="stock">Urut: Stok Terbanyak</option>
                <option value="price_asc">Urut: Harga Termurah</option>
            </select>
        </div>
    </div>

    <div class="mt-2.5 pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
        <span>Menampilkan <strong id="stock-visible-count" class="text-slate-800 dark:text-slate-100">{{ $countAll }}</strong> dari {{ $countAll }} menu toko</span>
        <span class="hidden sm:inline">Klik kartu untuk baca deskripsi lengkap, atau tekan Edit untuk ganti foto.</span>
    </div>
</div>

{{-- Fitur #17: Quick-Input 1-Klik Kloning Stok Sebelumnya --}}
@if($items->isNotEmpty())
    @php
        $cloneCandidates = $items->take(4)->map(function ($it) {
            return [
                'name' => $it->name,
                'description' => $it->description ?: '',
                'item_type' => $it->item_type,
                'stock' => max(1, (int) $it->stock),
                'weight_grams' => max(1, (int) $it->weight_grams),
                'original_price' => (int) $it->original_price,
                'floor_price' => (int) $it->floor_price,
                'is_mystery' => (bool) $it->is_mystery,
                'is_donation' => (bool) $it->is_donation,
            ];
        })->values();
    @endphp
    <div class="mb-4 rounded-2xl bg-violet-50/60 dark:bg-violet-950/30 border border-violet-200/80 dark:border-violet-900/60 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="text-xs">
            <span class="px-2 py-0.5 rounded-md bg-[#6D28D9] text-white text-[10px] font-extrabold uppercase mr-1.5">
                Quick-Input • #17
            </span>
            <span class="font-bold text-slate-800 dark:text-slate-100">Kloning 1-Klik Stok Sebelumnya:</span>
            <span class="text-slate-500 dark:text-slate-400">isi form tambah stok otomatis, lalu simpan.</span>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach($cloneCandidates as $idx => $cand)
                <button type="button"
                        data-clone='@json($cand)'
                        class="btn-clone-item px-2.5 py-1 rounded-xl bg-white dark:bg-slate-900 hover:bg-[#6D28D9] dark:hover:bg-[#6D28D9] text-[#6D28D9] dark:text-violet-300 hover:text-white border border-violet-200 dark:border-violet-800 text-[11px] font-bold transition truncate max-w-[160px]">
                    {{ $idx === 0 ? '↻ ' : '' }}{{ $cand['name'] }}
                </button>
            @endforeach
        </div>
    </div>
@endif

{{-- Grid Kartu Produk --}}
@if($items->isEmpty())
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-10 text-center">
        <p class="text-sm font-bold text-slate-800 dark:text-white">Belum ada stok di katalog toko kamu.</p>
        <button type="button" id="btn-open-modal-empty"
                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold shadow-sm transition">
            + Tambah Stok Surplus
        </button>
    </div>
@else
    <div id="stock-grid" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
        @foreach($items as $item)
            @php
                $statusKey = match($item->status) {
                    'available' => 'available',
                    'sold_out' => 'sold_out',
                    default => 'expired',
                };
                $statusBadge = match($statusKey) {
                    'available' => ['bg-emerald-500 text-white', 'Tersedia'],
                    'sold_out' => ['bg-slate-600 text-white', 'Habis'],
                    default => ['bg-rose-500 text-white', 'Kedaluwarsa'],
                };
                $discountPercent = (! $item->is_donation && $item->original_price > 0 && $item->current_price < $item->original_price)
                    ? (int) round((($item->original_price - $item->current_price) / $item->original_price) * 100)
                    : 0;
                $placeholderStyle = $item->is_mystery
                    ? 'from-violet-100 via-purple-50 to-fuchsia-100 dark:from-violet-950/70 dark:via-slate-900 dark:to-purple-950/60 text-[#6D28D9] dark:text-violet-300'
                    : ($item->is_donation
                        ? 'from-emerald-100 via-teal-50 to-emerald-50 dark:from-emerald-950/60 dark:via-slate-900 dark:to-teal-950/50 text-emerald-600 dark:text-emerald-400'
                        : 'from-amber-50 via-violet-50 to-orange-50 dark:from-slate-800 dark:via-slate-900 dark:to-slate-800 text-violet-500 dark:text-violet-400');

                $photoUrl = ! empty($item->photo_path) ? asset('storage/' . $item->photo_path) : null;
                $expiresLocal = $item->expires_at->copy()->setTimezone('Asia/Makassar')->format('Y-m-d\TH:i');
                $expiresWita = $item->expires_at->copy()->setTimezone('Asia/Makassar')->format('d M Y, H:i') . ' WITA';
                $freshnessCheckedWita = $item->freshness_checked_at
                    ? $item->freshness_checked_at->copy()->setTimezone('Asia/Makassar')->format('H:i') . ' WITA'
                    : null;

                $itemPayload = [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description ?: '',
                    'item_type' => $item->item_type,
                    'item_type_label' => $item->item_type === 'durable' ? 'Tahan Lama' : 'Surplus Harian',
                    'stock' => (int) $item->stock,
                    'weight_grams' => (int) $item->weight_grams,
                    'original_price' => (int) $item->original_price,
                    'floor_price' => (int) $item->floor_price,
                    'current_price' => (int) $item->current_price,
                    'price_label' => $item->is_donation ? 'GRATIS' : 'Rp' . number_format($item->current_price, 0, ',', '.'),
                    'is_mystery' => (bool) $item->is_mystery,
                    'is_donation' => (bool) $item->is_donation,
                    'diet_tags' => $item->diet_tags ?? [],
                    'allergens' => $item->allergens ?? [],
                    'freshness_checklist' => $item->freshness_checklist ?? [],
                    'freshness_checked_wita' => $freshnessCheckedWita,
                    'status_label' => $statusBadge[1],
                    'expires_local' => $expiresLocal,
                    'expires_wita' => $expiresWita,
                    'photo_url' => $photoUrl,
                    'update_url' => route('seller.items.update', $item),
                    'delete_url' => route('seller.items.destroy', $item),
                ];
            @endphp

            <article class="stock-card group bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 hover:border-[#6D28D9]/45 dark:hover:border-violet-500 hover:shadow-md shadow-sm overflow-hidden flex flex-col transition cursor-pointer"
                     data-item='@json($itemPayload)'
                     data-status="{{ $statusKey }}"
                     data-mystery="{{ $item->is_mystery ? '1' : '0' }}"
                     data-donation="{{ $item->is_donation ? '1' : '0' }}"
                     data-name="{{ mb_strtolower($item->name) }}"
                     data-created="{{ $item->created_at ? $item->created_at->timestamp : 0 }}"
                     data-expires="{{ $item->expires_at ? $item->expires_at->timestamp : 0 }}"
                     data-stock="{{ $item->stock }}"
                     data-price="{{ $item->is_donation ? 0 : $item->current_price }}">

                <div class="relative aspect-square bg-gradient-to-br {{ $placeholderStyle }} overflow-hidden">
                    @if($photoUrl)
                        <img src="{{ $photoUrl }}"
                             alt="{{ $item->name }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center p-4 text-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 mb-1.5 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="text-[10px] font-semibold opacity-70">Belum ada foto</span>
                        </div>
                    @endif

                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold shadow-sm {{ $statusBadge[0] }}">
                        {{ $statusBadge[1] }}
                    </span>

                    @if($item->is_donation)
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-extrabold shadow-sm">
                            GRATIS
                        </span>
                    @elseif($discountPercent > 0)
                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold shadow-sm">
                            -{{ $discountPercent }}%
                        </span>
                    @endif

                    <div class="absolute bottom-2 left-2 flex flex-wrap items-center gap-1">
                        @if($item->is_mystery)
                            <span class="px-2 py-0.5 rounded-md bg-white/95 dark:bg-slate-900/95 text-[#6D28D9] dark:text-violet-300 text-[10px] font-bold shadow-sm">Misteri</span>
                        @endif
                        <span class="px-2 py-0.5 rounded-md bg-white/90 dark:bg-slate-900/90 text-slate-700 dark:text-slate-200 text-[10px] font-semibold shadow-sm">
                            {{ $item->item_type === 'durable' ? 'Tahan Lama' : 'Harian' }}
                        </span>
                        @if($freshnessCheckedWita)
                            <span class="px-2 py-0.5 rounded-md bg-emerald-600/95 text-white text-[10px] font-bold shadow-sm">
                                3/3 • {{ $freshnessCheckedWita }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="p-3 sm:p-3.5 flex flex-col flex-1 justify-between gap-2">
                    <div>
                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white leading-snug line-clamp-2 min-h-[2.25rem]">
                            {{ $item->name }}
                        </h3>

                        @if($item->description)
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 line-clamp-1">
                                {{ $item->description }}
                            </p>
                        @endif

                        @if(! empty($item->diet_tags) || ! empty($item->allergens))
                            <div class="mt-1.5 flex flex-wrap gap-1">
                                @foreach($item->diet_tags ?? [] as $tag)
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[9px] font-bold">
                                        {{ $dietLabels[$tag] ?? $tag }}
                                    </span>
                                @endforeach
                                @foreach($item->allergens ?? [] as $alg)
                                    <span class="px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 text-[9px] font-bold">
                                        Alergen: {{ $allergenLabels[$alg] ?? $alg }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-1.5 border-t border-slate-100 dark:border-slate-800">
                        @if($item->is_donation)
                            <p class="text-sm sm:text-base font-extrabold text-emerald-600 dark:text-emerald-400 leading-tight">GRATIS</p>
                        @else
                            <p class="text-sm sm:text-base font-extrabold text-[#6D28D9] dark:text-violet-400 leading-tight">
                                Rp{{ number_format($item->current_price, 0, ',', '.') }}
                            </p>
                            <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-0.5">
                                Normal Rp{{ number_format($item->original_price, 0, ',', '.') }} • Floor Rp{{ number_format($item->floor_price, 0, ',', '.') }}
                            </p>
                        @endif

                        <div class="mt-2 flex items-center justify-between gap-2 text-[10px] text-slate-500 dark:text-slate-400">
                            <span>Stok <strong class="text-slate-800 dark:text-slate-200">{{ $item->stock }}</strong></span>
                            <button type="button"
                                    class="btn-edit-item px-2.5 py-1 rounded-lg bg-violet-50 dark:bg-violet-900/50 hover:bg-[#6D28D9] dark:hover:bg-[#6D28D9] text-[#6D28D9] dark:text-violet-300 hover:text-white font-bold transition">
                                Edit &amp; Foto
                            </button>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div id="stock-empty-filter" class="hidden bg-white dark:bg-slate-900 rounded-2xl border border-dashed border-violet-200 dark:border-slate-700 p-8 text-center mt-4">
        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Tidak ada menu yang cocok dengan filter atau pencarian ini.</p>
    </div>
@endif

{{-- Pop-up (Modal) Tambah Stok Surplus + Foto + AI + Kalkulator Modal --}}
<div id="stock-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/55 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="stock-modal-title">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-violet-100 dark:border-slate-700 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-violet-100 dark:border-slate-800 flex items-start justify-between gap-3 shrink-0 bg-gradient-to-r from-violet-50/80 to-white dark:from-violet-950/40 dark:to-slate-900">
            <div>
                <h2 id="stock-modal-title" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">+ Tambah Stok Surplus</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Unggah foto menu (opsional), isi detail di kiri, lalu cek kalkulator modal &amp; AI di kanan.</p>
            </div>
            <button type="button" id="btn-close-modal"
                    aria-label="Tutup modal tambah stok"
                    title="Tutup (Esc)"
                    class="p-1.5 -mt-1 -mr-1.5 rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-violet-100/70 dark:hover:bg-slate-800 transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('seller.items.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
            @csrf

            <div class="p-5 overflow-y-auto flex-1">
                @if($errors->any())
                    <div class="mb-4 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900/60 p-3 text-xs text-rose-700 dark:text-rose-300">
                        <p class="font-bold mb-1">Mohon periksa kembali isian berikut:</p>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-5 space-y-3.5">
                        <div>
                            <label for="item-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Menu / Paket</label>
                            <input type="text" id="item-name" name="name" value="{{ old('name') }}" required placeholder="Contoh: Roti Sobek Keju"
                                   class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                        </div>

                        <div>
                            <label for="item-photo" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Foto Menu (Opsional, maks 2 MB)</label>
                            <input type="file" id="item-photo" name="photo" accept="image/jpeg,image/png,image/webp"
                                   class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-violet-50 dark:file:bg-violet-900/60 file:text-[#6D28D9] dark:file:text-violet-300 file:font-bold">
                            <img id="create-photo-preview" src="" alt="Pratinjau foto" class="hidden mt-2 w-24 h-24 rounded-xl object-cover border border-violet-100 dark:border-slate-700">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="item-type" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jenis Pangan</label>
                                <select id="item-type" name="item_type" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                                    <option value="daily" {{ old('item_type') === 'daily' ? 'selected' : '' }}>Surplus Harian</option>
                                    <option value="durable" {{ old('item_type') === 'durable' ? 'selected' : '' }}>Tahan Lama</option>
                                </select>
                            </div>
                            <div>
                                <label for="item-stock" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Stok (Porsi)</label>
                                <input type="number" id="item-stock" name="stock" value="{{ old('stock', 5) }}" min="1" required
                                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="item-original-price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Harga Normal (Rp)</label>
                                <input type="number" id="item-original-price" name="original_price" value="{{ old('original_price', 20000) }}" min="0" required
                                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                            </div>
                            <div>
                                <label for="item-floor-price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Floor Price (Rp)</label>
                                <input type="number" id="item-floor-price" name="floor_price" value="{{ old('floor_price', 10000) }}" min="0" required
                                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="item-weight" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Berat/Porsi (gram)</label>
                                <input type="number" id="item-weight" name="weight_grams" value="{{ old('weight_grams', 250) }}" min="1" required
                                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                            </div>
                            <div>
                                <label for="item-expires-at" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Batas Aman (WITA)</label>
                                <input type="datetime-local" id="item-expires-at" name="expires_at" value="{{ old('expires_at', now('Asia/Makassar')->addHours(4)->format('Y-m-d\TH:i')) }}" required
                                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs focus:outline-none focus:border-[#6D28D9]">
                            </div>
                        </div>

                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 p-3 space-y-2">
                            <label class="flex items-start gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" id="item-is-mystery" name="is_mystery" value="1" {{ old('is_mystery') ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-slate-300 dark:border-slate-600 text-[#6D28D9]">
                                <span>Jadikan <strong>Paket Misteri</strong></span>
                            </label>
                            <label class="flex items-start gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" id="item-is-donation" name="is_donation" value="1" {{ old('is_donation') ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-slate-300 dark:border-slate-600 text-emerald-600">
                                <span>Jadikan <strong>Donasi Gratis</strong> (Rp0)</span>
                            </label>
                        </div>

                        {{-- #14: Tag Diet & Alergen --}}
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 p-3 space-y-2">
                            <div>
                                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1">Tag Halal &amp; Diet</p>
                                <div class="flex flex-wrap gap-3 text-xs text-slate-700 dark:text-slate-300">
                                    @foreach($dietLabels as $val => $lbl)
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" name="diet_tags[]" value="{{ $val }}"
                                                   {{ in_array($val, old('diet_tags', []), true) ? 'checked' : '' }}
                                                   class="create-diet rounded border-slate-300 dark:border-slate-600 text-emerald-600">
                                            <span>{{ $lbl }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1">Kandungan Alergen (jika ada)</p>
                                <div class="flex flex-wrap gap-3 text-xs text-slate-700 dark:text-slate-300">
                                    @foreach($allergenLabels as $val => $lbl)
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox" name="allergens[]" value="{{ $val }}"
                                                   {{ in_array($val, old('allergens', []), true) ? 'checked' : '' }}
                                                   class="create-allergen rounded border-slate-300 dark:border-slate-600 text-rose-600">
                                            <span>{{ $lbl }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- #15: Checklist Kesegaran 3 Detik --}}
                        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-900/60 p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-bold text-emerald-900 dark:text-emerald-200">Checklist Kesegaran 3 Detik</p>
                                <span id="create-freshness-badge" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300">
                                    0/3 Terverifikasi
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-slate-700 dark:text-slate-300">
                                @foreach(['packaging_ok' => 'Kemasan utuh', 'temp_ok' => 'Suhu terjaga', 'expiry_ok' => 'Batas aman valid'] as $val => $lbl)
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="freshness_checklist[]" value="{{ $val }}"
                                               {{ in_array($val, old('freshness_checklist', []), true) ? 'checked' : '' }}
                                               class="create-freshness rounded border-slate-300 dark:border-slate-600 text-emerald-600">
                                        <span>{{ $lbl }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7 flex flex-col gap-3.5">
                        {{-- Fitur #9: Kalkulator Modal Kembali & Simulasi Before-After --}}
                        <div class="rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 p-3.5 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-extrabold text-slate-900 dark:text-white">Kalkulator Modal Kembali &amp; Simulasi Before-After</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Simulasi lokal (tidak ikut tersimpan ke DB).</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <label for="calc-hpp" class="text-[11px] font-bold text-slate-600 dark:text-slate-300">HPP/porsi:</label>
                                    <input type="number" id="calc-hpp" min="0" placeholder="Auto"
                                           class="w-24 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white placeholder:text-slate-400 px-2 py-1 text-xs font-semibold focus:outline-none focus:border-[#6D28D9]">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div class="rounded-xl bg-rose-50/80 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-900/60 p-2.5">
                                    <p class="text-[10px] font-bold uppercase text-rose-700 dark:text-rose-300">Before (Terbuang)</p>
                                    <p id="calc-before-loss" class="text-sm font-extrabold text-rose-700 dark:text-rose-300 mt-0.5">Rp0</p>
                                    <p class="text-[10px] text-rose-600/80 dark:text-rose-400">Potensi rugi modal stok</p>
                                </div>
                                <div class="rounded-xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-900/60 p-2.5">
                                    <p class="text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300">After (Dengan SisaRasa)</p>
                                    <p id="calc-after-revenue" class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300 mt-0.5">Rp0</p>
                                    <p id="calc-recovery-note" class="text-[10px] text-emerald-700/85 dark:text-emerald-400">Recovery 0% • BEP 0 porsi</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-violet-50/70 dark:bg-violet-950/40 border border-violet-200 dark:border-violet-800/60 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div>
                                <p class="text-xs font-extrabold text-[#6D28D9] dark:text-violet-300">Asisten AI Deskripsi &amp; Promosi WA</p>
                                <p class="text-[11px] text-slate-600 dark:text-slate-300">Membaca nama, harga, stok, dan mode dari kolom kiri.</p>
                            </div>
                            <button type="button" id="btn-generate-ai"
                                    class="shrink-0 px-3.5 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition">
                                <span id="btn-generate-ai-text">✨ Buat Deskripsi &amp; Copy WA</span>
                            </button>
                        </div>

                        <p id="ai-feedback" class="hidden -mt-1.5 text-[11px] font-semibold"></p>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="item-description" class="block text-xs font-bold text-slate-700 dark:text-slate-300">Deskripsi Singkat Katalog</label>
                                <span id="desc-char-count" class="text-[10px] font-semibold text-slate-400 dark:text-slate-500">0 / 500</span>
                            </div>
                            <textarea id="item-description" name="description" rows="4" maxlength="500"
                                      class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm leading-relaxed resize-none overflow-hidden focus:outline-none focus:border-[#6D28D9]">{{ old('description') }}</textarea>
                        </div>

                        <div id="ai-wa-placeholder" class="rounded-2xl border border-dashed border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/30 dark:bg-emerald-950/20 p-4 text-center">
                            <p class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Area Copy Promosi WhatsApp</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Klik tombol AI di atas untuk menampilkan teks promosi lengkap.</p>
                        </div>

                        <div id="ai-wa-box" class="hidden rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/60 p-3.5 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-emerald-800 dark:text-emerald-300">Copy Promosi WhatsApp</span>
                                    <span id="ai-source-badge" class="px-2 py-0.5 rounded-full bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"></span>
                                </div>
                                <button type="button" id="btn-copy-wa"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                                    Salin Teks WA
                                </button>
                            </div>
                            <textarea id="ai-wa-copy" rows="6"
                                      class="w-full rounded-xl border border-emerald-200 dark:border-emerald-900/60 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed resize-none overflow-hidden focus:outline-none focus:border-emerald-500"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/70 flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" id="btn-cancel-modal"
                        class="px-4 py-2 rounded-xl bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-bold transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs sm:text-sm font-bold shadow-sm transition">
                    Simpan ke Katalog
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Pop-up (Modal) Edit Stok & Foto --}}
<div id="edit-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/55 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="edit-modal-title">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-violet-100 dark:border-slate-700 w-full max-w-xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-violet-100 dark:border-slate-800 flex items-start justify-between gap-3 shrink-0 bg-slate-50/60 dark:bg-slate-800/60">
            <div>
                <h2 id="edit-modal-title" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">Edit Menu &amp; Foto</h2>
                <p id="edit-expires-info" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" id="btn-close-edit"
                    aria-label="Tutup modal edit menu"
                    title="Tutup (Esc)"
                    class="p-1.5 -mt-1 -mr-1.5 rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-violet-100/70 dark:hover:bg-slate-700 transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="edit-item-form" action="" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PUT')

            <div class="p-5 overflow-y-auto flex-1 space-y-3.5">
                <div class="flex items-center gap-3.5">
                    <img id="edit-photo-preview" src="" alt="Foto menu" class="hidden w-20 h-20 rounded-xl object-cover border border-violet-100 dark:border-slate-700 shrink-0">
                    <div class="flex-1">
                        <label for="edit-photo" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Ganti Foto Menu (maks 2 MB)</label>
                        <input type="file" id="edit-photo" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:bg-violet-50 dark:file:bg-violet-900/60 file:text-[#6D28D9] dark:file:text-violet-300 file:font-bold">
                        <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-rose-600 dark:text-rose-400 font-semibold cursor-pointer">
                            <input type="checkbox" id="edit-remove-photo" name="remove_photo" value="1" class="rounded border-slate-300 dark:border-slate-600">
                            Hapus foto saat ini
                        </label>
                    </div>
                </div>

                <div>
                    <label for="edit-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Menu</label>
                    <input type="text" id="edit-name" name="name" required
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                </div>

                <div>
                    <label for="edit-description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Deskripsi Lengkap</label>
                    <textarea id="edit-description" name="description" rows="4" maxlength="500"
                              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]"></textarea>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="edit-type" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jenis</label>
                        <select id="edit-type" name="item_type" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm">
                            <option value="daily">Surplus Harian</option>
                            <option value="durable">Tahan Lama</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit-stock" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Stok</label>
                        <input type="number" id="edit-stock" name="stock" min="0" required class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="edit-weight" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Berat (g)</label>
                        <input type="number" id="edit-weight" name="weight_grams" min="1" required class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="edit-original-price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Harga Normal</label>
                        <input type="number" id="edit-original-price" name="original_price" min="0" required class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="edit-floor-price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Floor Price</label>
                        <input type="number" id="edit-floor-price" name="floor_price" min="0" required class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="edit-expires-at" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Batas Aman</label>
                        <input type="datetime-local" id="edit-expires-at" name="expires_at" required class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label for="edit-shift-hours" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Geser Cepat Batas Waktu (Opsional)</label>
                    <select id="edit-shift-hours" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                        <option value="0">Tetap sesuai input</option>
                        <option value="1">+1 Jam</option>
                        <option value="3">+3 Jam</option>
                        <option value="6">+6 Jam</option>
                        <option value="24">+24 Jam</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-4 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" id="edit-is-mystery" name="is_mystery" value="1" class="rounded border-slate-300 dark:border-slate-600 text-[#6D28D9]">
                        Paket Misteri
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" id="edit-is-donation" name="is_donation" value="1" class="rounded border-slate-300 dark:border-slate-600 text-emerald-600">
                        Donasi Gratis
                    </label>
                </div>

                {{-- #14: Tag Diet & Alergen (Edit) --}}
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 p-3 space-y-2">
                    <div>
                        <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1">Tag Halal &amp; Diet</p>
                        <div class="flex flex-wrap gap-3 text-xs text-slate-700 dark:text-slate-300">
                            @foreach($dietLabels as $val => $lbl)
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="diet_tags[]" value="{{ $val }}" class="edit-diet rounded border-slate-300 dark:border-slate-600 text-emerald-600">
                                    <span>{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-slate-700 dark:text-slate-200 mb-1">Kandungan Alergen</p>
                        <div class="flex flex-wrap gap-3 text-xs text-slate-700 dark:text-slate-300">
                            @foreach($allergenLabels as $val => $lbl)
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" name="allergens[]" value="{{ $val }}" class="edit-allergen rounded border-slate-300 dark:border-slate-600 text-rose-600">
                                    <span>{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- #15: Checklist Kesegaran 3 Detik (Edit) --}}
                <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-900/60 p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-bold text-emerald-900 dark:text-emerald-200">Checklist Kesegaran 3 Detik</p>
                        <span id="edit-freshness-badge" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300">
                            0/3 Terverifikasi
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-slate-700 dark:text-slate-300">
                        @foreach(['packaging_ok' => 'Kemasan utuh', 'temp_ok' => 'Suhu terjaga', 'expiry_ok' => 'Batas aman valid'] as $val => $lbl)
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" name="freshness_checklist[]" value="{{ $val }}" class="edit-freshness rounded border-slate-300 dark:border-slate-600 text-emerald-600">
                                <span>{{ $lbl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-800/70 flex items-center justify-between gap-2.5 shrink-0">
                <button type="button" id="btn-delete-item"
                        class="px-3.5 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-600 dark:hover:bg-rose-600 text-rose-600 dark:text-rose-300 hover:text-white text-xs font-bold transition">
                    Hapus Menu
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" id="btn-cancel-edit"
                            class="px-4 py-2 rounded-xl bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-bold transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs sm:text-sm font-bold transition">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>

        <form id="delete-item-form" action="" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('stock-modal');
    const btnOpen = document.getElementById('btn-open-modal');
    const btnOpenEmpty = document.getElementById('btn-open-modal-empty');
    const btnClose = document.getElementById('btn-close-modal');
    const btnCancel = document.getElementById('btn-cancel-modal');
    const nameInput = document.getElementById('item-name');
    const descField = document.getElementById('item-description');
    const descCounter = document.getElementById('desc-char-count');
    const waCopy = document.getElementById('ai-wa-copy');
    const photoInput = document.getElementById('item-photo');
    const photoPreview = document.getElementById('create-photo-preview');
    const hasValidationErrors = @json($errors->any());

    function setChecks(selector, values) {
        const set = new Set(Array.isArray(values) ? values : []);
        document.querySelectorAll(selector).forEach((el) => {
            el.checked = set.has(el.value);
        });
    }

    function syncFreshnessBadge(selector, badgeId, serverWita = null) {
        const badge = document.getElementById(badgeId);
        if (!badge) return;
        const checks = Array.from(document.querySelectorAll(selector));
        const checked = checks.filter((el) => el.checked).length;
        if (checked === 3) {
            if (serverWita) {
                badge.textContent = `3/3 • ${serverWita}`;
            } else {
                const nowStr = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                badge.textContent = `3/3 • Cek ${nowStr} WITA`;
            }
        } else {
            badge.textContent = `${checked}/3 Terverifikasi`;
        }
    }

    document.addEventListener('change', (e) => {
        if (e.target.classList?.contains('create-freshness')) {
            syncFreshnessBadge('.create-freshness', 'create-freshness-badge');
        } else if (e.target.classList?.contains('edit-freshness')) {
            syncFreshnessBadge('.edit-freshness', 'edit-freshness-badge');
        }
    });

    // Fitur #9: Kalkulator Modal Kembali & Before-After
    const stockInput = document.getElementById('item-stock');
    const origPriceInput = document.getElementById('item-original-price');
    const floorPriceInput = document.getElementById('item-floor-price');
    const donationCheckbox = document.getElementById('item-is-donation');
    const hppInput = document.getElementById('calc-hpp');
    const beforeLossEl = document.getElementById('calc-before-loss');
    const afterRevEl = document.getElementById('calc-after-revenue');
    const recoveryNoteEl = document.getElementById('calc-recovery-note');

    // Fitur #17: Quick-Input Kloning
    const expiresInput = document.getElementById('item-expires-at');
    const typeSelect = document.getElementById('item-type');
    const weightInput = document.getElementById('item-weight');
    const mysteryCheckbox = document.getElementById('item-is-mystery');

    function defaultExpiresWitaLocal(hoursAhead = 4) {
        const now = new Date(Date.now() + hoursAhead * 3600 * 1000);
        const parts = new Intl.DateTimeFormat('sv-SE', {
            timeZone: 'Asia/Makassar',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        }).formatToParts(now);
        const map = Object.fromEntries(parts.map(p => [p.type, p.value]));
        return `${map.year}-${map.month}-${map.day}T${map.hour}:${map.minute}`;
    }

    function updateModalCalculator() {
        const stock = Math.max(1, parseInt(stockInput?.value, 10) || 0);
        const origPrice = Math.max(0, parseInt(origPriceInput?.value, 10) || 0);
        const floorPrice = Math.max(0, parseInt(floorPriceInput?.value, 10) || 0);
        const isDonation = Boolean(donationCheckbox?.checked);

        const rawHpp = parseInt(hppInput?.value, 10);
        const hppPerPortion = Number.isFinite(rawHpp) && rawHpp > 0
            ? rawHpp
            : Math.round((floorPrice > 0 ? floorPrice : origPrice) * 0.6);

        const totalCost = stock * hppPerPortion;
        const unitSell = isDonation ? 0 : Math.max(floorPrice, Math.round(origPrice * 0.7));
        const totalRevenue = stock * unitSell;

        if (beforeLossEl) beforeLossEl.textContent = 'Rp' + totalCost.toLocaleString('id-ID');
        if (afterRevEl) afterRevEl.textContent = isDonation ? 'GRATIS (Rp0)' : 'Rp' + totalRevenue.toLocaleString('id-ID');
        if (recoveryNoteEl) {
            if (isDonation) {
                recoveryNoteEl.textContent = 'Dampak sosial 100% • Non-komersial';
            } else if (totalCost <= 0 || unitSell <= 0) {
                recoveryNoteEl.textContent = 'Recovery 0% • BEP - porsi';
            } else {
                const recoveryPct = Math.min(100, Math.round((totalRevenue / totalCost) * 100));
                const bepPortions = Math.min(stock, Math.ceil(totalCost / unitSell));
                recoveryNoteEl.textContent = `Recovery ${recoveryPct}% • BEP ${bepPortions}/${stock} porsi`;
            }
        }
    }

    function autoResize(el) {
        if (!el) return;
        el.style.height = 'auto';
        if (el.scrollHeight > 0) el.style.height = el.scrollHeight + 'px';
    }
    function updateCharCount() {
        if (descField && descCounter) descCounter.textContent = `${descField.value.length} / 500`;
    }
    function openModal() {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        autoResize(descField);
        autoResize(waCopy);
        updateCharCount();
        updateModalCalculator();
        syncFreshnessBadge('.create-freshness', 'create-freshness-badge');
    }
    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    document.querySelectorAll('.btn-clone-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                const c = JSON.parse(btn.dataset.clone || '{}');
                if (nameInput) nameInput.value = c.name || '';
                if (typeSelect) typeSelect.value = c.item_type || 'daily';
                if (stockInput) stockInput.value = c.stock || 5;
                if (weightInput) weightInput.value = c.weight_grams || 250;
                if (origPriceInput) origPriceInput.value = c.original_price ?? 0;
                if (floorPriceInput) floorPriceInput.value = c.floor_price ?? 0;
                if (mysteryCheckbox) mysteryCheckbox.checked = Boolean(c.is_mystery);
                if (donationCheckbox) donationCheckbox.checked = Boolean(c.is_donation);
                if (descField) descField.value = c.description || '';
                if (expiresInput) expiresInput.value = defaultExpiresWitaLocal(4);

                openModal();
                updateCharCount();
                updateModalCalculator();
            } catch (e) {}
        });
    });

    btnOpen?.addEventListener('click', openModal);
    btnOpenEmpty?.addEventListener('click', openModal);
    btnClose?.addEventListener('click', closeModal);
    btnCancel?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    descField?.addEventListener('input', () => { autoResize(descField); updateCharCount(); });
    waCopy?.addEventListener('input', () => autoResize(waCopy));

    [stockInput, origPriceInput, floorPriceInput, hppInput].forEach(el => {
        el?.addEventListener('input', updateModalCalculator);
    });
    donationCheckbox?.addEventListener('change', updateModalCalculator);

    photoInput?.addEventListener('change', () => {
        const file = photoInput.files?.[0];
        if (!file) {
            photoPreview.classList.add('hidden');
            return;
        }
        photoPreview.src = URL.createObjectURL(file);
        photoPreview.classList.remove('hidden');
    });

    if (hasValidationErrors) openModal();
    else {
        updateCharCount();
        updateModalCalculator();
        syncFreshnessBadge('.create-freshness', 'create-freshness-badge');
    }

    // Edit Modal
    const editModal = document.getElementById('edit-modal');
    const editForm = document.getElementById('edit-item-form');
    const deleteForm = document.getElementById('delete-item-form');
    const editPhotoPreview = document.getElementById('edit-photo-preview');
    const editPhotoInput = document.getElementById('edit-photo');
    const editRemovePhoto = document.getElementById('edit-remove-photo');
    const editShiftSelect = document.getElementById('edit-shift-hours');

    function openEditModal(item) {
        editForm.action = item.update_url;
        deleteForm.action = item.delete_url;
        document.getElementById('edit-name').value = item.name || '';
        document.getElementById('edit-description').value = item.description || '';
        document.getElementById('edit-type').value = item.item_type || 'daily';
        document.getElementById('edit-stock').value = item.stock ?? 0;
        document.getElementById('edit-weight').value = item.weight_grams ?? 250;
        document.getElementById('edit-original-price').value = item.original_price ?? 0;
        document.getElementById('edit-floor-price').value = item.floor_price ?? 0;
        document.getElementById('edit-expires-at').value = item.expires_local || '';
        document.getElementById('edit-is-mystery').checked = Boolean(item.is_mystery);
        document.getElementById('edit-is-donation').checked = Boolean(item.is_donation);
        document.getElementById('edit-expires-info').textContent = `${item.status_label} • Batas: ${item.expires_wita}`;

        setChecks('.edit-diet', item.diet_tags);
        setChecks('.edit-allergen', item.allergens);
        setChecks('.edit-freshness', item.freshness_checklist);
        syncFreshnessBadge('.edit-freshness', 'edit-freshness-badge', item.freshness_checked_wita);

        if (editShiftSelect) editShiftSelect.value = '0';
        if (editPhotoInput) editPhotoInput.value = '';
        if (editRemovePhoto) editRemovePhoto.checked = false;

        if (item.photo_url) {
            editPhotoPreview.src = item.photo_url;
            editPhotoPreview.classList.remove('hidden');
        } else {
            editPhotoPreview.classList.add('hidden');
            editPhotoPreview.removeAttribute('src');
        }

        editModal.classList.remove('hidden');
        editModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    editForm?.addEventListener('submit', () => {
        const shiftHours = Number(editShiftSelect?.value || 0);
        const expInput = document.getElementById('edit-expires-at');
        if (shiftHours > 0 && expInput?.value) {
            const base = new Date(expInput.value);
            if (!Number.isNaN(base.getTime())) {
                const shifted = new Date(base.getTime() + shiftHours * 3600 * 1000);
                const pad = n => String(n).padStart(2, '0');
                expInput.value = `${shifted.getFullYear()}-${pad(shifted.getMonth() + 1)}-${pad(shifted.getDate())}T${pad(shifted.getHours())}:${pad(shifted.getMinutes())}`;
            }
        }
    });

    function closeEditModal() {
        editModal.classList.add('hidden');
        editModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    document.querySelectorAll('.stock-card').forEach((card) => {
        const payload = JSON.parse(card.dataset.item || '{}');
        card.addEventListener('click', (e) => {
            if (e.target.closest('.btn-edit-item')) return;
            openEditModal(payload);
        });
        card.querySelector('.btn-edit-item')?.addEventListener('click', (e) => {
            e.stopPropagation();
            openEditModal(payload);
        });
    });

    editPhotoInput?.addEventListener('change', () => {
        const file = editPhotoInput.files?.[0];
        if (!file) return;
        editPhotoPreview.src = URL.createObjectURL(file);
        editPhotoPreview.classList.remove('hidden');
        if (editRemovePhoto) editRemovePhoto.checked = false;
    });

    document.getElementById('btn-close-edit')?.addEventListener('click', closeEditModal);
    document.getElementById('btn-cancel-edit')?.addEventListener('click', closeEditModal);
    editModal.addEventListener('click', (e) => { if (e.target === editModal) closeEditModal(); });

    document.getElementById('btn-delete-item')?.addEventListener('click', () => {
        if (confirm('Hapus menu ini beserta fotonya dari katalog toko?')) {
            deleteForm.submit();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (!editModal.classList.contains('hidden')) closeEditModal();
            else if (!modal.classList.contains('hidden')) closeModal();
        }
    });

    // AI Fitur #2
    const btnGenerate = document.getElementById('btn-generate-ai');
    const btnText = document.getElementById('btn-generate-ai-text');
    const feedback = document.getElementById('ai-feedback');
    const waBox = document.getElementById('ai-wa-box');
    const waPlaceholder = document.getElementById('ai-wa-placeholder');
    const sourceBadge = document.getElementById('ai-source-badge');
    const btnCopyWa = document.getElementById('btn-copy-wa');
    const endpoint = @json(route('seller.ai.copy'));
    const csrfToken = @json(csrf_token());

    function showFeedback(msg, isErr = false) {
        feedback.textContent = msg;
        feedback.className = isErr
            ? '-mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400'
            : '-mt-1.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400';
    }

    btnGenerate?.addEventListener('click', async () => {
        const name = nameInput.value.trim();
        if (!name) {
            showFeedback('Isi Nama Menu terlebih dahulu sebelum klik tombol AI.', true);
            nameInput.focus();
            return;
        }
        btnGenerate.disabled = true;
        btnText.textContent = 'Sedang membuat...';
        feedback.className = 'hidden';

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    name: name,
                    item_type: document.getElementById('item-type').value,
                    stock: Math.max(1, parseInt(document.getElementById('item-stock').value, 10) || 1),
                    original_price: Math.max(0, parseInt(document.getElementById('item-original-price').value, 10) || 0),
                    floor_price: Math.max(0, parseInt(document.getElementById('item-floor-price').value, 10) || 0),
                    expires_at: document.getElementById('item-expires-at').value,
                    is_mystery: document.getElementById('item-is-mystery').checked,
                    is_donation: document.getElementById('item-is-donation').checked,
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                showFeedback(data.message || 'Gagal membuat teks promosi.', true);
                return;
            }
            descField.value = data.description || '';
            waCopy.value = data.wa_copy || '';
            sourceBadge.textContent = data.source || 'Template Lokal';
            waPlaceholder.classList.add('hidden');
            waBox.classList.remove('hidden');
            autoResize(descField);
            autoResize(waCopy);
            updateCharCount();
            showFeedback(`Berhasil dibuat (${data.source}).`, false);
        } catch (e) {
            showFeedback('Koneksi gagal saat menghubungi server lokal.', true);
        } finally {
            btnGenerate.disabled = false;
            btnText.innerHTML = '✨ Buat Deskripsi &amp; Copy WA';
        }
    });

    btnCopyWa?.addEventListener('click', async () => {
        if (!waCopy.value) return;
        try {
            await navigator.clipboard.writeText(waCopy.value);
        } catch (e) {
            waCopy.select();
            document.execCommand('copy');
        }
        const orig = btnCopyWa.textContent;
        btnCopyWa.textContent = 'Tersalin ✓';
        setTimeout(() => { btnCopyWa.textContent = orig; }, 1800);
    });

    // Filter & Sort Grid
    const stockGrid = document.getElementById('stock-grid');
    if (stockGrid) {
        const filterTabs = document.querySelectorAll('.filter-tab');
        const searchInput = document.getElementById('stock-search');
        const sortSelect = document.getElementById('stock-sort');
        const visibleCountEl = document.getElementById('stock-visible-count');
        const emptyFilterEl = document.getElementById('stock-empty-filter');
        const cards = Array.from(stockGrid.querySelectorAll('.stock-card'));
        const activeClasses = ['bg-[#6D28D9]', 'text-white', 'border-[#6D28D9]'];
        const idleClasses = [
            'bg-slate-50', 'dark:bg-slate-800',
            'text-slate-600', 'dark:text-slate-300',
            'border-slate-200', 'dark:border-slate-700',
            'hover:border-violet-300', 'dark:hover:border-violet-500',
            'hover:text-[#6D28D9]', 'dark:hover:text-violet-300',
        ];
        let currentFilter = 'all';

        function applyFilterAndSort() {
            const q = (searchInput?.value || '').trim().toLowerCase();
            const sortBy = sortSelect?.value || 'newest';
            const sorted = [...cards].sort((a, b) => {
                if (sortBy === 'expires') return Number(a.dataset.expires) - Number(b.dataset.expires);
                if (sortBy === 'stock') return Number(b.dataset.stock) - Number(a.dataset.stock);
                if (sortBy === 'price_asc') return Number(a.dataset.price) - Number(b.dataset.price);
                return Number(b.dataset.created) - Number(a.dataset.created);
            });
            let visible = 0;
            sorted.forEach((card) => {
                stockGrid.appendChild(card);
                const matchesFilter =
                    currentFilter === 'all' ||
                    (currentFilter === 'mystery' && card.dataset.mystery === '1') ||
                    (currentFilter === 'donation' && card.dataset.donation === '1') ||
                    card.dataset.status === currentFilter;
                const matchesSearch = !q || (card.dataset.name || '').includes(q);
                const show = matchesFilter && matchesSearch;
                card.classList.toggle('hidden', !show);
                if (show) visible++;
            });
            if (visibleCountEl) visibleCountEl.textContent = String(visible);
            if (emptyFilterEl) emptyFilterEl.classList.toggle('hidden', visible > 0);
        }

        filterTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                currentFilter = tab.dataset.filter || 'all';
                filterTabs.forEach((t) => {
                    const active = t === tab;
                    t.classList.remove(...(active ? idleClasses : activeClasses));
                    t.classList.add(...(active ? activeClasses : idleClasses));
                });
                applyFilterAndSort();
            });
        });
        searchInput?.addEventListener('input', applyFilterAndSort);
        sortSelect?.addEventListener('change', applyFilterAndSort);
    }
});
</script>
@endsection
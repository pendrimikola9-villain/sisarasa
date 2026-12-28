@extends('layouts.app')

@section('title', 'Katalog Surplus')

@section('content')
@php
    $showDemoBar = auth()->check()
        && (auth()->user()->isAdmin() || auth()->user()->isSeller() || request()->boolean('demo'));

    $buyerShield = $buyerShield ?? null;
    $isBuyer = auth()->check() && auth()->user()->isBuyer();
    $activeClaimCount = (int) ($buyerShield['active_count'] ?? 0);
    $maxActiveClaims = $buyerShield['max_active_claims'] ?? null;
    $maxQtyPerClaim = $buyerShield['max_qty_per_claim'] ?? null;
    $canClaimCombo = $isBuyer && ($buyerShield['can_claim_combo'] ?? true);
    $claimLimitReached = $isBuyer && $maxActiveClaims !== null && $activeClaimCount >= (int) $maxActiveClaims;
    $isShieldRestricted = ($buyerShield['tone'] ?? '') === 'rose';

    $claimAlternatives = session('claim_alternatives', []);
    $claimFailedTitle = session('claim_failed_title');
    $claimFailedReason = session('claim_failed_reason');
    $claimFailedLabel = match($claimFailedReason) {
        'expired_or_unavailable' => 'sudah kedaluwarsa / tidak tersedia',
        'out_of_stock' => 'kehabisan stok',
        'insufficient_stock' => 'sisa stoknya tidak mencukupi',
        'over_budget' => 'melebihi batas budget Tanggal Tua',
        default => 'gagal diklaim',
    };

    $activeDiet = $diet ?? request('diet', '');
    $activeAllergen = $allergen ?? request('allergen', '');
    $activeBudget = $budget ?? null;
    $budgetPresets = $budgetPresets ?? [10000, 15000, 25000, 35000];
    $combos = $combos ?? [];

    $dietOptions = [
        'halal' => 'Halal',
        'vegetarian' => 'Vegetarian',
        'vegan' => 'Vegan',
        'pedas_ringan' => 'Pedas Ringan',
    ];
    $allergenFreeOptions = [
        'kacang' => 'Bebas Kacang',
        'susu' => 'Bebas Susu',
        'telur' => 'Bebas Telur',
        'gluten' => 'Bebas Gluten',
        'seafood' => 'Bebas Seafood',
    ];
    $allergenLabels = [
        'kacang' => 'Kacang',
        'susu' => 'Susu',
        'telur' => 'Telur',
        'gluten' => 'Gluten',
        'seafood' => 'Seafood',
    ];

    $baseQuery = array_filter([
        'filter' => $filter,
        'q' => $search,
        'diet' => $activeDiet ?: null,
        'allergen' => $activeAllergen ?: null,
        'budget' => $activeBudget ?: null,
        'demo' => request()->boolean('demo') ? 1 : null,
    ]);

    $resetBudgetQuery = array_filter([
        'filter' => $filter,
        'q' => $search,
        'diet' => $activeDiet ?: null,
        'allergen' => $activeAllergen ?: null,
        'demo' => request()->boolean('demo') ? 1 : null,
    ]);

    $resetDietAllergenQuery = array_filter([
        'filter' => $filter,
        'q' => $search,
        'budget' => $activeBudget ?: null,
        'demo' => request()->boolean('demo') ? 1 : null,
    ]);
@endphp

{{-- Header & Pencarian --}}
<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-5">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Katalog Surplus & Paket Misteri</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Harga otomatis turun mendekati batas aman konsumsi. Klik kartu untuk baca detail & klaim.</p>
    </div>

    <form action="{{ route('catalog.index') }}" method="GET" class="flex items-center gap-2">
        <input type="hidden" name="filter" value="{{ $filter }}">
        @if($activeDiet)
            <input type="hidden" name="diet" value="{{ $activeDiet }}">
        @endif
        @if($activeAllergen)
            <input type="hidden" name="allergen" value="{{ $activeAllergen }}">
        @endif
        @if($activeBudget)
            <input type="hidden" name="budget" value="{{ $activeBudget }}">
        @endif
        @if(request()->boolean('demo'))
            <input type="hidden" name="demo" value="1">
        @endif
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari roti, nasi, atau toko..."
               class="w-full sm:w-64 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/20 focus:border-[#6D28D9]">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition shadow-sm shrink-0">
            Cari
        </button>
    </form>
</div>

{{-- #23: Rekomendasi 3 Menu Serupa saat klaim gagal --}}
@if(! empty($claimAlternatives))
    <section id="claim-alternatives-box"
             class="mb-5 rounded-2xl bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-900/60 shadow-[0_2px_12px_rgba(225,29,72,0.08)] overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-rose-50/80 dark:bg-rose-950/40 border-b border-rose-100 dark:border-rose-900/60 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold uppercase tracking-wide">
                        Alternatif Tersedia
                    </span>
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">
                        Klaim gagal? Coba {{ count($claimAlternatives) }} menu serupa ini
                    </h2>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                    @if($claimFailedTitle)
                        Menu <strong class="text-slate-900 dark:text-white">{{ $claimFailedTitle }}</strong> {{ $claimFailedLabel }}.
                    @endif
                    Pilih salah satu pengganti yang masih tersedia di bawah untuk langsung klaim.
                </p>
            </div>
            <button type="button" id="btn-close-alternatives"
                    aria-label="Tutup rekomendasi menu serupa"
                    class="p-1.5 -mt-1 -mr-1.5 rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-rose-100 dark:hover:bg-rose-900/50 transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-3 gap-3">
            @foreach($claimAlternatives as $alt)
                <article class="alt-rescue-card group rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 hover:border-[#6D28D9] dark:hover:border-violet-500 shadow-sm hover:shadow-md p-3 flex gap-3 items-center transition cursor-pointer"
                         data-item="{{ json_encode($alt) }}">
                    <div class="relative w-20 h-20 rounded-xl overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700 {{ ! empty($alt['is_mystery']) ? 'bg-violet-50 dark:bg-violet-950/60 text-[#6D28D9] dark:text-violet-300' : 'bg-slate-50 dark:bg-slate-800 text-slate-400 dark:text-slate-500' }}">
                        @if(empty($alt['is_mystery']) && ! empty($alt['photo_url']))
                            <img src="{{ $alt['photo_url'] }}" alt="{{ $alt['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                @if(! empty($alt['is_mystery']))
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/>
                                    </svg>
                                @elseif(! empty($alt['is_donation']))
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-[#6D28D9] dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                    </svg>
                                @else
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <span class="inline-block px-2 py-0.5 rounded-full bg-[#6D28D9]/10 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 text-[10px] font-bold mb-1">
                            {{ $alt['reason'] ?? 'Menu serupa' }}
                        </span>
                        <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $alt['title'] }}</h3>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 truncate">{{ $alt['store_name'] }}</p>

                        <div class="mt-1.5 flex items-center justify-between gap-2">
                            <div class="flex items-baseline gap-1.5 min-w-0">
                                <span class="text-xs font-extrabold text-[#6D28D9] dark:text-violet-400">{{ $alt['price_label'] }}</span>
                                @if(empty($alt['is_donation']) && ($alt['current_price'] ?? 0) < ($alt['original_price'] ?? 0))
                                    <span class="text-[10px] text-slate-400 dark:text-slate-500 line-through truncate">{{ $alt['original_price_label'] }}</span>
                                @endif
                            </div>
                            <span class="text-[10px] font-bold text-[#6D28D9] dark:text-violet-400 group-hover:underline whitespace-nowrap shrink-0">
                                Klaim →
                            </span>
                        </div>

                        <div class="mt-1 flex items-center justify-between gap-2 text-[10px] text-slate-500 dark:text-slate-400">
                            <span>Sisa <strong class="text-slate-700 dark:text-slate-200">{{ $alt['stock'] }}</strong> porsi</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-900/85 text-white font-sans font-bold whitespace-nowrap countdown"
                                  data-expires="{{ $alt['expires_iso'] }}">
                                ...
                            </span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif

{{-- #19: Banner Status No-Show Shield (hanya tampil jika skor < 80) --}}
@if($isBuyer && ($buyerShield['score'] ?? 100) < 80)
    @php
        $shieldBannerClass = $isShieldRestricted
            ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-900/60 text-rose-900 dark:text-rose-200'
            : 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-900/60 text-amber-900 dark:text-amber-200';
        $shieldPillClass = $isShieldRestricted
            ? 'bg-rose-600 text-white'
            : 'bg-amber-500 text-white';
    @endphp
    <div class="mb-5 rounded-2xl border p-3.5 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shadow-sm {{ $shieldBannerClass }}">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide {{ $shieldPillClass }}">
                    {{ $buyerShield['badge'] }}
                </span>
                <span class="text-xs sm:text-sm font-extrabold">
                    Skor Komitmen {{ $buyerShield['score'] }}/100 — Klaim Aktif: {{ $activeClaimCount }}/{{ $maxActiveClaims }}
                </span>
            </div>
            <p class="text-[11px] sm:text-xs opacity-90 mt-1">
                {{ $buyerShield['limit_note'] }}. Selesaikan pengambilan tepat waktu agar skor kembali ≥ 80.
            </p>
        </div>
        <a href="{{ route('dashboard') }}"
           class="shrink-0 inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl bg-white/90 dark:bg-slate-900 hover:bg-white dark:hover:bg-slate-800 border border-slate-300/70 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100 transition whitespace-nowrap">
            Cek Dashboard →
        </a>
    </div>
@endif

{{-- #20: Mode Tanggal Tua (2 Warna: Ungu #6D28D9 + Putih/Slate) --}}
<section class="mb-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-[0_2px_10px_rgba(15,23,42,0.05)] overflow-hidden">
    <div class="px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-xl bg-[#6D28D9]/10 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 flex items-center justify-center shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Mode Tanggal Tua</h2>
                    @if($activeBudget)
                        <span class="px-2 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-bold">
                            Maks Rp{{ number_format($activeBudget, 0, ',', '.') }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Pilih batas budget untuk meracik paket kombo hemat secara otomatis.</p>
            </div>
        </div>

        @if($activeBudget)
            <a href="{{ route('catalog.index', $resetBudgetQuery) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300 text-xs font-bold transition shadow-sm whitespace-nowrap shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Reset Budget
            </a>
        @endif
    </div>

    <div class="px-4 sm:px-5 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 mr-0.5">Pilih cepat:</span>
            @foreach($budgetPresets as $preset)
                @php
                    $isPresetActive = $activeBudget === $preset;
                    $presetQuery = array_filter([
                        'filter' => $filter,
                        'q' => $search,
                        'diet' => $activeDiet ?: null,
                        'allergen' => $activeAllergen ?: null,
                        'budget' => $isPresetActive ? null : $preset,
                        'demo' => request()->boolean('demo') ? 1 : null,
                    ]);
                @endphp
                <a href="{{ route('catalog.index', $presetQuery) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold border transition whitespace-nowrap {{ $isPresetActive ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">
                    ≤ Rp{{ number_format($preset / 1000, 0) }}rb
                </a>
            @endforeach
        </div>

        <form action="{{ route('catalog.index') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="filter" value="{{ $filter }}">
            @if($search)<input type="hidden" name="q" value="{{ $search }}">@endif
            @if($activeDiet)<input type="hidden" name="diet" value="{{ $activeDiet }}">@endif
            @if($activeAllergen)<input type="hidden" name="allergen" value="{{ $activeAllergen }}">@endif
            @if(request()->boolean('demo'))<input type="hidden" name="demo" value="1">@endif

            <div class="flex items-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 overflow-hidden focus-within:border-[#6D28D9] focus-within:ring-2 focus-within:ring-[#6D28D9]/20">
                <span class="px-2.5 py-1.5 text-xs font-bold text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-900 border-r border-slate-200 dark:border-slate-700">Rp</span>
                <input type="number" name="budget" min="1000" max="500000" step="500"
                       value="{{ $activeBudget }}"
                       placeholder="Nominal..."
                       class="w-28 sm:w-32 px-2.5 py-1.5 bg-transparent text-xs font-bold text-slate-900 dark:text-white placeholder:font-normal placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none">
            </div>

            <button type="submit"
                    class="px-4 py-1.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition shadow-sm whitespace-nowrap">
                Racik
            </button>
        </form>
    </div>

    {{-- Hasil Auto-Combo (+ #19 No-Show Shield + #21 Mode BYOC) --}}
    @if($activeBudget)
        <div class="px-4 sm:px-5 pb-4 pt-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40">
            @if(! empty($combos))
                @php
                    $comboCount = count($combos);
                    $comboGridClass = $comboCount === 1
                        ? 'grid grid-cols-1 gap-3'
                        : ($comboCount === 2 ? 'grid grid-cols-1 md:grid-cols-2 gap-3' : 'grid grid-cols-1 md:grid-cols-3 gap-3');
                @endphp

                <div class="{{ $comboGridClass }}">
                    @foreach($combos as $combo)
                        @if($comboCount === 1)
                            <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-[0_2px_8px_rgba(15,23,42,0.06)] hover:border-[#6D28D9]/60 dark:hover:border-violet-500 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 transition">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 mb-2">
                                        <span class="text-xs font-extrabold text-[#6D28D9] dark:text-violet-400">{{ $combo['label'] }}</span>
                                        @if($combo['savings'] > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-[#6D28D9]/10 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 text-[10px] font-bold">
                                                Hemat Rp{{ number_format($combo['savings'], 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-bold">
                                                Pas Budget
                                            </span>
                                        @endif
                                    </div>
                                    <ul class="space-y-1 text-xs sm:text-sm text-slate-700 dark:text-slate-300">
                                        @foreach($combo['items'] as $cItem)
                                            <li class="flex items-center justify-between gap-3">
                                                <span class="font-medium truncate">• {{ $cItem->is_mystery ? 'Kotak Kejutan ' . ($cItem->store?->name ?? 'Toko') : $cItem->name }}</span>
                                                <span class="font-bold text-slate-900 dark:text-white shrink-0">Rp{{ number_format($cItem->current_price, 0, ',', '.') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="pt-3 sm:pt-0 sm:pl-5 border-t sm:border-t-0 sm:border-l border-slate-200 dark:border-slate-800 flex flex-col sm:items-end justify-between gap-2.5 shrink-0">
                                    <div class="text-left sm:text-right leading-tight">
                                        <p class="text-base font-extrabold text-slate-900 dark:text-white">Rp{{ number_format($combo['total_price'], 0, ',', '.') }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">±{{ $combo['total_weight'] }}g • Cap Rp{{ number_format($activeBudget, 0, ',', '.') }}</p>
                                    </div>

                                    @auth
                                        @if(auth()->user()->isBuyer())
                                            @if($canClaimCombo)
                                                <form action="{{ route('catalog.claim.combo') }}" method="POST" class="flex flex-col sm:items-end gap-2">
                                                    @csrf
                                                    <input type="hidden" name="budget_cap" value="{{ $activeBudget }}">
                                                    @foreach($combo['ids'] as $cid)
                                                        <input type="hidden" name="item_ids[]" value="{{ $cid }}">
                                                    @endforeach
                                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                                                        <input type="checkbox" name="is_byoc" value="1"
                                                               class="w-3.5 h-3.5 rounded border-slate-300 dark:border-slate-600 accent-[#6D28D9]">
                                                        <span>Bawa wadah <strong class="text-[#6D28D9] dark:text-violet-400">(BYOC)</strong></span>
                                                    </label>
                                                    <button type="submit"
                                                            class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition shadow-sm whitespace-nowrap">
                                                        Klaim Kombo
                                                    </button>
                                                </form>
                                            @else
                                                <div class="flex flex-col sm:items-end gap-1">
                                                    <button type="button" disabled
                                                            class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-bold cursor-not-allowed whitespace-nowrap">
                                                        Kombo Dikunci ({{ $buyerShield['badge'] }})
                                                    </button>
                                                    <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Perlu skor ≥ 80</span>
                                                </div>
                                            @endif
                                        @else
                                            <span class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[11px] font-semibold">
                                                Khusus Pembeli
                                            </span>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}"
                                           class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-[#6D28D9] dark:border-violet-500 text-[#6D28D9] dark:text-violet-300 hover:bg-[#6D28D9] hover:text-white dark:hover:bg-[#6D28D9] dark:hover:text-white text-xs font-bold transition whitespace-nowrap text-center">
                                            Masuk untuk Klaim
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-[0_2px_8px_rgba(15,23,42,0.06)] hover:border-[#6D28D9]/60 dark:hover:border-violet-500 p-4 flex flex-col justify-between gap-3 transition">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="text-[11px] font-extrabold text-[#6D28D9] dark:text-violet-400">{{ $combo['label'] }}</span>
                                        @if($combo['savings'] > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-[#6D28D9]/10 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 text-[10px] font-bold shrink-0">
                                                Hemat Rp{{ number_format($combo['savings'], 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-bold shrink-0">
                                                Pas Budget
                                            </span>
                                        @endif
                                    </div>
                                    <ul class="space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                                        @foreach($combo['items'] as $cItem)
                                            <li class="flex items-center justify-between gap-2">
                                                <span class="font-medium truncate">• {{ $cItem->is_mystery ? 'Kotak Kejutan ' . ($cItem->store?->name ?? 'Toko') : $cItem->name }}</span>
                                                <span class="font-bold text-slate-900 dark:text-white shrink-0">Rp{{ number_format($cItem->current_price, 0, ',', '.') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                @auth
                                    @if(auth()->user()->isBuyer())
                                        @if($canClaimCombo)
                                            <form action="{{ route('catalog.claim.combo') }}" method="POST" class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                                                @csrf
                                                <input type="hidden" name="budget_cap" value="{{ $activeBudget }}">
                                                @foreach($combo['ids'] as $cid)
                                                    <input type="hidden" name="item_ids[]" value="{{ $cid }}">
                                                @endforeach
                                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                                                    <input type="checkbox" name="is_byoc" value="1"
                                                           class="w-3.5 h-3.5 rounded border-slate-300 dark:border-slate-600 accent-[#6D28D9]">
                                                    <span>Bawa wadah sendiri <strong class="text-[#6D28D9] dark:text-violet-400">(BYOC)</strong></span>
                                                </label>
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="leading-tight">
                                                        <p class="text-sm font-extrabold text-slate-900 dark:text-white">Rp{{ number_format($combo['total_price'], 0, ',', '.') }}</p>
                                                        <p class="text-[10px] text-slate-500 dark:text-slate-400">±{{ $combo['total_weight'] }}g • Cap Rp{{ number_format($activeBudget, 0, ',', '.') }}</p>
                                                    </div>
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition shadow-sm whitespace-nowrap">
                                                        Klaim Kombo
                                                    </button>
                                                </div>
                                            </form>
                                        @else
                                            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                                <div class="leading-tight">
                                                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">Rp{{ number_format($combo['total_price'], 0, ',', '.') }}</p>
                                                    <p class="text-[10px] text-slate-500 dark:text-slate-400">±{{ $combo['total_weight'] }}g • Cap Rp{{ number_format($activeBudget, 0, ',', '.') }}</p>
                                                </div>
                                                <div class="text-right">
                                                    <button type="button" disabled
                                                            class="px-2.5 py-1.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-bold cursor-not-allowed whitespace-nowrap">
                                                        Dikunci ({{ $buyerShield['badge'] }})
                                                    </button>
                                                    <span class="block text-[9px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5">Perlu skor ≥ 80</span>
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                            <div class="leading-tight">
                                                <p class="text-sm font-extrabold text-slate-900 dark:text-white">Rp{{ number_format($combo['total_price'], 0, ',', '.') }}</p>
                                                <p class="text-[10px] text-slate-500 dark:text-slate-400">±{{ $combo['total_weight'] }}g • Cap Rp{{ number_format($activeBudget, 0, ',', '.') }}</p>
                                            </div>
                                            <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-semibold">Khusus Pembeli</span>
                                        </div>
                                    @endif
                                @else
                                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                        <div class="leading-tight">
                                            <p class="text-sm font-extrabold text-slate-900 dark:text-white">Rp{{ number_format($combo['total_price'], 0, ',', '.') }}</p>
                                            <p class="text-[10px] text-slate-500 dark:text-slate-400">±{{ $combo['total_weight'] }}g • Cap Rp{{ number_format($activeBudget, 0, ',', '.') }}</p>
                                        </div>
                                        <a href="{{ route('login') }}"
                                           class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-[#6D28D9] dark:border-violet-500 text-[#6D28D9] dark:text-violet-300 hover:bg-[#6D28D9] hover:text-white dark:hover:bg-[#6D28D9] dark:hover:text-white text-xs font-bold transition whitespace-nowrap">
                                            Masuk
                                        </a>
                                    </div>
                                @endauth
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs text-slate-600 dark:text-slate-300 font-medium">
                        Belum ada menu yang muat di batas budget <strong class="text-slate-900 dark:text-white">Rp{{ number_format($activeBudget, 0, ',', '.') }}</strong> dengan filter saat ini.
                    </p>
                    <a href="{{ route('catalog.index', $resetBudgetQuery) }}"
                       class="text-xs font-bold text-[#6D28D9] dark:text-violet-400 hover:underline">
                        Hapus batas budget
                    </a>
                </div>
            @endif
        </div>
    @endif
</section>

{{-- Panel Filter Kategori + Diet & Alergen (Seragam 2 Warna: Ungu + Putih/Slate) --}}
<div class="mb-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-[0_2px_8px_rgba(15,23,42,0.04)] p-3.5 sm:p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    'all' => 'Semua',
                    'daily' => 'Surplus Harian',
                    'mystery' => 'Paket Misteri',
                    'donation' => 'Donasi Gratis',
                    'durable' => 'Tahan Lama',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a href="{{ route('catalog.index', array_filter([
                    'filter' => $key,
                    'q' => $search,
                    'diet' => $activeDiet ?: null,
                    'allergen' => $activeAllergen ?: null,
                    'budget' => $activeBudget ?: null,
                    'demo' => request()->boolean('demo') ? 1 : null,
                ])) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $filter === $key ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <a href="{{ route('reviews.index') }}" class="text-xs font-bold text-[#6D28D9] dark:text-violet-400 hover:underline whitespace-nowrap">
            Lihat Ulasan & Rating Toko →
        </a>
    </div>

    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-1.5 text-xs">
        <span class="font-bold text-slate-500 dark:text-slate-400 mr-1">Diet:</span>
        @foreach($dietOptions as $key => $label)
            @php
                $nextQuery = $baseQuery;
                if ($activeDiet === $key) {
                    unset($nextQuery['diet']);
                } else {
                    $nextQuery['diet'] = $key;
                }
            @endphp
            <a href="{{ route('catalog.index', $nextQuery) }}"
               class="px-3 py-1 rounded-full font-bold border transition {{ $activeDiet === $key ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">
                {{ $label }}
            </a>
        @endforeach

        <span class="hidden sm:inline-block w-px h-4 bg-slate-200 dark:bg-slate-700 mx-1.5"></span>

        <span class="font-bold text-slate-500 dark:text-slate-400 mr-1 mt-1 sm:mt-0">Bebas Alergen:</span>
        @foreach($allergenFreeOptions as $key => $label)
            @php
                $nextQuery = $baseQuery;
                if ($activeAllergen === $key) {
                    unset($nextQuery['allergen']);
                } else {
                    $nextQuery['allergen'] = $key;
                }
            @endphp
            <a href="{{ route('catalog.index', $nextQuery) }}"
               class="px-3 py-1 rounded-full font-bold border transition {{ $activeAllergen === $key ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300' }}">
                {{ $label }}
            </a>
        @endforeach

        @if($activeDiet || $activeAllergen)
            <a href="{{ route('catalog.index', $resetDietAllergenQuery) }}"
               class="inline-flex items-center gap-1 ml-1 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 hover:text-slate-900 dark:hover:text-white font-bold transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Reset Filter
            </a>
        @endif
    </div>
</div>

{{-- Fitur #7: Fast-Forward Time Simulator (Disembunyikan dari pembeli) --}}
@if($showDemoBar)
    <div class="mb-5 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="px-2 py-0.5 rounded-md bg-[#6D28D9] text-white text-[10px] font-extrabold uppercase tracking-wide">
                Mode Demo
            </span>
            <span class="font-bold text-slate-800 dark:text-slate-200">Simulasi Waktu:</span>
            <span id="demo-clock-label" class="font-mono text-[11px] text-[#6D28D9] dark:text-violet-400 font-bold">Waktu Asli</span>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" data-ff-hours="1" class="btn-ff px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-[11px] font-bold transition">+1 Jam</button>
            <button type="button" data-ff-hours="3" class="btn-ff px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-[11px] font-bold transition">+3 Jam</button>
            <button type="button" data-ff-hours="6" class="btn-ff px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-[11px] font-bold transition">+6 Jam</button>
            <button type="button" data-ff-hours="24" class="btn-ff px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 hover:border-[#6D28D9] dark:hover:border-violet-500 hover:text-[#6D28D9] dark:hover:text-violet-300 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-[11px] font-bold transition">+24 Jam</button>
            <button type="button" id="btn-ff-reset" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-[11px] font-bold transition">
                Reset
            </button>
        </div>
    </div>
@endif

{{-- Grid Kartu Produk (Border & Shadow Tegas) --}}
@if($items->isEmpty())
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-10 text-center">
        <p class="text-base font-bold text-slate-800 dark:text-white">Belum ada stok yang cocok dengan filter ini.</p>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Coba longgarkan pilihan kategori, diet, alergen, atau batas budget.</p>
        <a href="{{ route('catalog.index') }}"
           class="inline-flex items-center gap-1.5 mt-4 px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition shadow-sm">
            Reset Semua Filter
        </a>
    </div>
@else
    {{-- Info otomatis saat ada menu kedaluwarsa disembunyikan real-time --}}
    <div id="expired-hidden-notice"
         class="hidden mb-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 px-4 py-2.5 flex-wrap items-center justify-between gap-2 text-xs text-amber-900 dark:text-amber-200">
        <span id="expired-hidden-text" class="font-semibold"></span>
        @if($showDemoBar)
            <button type="button" id="btn-expired-reset-demo"
                    class="hidden px-3 py-1 rounded-lg bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-[11px] font-bold transition shrink-0">
                Reset Simulasi
            </button>
        @endif
    </div>

    <div id="catalog-grid" class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3.5 sm:gap-4">
        @foreach($items as $item)
            @php
                $store = $item->store;
                $avgRating = $store?->reviews_avg_rating
                    ?? ($store && $store->relationLoaded('reviews') ? $store->reviews->avg('rating') : null);
                $reviewCount = $store?->reviews_count
                    ?? ($store && $store->relationLoaded('reviews') ? $store->reviews->count() : 0);

                $badgeStyle = match(true) {
                    $item->is_mystery => 'bg-[#6D28D9] text-white',
                    $item->is_donation => 'bg-[#6D28D9] text-white',
                    $item->item_type === 'durable' => 'bg-white/95 dark:bg-slate-900/95 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700',
                    default => 'bg-slate-900/85 text-white',
                };
                $badgeText = match(true) {
                    $item->is_mystery => 'Misteri',
                    $item->is_donation => 'Donasi',
                    $item->item_type === 'durable' => 'Tahan Lama',
                    default => 'Harian',
                };
                $timerColor = match($item->urgency) {
                    'critical' => 'bg-rose-600/95 text-white',
                    'warning' => 'bg-[#6D28D9]/95 text-white',
                    default => 'bg-slate-900/85 text-white',
                };
                $placeholderStyle = $item->is_mystery
                    ? 'bg-violet-50 dark:bg-violet-950/50 text-[#6D28D9] dark:text-violet-300'
                    : 'bg-slate-50 dark:bg-slate-800 text-slate-400 dark:text-slate-500';

                $displayTitle = $item->is_mystery ? 'Kotak Kejutan ' . ($store?->name ?? 'Toko') : $item->name;
                $displayDesc = $item->is_mystery
                    ? 'Twist Paket Misteri: isi asli dirahasiakan hingga kamu mengklaim. Estimasi berat ±' . (int) $item->weight_grams . 'g dari stok surplus toko; nama menu asli akan terbuka otomatis di Riwayat Klaim.'
                    : ($item->description ?: 'Menu surplus layak konsumsi dari toko mitra SisaRasa.');

                $freshnessWita = $item->freshness_checked_at
                    ? $item->freshness_checked_at->copy()->setTimezone('Asia/Makassar')->format('H:i') . ' WITA'
                    : null;

                $dietList = array_map(fn ($t) => $dietOptions[$t] ?? $t, $item->diet_tags ?? []);
                $allergenList = array_map(fn ($a) => $allergenLabels[$a] ?? $a, $item->allergens ?? []);

                $modalPayload = [
                    'id' => $item->id,
                    'title' => $displayTitle,
                    'store_name' => $store?->name ?? 'Toko Mitra',
                    'store_address' => $store?->address ?? '-',
                    'reviews_url' => route('reviews.index', ['store_id' => $store?->id]),
                    'rating_avg' => $avgRating ? number_format((float) $avgRating, 1) : null,
                    'rating_count' => (int) $reviewCount,
                    'badge' => $badgeText,
                    'is_mystery' => (bool) $item->is_mystery,
                    'is_donation' => (bool) $item->is_donation,
                    'item_type' => $item->item_type,
                    'item_type_label' => $item->item_type === 'durable' ? 'Tahan Lama' : 'Surplus Harian',
                    'description' => $displayDesc,
                    'stock' => (int) $item->stock,
                    'weight_grams' => (int) $item->weight_grams,
                    'discount_percent' => (int) ($item->discount_percent ?? 0),
                    'original_price' => (int) $item->original_price,
                    'floor_price' => (int) $item->floor_price,
                    'current_price' => (int) $item->current_price,
                    'price_label' => $item->is_donation ? 'GRATIS' : 'Rp' . number_format($item->current_price, 0, ',', '.'),
                    'original_price_label' => 'Rp' . number_format($item->original_price, 0, ',', '.'),
                    'expires_iso' => $item->expires_at->toIso8601String(),
                    'expires_wita' => $item->expires_at->copy()->setTimezone('Asia/Makassar')->format('d M Y, H:i'),
                    'freshness_wita' => $freshnessWita,
                    'diet_list' => $dietList,
                    'allergen_list' => $allergenList,
                    'photo_url' => (! $item->is_mystery && ! empty($item->photo_path)) ? asset('storage/' . $item->photo_path) : null,
                    'claim_url' => route('catalog.claim', $item),
                ];
            @endphp

            <article class="catalog-card group bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-[0_2px_10px_rgba(15,23,42,0.06)] hover:border-[#6D28D9]/60 dark:hover:border-violet-500 hover:shadow-[0_10px_24px_rgba(109,40,217,0.12)] overflow-hidden flex flex-col transition cursor-pointer"
                     data-item="{{ json_encode($modalPayload) }}">

                <div class="relative aspect-square {{ $placeholderStyle }} border-b border-slate-200/80 dark:border-slate-800 overflow-hidden">
                    @if(! $item->is_mystery && ! empty($item->photo_path))
                        <img src="{{ asset('storage/' . $item->photo_path) }}"
                             alt="{{ $displayTitle }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center p-4 text-center">
                            @if($item->is_mystery)
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mb-1.5 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/>
                                </svg>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#6D28D9] dark:text-violet-300">Misteri • Reveal di Klaim</span>
                            @elseif($item->is_donation)
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mb-1.5 text-[#6D28D9] dark:text-violet-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#6D28D9] dark:text-violet-400">Donasi Gratis</span>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">Belum ada foto</span>
                            @endif
                        </div>
                    @endif

                    <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold shadow-sm {{ $badgeStyle }}">
                        {{ $badgeText }}
                    </span>

                    <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-lg text-[10px] font-sans font-bold whitespace-nowrap shadow-sm {{ $timerColor }} countdown"
                          data-expires="{{ $item->expires_at->toIso8601String() }}">
                        Memuat...
                    </span>

                    @if($freshnessWita)
                        <span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-md bg-white/95 dark:bg-slate-900/95 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 text-[10px] font-bold shadow-sm">
                            Tercek {{ $freshnessWita }}
                        </span>
                    @endif

                    @if(! $item->is_donation)
                        <span class="card-discount-badge {{ $item->discount_percent > 0 ? '' : 'hidden' }} absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-md bg-[#6D28D9] text-white text-[10px] font-extrabold shadow-sm">
                            -{{ $item->discount_percent }}%
                        </span>
                    @endif
                </div>

                <div class="p-3.5 sm:p-4 flex flex-col flex-1 justify-between gap-2.5 bg-white dark:bg-slate-900">
                    <div>
                        <h2 class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white leading-snug line-clamp-2 min-h-[2.25rem]">
                            {{ $displayTitle }}
                        </h2>
                        <p class="text-[11px] font-semibold text-[#6D28D9] dark:text-violet-400 truncate mt-0.5">
                            {{ $store?->name ?? 'Toko Mitra' }}
                        </p>

                        <div class="mt-1.5 flex items-center gap-1 text-[11px] font-semibold">
                            @if($avgRating)
                                <span class="text-amber-500">★</span>
                                <span class="text-slate-800 dark:text-slate-200">{{ number_format((float) $avgRating, 1) }}</span>
                                <span class="text-slate-400 dark:text-slate-500 font-normal">({{ $reviewCount }})</span>
                            @else
                                <span class="text-slate-400 dark:text-slate-500 font-normal">Belum ada rating</span>
                            @endif
                        </div>

                        @if(! empty($dietList) || ! empty($allergenList))
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach($dietList as $dl)
                                    <span class="px-1.5 py-0.5 rounded-md bg-[#6D28D9]/10 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300 border border-[#6D28D9]/20 dark:border-violet-700/60 text-[9px] font-bold">
                                        {{ $dl }}
                                    </span>
                                @endforeach
                                @foreach($allergenList as $al)
                                    <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700 text-[9px] font-bold">
                                        Alergen: {{ $al }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-2.5 border-t border-slate-200/80 dark:border-slate-800">
                        @if($item->is_donation)
                            <p class="text-sm sm:text-base font-extrabold text-[#6D28D9] dark:text-violet-400 leading-tight">GRATIS</p>
                        @else
                            <div class="flex flex-wrap items-baseline gap-1.5">
                                <p class="card-price text-sm sm:text-base font-extrabold text-slate-900 dark:text-white leading-tight">
                                    Rp{{ number_format($item->current_price, 0, ',', '.') }}
                                </p>
                                <span class="card-original-price {{ $item->current_price < $item->original_price ? '' : 'hidden' }} text-[10px] text-slate-400 dark:text-slate-500 line-through">
                                    Rp{{ number_format($item->original_price, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                            <span>Sisa <strong class="text-slate-800 dark:text-slate-200">{{ $item->stock }}</strong> porsi</span>
                            <span class="font-bold text-[#6D28D9] dark:text-violet-400 group-hover:underline">Detail →</span>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- State kosong dinamis jika seluruh menu kedaluwarsa saat halaman dibuka / disimulasikan --}}
    <div id="catalog-empty-dynamic" class="hidden bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm p-10 text-center">
        <p class="text-base font-bold text-slate-800 dark:text-white">Semua menu di halaman ini sudah melewati batas aman konsumsi.</p>
        <p id="catalog-empty-dynamic-sub" class="text-xs text-slate-500 dark:text-slate-400 mt-1">Muat ulang halaman untuk mengecek stok terbaru yang tersedia.</p>
        @if($showDemoBar)
            <button type="button" id="btn-empty-reset-demo"
                    class="hidden mt-4 px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition shadow-sm">
                Reset Simulasi Waktu
            </button>
        @endif
    </div>
@endif

{{-- Toast Flash Rescue (Fitur #6) --}}
<div id="flash-rescue-toast"
     class="fixed bottom-4 right-4 z-40 hidden max-w-sm w-[calc(100%-2rem)] rounded-2xl bg-slate-900 text-white border border-rose-500/40 shadow-2xl p-3.5"
     role="status"
     aria-live="polite">
    <div class="flex items-start gap-3">
        <span class="mt-0.5 px-2 py-0.5 rounded-md bg-rose-600 text-white text-[10px] font-extrabold uppercase shrink-0">
            Flash Rescue
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-extrabold text-white">Stok kritis ≤ 60 menit!</p>
            <p id="flash-rescue-text" class="text-[11px] text-slate-300 mt-0.5 leading-snug"></p>
            <div class="mt-2 flex items-center gap-2">
                <button type="button" id="btn-flash-rescue-open"
                        class="px-2.5 py-1 rounded-lg bg-rose-500 hover:bg-rose-600 text-white text-[11px] font-bold transition">
                    Lihat Menu
                </button>
                <button type="button" id="btn-flash-rescue-dismiss"
                        class="text-[11px] text-slate-400 hover:text-white font-semibold transition">
                    Abaikan
                </button>
            </div>
        </div>
        <button type="button" id="btn-flash-rescue-close"
                aria-label="Tutup notifikasi Flash Rescue"
                class="p-1 -mt-1 -mr-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
</div>

{{-- Pop-up (Modal) Detail Menu & Klaim (+ #19 No-Show Shield + #21 Mode BYOC) --}}
<div id="catalog-detail-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/55 backdrop-blur-sm"
     role="dialog"
     aria-modal="true"
     aria-labelledby="detail-title">
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-start justify-between gap-3 shrink-0 bg-slate-50/80 dark:bg-slate-800/70">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span id="detail-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#6D28D9] text-white"></span>
                    <span id="detail-timer" class="px-2 py-0.5 rounded-lg text-[10px] font-sans font-bold whitespace-nowrap bg-slate-900 text-white countdown" data-expires=""></span>
                    <span id="detail-freshness" class="hidden px-2 py-0.5 rounded-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-[10px] font-bold"></span>
                    <span id="detail-mystery-pill" class="hidden px-2 py-0.5 rounded-full bg-[#6D28D9]/10 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 text-[10px] font-bold">
                        Mystery Reveal setelah Klaim
                    </span>
                </div>
                <h2 id="detail-title" class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white leading-snug"></h2>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    <span id="detail-store" class="font-bold text-[#6D28D9] dark:text-violet-400"></span>
                    <span>•</span>
                    <a id="detail-rating-link" href="#" class="text-slate-700 dark:text-slate-300 font-semibold hover:text-[#6D28D9] dark:hover:text-violet-400 hover:underline"></a>
                </div>
            </div>
            <button type="button" id="btn-close-detail"
                    aria-label="Tutup detail menu"
                    title="Tutup (Esc)"
                    class="p-1.5 -mt-1 -mr-1.5 rounded-lg text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-700 transition shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="p-5 overflow-y-auto flex-1 space-y-4">
            <div id="detail-photo-wrap" class="hidden rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 max-h-56 bg-slate-50 dark:bg-slate-800">
                <img id="detail-photo" src="" alt="" class="w-full h-56 object-cover">
            </div>

            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1">Deskripsi Lengkap</p>
                <p id="detail-description" class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line"></p>
            </div>

            <div id="detail-tags-wrap" class="hidden flex flex-wrap gap-1.5"></div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 p-2.5">
                    <p class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">Harga</p>
                    <p id="detail-price" class="text-sm font-extrabold text-[#6D28D9] dark:text-violet-400 mt-0.5"></p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 p-2.5">
                    <p class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">Stok</p>
                    <p id="detail-stock" class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-0.5"></p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 p-2.5">
                    <p class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">Berat/Porsi</p>
                    <p id="detail-weight" class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-0.5"></p>
                </div>
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 p-2.5">
                    <p class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">Jenis</p>
                    <p id="detail-type" class="text-xs font-extrabold text-slate-800 dark:text-slate-100 mt-1"></p>
                </div>
            </div>

            <div class="rounded-xl bg-[#6D28D9]/5 dark:bg-violet-950/40 border border-[#6D28D9]/20 dark:border-violet-800/60 p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#6D28D9] dark:text-violet-300 mb-0.5">Mengapa Harga Ini?</p>
                <p id="detail-pricing-reason" class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed"></p>
            </div>

            <p class="text-xs text-slate-500 dark:text-slate-400">
                <strong class="text-slate-700 dark:text-slate-200">Lokasi & Batas Ambil:</strong>
                <span id="detail-address"></span> — <span id="detail-expires-wita" class="font-semibold text-slate-700 dark:text-slate-200"></span>
            </p>
        </div>

        <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/70 shrink-0">
            @auth
                @if(auth()->user()->isBuyer())
                    @if($claimLimitReached)
                        @php
                            $limitBoxClass = $isShieldRestricted
                                ? 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-900/60 text-rose-900 dark:text-rose-200'
                                : 'bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-900/60 text-amber-900 dark:text-amber-200';
                            $limitBtnClass = $isShieldRestricted
                                ? 'border-rose-300 dark:border-rose-700 text-rose-900 dark:text-rose-200 hover:bg-rose-100 dark:hover:bg-rose-900/50'
                                : 'border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 hover:bg-amber-100 dark:hover:bg-amber-900/50';
                        @endphp
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl border {{ $limitBoxClass }}">
                            <p class="text-xs font-semibold leading-snug">
                                Batas klaim aktif <strong>{{ $buyerShield['badge'] }}</strong> penuh ({{ $activeClaimCount }}/{{ $maxActiveClaims }}). Selesaikan pengambilan dulu untuk klaim lagi.
                            </p>
                            <a href="{{ route('dashboard') }}"
                               class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border text-xs font-bold transition whitespace-nowrap text-center shrink-0 {{ $limitBtnClass }}">
                                Lihat Klaim Aktif
                            </a>
                        </div>
                    @else
                        <form id="detail-claim-form" action="" method="POST" class="flex flex-col gap-2.5">
                            @csrf
                            <label class="inline-flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 hover:border-[#6D28D9]/50 dark:hover:border-violet-500 cursor-pointer select-none transition">
                                <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    <input type="checkbox" id="detail-byoc" name="is_byoc" value="1"
                                           class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 accent-[#6D28D9]">
                                    <span>Saya bawa wadah sendiri <strong class="text-[#6D28D9] dark:text-violet-400">(BYOC)</strong></span>
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-bold whitespace-nowrap">
                                    Tanpa plastik
                                </span>
                            </label>

                            @if($maxQtyPerClaim !== null)
                                <p class="text-[11px] font-semibold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900/60 rounded-xl px-3 py-1.5">
                                    Status <strong>{{ $buyerShield['badge'] }}</strong> ({{ $buyerShield['score'] }}/100): dibatasi maks. {{ $maxQtyPerClaim }} porsi per klaim.
                                </p>
                            @endif

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                <div class="flex items-center gap-2">
                                    <label for="detail-qty" class="text-xs font-bold text-slate-700 dark:text-slate-300">Jumlah:</label>
                                    <input type="number" id="detail-qty" name="quantity" value="1" min="1"
                                           data-shield-max-qty="{{ $maxQtyPerClaim ?? '' }}"
                                           class="w-20 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white px-3 py-2 text-sm font-bold text-center focus:outline-none focus:border-[#6D28D9]">
                                </div>
                                <button type="submit" id="detail-claim-submit" class="flex-1 bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-bold text-sm py-2.5 rounded-xl transition shadow-sm">
                                    Klaim & Ambil Kode
                                </button>
                            </div>
                        </form>
                    @endif
                @else
                    <div class="text-center text-xs font-semibold text-slate-500 dark:text-slate-400 py-1">
                        Login sebagai Pembeli untuk mengklaim menu ini.
                    </div>
                @endif
            @else
                <a href="{{ route('login') }}" class="block text-center bg-[#6D28D9] hover:bg-[#5B21B6] text-white font-bold text-sm py-2.5 rounded-xl transition shadow-sm">
                    Masuk untuk Klaim
                </a>
            @endauth
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const FF_STORAGE_KEY = 'sisarasa_ff_hours';
    let rescueCandidateItem = null;
    let activeModalItem = null;

    function getFfHours() {
        const val = Number(sessionStorage.getItem(FF_STORAGE_KEY) || '0');
        return Number.isFinite(val) && val > 0 ? val : 0;
    }

    function getSimulatedNowMs() {
        return Date.now() + getFfHours() * 3600 * 1000;
    }

    function formatWitaClock(ms) {
        try {
            return new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Makassar',
                day: '2-digit',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit',
            }).format(new Date(ms));
        } catch (e) {
            return 'Mode Demo';
        }
    }

    function formatRemaining(targetMs, nowMs) {
        const diff = Math.floor((targetMs - nowMs) / 1000);
        if (diff <= 0) return 'Kedaluwarsa';

        if (diff >= 86400) {
            const days = Math.floor(diff / 86400);
            const hours = Math.floor((diff % 86400) / 3600);
            return hours > 0 ? `${days} hari ${hours} jam` : `${days} hari`;
        }

        const h = Math.floor(diff / 3600);
        const m = Math.floor((diff % 3600) / 60);
        const s = diff % 60;
        const pad = n => String(n).padStart(2, '0');
        return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
    }

    function applyTimerUrgencyStyle(el, diffSec) {
        el.classList.remove(
            'bg-rose-600/95',
            'bg-[#6D28D9]/95',
            'bg-slate-900/85',
            'bg-slate-900',
            'text-white',
            'font-mono',
            'font-sans'
        );
        el.classList.add('text-white');
        el.classList.add(diffSec >= 86400 ? 'font-sans' : 'font-mono');

        if (diffSec <= 0 || diffSec <= 7200) {
            el.classList.add('bg-rose-600/95');
        } else if (diffSec <= 14400) {
            el.classList.add('bg-[#6D28D9]/95');
        } else {
            el.classList.add('bg-slate-900/85');
        }
    }

    function computeSimulatedPricing(item, nowMs) {
        const original = Number(item.original_price || 0);
        const floor = Math.min(original, Math.max(0, Number(item.floor_price || 0)));
        const basePrice = Number(item.current_price ?? original);

        if (item.is_donation) {
            return { price: 0, discountPercent: 100, simulated: false };
        }

        if (item.item_type === 'durable') {
            return { price: original || basePrice, discountPercent: 0, simulated: false };
        }

        const ffHours = getFfHours();
        if (ffHours <= 0 || original <= 0) {
            const pct = original > 0 && basePrice < original
                ? Math.round(((original - basePrice) / original) * 100)
                : 0;
            return { price: basePrice, discountPercent: pct, simulated: false };
        }

        const remMinutes = (new Date(item.expires_iso).getTime() - nowMs) / 60000;
        let tierDiscount = 0;
        if (remMinutes <= 240) tierDiscount = 20;
        if (remMinutes <= 120) tierDiscount = 40;
        if (remMinutes <= 60) tierDiscount = 60;

        if (tierDiscount <= 0) {
            const pct = basePrice < original
                ? Math.round(((original - basePrice) / original) * 100)
                : 0;
            return { price: basePrice, discountPercent: pct, simulated: false };
        }

        let rawDiscounted = Math.round(original * (1 - tierDiscount / 100));
        if (rawDiscounted >= 1000) {
            rawDiscounted = Math.round(rawDiscounted / 100) * 100;
        }

        const safeFloor = Math.min(floor, original);
        const candidate = Math.max(safeFloor, Math.min(rawDiscounted, original));
        const finalPrice = Math.min(basePrice, candidate);
        const effectivePct = finalPrice < original
            ? Math.round(((original - finalPrice) / original) * 100)
            : 0;

        return {
            price: finalPrice,
            discountPercent: effectivePct,
            simulated: finalPrice < basePrice,
        };
    }

    function syncDemoClockLabel(nowMs) {
        const label = document.getElementById('demo-clock-label');
        if (!label) return;
        const ffHours = getFfHours();
        label.textContent = ffHours > 0
            ? `+${ffHours} Jam (${formatWitaClock(nowMs)})`
            : 'Waktu Asli';
    }

    function syncModalClaimButton(isExpired) {
        const btn = document.getElementById('detail-claim-submit');
        if (!btn) return;

        if (isExpired) {
            btn.disabled = true;
            btn.textContent = 'Menu Sudah Kedaluwarsa';
            btn.classList.remove('bg-[#6D28D9]', 'hover:bg-[#5B21B6]', 'text-white');
            btn.classList.add('bg-slate-300', 'dark:bg-slate-700', 'text-slate-600', 'dark:text-slate-400', 'cursor-not-allowed');
        } else {
            btn.disabled = false;
            btn.textContent = 'Klaim & Ambil Kode';
            btn.classList.remove('bg-slate-300', 'dark:bg-slate-700', 'text-slate-600', 'dark:text-slate-400', 'cursor-not-allowed');
            btn.classList.add('bg-[#6D28D9]', 'hover:bg-[#5B21B6]', 'text-white');
        }
    }

    function maybeTriggerFlashRescue(nowMs) {
        const toast = document.getElementById('flash-rescue-toast');
        if (!toast || sessionStorage.getItem('sisarasa_rescue_dismissed') === '1') return;

        let nearest = null;
        document.querySelectorAll('.catalog-card').forEach(card => {
            if (card.classList.contains('hidden')) return;
            try {
                const item = JSON.parse(card.dataset.item || '{}');
                if (!item.expires_iso) return;
                const diffSec = Math.floor((new Date(item.expires_iso).getTime() - nowMs) / 1000);
                if (diffSec > 0 && diffSec <= 3600) {
                    if (!nearest || diffSec < nearest.diffSec) {
                        nearest = { item, diffSec };
                    }
                }
            } catch (e) {}
        });

        if (!nearest) {
            toast.classList.add('hidden');
            return;
        }

        rescueCandidateItem = nearest.item;
        const mins = Math.max(1, Math.ceil(nearest.diffSec / 60));
        const textEl = document.getElementById('flash-rescue-text');
        if (textEl) {
            textEl.textContent = `${nearest.item.title} (${nearest.item.store_name}) tersisa ±${mins} menit.`;
        }
        toast.classList.remove('hidden');
    }

    function updateCardsPricing(nowMs) {
        document.querySelectorAll('.catalog-card').forEach(card => {
            try {
                const item = JSON.parse(card.dataset.item || '{}');
                if (item.is_donation) return;

                const sim = computeSimulatedPricing(item, nowMs);
                const priceEl = card.querySelector('.card-price');
                const origEl = card.querySelector('.card-original-price');
                const badgeEl = card.querySelector('.card-discount-badge');

                if (priceEl) priceEl.textContent = 'Rp' + sim.price.toLocaleString('id-ID');
                if (origEl) origEl.classList.toggle('hidden', !(sim.price < Number(item.original_price || 0)));
                if (badgeEl) {
                    if (sim.discountPercent > 0) {
                        badgeEl.textContent = `-${sim.discountPercent}%`;
                        badgeEl.classList.remove('hidden');
                    } else {
                        badgeEl.classList.add('hidden');
                    }
                }
            } catch (e) {}
        });
    }

    function updateCountdowns() {
        const now = getSimulatedNowMs();
        const ffHours = getFfHours();
        syncDemoClockLabel(now);

        const cards = document.querySelectorAll('.catalog-card');
        let expiredHiddenCount = 0;
        let visibleCount = 0;

        cards.forEach(card => {
            try {
                const item = JSON.parse(card.dataset.item || '{}');
                if (!item.expires_iso) {
                    card.classList.remove('hidden');
                    visibleCount++;
                    return;
                }
                const diffSec = Math.floor((new Date(item.expires_iso).getTime() - now) / 1000);
                if (diffSec <= 0) {
                    card.classList.add('hidden');
                    expiredHiddenCount++;
                } else {
                    card.classList.remove('hidden');
                    visibleCount++;
                }
            } catch (e) {
                visibleCount++;
            }
        });

        const gridEl = document.getElementById('catalog-grid');
        const noticeEl = document.getElementById('expired-hidden-notice');
        const noticeText = document.getElementById('expired-hidden-text');
        const noticeResetBtn = document.getElementById('btn-expired-reset-demo');
        const emptyDynamicEl = document.getElementById('catalog-empty-dynamic');
        const emptyDynamicSub = document.getElementById('catalog-empty-dynamic-sub');
        const emptyResetBtn = document.getElementById('btn-empty-reset-demo');

        if (cards.length > 0 && visibleCount === 0) {
            gridEl?.classList.add('hidden');
            noticeEl?.classList.remove('flex');
            noticeEl?.classList.add('hidden');
            emptyDynamicEl?.classList.remove('hidden');
            if (emptyDynamicSub) {
                emptyDynamicSub.textContent = ffHours > 0
                    ? `Dalam simulasi +${ffHours} jam, seluruh menu telah kedaluwarsa dan otomatis disembunyikan.`
                    : 'Muat ulang halaman untuk mengecek stok terbaru yang tersedia.';
            }
            emptyResetBtn?.classList.toggle('hidden', ffHours <= 0);
        } else {
            gridEl?.classList.remove('hidden');
            emptyDynamicEl?.classList.add('hidden');

            if (expiredHiddenCount > 0 && noticeEl && noticeText) {
                noticeText.textContent = ffHours > 0
                    ? `${expiredHiddenCount} menu melewati batas waktu (simulasi +${ffHours} jam) dan disembunyikan otomatis.`
                    : `${expiredHiddenCount} menu baru saja melewati batas aman konsumsi dan disembunyikan otomatis.`;
                noticeResetBtn?.classList.toggle('hidden', ffHours <= 0);
                noticeEl.classList.remove('hidden');
                noticeEl.classList.add('flex');
            } else {
                noticeEl?.classList.remove('flex');
                noticeEl?.classList.add('hidden');
            }
        }

        document.querySelectorAll('.countdown').forEach(el => {
            if (!el.dataset.expires) return;
            const targetMs = new Date(el.dataset.expires).getTime();
            const diffSec = Math.floor((targetMs - now) / 1000);
            el.textContent = formatRemaining(targetMs, now);
            applyTimerUrgencyStyle(el, diffSec);
        });

        updateCardsPricing(now);

        if (activeModalItem) {
            const modalDiffSec = Math.floor((new Date(activeModalItem.expires_iso).getTime() - now) / 1000);
            renderModalPricing(activeModalItem, now);
            syncModalClaimButton(modalDiffSec <= 0);
        }

        maybeTriggerFlashRescue(now);
    }

    function renderModalPricing(item, nowMs) {
        const priceEl = document.getElementById('detail-price');
        const reasonEl = document.getElementById('detail-pricing-reason');
        if (!priceEl || !reasonEl) return;

        if (item.is_donation) {
            priceEl.textContent = 'GRATIS';
            reasonEl.textContent = 'Donasi gratis (Rp0) agar makanan layak konsumsi tidak terbuang.';
            return;
        }

        const sim = computeSimulatedPricing(item, nowMs);
        priceEl.textContent = 'Rp' + sim.price.toLocaleString('id-ID');

        const floorVal = Number(item.floor_price || 0);
        const floorText = floorVal > 0 ? ` (batas bawah Rp${floorVal.toLocaleString('id-ID')})` : '';

        if (item.is_mystery) {
            reasonEl.textContent = 'Paket kejutan dengan isi disembunyikan hingga diklaim, tetap dijaga batas bawah harga UMKM.';
        } else if (sim.discountPercent > 0) {
            const prefix = sim.simulated ? '[Simulasi Demo] ' : '';
            reasonEl.textContent = `${prefix}Diskon otomatis -${sim.discountPercent}% karena mendekati batas aman, tetap ditahan floor price${floorText} agar UMKM tidak rugi.`;
        } else {
            reasonEl.textContent = 'Harga normal karena masih jauh dari batas aman konsumsi.';
        }
    }

    function resetDemoSimulation() {
        sessionStorage.removeItem(FF_STORAGE_KEY);
        sessionStorage.removeItem('sisarasa_rescue_dismissed');
        updateCountdowns();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('catalog-detail-modal');
        const btnClose = document.getElementById('btn-close-detail');
        const claimForm = document.getElementById('detail-claim-form');
        const qtyInput = document.getElementById('detail-qty');
        const byocInput = document.getElementById('detail-byoc');
        const timerEl = document.getElementById('detail-timer');
        const photoWrap = document.getElementById('detail-photo-wrap');
        const photoImg = document.getElementById('detail-photo');
        const mysteryPill = document.getElementById('detail-mystery-pill');
        const freshnessPill = document.getElementById('detail-freshness');
        const tagsWrap = document.getElementById('detail-tags-wrap');

        const toast = document.getElementById('flash-rescue-toast');
        const btnRescueOpen = document.getElementById('btn-flash-rescue-open');
        const btnRescueDismiss = document.getElementById('btn-flash-rescue-dismiss');
        const btnRescueClose = document.getElementById('btn-flash-rescue-close');

        document.getElementById('btn-close-alternatives')?.addEventListener('click', () => {
            document.getElementById('claim-alternatives-box')?.classList.add('hidden');
        });

        function dismissRescueToast() {
            sessionStorage.setItem('sisarasa_rescue_dismissed', '1');
            toast?.classList.add('hidden');
        }

        btnRescueDismiss?.addEventListener('click', dismissRescueToast);
        btnRescueClose?.addEventListener('click', dismissRescueToast);
        btnRescueOpen?.addEventListener('click', () => {
            if (rescueCandidateItem) {
                openDetail(rescueCandidateItem);
                dismissRescueToast();
            }
        });

        document.querySelectorAll('.btn-ff').forEach(btn => {
            btn.addEventListener('click', () => {
                const addHours = Number(btn.dataset.ffHours || 0);
                const next = getFfHours() + addHours;
                sessionStorage.setItem(FF_STORAGE_KEY, String(next));
                sessionStorage.removeItem('sisarasa_rescue_dismissed');
                updateCountdowns();
            });
        });

        document.getElementById('btn-ff-reset')?.addEventListener('click', resetDemoSimulation);
        document.getElementById('btn-expired-reset-demo')?.addEventListener('click', resetDemoSimulation);
        document.getElementById('btn-empty-reset-demo')?.addEventListener('click', resetDemoSimulation);

        function openDetail(item) {
            activeModalItem = item;
            document.getElementById('detail-badge').textContent = item.badge;
            document.getElementById('detail-title').textContent = item.title;
            document.getElementById('detail-store').textContent = item.store_name;
            document.getElementById('detail-description').textContent = item.description;
            document.getElementById('detail-stock').textContent = `${item.stock} porsi`;
            document.getElementById('detail-weight').textContent = `${item.weight_grams} g`;
            document.getElementById('detail-type').textContent = item.item_type_label;
            document.getElementById('detail-address').textContent = item.store_address;
            document.getElementById('detail-expires-wita').textContent = item.expires_wita;

            if (mysteryPill) mysteryPill.classList.toggle('hidden', !item.is_mystery);

            if (freshnessPill) {
                if (item.freshness_wita) {
                    freshnessPill.textContent = `Tercek ${item.freshness_wita}`;
                    freshnessPill.classList.remove('hidden');
                } else {
                    freshnessPill.classList.add('hidden');
                }
            }

            if (tagsWrap) {
                tagsWrap.textContent = '';
                (item.diet_list || []).forEach(d => {
                    const span = document.createElement('span');
                    span.className = 'px-2 py-0.5 rounded-full bg-[#6D28D9]/10 dark:bg-violet-900/40 text-[#6D28D9] dark:text-violet-300 border border-[#6D28D9]/20 dark:border-violet-700/60 text-[10px] font-bold';
                    span.textContent = d;
                    tagsWrap.appendChild(span);
                });
                (item.allergen_list || []).forEach(a => {
                    const span = document.createElement('span');
                    span.className = 'px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-300 dark:border-slate-700 text-[10px] font-bold';
                    span.textContent = `Alergen: ${a}`;
                    tagsWrap.appendChild(span);
                });
                tagsWrap.classList.toggle('hidden', tagsWrap.children.length === 0);
            }

            const ratingLink = document.getElementById('detail-rating-link');
            ratingLink.href = item.reviews_url;
            ratingLink.textContent = item.rating_avg
                ? `★ ${item.rating_avg} (${item.rating_count} ulasan)`
                : 'Lihat ulasan toko';

            if (!item.is_mystery && item.photo_url) {
                photoImg.src = item.photo_url;
                photoImg.alt = item.title;
                photoWrap.classList.remove('hidden');
            } else {
                photoWrap.classList.add('hidden');
                photoImg.removeAttribute('src');
            }

            timerEl.dataset.expires = item.expires_iso;
            updateCountdowns();

            if (claimForm) claimForm.action = item.claim_url;
            if (qtyInput) {
                const shieldMax = Number(qtyInput.dataset.shieldMaxQty || '0');
                const itemStock = Math.max(1, Number(item.stock || 1));
                const effectiveMax = shieldMax > 0 ? Math.min(itemStock, shieldMax) : itemStock;
                qtyInput.max = String(effectiveMax);
                qtyInput.value = '1';
            }
            if (byocInput) byocInput.checked = false;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeDetail() {
            activeModalItem = null;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('.catalog-card, .alt-rescue-card').forEach(card => {
            card.addEventListener('click', () => {
                try {
                    const item = JSON.parse(card.dataset.item || '{}');
                    openDetail(item);
                } catch (e) {}
            });
        });

        btnClose?.addEventListener('click', closeDetail);
        modal?.addEventListener('click', (e) => { if (e.target === modal) closeDetail(); });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeDetail();
        });

        updateCountdowns();
        setInterval(updateCountdowns, 1000);
    });
</script>
@endpush
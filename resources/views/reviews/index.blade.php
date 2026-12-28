@extends('layouts.app')

@section('title', 'Ulasan & Saran')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-100 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 text-[11px] font-bold mb-2">
            Suara Komunitas
        </span>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Ulasan &amp; Saran</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Bagikan pengalaman penyelamatan pangan Anda atau berikan masukan untuk mitra UMKM dan SisaRasa.</p>
    </div>

    <div class="flex items-center gap-3 bg-white dark:bg-slate-900 border border-violet-100 dark:border-slate-800 rounded-2xl px-4 py-3 shadow-sm shrink-0">
        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-[#F59E0B] flex items-center justify-center font-extrabold text-lg">
            ★
        </div>
        <div class="leading-tight">
            <p class="text-lg font-extrabold text-slate-900 dark:text-white">{{ number_format($avgRating, 1) }} <span class="text-xs font-semibold text-slate-400 dark:text-slate-500">/ 5.0</span></p>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $totalReviews }} ulasan terkumpul</p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri: Form Kirim Ulasan --}}
    <div class="lg:col-span-1">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5 sticky top-20">
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white mb-1">Tulis Ulasan &amp; Saran</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Masukan Anda membantu UMKM meningkatkan kualitas layanan.</p>

            @auth
                <form action="{{ route('reviews.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="store_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Pilih Mitra Toko UMKM</label>
                        <select name="store_id"
                                id="store_id"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                            <option value="">-- Pilih Toko --</option>
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}" @selected(old('store_id') == $store->id)>
                                    {{ $store->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="rating" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Penilaian</label>
                        <select name="rating"
                                id="rating"
                                required
                                class="w-full px-3.5 py-2.5 rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold text-amber-600 dark:text-amber-400 focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
                            <option value="5" @selected(old('rating', 5) == 5)>★★★★★ (5) — Sangat Puas</option>
                            <option value="4" @selected(old('rating') == 4)>★★★★☆ (4) — Puas</option>
                            <option value="3" @selected(old('rating') == 3)>★★★☆☆ (3) — Cukup</option>
                            <option value="2" @selected(old('rating') == 2)>★★☆☆☆ (2) — Kurang</option>
                            <option value="1" @selected(old('rating') == 1)>★☆☆☆☆ (1) — Sangat Kurang</option>
                        </select>
                    </div>

                    <div>
                        <label for="comment" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Ulasan atau Saran</label>
                        <textarea name="comment"
                                  id="comment"
                                  rows="4"
                                  required
                                  placeholder="Ceritakan pengalaman Anda menyelamatkan pangan di toko ini..."
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">{{ old('comment') }}</textarea>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold shadow-sm transition">
                        Kirim Ulasan
                    </button>
                </form>
            @else
                <div class="rounded-xl bg-violet-50/70 dark:bg-violet-950/40 border border-violet-100 dark:border-violet-900/60 p-4 text-center">
                    <p class="text-xs text-slate-600 dark:text-slate-300 mb-3">Silakan masuk terlebih dahulu untuk mengirim ulasan dan saran.</p>
                    <a href="{{ route('login') }}" class="inline-block px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition">
                        Masuk ke Akun
                    </a>
                </div>
            @endauth
        </div>
    </div>

    {{-- Kolom Kanan: Daftar Ulasan --}}
    <div class="lg:col-span-2 space-y-4">
        {{-- Filter Toko --}}
        <form action="{{ route('reviews.index') }}" method="GET" class="flex items-center gap-2.5">
            <select name="store_id"
                    onchange="this.form.submit()"
                    class="flex-1 sm:flex-none sm:w-64 px-3.5 py-2 rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-medium text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30">
                <option value="">Semua Mitra Toko</option>
                @foreach($stores as $store)
                    <option value="{{ $store->id }}" @selected($selectedStore == $store->id)>
                        {{ $store->name }}
                    </option>
                @endforeach
            </select>
            @if($selectedStore)
                <a href="{{ route('reviews.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Reset
                </a>
            @endif
        </form>

        {{-- List Card Ulasan --}}
        @forelse($reviews as $review)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-violet-100 dark:bg-violet-900/50 text-[#6D28D9] dark:text-violet-300 flex items-center justify-center font-extrabold text-sm shrink-0">
                            {{ strtoupper(substr($review->user?->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $review->user?->name ?? 'Pengguna SisaRasa' }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                Mengulas <span class="font-semibold text-[#6D28D9] dark:text-violet-400">{{ $review->store?->name ?? 'Mitra UMKM' }}</span>
                                • {{ $review->created_at?->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                    <div class="shrink-0 text-amber-500 text-sm font-bold tracking-tight">
                        {{ str_repeat('★', $review->rating) }}<span class="text-slate-200 dark:text-slate-700">{{ str_repeat('★', max(0, 5 - $review->rating)) }}</span>
                    </div>
                </div>
                <p class="text-sm text-slate-700 dark:text-slate-300 mt-3 leading-relaxed">{{ $review->comment }}</p>
            </div>
        @empty
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm p-10 text-center">
                <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Belum ada ulasan untuk ditampilkan.</p>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Jadilah yang pertama membagikan pengalaman Anda!</p>
            </div>
        @endforelse

        @if($reviews->hasPages())
            <div class="pt-2">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
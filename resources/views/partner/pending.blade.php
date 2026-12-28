@extends('layouts.app')

@section('title', 'Menunggu Verifikasi Admin')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-5">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-600">
            Tahap 3 dari 3 • Menunggu Persetujuan
        </p>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Profil Toko Sedang Diverifikasi</h1>
        <p class="text-sm text-slate-500 mt-1">
            Dashboard, kelola stok, dan katalog publik toko kamu akan terbuka otomatis setelah Admin mengaktifkan toko.
        </p>
    </div>

    <div class="grid grid-cols-3 gap-2 mb-6 text-center text-xs font-bold">
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 py-2.5 px-2">
            1. Akun Dibuat ✓
        </div>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 py-2.5 px-2">
            2. Data Toko ✓
        </div>
        <div class="rounded-xl bg-amber-50 border border-amber-300 text-amber-800 py-2.5 px-2">
            3. Verifikasi Admin
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-violet-100 p-6 shadow-sm space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">{{ $store->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $store->address }}</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold shrink-0">
                Pending Verifikasi
            </span>
        </div>

        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 text-xs text-slate-600 space-y-1">
            <p><strong class="text-slate-800">No. WhatsApp:</strong> {{ $store->phone }}</p>
            <p><strong class="text-slate-800">Jam Operasional:</strong> {{ substr((string) $store->open_time, 0, 5) }} – {{ substr((string) $store->close_time, 0, 5) }} WITA</p>
            @if($store->description)
                <p><strong class="text-slate-800">Deskripsi:</strong> {{ $store->description }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <a href="{{ route('partner.pending') }}"
               class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition">
                Cek Status Verifikasi
            </a>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Keluar Akun
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
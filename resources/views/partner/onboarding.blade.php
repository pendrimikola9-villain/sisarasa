@extends('layouts.app')

@section('title', 'Registrasi Mitra UMKM')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-5">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#6D28D9]">
            Tahap 2 dari 3 • Registrasi Mitra
        </p>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Lengkapi Profil Toko UMKM</h1>
        <p class="text-sm text-slate-500 mt-1">
            Akun <span class="font-semibold text-slate-700">{{ $user->email }}</span> sudah aktif. Isi data toko di bawah untuk diajukan ke verifikasi Admin.
        </p>
    </div>

    <div class="grid grid-cols-3 gap-2 mb-6 text-center text-xs font-bold">
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 py-2.5 px-2">
            1. Akun Dibuat ✓
        </div>
        <div class="rounded-xl bg-violet-50 border border-[#6D28D9] text-[#6D28D9] py-2.5 px-2">
            2. Data Toko
        </div>
        <div class="rounded-xl bg-slate-100 border border-slate-200 text-slate-500 py-2.5 px-2">
            3. Verifikasi Admin
        </div>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 text-xs">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('partner.onboarding.post') }}" method="POST"
          class="bg-white rounded-2xl border border-violet-100 p-6 shadow-sm space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Toko / UMKM</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       placeholder="Contoh: Roti Kayutangi"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp / Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                       placeholder="0812xxxxxxxx"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap (Banjarmasin / Sekitarnya)</label>
            <input type="text" name="address" value="{{ old('address') }}" required
                   placeholder="Jl. Kayutangi No. ..."
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jam Buka (WITA)</label>
                <input type="time" name="open_time" value="{{ old('open_time', '08:00') }}" required
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Jam Tutup (WITA)</label>
                <input type="time" name="close_time" value="{{ old('close_time', '21:00') }}" required
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat &amp; Aturan Ambil</label>
            <textarea name="description" rows="3"
                      placeholder="Contoh: Roti, pastry, dan nasi kotak surplus. Ambil 30 menit sebelum tutup."
                      class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">{{ old('description') }}</textarea>
        </div>

        <div class="flex items-center justify-end pt-2">
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition">
                Ajukan Verifikasi Mitra
            </button>
        </div>
    </form>
</div>
@endsection
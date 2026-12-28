@extends('layouts.app')

@section('title', 'Laporan Anomali')

@section('content')
@php
    $isSeller = auth()->user()->isSeller();
@endphp

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-slate-900">Laporan Anomali &amp; Sengketa</h1>
    <p class="text-sm text-slate-500">
        @if($isSeller)
            Laporkan pembeli yang no-show COD, penyalahgunaan kode ambil, atau kendala transaksi lainnya.
        @else
            Laporkan indikasi penipuan, kualitas makanan tidak layak, kendala kode ambil, atau sengketa COD.
        @endif
    </p>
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

<form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data"
      class="bg-white rounded-2xl border border-violet-100 p-5 shadow-sm space-y-4 mb-6">
    @csrf

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Anomali</label>
            <select name="category" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Terkait Reservasi (Opsional)</label>
            <select name="reservation_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                <option value="">-- Pilih Kode Ambil --</option>
                @foreach($reservations as $r)
                    <option value="{{ $r->id }}" @selected((string) old('reservation_id') === (string) $r->id)>
                        {{ $r->pickup_code }}
                        @if($isSeller && $r->buyer)
                            — {{ $r->buyer->name }}
                        @elseif($r->store)
                            — {{ $r->store->name }}
                        @endif
                        ({{ $r->status }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Bukti Foto (Opsional)</label>
            <input type="file" name="evidence" accept="image/*"
                   class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
        </div>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Kronologi / Detail Laporan</label>
        <textarea name="description" rows="3" required
                  placeholder="Jelaskan kejadian secara singkat dan jelas..."
                  class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">{{ old('description') }}</textarea>
    </div>

    <button type="submit"
            class="px-5 py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition">
        Kirim Laporan
    </button>
</form>

<div class="bg-white rounded-2xl border border-violet-100 shadow-sm overflow-x-auto">
    <div class="px-4 py-3 border-b border-slate-100">
        <h2 class="text-sm font-extrabold text-slate-900">Riwayat Laporan Saya</h2>
    </div>
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-slate-500 border-b border-slate-100 bg-slate-50/60">
            <tr>
                <th class="py-3 px-4">Kategori</th>
                <th class="py-3 px-4">Target / Kode</th>
                <th class="py-3 px-4">Kronologi &amp; Bukti</th>
                <th class="py-3 px-4">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($reports as $rep)
                @php
                    $statusBadge = match($rep->status) {
                        'resolved' => 'bg-emerald-100 text-emerald-800',
                        'reviewing' => 'bg-sky-100 text-sky-800',
                        'dismissed' => 'bg-slate-200 text-slate-700',
                        default => 'bg-amber-100 text-amber-800',
                    };
                @endphp
                <tr>
                    <td class="py-3 px-4">
                        <span class="text-xs font-bold text-[#6D28D9]">
                            {{ $categories[$rep->category] ?? $rep->category }}
                        </span>
                        <p class="text-[11px] text-slate-400 mt-0.5">{{ $rep->created_at }}</p>
                    </td>
                    <td class="py-3 px-4 text-xs text-slate-600">
                        <p>Target: <strong>{{ $rep->reported_name ?? '-' }}</strong></p>
                        <p>Toko: {{ $rep->store_name ?? '-' }}</p>
                        @if($rep->pickup_code)
                            <p class="font-mono text-[#6D28D9]">{{ $rep->pickup_code }}</p>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-xs text-slate-700 max-w-md">
                        <p>{{ $rep->description }}</p>
                        @if($rep->evidence_path)
                            <a href="{{ asset('storage/' . $rep->evidence_path) }}" target="_blank"
                               class="inline-block mt-1.5 text-[11px] font-bold text-[#6D28D9] underline">
                                Lihat Bukti Foto
                            </a>
                        @endif
                        @if($rep->admin_note)
                            <p class="mt-1.5 rounded-lg bg-slate-50 border border-slate-200/70 px-2.5 py-1.5 text-[11px] text-slate-600">
                                <strong>Catatan Admin:</strong> {{ $rep->admin_note }}
                            </p>
                        @endif
                    </td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $statusBadge }}">
                            {{ $rep->status }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-6 text-center text-sm text-slate-500">Belum ada laporan yang kamu kirim.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $reports->links() }}
</div>
@endsection
@extends('layouts.app')

@section('title', 'Moderasi Laporan Anomali')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Moderasi Laporan Anomali</h1>
        <p class="text-sm text-slate-500">Tinjau laporan pembeli/penjual, bukti foto, lalu perbarui status penanganan.</p>
    </div>

    <form action="{{ route('admin.reports.index') }}" method="GET" class="flex items-center gap-2">
        <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold">
            <option value="">Semua Status</option>
            @foreach(['open', 'reviewing', 'resolved', 'dismissed'] as $st)
                <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#6D28D9] text-white text-xs font-bold">
            Filter
        </button>
    </form>
</div>

<div class="bg-white rounded-2xl border border-violet-100 shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-slate-500 border-b border-slate-100 bg-slate-50/60">
            <tr>
                <th class="py-3 px-4">Pelapor &amp; Kategori</th>
                <th class="py-3 px-4">Target / Kode</th>
                <th class="py-3 px-4">Kronologi &amp; Bukti</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4">Tindak Lanjut Admin</th>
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
                        <p class="font-bold text-slate-900">{{ $rep->reporter_name ?? '-' }} ({{ $rep->reporter_role ?? '-' }})</p>
                        <span class="text-[11px] font-bold text-[#6D28D9]">
                            {{ $categories[$rep->category] ?? $rep->category }}
                        </span>
                    </td>
                    <td class="py-3 px-4 text-xs text-slate-600">
                        <p>Target: <strong>{{ $rep->reported_name ?? '-' }}</strong></p>
                        @if(! empty($rep->reported_is_banned))
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">
                                Sudah Banned
                            </span>
                        @endif
                        <p class="mt-0.5">Toko: {{ $rep->store_name ?? '-' }}</p>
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
                            <p class="mt-1 text-[11px] text-slate-500">Catatan: {{ $rep->admin_note }}</p>
                        @endif
                    </td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $statusBadge }}">
                            {{ $rep->status }}
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        <form action="{{ route('admin.reports.status', $rep->id) }}" method="POST" class="space-y-1.5">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                @foreach(['open', 'reviewing', 'resolved', 'dismissed'] as $st)
                                    <option value="{{ $st }}" @selected($rep->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="admin_note" value="{{ $rep->admin_note }}" placeholder="Catatan..."
                                   class="rounded-lg border border-slate-200 px-2 py-1 text-xs w-40">
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-bold">
                                Simpan
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-6 text-center text-sm text-slate-500">Belum ada laporan masuk.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $reports->links() }}
</div>
@endsection
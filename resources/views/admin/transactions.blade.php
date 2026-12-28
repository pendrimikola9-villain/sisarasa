@extends('layouts.app')

@section('title', 'Transaksi Lintas Toko')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-100 text-[#6D28D9] text-[11px] font-bold mb-2">
            Panel Admin
        </span>
        <h1 class="text-2xl font-extrabold text-slate-900">Transaksi Lintas Toko</h1>
        <p class="text-sm text-slate-500 mt-1">Audit seluruh reservasi dan verifikasi kode <span class="font-mono text-[#6D28D9] font-semibold">SR-XXXX</span> dari seluruh mitra UMKM.</p>
    </div>
</div>

{{-- Ringkasan Transaksi --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="bg-white rounded-2xl border border-violet-100 shadow-sm p-4">
        <p class="text-xs font-bold text-slate-500">Total Reservasi</p>
        <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $summary['total'] }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-amber-100 shadow-sm p-4">
        <p class="text-xs font-bold text-amber-700">Menunggu Ambil</p>
        <p class="text-2xl font-extrabold text-[#F59E0B] mt-1">{{ $summary['pending'] }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-4">
        <p class="text-xs font-bold text-emerald-700">Transaksi Selesai</p>
        <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $summary['completed'] }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-violet-100 shadow-sm p-4">
        <p class="text-xs font-bold text-[#6D28D9]">Total Omzet Selesai</p>
        <p class="text-2xl font-extrabold text-[#6D28D9] mt-1">Rp{{ number_format($summary['revenue'], 0, ',', '.') }}</p>
    </div>
</div>

{{-- Kartu AI Ringkasan Eksekutif & Kebijakan (Fitur #5) --}}
<div class="bg-gradient-to-br from-violet-50 via-white to-emerald-50/40 rounded-2xl border border-violet-200 shadow-sm p-5 mb-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-bold uppercase">
                    Asisten AI • Fitur #5
                </span>
                <span id="exec-ai-source" class="hidden px-2 py-0.5 rounded-full bg-white border border-violet-200 text-[10px] font-bold text-[#6D28D9]"></span>
            </div>
            <h2 class="text-base font-extrabold text-slate-900">Ringkasan Eksekutif & Saran Kebijakan Lintas Toko</h2>
            <p class="text-xs text-slate-500 mt-0.5">Merangkum performa seluruh mitra, rasio penyelesaian, dan rekomendasi kebijakan operasional.</p>
        </div>

        <button type="button" id="btn-exec-summary"
                class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs sm:text-sm font-bold shadow-sm transition disabled:opacity-60 disabled:cursor-not-allowed">
            <span id="btn-exec-summary-text">✨ Buat Ringkasan Eksekutif</span>
        </button>
    </div>

    <p id="exec-ai-error" class="hidden mt-3 text-xs font-semibold text-rose-600"></p>

    <div id="exec-ai-result" class="hidden mt-4 space-y-3">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white rounded-xl border border-violet-100 p-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Total Mitra</p>
                <p id="exec-metric-stores" class="text-lg font-extrabold text-slate-900 mt-0.5">-</p>
            </div>
            <div class="bg-white rounded-xl border border-violet-100 p-3">
                <p class="text-[10px] font-bold uppercase text-[#6D28D9]">Tingkat Selesai</p>
                <p id="exec-metric-rate" class="text-lg font-extrabold text-[#6D28D9] mt-0.5">-</p>
            </div>
            <div class="bg-white rounded-xl border border-emerald-100 p-3">
                <p class="text-[10px] font-bold uppercase text-emerald-600">Pangan Terselamatkan</p>
                <p id="exec-metric-kg" class="text-lg font-extrabold text-emerald-600 mt-0.5">-</p>
            </div>
            <div class="bg-white rounded-xl border border-amber-100 p-3">
                <p class="text-[10px] font-bold uppercase text-amber-600">Omzet Selesai</p>
                <p id="exec-metric-revenue" class="text-lg font-extrabold text-amber-700 mt-0.5">-</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="bg-white rounded-xl border border-violet-100 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#6D28D9] mb-1">Ringkasan Eksekutif</p>
                <p id="exec-ai-summary" class="text-xs sm:text-sm text-slate-700 leading-relaxed"></p>
            </div>
            <div class="bg-emerald-50/70 rounded-xl border border-emerald-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-1">Rekomendasi Kebijakan</p>
                <p id="exec-ai-policy" class="text-xs sm:text-sm text-slate-700 leading-relaxed"></p>
            </div>
        </div>
    </div>
</div>

{{-- Filter & Pencarian --}}
<form action="{{ route('admin.transactions') }}" method="GET" class="flex flex-col sm:flex-row gap-2.5 mb-5">
    <input type="text"
           name="q"
           value="{{ $search }}"
           placeholder="Cari kode SR-XXXX, pembeli, atau toko..."
           class="flex-1 px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
    <select name="status"
            class="px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30">
        <option value="">Semua Status</option>
        <option value="pending" @selected($status === 'pending')>Pending</option>
        <option value="completed" @selected($status === 'completed')>Completed</option>
        <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
    </select>
    <button type="submit" class="px-5 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition">
        Filter
    </button>
    @if($search || $status)
        <a href="{{ route('admin.transactions') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold text-center transition">
            Reset
        </a>
    @endif
</form>

{{-- Tabel Transaksi --}}
<div class="bg-white rounded-2xl border border-violet-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-violet-50/70 text-[11px] uppercase tracking-wider text-slate-500 border-b border-violet-100">
                <tr>
                    <th class="px-5 py-3.5 font-bold">Kode</th>
                    <th class="px-5 py-3.5 font-bold">Pembeli</th>
                    <th class="px-5 py-3.5 font-bold">Toko & Menu</th>
                    <th class="px-5 py-3.5 font-bold text-center">Qty</th>
                    <th class="px-5 py-3.5 font-bold text-right">Total</th>
                    <th class="px-5 py-3.5 font-bold text-center">Status</th>
                    <th class="px-5 py-3.5 font-bold text-right">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($reservations as $res)
                    @php
                        $badgeClass = match($res->status) {
                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                            default => 'bg-slate-100 text-slate-600 border-slate-200',
                        };
                    @endphp
                    <tr class="hover:bg-violet-50/30 transition">
                        <td class="px-5 py-4 font-mono text-xs font-extrabold text-[#6D28D9]">
                            {{ $res->verification_code }}
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-slate-900">{{ optional($res->buyer)->name ?: '-' }}</p>
                            <p class="text-xs text-slate-400">{{ optional($res->buyer)->email ?: '-' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-bold text-slate-800">{{ optional($res->store)->name ?: '-' }}</p>
                            <p class="text-xs text-slate-500">{{ optional($res->foodItem)->name ?: 'Menu dihapus' }}</p>
                        </td>
                        <td class="px-5 py-4 text-center font-bold text-slate-700">
                            {{ $res->quantity }}
                        </td>
                        <td class="px-5 py-4 text-right font-extrabold text-slate-900">
                            Rp{{ number_format($res->total_price, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-block px-2.5 py-1 rounded-full border text-[11px] font-bold uppercase {{ $badgeClass }}">
                                {{ $res->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right text-xs text-slate-500 whitespace-nowrap">
                            {{ $res->created_at ? $res->created_at->format('d M Y, H:i') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                            Belum ada transaksi yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($reservations->hasPages())
        <div class="px-5 py-3.5 border-t border-violet-100 bg-violet-50/30">
            {{ $reservations->links() }}
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('btn-exec-summary');
    const btnText = document.getElementById('btn-exec-summary-text');
    const errorEl = document.getElementById('exec-ai-error');
    const resultBox = document.getElementById('exec-ai-result');
    const sourceBadge = document.getElementById('exec-ai-source');

    const endpoint = @json(route('admin.ai.executive'));
    const csrfToken = @json(csrf_token());

    function formatRupiah(num) {
        return 'Rp' + Number(num || 0).toLocaleString('id-ID');
    }

    btn?.addEventListener('click', async () => {
        btn.disabled = true;
        btnText.textContent = 'Merangkum...';
        errorEl.classList.add('hidden');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                errorEl.textContent = response.status === 429
                    ? 'Terlalu sering membuat ringkasan dalam 1 menit. Tunggu sebentar ya.'
                    : (data.message || 'Gagal membuat ringkasan eksekutif.');
                errorEl.classList.remove('hidden');
                return;
            }

            const metrics = data.metrics || {};
            document.getElementById('exec-metric-stores').textContent = `${metrics.stores ?? 0} toko`;
            document.getElementById('exec-metric-rate').textContent = `${metrics.completion_rate ?? 0}%`;
            document.getElementById('exec-metric-kg').textContent = `${metrics.saved_kg ?? 0} kg`;
            document.getElementById('exec-metric-revenue').textContent = formatRupiah(metrics.revenue ?? 0);

            document.getElementById('exec-ai-summary').textContent = data.summary || '';
            document.getElementById('exec-ai-policy').textContent = data.policy || '';

            sourceBadge.textContent = data.source || 'Ringkasan Eksekutif Lokal';
            sourceBadge.classList.remove('hidden');
            resultBox.classList.remove('hidden');
        } catch (err) {
            errorEl.textContent = 'Koneksi gagal saat menghubungi server lokal. Pastikan Laragon berjalan.';
            errorEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btnText.innerHTML = '✨ Buat Ringkasan Eksekutif';
        }
    });
});
</script>
@endsection
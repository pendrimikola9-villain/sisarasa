@extends('layouts.app')

@section('title', 'Kelola Toko UMKM')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-violet-100 text-[#6D28D9] text-[11px] font-bold mb-2">
            Panel Admin
        </span>
        <h1 class="text-2xl font-extrabold text-slate-900">Kelola Mitra Toko UMKM</h1>
        <p class="text-sm text-slate-500 mt-1">Pantau daftar mitra toko, tanggal bergabung, pemilik, jumlah katalog aktif, kontribusi penyelamatan pangan, serta sentimen ulasan AI.</p>
    </div>

    <form action="{{ route('admin.stores') }}" method="GET" class="flex items-center gap-2">
        <input type="text"
               name="q"
               value="{{ $search }}"
               placeholder="Cari nama toko atau alamat..."
               class="w-60 sm:w-64 px-3.5 py-2 rounded-xl border border-violet-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#6D28D9]/30 focus:border-[#6D28D9]">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition">
            Cari
        </button>
    </form>
</div>

{{-- Panel Hasil Analisis Sentimen AI (Fitur #4) --}}
<div id="sentiment-panel" class="hidden mb-6 rounded-2xl bg-gradient-to-br from-violet-50 via-white to-emerald-50/40 border border-violet-200 shadow-sm p-5">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2 py-0.5 rounded-full bg-[#6D28D9] text-white text-[10px] font-bold uppercase">
                    Analisis Sentimen AI • Fitur #4
                </span>
                <span id="sentiment-label" class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold"></span>
                <span id="sentiment-source" class="px-2.5 py-0.5 rounded-full bg-white border border-violet-200 text-[10px] font-bold text-[#6D28D9]"></span>
            </div>
            <h2 id="sentiment-store-name" class="text-base font-extrabold text-slate-900"></h2>
        </div>
        <button type="button" id="btn-close-sentiment"
                aria-label="Tutup panel analisis sentimen"
                title="Tutup"
                class="p-1.5 -mt-1 -mr-1.5 rounded-lg text-slate-400 hover:text-slate-800 hover:bg-violet-100/70 transition shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <p id="sentiment-error" class="hidden text-xs font-semibold text-rose-600 mb-2"></p>

    <div id="sentiment-body" class="space-y-3">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <div class="bg-white rounded-xl border border-violet-100 p-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Rata-rata Rating</p>
                <p id="stat-rating" class="text-lg font-extrabold text-amber-600 mt-0.5">-</p>
            </div>
            <div class="bg-white rounded-xl border border-emerald-100 p-3">
                <p class="text-[10px] font-bold uppercase text-emerald-600">Positif (≥4)</p>
                <p id="stat-positive" class="text-lg font-extrabold text-emerald-600 mt-0.5">-</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-100 p-3">
                <p class="text-[10px] font-bold uppercase text-slate-500">Netral (3)</p>
                <p id="stat-neutral" class="text-lg font-extrabold text-slate-700 mt-0.5">-</p>
            </div>
            <div class="bg-white rounded-xl border border-rose-100 p-3">
                <p class="text-[10px] font-bold uppercase text-rose-600">Negatif (≤2)</p>
                <p id="stat-negative" class="text-lg font-extrabold text-rose-600 mt-0.5">-</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="bg-white rounded-xl border border-violet-100 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#6D28D9] mb-1">Ringkasan Sentimen</p>
                <p id="sentiment-summary" class="text-xs sm:text-sm text-slate-700 leading-relaxed"></p>
            </div>
            <div class="bg-emerald-50/70 rounded-xl border border-emerald-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-1">Saran Tindak Lanjut Admin</p>
                <p id="sentiment-action" class="text-xs sm:text-sm text-slate-700 leading-relaxed"></p>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-violet-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-violet-50/70 text-[11px] uppercase tracking-wider text-slate-500 border-b border-violet-100">
                <tr>
                    <th class="px-5 py-3.5 font-bold">Nama Toko & Alamat</th>
                    <th class="px-5 py-3.5 font-bold">Pemilik</th>
                    <th class="px-5 py-3.5 font-bold">Bergabung</th>
                    <th class="px-5 py-3.5 font-bold text-center">Item Katalog</th>
                    <th class="px-5 py-3.5 font-bold text-center">Porsi Diselamatkan</th>
                    <th class="px-5 py-3.5 font-bold text-right">Omzet Terjaga</th>
                    <th class="px-5 py-3.5 font-bold text-center">Sentimen AI</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($stores as $store)
                    <tr class="hover:bg-violet-50/30 transition">
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-slate-900">{{ $store->name }}</p>
                                @if($store->is_active)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Pending</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $store->address ?? 'Banjarmasin, Kalimantan Selatan' }}</p>
                        </td>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-slate-800">{{ $store->owner?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-400">{{ $store->owner?->email ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="text-xs font-semibold text-slate-800">{{ $store->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</p>
                            <p class="text-[11px] text-slate-500">{{ $store->created_at?->locale('id')->diffForHumans() ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-block px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold">
                                {{ $store->food_items_count }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-center">
                            <span class="inline-block px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                                {{ $store->saved_portions ?? 0 }} porsi
                            </span>
                        </td>
                        <td class="px-5 py-4 text-right font-extrabold text-[#6D28D9]">
                            Rp{{ number_format($store->total_revenue ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-4 text-center">
                            <button type="button"
                                    data-store-id="{{ $store->id }}"
                                    data-store-name="{{ $store->name }}"
                                    class="btn-analyze-sentiment px-3 py-1.5 rounded-xl bg-violet-50 hover:bg-[#6D28D9] text-[#6D28D9] hover:text-white border border-violet-200 text-xs font-bold transition whitespace-nowrap">
                                Analisis AI
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                            Belum ada mitra toko yang cocok dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('sentiment-panel');
    const body = document.getElementById('sentiment-body');
    const errorEl = document.getElementById('sentiment-error');
    const btnClose = document.getElementById('btn-close-sentiment');

    const endpoint = @json(route('admin.ai.sentiment'));
    const csrfToken = @json(csrf_token());

    btnClose?.addEventListener('click', () => panel.classList.add('hidden'));

    document.querySelectorAll('.btn-analyze-sentiment').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const storeId = btn.dataset.storeId;
            const storeName = btn.dataset.storeName || 'Toko Mitra';
            const originalLabel = btn.textContent;

            btn.disabled = true;
            btn.textContent = 'Menganalisis...';
            errorEl.classList.add('hidden');
            panel.classList.remove('hidden');
            document.getElementById('sentiment-store-name').textContent = storeName;

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ store_id: Number(storeId) }),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    body.classList.add('hidden');
                    errorEl.textContent = response.status === 429
                        ? 'Terlalu sering menganalisis dalam 1 menit. Tunggu sebentar ya.'
                        : (data.message || 'Gagal menganalisis sentimen ulasan toko.');
                    errorEl.classList.remove('hidden');
                    return;
                }

                body.classList.remove('hidden');
                document.getElementById('sentiment-label').textContent = data.sentiment || 'Teranalisis';
                document.getElementById('sentiment-source').textContent = data.source || 'Analisis Sentimen Lokal';
                document.getElementById('stat-rating').textContent = data.stats?.total > 0 ? `★ ${data.stats.avg_rating}` : '-';
                document.getElementById('stat-positive').textContent = String(data.stats?.positive ?? 0);
                document.getElementById('stat-neutral').textContent = String(data.stats?.neutral ?? 0);
                document.getElementById('stat-negative').textContent = String(data.stats?.negative ?? 0);
                document.getElementById('sentiment-summary').textContent = data.summary || '';
                document.getElementById('sentiment-action').textContent = data.action || '';
            } catch (err) {
                body.classList.add('hidden');
                errorEl.textContent = 'Koneksi gagal saat menghubungi server lokal. Pastikan Laragon berjalan.';
                errorEl.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.textContent = originalLabel;
            }
        });
    });
});
</script>
@endsection
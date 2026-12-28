@extends('layouts.app')

@section('title', 'Verifikasi Mitra UMKM')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Verifikasi Mitra UMKM</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Tinjau pengajuan toko baru, edit data, nonaktifkan, atau hapus mitra UMKM.</p>
    </div>

    <form action="{{ route('admin.verifications') }}" method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative">
            <select name="status" onchange="this.form.submit()"
                    class="appearance-none rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-3.5 pr-10 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-sm focus:outline-none focus:border-[#6D28D9]">
                <option value="all" @selected(($status ?? 'all') === 'all')>Semua Status</option>
                <option value="pending" @selected(($status ?? '') === 'pending')>Menunggu Verifikasi</option>
                <option value="approved" @selected(($status ?? '') === 'approved')>Sudah Disetujui</option>
            </select>
            <svg class="pointer-events-none w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2"
                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>

        <input type="text" name="q" value="{{ $search }}" placeholder="Cari toko / pemilik / email..."
               class="rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs text-slate-700 dark:text-slate-100 w-56 shadow-sm focus:outline-none focus:border-[#6D28D9]">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold shadow-sm transition">
            Cari
        </button>
        @if($search !== '' || ($status ?? 'all') !== 'all')
            <a href="{{ route('admin.verifications') }}" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                Reset
            </a>
        @endif
    </form>
</div>

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/70">
            <tr>
                <th class="py-3 px-4">Toko & Alamat</th>
                <th class="py-3 px-4">Penanggung Jawab</th>
                <th class="py-3 px-4">Bergabung</th>
                <th class="py-3 px-4">Jam & Kontak</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($pendingStores as $store)
                @php
                    $openTime = substr((string) $store->open_time, 0, 5);
                    $closeTime = substr((string) $store->close_time, 0, 5);
                    $editPayload = [
                        'name' => $store->name,
                        'address' => $store->address,
                        'phone' => $store->phone,
                        'open_time' => $openTime,
                        'close_time' => $closeTime,
                        'description' => $store->description ?? '',
                        'update_url' => route('admin.verifications.update', $store),
                    ];
                @endphp
                <tr class="hover:bg-violet-50/30 dark:hover:bg-slate-800/40">
                    <td class="py-3.5 px-4">
                        <p class="font-bold text-slate-900 dark:text-white">{{ $store->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $store->address }}</p>
                        @if($store->description)
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 line-clamp-2">{{ $store->description }}</p>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-700 dark:text-slate-200">
                        <p class="font-bold">{{ $store->owner?->name ?? '-' }}</p>
                        <p class="text-slate-500 dark:text-slate-400">{{ $store->owner?->email ?? '-' }}</p>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap">
                        <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $store->created_at?->translatedFormat('d M Y') ?? '-' }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $store->created_at?->locale('id')->diffForHumans() ?? '-' }}</p>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap">
                        <p>WA: <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $store->phone }}</span></p>
                        <p>{{ $openTime }} – {{ $closeTime }} WITA</p>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        @if($store->is_active)
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300 text-[11px] font-bold">
                                Disetujui
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 text-[11px] font-bold">
                                Pending
                            </span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5 flex-nowrap">
                            @if(! $store->is_active)
                                {{-- Setujui --}}
                                <form action="{{ route('admin.verifications.approve', $store) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            title="Setujui Toko"
                                            aria-label="Setujui Toko"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </form>
                            @else
                                {{-- Nonaktifkan --}}
                                <form action="{{ route('admin.verifications.toggle', $store) }}" method="POST"
                                      onsubmit="return confirm('Nonaktifkan sementara toko {{ $store->name }}? Toko akan disembunyikan dari katalog namun riwayat transaksi tetap aman.')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            title="Nonaktifkan Sementara"
                                            aria-label="Nonaktifkan Sementara"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-amber-300 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                        </svg>
                                    </button>
                                </form>
                            @endif

                            {{-- Edit --}}
                            <button type="button"
                                    title="Edit Data Toko"
                                    aria-label="Edit Data Toko"
                                    class="btn-edit-store w-8 h-8 inline-flex items-center justify-center rounded-xl bg-violet-50 dark:bg-violet-950/60 hover:bg-violet-100 dark:hover:bg-violet-900/60 border border-violet-200 dark:border-violet-800 text-[#6D28D9] dark:text-violet-300 transition"
                                    data-store='@json($editPayload)'>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.862 4.487"/>
                                </svg>
                            </button>

                            {{-- Hapus / Tolak --}}
                            <form action="{{ route($store->is_active ? 'admin.verifications.destroy' : 'admin.verifications.reject', $store) }}" method="POST"
                                  onsubmit="return confirm('{{ $store->is_active ? 'Hapus permanen toko ' . $store->name . '? Disarankan gunakan Nonaktifkan jika ada riwayat transaksi.' : 'Tolak dan hapus pengajuan toko ' . $store->name . '?' }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        title="{{ $store->is_active ? 'Hapus Toko' : 'Tolak Pengajuan' }}"
                                        aria-label="{{ $store->is_active ? 'Hapus Toko' : 'Tolak Pengajuan' }}"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-xl bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-300 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        Belum ada data toko yang sesuai filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $pendingStores->links() }}
</div>

{{-- Modal Edit Data Toko Mitra --}}
<div id="edit-store-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="edit-store-modal-title">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-200 dark:border-slate-700 shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-4 bg-[#6D28D9] text-white flex items-start justify-between gap-3">
            <div>
                <h2 id="edit-store-modal-title" class="text-base font-extrabold">Edit Data Mitra UMKM</h2>
                <p class="text-xs text-violet-100 mt-0.5">Perbarui informasi toko jika terdapat kesalahan data atau laporan pemilik.</p>
            </div>
            <button type="button" id="btn-close-store-modal" class="text-white/90 hover:text-white text-xl font-bold leading-none">×</button>
        </div>

        <form id="edit-store-form" action="" method="POST" class="p-5 space-y-3.5">
            @csrf
            @method('PUT')

            <div>
                <label for="store-name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Toko</label>
                <input type="text" id="store-name" name="name" required
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>

            <div>
                <label for="store-address" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Alamat Lengkap</label>
                <input type="text" id="store-address" name="address" required
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>

            <div>
                <label for="store-phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nomor WhatsApp</label>
                <input type="text" id="store-phone" name="phone" required
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="store-open-time" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jam Buka (WITA)</label>
                    <input type="time" id="store-open-time" name="open_time" required
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                </div>
                <div>
                    <label for="store-close-time" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jam Tutup (WITA)</label>
                    <input type="time" id="store-close-time" name="close_time" required
                           class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:outline-none focus:border-[#6D28D9]">
                </div>
            </div>

            <div>
                <label for="store-description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Deskripsi Toko</label>
                <textarea id="store-description" name="description" rows="3" maxlength="500"
                          class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2 text-sm focus:outline-none focus:border-[#6D28D9]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" id="btn-cancel-store-modal"
                        class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('edit-store-modal');
    const form = document.getElementById('edit-store-form');

    function openModal(store) {
        form.action = store.update_url || '';
        document.getElementById('store-name').value = store.name || '';
        document.getElementById('store-address').value = store.address || '';
        document.getElementById('store-phone').value = store.phone || '';
        document.getElementById('store-open-time').value = store.open_time || '08:00';
        document.getElementById('store-close-time').value = store.close_time || '21:00';
        document.getElementById('store-description').value = store.description || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.querySelectorAll('.btn-edit-store').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                openModal(JSON.parse(btn.dataset.store || '{}'));
            } catch (e) {}
        });
    });

    document.getElementById('btn-close-store-modal')?.addEventListener('click', closeModal);
    document.getElementById('btn-cancel-store-modal')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
});
</script>
@endsection
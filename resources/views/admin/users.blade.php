@extends('layouts.app')

@section('title', 'Kelola User')

@section('content')
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Kelola User (Pembeli & Penjual)</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Pantau akun aktif dan atur durasi ban/unban jika terdeteksi anomali.</p>
    </div>

    <form id="user-filter-form" action="{{ route('admin.users') }}" method="GET"
          class="flex flex-wrap items-center gap-2.5">
        <div class="relative">
            <select name="role"
                    onchange="this.form.submit()"
                    class="appearance-none rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-3.5 pr-10 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 shadow-sm focus:outline-none focus:border-[#6D28D9]">
                <option value="" @selected($role === '')>Semua Role</option>
                <option value="buyer" @selected($role === 'buyer')>Pembeli</option>
                <option value="seller" @selected($role === 'seller')>Penjual</option>
            </select>
            <svg class="pointer-events-none w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2"
                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>

        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / email..."
               class="rounded-xl border border-violet-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3.5 py-2 text-xs text-slate-700 dark:text-slate-100 w-52 shadow-sm focus:outline-none focus:border-[#6D28D9]">

        <button type="submit"
                class="px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold shadow-sm transition">
            Filter
        </button>

        @if($role !== '' || $search !== '')
            <a href="{{ route('admin.users') }}"
               class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold transition">
                Reset
            </a>
        @endif
    </form>
</div>

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-100 dark:border-slate-800 shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/70">
            <tr>
                <th class="py-3 px-4">User</th>
                <th class="py-3 px-4">Role</th>
                <th class="py-3 px-4">Toko</th>
                <th class="py-3 px-4">Klaim</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Aksi Moderasi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($users as $u)
                @php
                    $isTempBan = $u->is_banned && !empty($u->banned_until);
                    $banUntilLabel = $isTempBan
                        ? \Carbon\Carbon::parse($u->banned_until)->setTimezone('Asia/Makassar')->format('d M Y, H:i') . ' WITA'
                        : null;
                @endphp
                <tr class="hover:bg-violet-50/30 dark:hover:bg-slate-800/40">
                    <td class="py-3 px-4">
                        <p class="font-bold text-slate-900 dark:text-white">{{ $u->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $u->email }}</p>
                    </td>
                    <td class="py-3 px-4 text-xs font-bold uppercase text-slate-600 dark:text-slate-300">{{ $u->role }}</td>
                    <td class="py-3 px-4 text-xs text-slate-600 dark:text-slate-300">{{ $u->store?->name ?? '-' }}</td>
                    <td class="py-3 px-4 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $u->reservations_count }}</td>
                    <td class="py-3 px-4">
                        @if($u->is_banned)
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300 text-[11px] font-bold">
                                {{ $isTempBan ? 'Ban Sementara' : 'Banned Permanen' }}
                            </span>
                            @if($banUntilLabel)
                                <p class="text-[10px] font-semibold text-amber-600 dark:text-amber-400 mt-1">
                                    s/d {{ $banUntilLabel }}
                                </p>
                            @endif
                            @if($u->banned_reason)
                                <p class="text-[10px] text-rose-600 dark:text-rose-400 mt-0.5">{{ $u->banned_reason }}</p>
                            @endif
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold">
                                Aktif
                            </span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-right">
                        @if(! $u->is_banned)
                            <button type="button"
                                    class="btn-open-ban-modal px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition shadow-sm"
                                    data-action="{{ route('admin.users.ban', $u) }}"
                                    data-name="{{ $u->name }}"
                                    data-email="{{ $u->email }}">
                                Atur Ban
                            </button>
                        @else
                            <form action="{{ route('admin.users.ban', $u) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        onclick="return confirm('Cabut ban untuk akun {{ $u->name }}?')"
                                        class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
                                    Unban
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">Tidak ada user yang cocok dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $users->links() }}
</div>

{{-- Modal Ban Berdurasi --}}
<div id="ban-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="ban-modal-title">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-rose-200 dark:border-slate-700 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-rose-600 text-white flex items-start justify-between gap-3">
            <div>
                <h2 id="ban-modal-title" class="text-base font-extrabold">Ban Akun Pengguna</h2>
                <p id="ban-modal-user" class="text-xs text-rose-100 mt-0.5">-</p>
            </div>
            <button type="button" id="btn-close-ban-modal" class="text-white/90 hover:text-white text-xl font-bold leading-none">×</button>
        </div>

        <form id="ban-modal-form" action="" method="POST" class="p-5 space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label for="ban-duration" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Durasi Ban
                </label>
                <select id="ban-duration" name="duration" required
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:border-rose-500">
                    <option value="1_day">1 Hari</option>
                    <option value="3_days">3 Hari</option>
                    <option value="7_days" selected>7 Hari (1 Minggu)</option>
                    <option value="30_days">30 Hari (1 Bulan)</option>
                    <option value="1_year">1 Tahun</option>
                    <option value="permanent">Permanen</option>
                    <option value="custom">Pilih Tanggal & Jam Sendiri</option>
                </select>
            </div>

            <div id="ban-custom-wrap" class="hidden">
                <label for="ban-until-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Berakhir Pada (WITA)
                </label>
                <input type="datetime-local" id="ban-until-input" name="banned_until"
                       class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2 text-sm focus:outline-none focus:border-rose-500">
            </div>

            <div>
                <label for="ban-reason-input" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Alasan Ban
                </label>
                <textarea id="ban-reason-input" name="reason" rows="3" maxlength="255" placeholder="Contoh: Tidak mengambil pesanan berulang kali / laporan anomali..."
                          class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 px-3.5 py-2 text-sm focus:outline-none focus:border-rose-500"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" id="btn-cancel-ban-modal"
                        class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition">
                    Konfirmasi Ban
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('ban-modal');
    const form = document.getElementById('ban-modal-form');
    const userLabel = document.getElementById('ban-modal-user');
    const durationSelect = document.getElementById('ban-duration');
    const customWrap = document.getElementById('ban-custom-wrap');
    const untilInput = document.getElementById('ban-until-input');
    const reasonInput = document.getElementById('ban-reason-input');

    function syncDurationUI() {
        const isCustom = durationSelect.value === 'custom';
        customWrap.classList.toggle('hidden', !isCustom);
        untilInput.required = isCustom;
    }

    function openModal(action, name, email) {
        form.action = action;
        userLabel.textContent = `${name} (${email})`;
        durationSelect.value = '7_days';
        untilInput.value = '';
        reasonInput.value = '';
        syncDurationUI();
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.querySelectorAll('.btn-open-ban-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            openModal(btn.dataset.action, btn.dataset.name, btn.dataset.email);
        });
    });

    durationSelect?.addEventListener('change', syncDurationUI);
    document.getElementById('btn-close-ban-modal')?.addEventListener('click', closeModal);
    document.getElementById('btn-cancel-ban-modal')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
});
</script>
@endsection
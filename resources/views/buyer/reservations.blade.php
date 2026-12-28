@extends('layouts.app')

@section('title', 'Riwayat Klaim')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Riwayat Klaim Saya</h1>
            @if(($byocPortions ?? 0) > 0)
                <span class="px-2.5 py-0.5 rounded-full bg-[#6D28D9]/10 text-[#6D28D9] dark:text-violet-300 border border-[#6D28D9]/20 text-[11px] font-bold">
                    BYOC • {{ $byocPortions }} wadah dihemat
                </span>
            @endif
        </div>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Tunjukkan QR atau kode ambil <span class="font-bold text-[#6D28D9] dark:text-violet-400">SR-XXXX</span> ke kasir UMKM sebelum batas waktu berakhir.
        </p>
    </div>
    <a href="{{ route('catalog.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-sm font-bold transition shrink-0">
        + Cari Surplus Lagi
    </a>
</div>

<div class="flex flex-wrap gap-2 mb-6">
    @php
        $tabs = [
            'all' => 'Semua',
            'pending' => 'Menunggu Diambil',
            'completed' => 'Selesai',
            'expired' => 'Kedaluwarsa',
        ];
    @endphp
    @foreach($tabs as $key => $label)
        <a href="{{ route('buyer.reservations', ['status' => $key]) }}"
           class="px-3.5 py-1.5 rounded-xl text-xs font-bold border transition {{ $status === $key ? 'bg-[#6D28D9] border-[#6D28D9] text-white shadow-sm' : 'bg-white dark:bg-slate-900 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-[#6D28D9] hover:text-[#6D28D9]' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

@if($reservations->isEmpty())
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-10 text-center">
        <p class="text-base font-bold text-slate-700 dark:text-slate-200">Belum ada riwayat klaim pada filter ini.</p>
        <a href="{{ route('catalog.index') }}" class="inline-block mt-3 text-sm font-bold text-[#6D28D9] dark:text-violet-400 hover:underline">Jelajahi Katalog Surplus →</a>
    </div>
@else
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
        @foreach($reservations as $res)
            @php
                $statusBadge = match($res->status) {
                    'completed' => ['bg-emerald-600 text-white', 'Selesai'],
                    'expired' => ['bg-slate-700 text-white', 'Kedaluwarsa'],
                    default => ['bg-amber-500 text-white', 'Menunggu'],
                };
                $hemat = max(0, (int) ($res->original_total_price ?? 0) - (int) ($res->total_price ?? 0));
                $photoUrl = $res->foodItem?->photo_path ? asset('storage/' . $res->foodItem->photo_path) : null;

                $rawPhone = preg_replace('/[^0-9]/', '', (string) ($res->store?->phone ?? ''));
                $waPhone = str_starts_with($rawPhone, '0') ? '62' . substr($rawPhone, 1) : (str_starts_with($rawPhone, '62') ? $rawPhone : '');

                $storeName = $res->store?->name ?? 'Toko SisaRasa';
                $itemName = $res->foodItem?->name ?? 'Menu dihapus';
                $pickupCode = $res->pickup_code ?? '-';
                $qty = (int) ($res->quantity ?? 1);
                $deadlineShort = $res->expires_at ? $res->expires_at->copy()->setTimezone('Asia/Makassar')->format('d M, H:i') : '-';

                $byocLine = $res->is_byoc ? "\n• Mode: BYOC (bawa wadah sendiri)" : '';
                $waText = "Halo {$storeName}, saya mau konfirmasi pengambilan klaim SisaRasa:\n• Kode: {$pickupCode}\n• Menu: {$itemName} ({$qty} porsi)\n• Batas: {$deadlineShort}{$byocLine}";
                $waUrl = $waPhone !== '' ? 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($waText) : 'https://wa.me/?text=' . rawurlencode($waText);
            @endphp

            <article class="group bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 hover:border-[#6D28D9]/60 hover:shadow-md shadow-[0_2px_8px_rgba(15,23,42,0.05)] overflow-hidden flex flex-col transition">
                <div class="relative aspect-square bg-slate-50 dark:bg-slate-800 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-center overflow-hidden">
                    @if($photoUrl)
                        <img src="{{ $photoUrl }}" alt="{{ $itemName }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    @else
                        <span class="text-[10px] font-semibold text-slate-400">Belum ada foto</span>
                    @endif
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold shadow-sm {{ $statusBadge[0] }}">
                        {{ $statusBadge[1] }}
                    </span>
                    <span class="absolute top-2 right-2 px-2 py-0.5 rounded-lg bg-white/95 dark:bg-slate-900/95 border border-slate-300 dark:border-slate-700 font-mono text-[10px] font-extrabold text-[#6D28D9] dark:text-violet-300 shadow-sm">
                        {{ $pickupCode }}
                    </span>
                    @if($res->is_byoc)
                        <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-[#6D28D9] text-white text-[10px] font-bold shadow-sm">
                            BYOC • Bawa Wadah
                        </span>
                    @endif
                </div>

                <div class="p-3 sm:p-3.5 flex-1 flex flex-col justify-between gap-2">
                    <div>
                        <h2 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white leading-snug line-clamp-2 min-h-[2.25rem]">
                            {{ $itemName }}
                        </h2>
                        <p class="text-[11px] font-semibold text-[#6D28D9] dark:text-violet-400 truncate mt-0.5">{{ $storeName }}</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-1">{{ $qty }} porsi • {{ $deadlineShort }}</p>

                        @if($res->status === 'pending' && $pickupCode !== '-')
                            <div class="mt-2 p-2 rounded-xl bg-violet-50/70 dark:bg-slate-800/80 border border-violet-100 dark:border-slate-700 flex items-center gap-2.5">
                                <div class="qr-pickup-mini p-1 rounded-lg bg-white shrink-0 shadow-sm" data-qr-code="{{ $pickupCode }}"></div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Kode Pickup</p>
                                    <p class="font-mono text-xs font-extrabold text-[#6D28D9] dark:text-violet-300 truncate">{{ $pickupCode }}</p>
                                    <button type="button"
                                            data-qr-code="{{ $pickupCode }}"
                                            data-qr-store="{{ $storeName }}"
                                            data-qr-item="{{ $itemName }}"
                                            data-qr-deadline="{{ $deadlineShort }}"
                                            class="btn-qr-modal mt-1 text-[10px] font-bold text-[#6D28D9] dark:text-violet-300 hover:underline">
                                        Perbesar QR →
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="pt-1.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div>
                            <div class="text-sm font-extrabold text-[#6D28D9] dark:text-violet-400 leading-tight">
                                {{ (int) $res->total_price === 0 ? 'GRATIS' : 'Rp' . number_format((int) $res->total_price, 0, ',', '.') }}
                            </div>
                            @if($hemat > 0)
                                <div class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">Hemat Rp{{ number_format($hemat, 0, ',', '.') }}</div>
                            @endif
                        </div>

                        @if($res->status === 'pending')
                            <button type="button"
                                    data-wa-store="{{ $storeName }}"
                                    data-wa-code="{{ $pickupCode }}"
                                    data-wa-msg="{{ $waText }}"
                                    data-wa-url="{{ $waUrl }}"
                                    title="Simulasi Konfirmasi WhatsApp"
                                    aria-label="Simulasi Konfirmasi WhatsApp"
                                    class="btn-wa-sim inline-flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition shrink-0">
                                <svg viewBox="0 0 24 24" class="w-4 h-4 fill-current" aria-hidden="true">
                                    <path d="M20.52 3.48A11.82 11.82 0 0 0 12.07 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.3-1.65a11.85 11.85 0 0 0 5.77 1.47h.01c6.57 0 11.91-5.34 11.91-11.9 0-3.18-1.24-6.17-3.47-8.44ZM12.08 21.8a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.85 9.85 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 0 1 2.9 7c0 5.45-4.44 9.89-9.86 9.89Zm5.42-7.4c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.05 1.03-1.05 2.5 0 1.48 1.08 2.9 1.23 3.1.15.2 2.12 3.24 5.14 4.54.72.31 1.28.5 1.72.64.72.23 1.38.2 1.9.12.58-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                                </svg>
                            </button>
                        @elseif($res->status === 'completed')
                            <a href="{{ route('reviews.index') }}" class="text-[11px] font-bold text-[#6D28D9] dark:text-violet-400 hover:underline shrink-0">
                                {{ $res->review ? '✓ ' . $res->review->rating . '/5' : 'Ulas →' }}
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif

{{-- Modal QR Code Pickup (#12) --}}
<div id="qr-pickup-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-violet-200 dark:border-slate-700 shadow-2xl w-full max-w-sm overflow-hidden">
        <div class="px-4 py-3 bg-[#6D28D9] text-white flex items-center justify-between">
            <div>
                <p class="text-sm font-extrabold">QR Code Pickup</p>
                <p id="qr-modal-sub" class="text-[11px] text-violet-100">Tunjukkan ke kasir UMKM</p>
            </div>
            <button type="button" id="qr-modal-close" class="text-white/90 hover:text-white text-lg font-bold leading-none">×</button>
        </div>
        <div class="p-5 flex flex-col items-center text-center gap-3">
            <div class="p-3 rounded-2xl bg-white border border-slate-200 shadow-sm">
                <div id="qr-modal-canvas" class="w-44 h-44 flex items-center justify-center"></div>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Fallback Kode Manual</p>
                <p id="qr-modal-code" class="font-mono text-2xl font-extrabold text-[#6D28D9] dark:text-violet-300 tracking-widest mt-0.5">-</p>
                <p id="qr-modal-meta" class="text-xs text-slate-500 dark:text-slate-400 mt-1"></p>
            </div>
            <div class="w-full flex items-center gap-2 pt-1">
                <button type="button" id="qr-modal-copy" class="flex-1 py-2 rounded-xl bg-[#6D28D9] hover:bg-[#5B21B6] text-white text-xs font-bold transition">
                    Salin Kode
                </button>
                <button type="button" id="qr-modal-done" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Simulasi WhatsApp --}}
<div id="wa-sim-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-emerald-100 dark:border-slate-700 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-4 py-3 bg-emerald-600 text-white flex items-center justify-between">
            <div>
                <p id="wa-sim-title" class="text-sm font-extrabold">Simulasi Chat WhatsApp</p>
                <p class="text-[11px] text-emerald-100">Mode demo aman (tidak otomatis mengirim ke nomor asing)</p>
            </div>
            <button type="button" id="wa-sim-close" class="text-white/90 hover:text-white text-lg font-bold leading-none">×</button>
        </div>
        <div class="p-4 space-y-3 bg-[#efeae2]">
            <pre id="wa-sim-body" class="whitespace-pre-wrap font-sans text-xs text-slate-800 bg-white rounded-2xl rounded-tl-sm p-3.5 shadow-sm border border-emerald-100"></pre>
        </div>
        <div class="px-4 py-3 bg-white dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <a id="wa-sim-real" href="#" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">Buka wa.me (Opsional)</a>
            <div class="flex items-center gap-2">
                <button type="button" id="wa-sim-copy" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Salin Pesan</button>
                <button type="button" id="wa-sim-done" class="px-3.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Render QR mini di kartu klaim pending
    document.querySelectorAll('.qr-pickup-mini').forEach((el) => {
        const code = (el.dataset.qrCode || '').trim();
        if (!code) return;
        if (typeof QRCode !== 'undefined') {
            el.innerHTML = '';
            new QRCode(el, {
                text: code,
                width: 56,
                height: 56,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M,
            });
        } else {
            el.textContent = code;
        }
    });

    // Modal QR besar
    const qrModal = document.getElementById('qr-pickup-modal');
    const qrCanvas = document.getElementById('qr-modal-canvas');
    const qrCodeEl = document.getElementById('qr-modal-code');
    const qrSubEl = document.getElementById('qr-modal-sub');
    const qrMetaEl = document.getElementById('qr-modal-meta');
    const qrCopyBtn = document.getElementById('qr-modal-copy');

    const closeQrModal = () => {
        qrModal?.classList.add('hidden');
        qrModal?.classList.remove('flex');
    };

    document.querySelectorAll('.btn-qr-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!qrModal || !qrCanvas) return;
            const code = (btn.dataset.qrCode || '').trim();
            qrCodeEl.textContent = code || '-';
            qrSubEl.textContent = btn.dataset.qrStore || 'Toko SisaRasa';
            qrMetaEl.textContent = `${btn.dataset.qrItem || ''} • Batas: ${btn.dataset.qrDeadline || '-'}`;

            qrCanvas.innerHTML = '';
            if (code && typeof QRCode !== 'undefined') {
                new QRCode(qrCanvas, {
                    text: code,
                    width: 176,
                    height: 176,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M,
                });
            } else {
                qrCanvas.innerHTML = `<span class="font-mono text-lg font-extrabold text-[#6D28D9]">${code}</span>`;
            }

            qrModal.classList.remove('hidden');
            qrModal.classList.add('flex');
        });
    });

    document.getElementById('qr-modal-close')?.addEventListener('click', closeQrModal);
    document.getElementById('qr-modal-done')?.addEventListener('click', closeQrModal);
    qrModal?.addEventListener('click', (e) => { if (e.target === qrModal) closeQrModal(); });
    qrCopyBtn?.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(qrCodeEl?.textContent || ''); } catch (e) {}
        qrCopyBtn.textContent = 'Tersalin ✓';
        setTimeout(() => { qrCopyBtn.textContent = 'Salin Kode'; }, 1500);
    });

    // Modal Simulasi WA
    const modal = document.getElementById('wa-sim-modal');
    const titleEl = document.getElementById('wa-sim-title');
    const bodyEl = document.getElementById('wa-sim-body');
    const realLink = document.getElementById('wa-sim-real');
    const closeBtn = document.getElementById('wa-sim-close');
    const doneBtn = document.getElementById('wa-sim-done');
    const copyBtn = document.getElementById('wa-sim-copy');

    const closeModal = () => {
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
    };

    document.querySelectorAll('.btn-wa-sim').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!modal) return;
            titleEl.textContent = `${btn.dataset.waStore || 'Toko'} • ${btn.dataset.waCode || ''}`;
            bodyEl.textContent = btn.dataset.waMsg || '';
            if (realLink) realLink.href = btn.dataset.waUrl || '#';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    });

    closeBtn?.addEventListener('click', closeModal);
    doneBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    copyBtn?.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(bodyEl?.textContent || ''); } catch (e) {}
        copyBtn.textContent = 'Tersalin ✓';
        setTimeout(() => { copyBtn.textContent = 'Salin Pesan'; }, 1500);
    });
});
</script>
@endpush
<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Halaman Kelola Toko UMKM (/kelola-toko).
     */
    public function stores(Request $request): View
    {
        $query = Store::with('owner')
            ->withCount(['foodItems', 'reservations'])
            ->withSum(['reservations as saved_portions' => function ($q) {
                $q->where('status', 'completed');
            }], 'quantity')
            ->withSum(['reservations as total_revenue' => function ($q) {
                $q->where('status', 'completed');
            }], 'total_price');

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $stores = $query->orderByDesc('created_at')->get();

        return view('admin.stores', [
            'stores' => $stores,
            'search' => $search,
        ]);
    }

    /**
     * Halaman Verifikasi Mitra UMKM (Pending & Riwayat Disetujui).
     */
    public function verifications(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', 'all'); // all | pending | approved

        $query = Store::with('owner');

        if ($status === 'pending') {
            $query->where('is_active', false)
                ->whereHas('owner', fn ($u) => $u->where('is_banned', false));
        } elseif ($status === 'approved') {
            $query->where('is_active', true);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('owner', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $pendingStores = $query
            ->orderBy('is_active', 'asc')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.verifications', [
            'pendingStores' => $pendingStores,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Setujui & aktifkan toko mitra UMKM.
     */
    public function approveStore(Store $store): RedirectResponse
    {
        $store->update([
            'is_active' => true,
        ]);

        if ($store->owner && $store->owner->is_banned) {
            $store->owner->update([
                'is_banned' => false,
                'banned_reason' => null,
                'banned_at' => null,
                'banned_until' => null,
            ]);
        }

        return back()->with('success', "Toko {$store->name} berhasil diverifikasi dan diaktifkan.");
    }

    /**
     * Tolak & hapus pengajuan toko yang masih pending.
     */
    public function rejectStore(Store $store): RedirectResponse
    {
        if ($store->is_active) {
            return back()->with('error', 'Toko yang sudah aktif tidak bisa ditolak lewat menu verifikasi.');
        }

        $name = $store->name;
        $store->delete();

        return back()->with('success', "Pengajuan toko {$name} ditolak dan dihapus dari antrean verifikasi.");
    }

    /**
     * Setujui / nonaktifkan toko mitra UMKM.
     */
    public function toggleStore(Store $store): RedirectResponse
    {
        $store->is_active = ! $store->is_active;
        $store->save();

        $label = $store->is_active ? 'diaktifkan/disetujui' : 'dinonaktifkan';

        return back()->with('success', "Status toko {$store->name} berhasil {$label}.");
    }

    /**
     * Edit data toko mitra UMKM oleh admin.
     */
    public function updateStore(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'open_time' => ['required', 'string', 'max:10'],
            'close_time' => ['required', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $store->update($data);

        return back()->with('success', "Data toko {$store->name} berhasil diperbarui.");
    }

    /**
     * Hapus toko mitra UMKM (baik pending maupun sudah disetujui).
     */
    public function destroyStore(Store $store): RedirectResponse
    {
        $name = $store->name;
        $store->delete();

        return back()->with('success', "Toko {$name} berhasil dihapus dari sistem.");
    }

    /**
     * Halaman Pengelolaan User (Pembeli & Penjual) (/kelola-user).
     */
    public function users(Request $request): View
    {
        // Auto-unban otomatis jika masa banned_until sudah terlewati
        $expiredUsers = User::where('is_banned', true)
            ->whereNotNull('banned_until')
            ->where('banned_until', '<=', now())
            ->with('store')
            ->get();

        foreach ($expiredUsers as $expiredUser) {
            $expiredUser->update([
                'is_banned' => false,
                'banned_reason' => null,
                'banned_at' => null,
                'banned_until' => null,
            ]);

            if ($expiredUser->store) {
                $expiredUser->store->update(['is_active' => true]);
            }
        }

        $role = $request->input('role', '');
        $search = trim((string) $request->input('q', ''));

        $query = User::with('store')
            ->whereIn('role', ['buyer', 'seller'])
            ->withCount('reservations');

        if (in_array($role, ['buyer', 'seller'], true)) {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderByDesc('is_banned')->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'role' => $role,
            'search' => $search,
        ]);
    }

    /**
     * Ban (dengan durasi) / unban akun pembeli atau penjual jika terdeteksi anomali.
     */
    public function toggleBan(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin tidak dapat dibanned.');
        }

        // Jika sedang dibanned -> cabut ban (Unban)
        if ($user->is_banned) {
            $user->is_banned = false;
            $user->banned_reason = null;
            $user->banned_at = null;
            $user->banned_until = null;
            $user->save();

            if ($user->store) {
                $user->store->update(['is_active' => true]);
            }

            return back()->with('success', "Akun {$user->name} berhasil dibuka kembali.");
        }

        $data = $request->validate([
            'duration' => ['required', 'in:1_day,3_days,7_days,30_days,1_year,permanent,custom'],
            'banned_until' => ['nullable', 'required_if:duration,custom', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $bannedUntil = match ($data['duration']) {
            '1_day' => now()->addDay(),
            '3_days' => now()->addDays(3),
            '7_days' => now()->addDays(7),
            '30_days' => now()->addDays(30),
            '1_year' => now()->addYear(),
            'custom' => Carbon::parse($data['banned_until'], 'Asia/Makassar')->setTimezone(config('app.timezone')),
            default => null, // permanent
        };

        if ($data['duration'] === 'custom' && $bannedUntil && $bannedUntil->isPast()) {
            return back()->with('error', 'Tanggal berakhir ban harus di masa depan.');
        }

        $user->is_banned = true;
        $user->banned_reason = $data['reason'] ?: 'Terindikasi anomali / pelanggaran aturan COD.';
        $user->banned_at = now();
        $user->banned_until = $bannedUntil;
        $user->save();

        if ($user->store) {
            $user->store->update(['is_active' => false]);
        }

        $durationText = $bannedUntil
            ? 'sampai ' . $bannedUntil->copy()->setTimezone('Asia/Makassar')->format('d M Y, H:i') . ' WITA'
            : 'secara permanen';

        return back()->with('success', "Akun {$user->name} berhasil dibanned {$durationText}.");
    }

    /**
     * Halaman Transaksi Lintas Toko (/transaksi).
     */
    public function transactions(Request $request): View
    {
        $query = Reservation::with(['buyer', 'store', 'foodItem'])
            ->orderByDesc('created_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('verification_code', 'like', "%{$search}%")
                    ->orWhereHas('buyer', function ($b) use ($search) {
                        $b->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('store', function ($s) use ($search) {
                        $s->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $reservations = $query->paginate(15)->withQueryString();

        $summary = [
            'total' => Reservation::count(),
            'pending' => Reservation::where('status', 'pending')->count(),
            'completed' => Reservation::where('status', 'completed')->count(),
            'revenue' => Reservation::where('status', 'completed')->sum('total_price'),
        ];

        return view('admin.transactions', [
            'reservations' => $reservations,
            'summary' => $summary,
            'status' => $status,
            'search' => $search,
        ]);
    }
}
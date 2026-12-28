<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const CATEGORIES = [
        'fraud' => 'Indikasi Penipuan',
        'food_quality' => 'Kualitas Makanan / Tidak Layak',
        'no_show' => 'No-Show / Tidak Ambil COD',
        'code_issue' => 'Kendala Kode Ambil',
        'other' => 'Lainnya',
    ];

    /**
     * Halaman kirim & riwayat laporan untuk Pembeli & Penjual (/laporan).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $reports = DB::table('anomaly_reports as ar')
            ->leftJoin('users as reported', 'reported.id', '=', 'ar.reported_user_id')
            ->leftJoin('stores as s', 's.id', '=', 'ar.store_id')
            ->leftJoin('reservations as r', 'r.id', '=', 'ar.reservation_id')
            ->select([
                'ar.*',
                'reported.name as reported_name',
                's.name as store_name',
                'r.pickup_code',
            ])
            ->where('ar.reporter_id', $user->id)
            ->orderByDesc('ar.created_at')
            ->paginate(15)
            ->withQueryString();

        $reservations = $user->isSeller() && $user->store
            ? Reservation::with('buyer')->where('store_id', $user->store->id)->latest()->take(25)->get()
            : Reservation::with('store')->where('buyer_id', $user->id)->latest()->take(25)->get();

        $stores = Store::orderBy('name')->get(['id', 'name', 'user_id']);

        return view('reports.index', [
            'reports' => $reports,
            'categories' => self::CATEGORIES,
            'reservations' => $reservations,
            'stores' => $stores,
        ]);
    }

    /**
     * Halaman moderasi seluruh laporan anomali untuk Admin (/admin/laporan).
     */
    public function adminIndex(Request $request): View
    {
        $status = (string) $request->input('status', '');

        $query = DB::table('anomaly_reports as ar')
            ->leftJoin('users as reporter', 'reporter.id', '=', 'ar.reporter_id')
            ->leftJoin('users as reported', 'reported.id', '=', 'ar.reported_user_id')
            ->leftJoin('stores as s', 's.id', '=', 'ar.store_id')
            ->leftJoin('reservations as r', 'r.id', '=', 'ar.reservation_id')
            ->select([
                'ar.*',
                'reporter.name as reporter_name',
                'reporter.role as reporter_role',
                'reported.name as reported_name',
                'reported.is_banned as reported_is_banned',
                's.name as store_name',
                'r.pickup_code',
            ])
            ->orderByDesc('ar.created_at');

        if (in_array($status, ['open', 'reviewing', 'resolved', 'dismissed'], true)) {
            $query->where('ar.status', $status);
        } else {
            $status = '';
        }

        $reports = $query->paginate(15)->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'categories' => self::CATEGORIES,
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:fraud,food_quality,no_show,code_issue,other'],
            'reported_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'reservation_id' => ['nullable', 'integer', 'exists:reservations,id'],
            'description' => ['required', 'string', 'min:10', 'max:1500'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('reports', 'public');
        }

        $reportedUserId = $data['reported_user_id'] ?? null;
        $storeId = $data['store_id'] ?? null;

        if (! empty($data['reservation_id'])) {
            $res = Reservation::with('store')->find($data['reservation_id']);
            if ($res) {
                $storeId = $storeId ?: $res->store_id;
                if (! $reportedUserId) {
                    $reportedUserId = $request->user()->isSeller()
                        ? $res->buyer_id
                        : $res->store?->user_id;
                }
            }
        }

        DB::table('anomaly_reports')->insert([
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $reportedUserId,
            'store_id' => $storeId,
            'reservation_id' => $data['reservation_id'] ?? null,
            'category' => $data['category'],
            'description' => $data['description'],
            'evidence_path' => $evidencePath,
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Laporan anomali berhasil dikirim dan masuk antrean verifikasi Admin.');
    }

    public function updateStatus(Request $request, int $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,reviewing,resolved,dismissed'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = DB::table('anomaly_reports')
            ->where('id', $report)
            ->update([
                'status' => $data['status'],
                'admin_note' => $data['admin_note'] ?? null,
                'updated_at' => now(),
            ]);

        if (! $updated) {
            return back()->with('error', 'Laporan tidak ditemukan.');
        }

        return back()->with('success', 'Status laporan anomali berhasil diperbarui.');
    }
}
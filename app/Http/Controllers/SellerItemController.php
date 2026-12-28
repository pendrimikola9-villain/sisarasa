<?php

namespace App\Http\Controllers;

use App\Models\FoodItem;
use App\Models\Reservation;
use App\Services\DiscountService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SellerItemController extends Controller
{
    private const ALLOWED_DIET_TAGS = ['halal', 'vegetarian', 'vegan', 'pedas_ringan'];

    private const ALLOWED_ALLERGENS = ['kacang', 'susu', 'telur', 'gluten', 'seafood'];

    private const ALLOWED_FRESHNESS_CHECKS = ['packaging_ok', 'temp_ok', 'expiry_ok'];

    public function __construct(private DiscountService $discountService)
    {
    }

    /**
     * Daftar stok makanan milik toko penjual + modal tambah/edit stok.
     */
    public function index(Request $request): View
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun penjual belum terhubung dengan toko UMKM.');

        $this->discountService->syncAllActive();

        $items = FoodItem::where('store_id', $store->id)
            ->orderByDesc('created_at')
            ->get();

        return view('seller.items', [
            'store' => $store,
            'items' => $items,
        ]);
    }

    /**
     * Simpan stok surplus baru dari penjual (+ opsional foto jualan, tag diet/alergen, checklist kesegaran).
     */
    public function store(Request $request): RedirectResponse
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun penjual belum terhubung dengan toko UMKM.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'item_type' => ['required', 'in:daily,durable'],
            'original_price' => ['required', 'integer', 'min:0'],
            'floor_price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:1'],
            'weight_grams' => ['required', 'integer', 'min:1'],
            'expires_at' => ['required', 'date'],
            'is_mystery' => ['nullable', 'boolean'],
            'is_donation' => ['nullable', 'boolean'],
            'diet_tags' => ['nullable', 'array'],
            'diet_tags.*' => ['in:halal,vegetarian,vegan,pedas_ringan'],
            'allergens' => ['nullable', 'array'],
            'allergens.*' => ['in:kacang,susu,telur,gluten,seafood'],
            'freshness_checklist' => ['nullable', 'array'],
            'freshness_checklist.*' => ['in:packaging_ok,temp_ok,expiry_ok'],
        ], [
            'photo.image' => 'File harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $isDonation = $request->boolean('is_donation');
        $isMystery = $request->boolean('is_mystery');

        $originalPrice = $isDonation ? 0 : (int) $data['original_price'];
        $floorPrice = $isDonation ? 0 : min((int) $data['floor_price'], $originalPrice);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('food-items', 'public');
        }

        $dietTags = $this->normalizeAllowedList($data['diet_tags'] ?? [], self::ALLOWED_DIET_TAGS);
        $allergens = $this->normalizeAllowedList($data['allergens'] ?? [], self::ALLOWED_ALLERGENS);
        $checklist = $this->normalizeAllowedList($data['freshness_checklist'] ?? [], self::ALLOWED_FRESHNESS_CHECKS);
        $freshnessCheckedAt = count($checklist) === count(self::ALLOWED_FRESHNESS_CHECKS)
            ? Carbon::now(DiscountService::TIMEZONE)
            : null;

        $item = new FoodItem([
            'store_id' => $store->id,
            'name' => $data['name'],
            'description' => isset($data['description']) ? $data['description'] : null,
            'photo_path' => $photoPath,
            'item_type' => $data['item_type'],
            'original_price' => $originalPrice,
            'floor_price' => $floorPrice,
            'current_price' => $originalPrice,
            'stock' => (int) $data['stock'],
            'weight_grams' => (int) $data['weight_grams'],
            'expires_at' => Carbon::parse($data['expires_at'], DiscountService::TIMEZONE),
            'is_mystery' => $isMystery,
            'is_donation' => $isDonation,
            'diet_tags' => $dietTags ?: null,
            'allergens' => $allergens ?: null,
            'freshness_checklist' => $checklist ?: null,
            'freshness_checked_at' => $freshnessCheckedAt,
            'status' => 'available',
        ]);
        $item->save();

        $this->discountService->sync($item);

        return back()->with('success', "Stok \"{$item->name}\" berhasil ditambahkan ke katalog!");
    }

    /**
     * Edit stok & foto jualan milik toko penjual.
     */
    public function update(Request $request, FoodItem $item): RedirectResponse
    {
        $store = $request->user()->store;
        abort_if(! $store || $item->store_id !== $store->id, 403, 'Anda tidak berhak mengedit menu ini.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'item_type' => ['required', 'in:daily,durable'],
            'original_price' => ['required', 'integer', 'min:0'],
            'floor_price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_grams' => ['required', 'integer', 'min:1'],
            'expires_at' => ['required', 'date'],
            'is_mystery' => ['nullable', 'boolean'],
            'is_donation' => ['nullable', 'boolean'],
            'diet_tags' => ['nullable', 'array'],
            'diet_tags.*' => ['in:halal,vegetarian,vegan,pedas_ringan'],
            'allergens' => ['nullable', 'array'],
            'allergens.*' => ['in:kacang,susu,telur,gluten,seafood'],
            'freshness_checklist' => ['nullable', 'array'],
            'freshness_checklist.*' => ['in:packaging_ok,temp_ok,expiry_ok'],
        ], [
            'photo.image' => 'File harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $isDonation = $request->boolean('is_donation');
        $isMystery = $request->boolean('is_mystery');

        $originalPrice = $isDonation ? 0 : (int) $data['original_price'];
        $floorPrice = $isDonation ? 0 : min((int) $data['floor_price'], $originalPrice);
        $stock = (int) $data['stock'];
        $expiresAt = Carbon::parse($data['expires_at'], DiscountService::TIMEZONE);

        $photoPath = $item->photo_path;

        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('public')->delete($photoPath);
            $photoPath = null;
        }

        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('food-items', 'public');
        }

        $status = $item->status;
        if ($stock <= 0) {
            $status = 'sold_out';
        } elseif ($expiresAt->isPast()) {
            $status = 'expired';
        } else {
            $status = 'available';
        }

        $updatePayload = [
            'name' => $data['name'],
            'description' => isset($data['description']) ? $data['description'] : null,
            'photo_path' => $photoPath,
            'item_type' => $data['item_type'],
            'original_price' => $originalPrice,
            'floor_price' => $floorPrice,
            'current_price' => $isDonation ? 0 : min(max((int) $item->current_price, $floorPrice), $originalPrice),
            'stock' => $stock,
            'weight_grams' => (int) $data['weight_grams'],
            'expires_at' => $expiresAt,
            'is_mystery' => $isMystery,
            'is_donation' => $isDonation,
            'status' => $status,
        ];

        if ($request->has('diet_tags')) {
            $dietTags = $this->normalizeAllowedList($data['diet_tags'] ?? [], self::ALLOWED_DIET_TAGS);
            $updatePayload['diet_tags'] = $dietTags ?: null;
        }

        if ($request->has('allergens')) {
            $allergens = $this->normalizeAllowedList($data['allergens'] ?? [], self::ALLOWED_ALLERGENS);
            $updatePayload['allergens'] = $allergens ?: null;
        }

        if ($request->has('freshness_checklist')) {
            $checklist = $this->normalizeAllowedList($data['freshness_checklist'] ?? [], self::ALLOWED_FRESHNESS_CHECKS);
            $updatePayload['freshness_checklist'] = $checklist ?: null;
            $updatePayload['freshness_checked_at'] = count($checklist) === count(self::ALLOWED_FRESHNESS_CHECKS)
                ? Carbon::now(DiscountService::TIMEZONE)
                : null;
        }

        $item->update($updatePayload);

        if ($status === 'available') {
            $this->discountService->sync($item);
        }

        return back()->with('success', "Menu \"{$item->name}\" berhasil diperbarui!");
    }

    /**
     * Hapus menu stok milik toko penjual.
     */
    public function destroy(Request $request, FoodItem $item): RedirectResponse
    {
        $store = $request->user()->store;
        abort_if(! $store || $item->store_id !== $store->id, 403, 'Anda tidak berhak menghapus menu ini.');

        if ($item->photo_path) {
            Storage::disk('public')->delete($item->photo_path);
        }

        $name = $item->name;
        $item->delete();

        return back()->with('success', "Menu \"{$name}\" berhasil dihapus.");
    }

    /**
     * Halaman riwayat penjualan + form validasi kode ambil SR-XXXX.
     */
    public function sales(Request $request): View
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun penjual belum terhubung dengan toko UMKM.');

        $reservations = Reservation::with(['foodItem', 'buyer'])
            ->where('store_id', $store->id)
            ->latest()
            ->get();

        $totalRevenue = $reservations->where('status', 'completed')->sum('total_price');
        $pendingCount = $reservations->where('status', 'pending')->count();
        $byocPendingCount = $reservations->where('status', 'pending')->where('is_byoc', true)->count();
        $byocCompletedPortions = (int) $reservations->where('status', 'completed')->where('is_byoc', true)->sum('quantity');

        return view('seller.sales', [
            'store' => $store,
            'reservations' => $reservations,
            'totalRevenue' => $totalRevenue,
            'pendingCount' => $pendingCount,
            'byocPendingCount' => $byocPendingCount,
            'byocCompletedPortions' => $byocCompletedPortions,
        ]);
    }

    /**
     * Validasi kode ambil SR-XXXX menjadi transaksi selesai (omzet tercatat).
     */
    public function verifyCode(Request $request): RedirectResponse
    {
        $store = $request->user()->store;
        abort_if(! $store, 403);

        $data = $request->validate([
            'pickup_code' => ['required', 'string', 'max:20'],
        ]);

        $code = strtoupper(trim($data['pickup_code']));

        $reservation = Reservation::where('store_id', $store->id)
            ->where('pickup_code', $code)
            ->first();

        if (! $reservation) {
            return back()->with('error', "Kode {$code} tidak ditemukan di toko Anda.");
        }

        if ($reservation->status === 'completed') {
            return back()->with('error', "Kode {$code} sudah pernah diverifikasi sebelumnya.");
        }

        if ($reservation->status === 'cancelled') {
            return back()->with('error', "Kode {$code} sudah dibatalkan oleh pembeli.");
        }

        if ($reservation->status === 'expired') {
            return back()->with('error', "Kode {$code} sudah kedaluwarsa.");
        }

        $reservation->update([
            'status' => 'completed',
            'picked_up_at' => Carbon::now(DiscountService::TIMEZONE),
        ]);

        $byocNote = $reservation->is_byoc
            ? ' (Mode BYOC — pembeli bawa wadah sendiri, tanpa plastik/kemasan sekali pakai.)'
            : '';

        return back()->with('success', "Kode {$code} berhasil diverifikasi!{$byocNote} Transaksi selesai & omzet tercatat.");
    }

    /**
     * @param  array<int, mixed>  $values
     * @param  array<int, string>  $allowed
     * @return array<int, string>
     */
    private function normalizeAllowedList(array $values, array $allowed): array
    {
        $filtered = array_values(array_intersect(
            array_map(static fn ($v) => is_string($v) ? trim($v) : '', $values),
            $allowed
        ));

        return array_values(array_unique($filtered));
    }
}
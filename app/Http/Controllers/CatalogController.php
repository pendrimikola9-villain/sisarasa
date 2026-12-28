<?php

namespace App\Http\Controllers;

use App\Models\FoodItem;
use App\Models\Reservation;
use App\Models\User;
use App\Services\DiscountService;
use App\Services\NoShowShieldService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const DIET_LABELS = [
        'halal' => 'Halal',
        'vegetarian' => 'Vegetarian',
        'vegan' => 'Vegan',
        'pedas_ringan' => 'Pedas Ringan',
    ];

    private const ALLERGEN_LABELS = [
        'kacang' => 'Kacang',
        'susu' => 'Susu',
        'telur' => 'Telur',
        'gluten' => 'Gluten',
        'seafood' => 'Seafood',
    ];

    private const BUDGET_PRESETS = [10000, 15000, 25000, 35000];

    private const KEYWORD_STOP_WORDS = [
        'dan', 'yang', 'untuk', 'dengan', 'dari', 'isi', 'paket', 'porsi',
        'mini', 'plus', 'kotak', 'kejutan', 'promo', 'hemat', 'surplus',
        'spesial', 'special', 'menu', 'box', 'pack', 'pcs', 'gr', 'gram',
    ];

    public function __construct(
        private DiscountService $discountService,
        private NoShowShieldService $noShowShieldService,
    ) {
    }

    /**
     * Halaman Katalog Surplus & Paket Misteri (Publik + Pembeli) + #19 No-Show Shield + #20 Mode Tanggal Tua.
     */
    public function index(Request $request): View
    {
        $this->discountService->syncAllActive();
        $now = Carbon::now(DiscountService::TIMEZONE);

        $query = FoodItem::with([
                'store' => fn ($q) => $q->withAvg('reviews', 'rating')->withCount('reviews'),
            ])
            ->where('status', 'available')
            ->where('stock', '>', 0)
            ->whereHas('store', fn ($q) => $q->where('is_active', true));

        // Pencarian nama menu atau nama toko
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('store', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        // Filter kategori
        $filter = $request->query('filter', 'all');
        match ($filter) {
            'mystery' => $query->where('is_mystery', true),
            'donation' => $query->where('is_donation', true),
            'daily' => $query->where('item_type', 'daily')->where('is_donation', false)->where('is_mystery', false),
            'durable' => $query->where('item_type', 'durable'),
            default => null,
        };

        // #14: Filter Tag Diet (wajib mengandung tag)
        $diet = (string) $request->query('diet', '');
        if (array_key_exists($diet, self::DIET_LABELS)) {
            $query->whereJsonContains('diet_tags', $diet);
        } else {
            $diet = '';
        }

        // #14: Filter Alergen Aktif (sembunyikan menu yang mengandung alergen dipilih)
        $allergen = (string) $request->query('allergen', '');
        if (array_key_exists($allergen, self::ALLERGEN_LABELS)) {
            $query->where(function ($q) use ($allergen) {
                $q->whereNull('allergens')
                  ->orWhereJsonDoesntContain('allergens', $allergen);
            });
        } else {
            $allergen = '';
        }

        // #20: Mode Tanggal Tua (Budget Cap)
        $rawBudget = $request->query('budget', '');
        $budget = null;
        if ($rawBudget !== '' && is_numeric($rawBudget)) {
            $parsed = (int) $rawBudget;
            if ($parsed >= 1000 && $parsed <= 500000) {
                $budget = $parsed;
            }
        }

        $allMatching = $query->orderBy('expires_at')->get()->map(function (FoodItem $item) use ($now) {
            $item->discount_percent = $this->discountService->effectiveDiscountPercent($item, $now);
            $item->urgency = $this->discountService->urgencyLevel($item, $now);
            $item->remaining_seconds = $this->discountService->remainingSeconds($item, $now);
            return $item;
        });

        $combos = [];
        if ($budget !== null) {
            $combos = $this->buildBudgetCombos($allMatching, $budget);
            $items = $allMatching->filter(fn (FoodItem $item) => (int) $item->current_price <= $budget)->values();
        } else {
            $items = $allMatching->values();
        }

        $buyerShield = $request->user()?->isBuyer()
            ? $this->noShowShieldService->forBuyer((int) $request->user()->id)
            : null;

        return view('catalog.index', [
            'items' => $items,
            'filter' => $filter,
            'search' => $search,
            'diet' => $diet,
            'allergen' => $allergen,
            'budget' => $budget,
            'budgetPresets' => self::BUDGET_PRESETS,
            'combos' => $combos,
            'buyerShield' => $buyerShield,
        ]);
    }

    /**
     * #19 + #20 + #21 + #23: Klaim paket kombo Mode Tanggal Tua (No-Show Shield + BYOC + Rekomendasi Gagal).
     */
    public function claimCombo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_ids' => ['required', 'array', 'min:1', 'max:4'],
            'item_ids.*' => ['integer', 'distinct', 'exists:food_items,id'],
            'budget_cap' => ['nullable', 'integer', 'min:1000', 'max:500000'],
            'is_byoc' => ['nullable', 'boolean'],
        ]);

        $isByoc = $request->boolean('is_byoc');
        $now = Carbon::now(DiscountService::TIMEZONE);
        $codes = [];
        $shouldRecommend = false;
        $failedItem = null;
        $failedReason = null;
        $failedMaxPrice = null;

        try {
            DB::transaction(function () use (
                $data,
                $request,
                $now,
                $isByoc,
                &$codes,
                &$shouldRecommend,
                &$failedItem,
                &$failedReason,
                &$failedMaxPrice
            ) {
                $buyerId = (int) $request->user()->id;

                // Kunci baris pembeli agar validasi No-Show Shield bebas race condition
                User::where('id', $buyerId)->lockForUpdate()->first();
                $shield = $this->noShowShieldService->forBuyer($buyerId);

                if (! $shield['can_claim_combo']) {
                    throw new \RuntimeException(
                        "Klaim Kombo sementara dikunci untuk status {$shield['badge']} ({$shield['score']}/100). "
                        . 'Selesaikan transaksi satuan tepat waktu hingga skor kembali ≥ 80.'
                    );
                }

                if ($shield['max_active_claims'] !== null && $shield['active_count'] >= $shield['max_active_claims']) {
                    throw new \RuntimeException(
                        "Batas klaim aktif untuk status {$shield['badge']} ({$shield['score']}/100) sudah penuh "
                        . "({$shield['active_count']}/{$shield['max_active_claims']}). Selesaikan pengambilan klaim aktif terlebih dahulu."
                    );
                }

                $totalPrice = 0;

                foreach ($data['item_ids'] as $itemId) {
                    $locked = FoodItem::with('store')->where('id', $itemId)->lockForUpdate()->firstOrFail();
                    $this->discountService->sync($locked, $now);

                    if ($locked->status !== 'available' || $this->discountService->isExpired($locked, $now)) {
                        $shouldRecommend = true;
                        $failedItem = $locked;
                        $failedReason = 'expired_or_unavailable';
                        $failedMaxPrice = ! empty($data['budget_cap']) ? (int) $data['budget_cap'] : null;
                        throw new \RuntimeException("Menu {$this->displayTitle($locked)} sudah tidak tersedia.");
                    }

                    if ($locked->stock < 1) {
                        $shouldRecommend = true;
                        $failedItem = $locked;
                        $failedReason = 'out_of_stock';
                        $failedMaxPrice = ! empty($data['budget_cap']) ? (int) $data['budget_cap'] : null;
                        throw new \RuntimeException("Stok {$this->displayTitle($locked)} sudah habis.");
                    }

                    $unitPrice = $this->discountService->calculatePrice($locked, $now);
                    $totalPrice += $unitPrice;

                    if (! empty($data['budget_cap']) && $totalPrice > (int) $data['budget_cap']) {
                        $shouldRecommend = true;
                        $failedItem = $locked;
                        $failedReason = 'over_budget';
                        $failedMaxPrice = (int) $data['budget_cap'];
                        throw new \RuntimeException('Total kombo melebihi batas budget Tanggal Tua yang dipilih.');
                    }

                    $locked->stock -= 1;
                    if ($locked->stock <= 0) {
                        $locked->status = 'sold_out';
                    }
                    $locked->save();

                    $res = Reservation::create([
                        'food_item_id' => $locked->id,
                        'buyer_id' => $buyerId,
                        'store_id' => $locked->store_id,
                        'pickup_code' => $this->generateUniquePickupCode(),
                        'quantity' => 1,
                        'unit_price' => $unitPrice,
                        'total_price' => $unitPrice,
                        'original_total_price' => $locked->original_price,
                        'saved_weight_grams' => $locked->weight_grams,
                        'status' => 'pending',
                        'expires_at' => $locked->expires_at,
                        'notes' => 'Paket Kombo Mode Tanggal Tua',
                        'is_byoc' => $isByoc,
                    ]);

                    $codes[] = $res->pickup_code;
                }
            });
        } catch (\RuntimeException $e) {
            $redirect = back()->with('error', $e->getMessage());

            if ($shouldRecommend && $failedItem instanceof FoodItem) {
                $alternatives = $this->findSimilarItems(
                    $failedItem,
                    collect($data['item_ids'])->map(fn ($id) => (int) $id),
                    $now,
                    3,
                    $failedMaxPrice,
                );

                if (! empty($alternatives)) {
                    $redirect = $redirect
                        ->with('claim_alternatives', $alternatives)
                        ->with('claim_failed_title', $this->displayTitle($failedItem))
                        ->with('claim_failed_reason', $failedReason);
                }
            }

            return $redirect;
        }

        $byocNote = $isByoc ? ' (Mode BYOC aktif — bawa wadah sendiri saat ambil!)' : '';

        return redirect()->route('dashboard')
            ->with('success', 'Paket kombo berhasil diklaim! Kode ambil: ' . implode(', ', $codes) . $byocNote);
    }

    /**
     * #19 + #21 + #23: Klaim makanan & generate kode ambil unik SR-XXXX (No-Show Shield + BYOC + Rekomendasi Gagal).
     */
    public function claim(Request $request, FoodItem $item): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_byoc' => ['nullable', 'boolean'],
        ]);

        $qty = (int) $data['quantity'];
        $isByoc = $request->boolean('is_byoc');
        $now = Carbon::now(DiscountService::TIMEZONE);
        $shouldRecommend = false;
        $failedItem = null;
        $failedReason = null;

        try {
            $reservation = DB::transaction(function () use (
                $item,
                $qty,
                $data,
                $isByoc,
                $request,
                $now,
                &$shouldRecommend,
                &$failedItem,
                &$failedReason
            ) {
                $buyerId = (int) $request->user()->id;

                // Kunci baris pembeli agar batas klaim aktif No-Show Shield bebas race condition
                User::where('id', $buyerId)->lockForUpdate()->first();
                $shield = $this->noShowShieldService->forBuyer($buyerId);

                if ($shield['max_active_claims'] !== null && $shield['active_count'] >= $shield['max_active_claims']) {
                    throw new \RuntimeException(
                        "Batas klaim aktif untuk status {$shield['badge']} ({$shield['score']}/100) sudah penuh "
                        . "({$shield['active_count']}/{$shield['max_active_claims']}). Selesaikan pengambilan klaim aktif terlebih dahulu."
                    );
                }

                if ($shield['max_qty_per_claim'] !== null && $qty > $shield['max_qty_per_claim']) {
                    throw new \RuntimeException(
                        "Status akun {$shield['badge']} ({$shield['score']}/100) sementara dibatasi maksimal "
                        . "{$shield['max_qty_per_claim']} porsi per klaim. Selesaikan transaksi tepat waktu untuk menaikkan skor."
                    );
                }

                $locked = FoodItem::with('store')->where('id', $item->id)->lockForUpdate()->firstOrFail();

                $this->discountService->sync($locked, $now);

                if ($locked->status !== 'available' || $this->discountService->isExpired($locked, $now)) {
                    $shouldRecommend = true;
                    $failedItem = $locked;
                    $failedReason = 'expired_or_unavailable';
                    throw new \RuntimeException('Maaf, menu ini sudah melewati batas aman konsumsi atau tidak tersedia.');
                }

                if ($locked->stock < $qty) {
                    $shouldRecommend = true;
                    $failedItem = $locked;
                    $failedReason = $locked->stock > 0 ? 'insufficient_stock' : 'out_of_stock';
                    throw new \RuntimeException("Stok tidak cukup. Sisa stok saat ini: {$locked->stock} porsi.");
                }

                $unitPrice = $this->discountService->calculatePrice($locked, $now);

                $locked->stock -= $qty;
                if ($locked->stock <= 0) {
                    $locked->status = 'sold_out';
                }
                $locked->save();

                return Reservation::create([
                    'food_item_id' => $locked->id,
                    'buyer_id' => $buyerId,
                    'store_id' => $locked->store_id,
                    'pickup_code' => $this->generateUniquePickupCode(),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $unitPrice * $qty,
                    'original_total_price' => $locked->original_price * $qty,
                    'saved_weight_grams' => $locked->weight_grams * $qty,
                    'status' => 'pending',
                    'expires_at' => $locked->expires_at,
                    'notes' => $data['notes'] ?? null,
                    'is_byoc' => $isByoc,
                ]);
            });
        } catch (\RuntimeException $e) {
            $redirect = back()->with('error', $e->getMessage());

            if ($shouldRecommend && $failedItem instanceof FoodItem) {
                $alternatives = $this->findSimilarItems(
                    $failedItem,
                    collect([(int) $failedItem->id]),
                    $now,
                    3,
                );

                if (! empty($alternatives)) {
                    $redirect = $redirect
                        ->with('claim_alternatives', $alternatives)
                        ->with('claim_failed_title', $this->displayTitle($failedItem))
                        ->with('claim_failed_reason', $failedReason);
                }
            }

            return $redirect;
        }

        $byocNote = $isByoc ? ' (Mode BYOC: jangan lupa bawa wadah sendiri ya!)' : '';

        return redirect()->route('dashboard')
            ->with('success', "Berhasil diklaim! Tunjukkan kode ambil {$reservation->pickup_code} kepada penjual sebelum batas waktu.{$byocNote}");
    }

    /**
     * #18: Tombol Panik — Batalkan klaim pending dalam batas 5 menit & kembalikan stok.
     */
    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $user = $request->user();
        $now = Carbon::now(DiscountService::TIMEZONE);

        try {
            DB::transaction(function () use ($reservation, $user, $now) {
                $lockedRes = Reservation::where('id', $reservation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $lockedRes->buyer_id !== (int) $user->id) {
                    throw new \RuntimeException('Kamu tidak berhak membatalkan klaim ini.');
                }

                if ($lockedRes->status !== 'pending') {
                    throw new \RuntimeException('Klaim ini sudah tidak bisa dibatalkan.');
                }

                $createdAt = Carbon::parse($lockedRes->created_at)->setTimezone(DiscountService::TIMEZONE);
                if ($createdAt->diffInSeconds($now, false) > 300) {
                    throw new \RuntimeException('Batas waktu Tombol Panik (5 menit) sudah lewat.');
                }

                $lockedRes->status = 'cancelled';
                $lockedRes->save();

                if ($lockedRes->food_item_id) {
                    $lockedItem = FoodItem::where('id', $lockedRes->food_item_id)
                        ->lockForUpdate()
                        ->first();

                    if ($lockedItem) {
                        $lockedItem->stock += (int) $lockedRes->quantity;
                        if ($lockedItem->status === 'sold_out' && ! $this->discountService->isExpired($lockedItem, $now)) {
                            $lockedItem->status = 'available';
                        }
                        $lockedItem->save();
                    }
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Klaim {$reservation->pickup_code} dibatalkan dan stok sudah dikembalikan.");
    }

    /**
     * #23: Cari hingga 3 menu serupa yang masih tersedia untuk menggantikan klaim gagal.
     *
     * @return array<int, array<string, mixed>>
     */
    private function findSimilarItems(
        FoodItem $reference,
        Collection $excludeIds,
        Carbon $now,
        int $limit = 3,
        ?int $maxPrice = null,
    ): array {
        $nowAppTz = $now->copy()->setTimezone((string) config('app.timezone', 'UTC'));

        $candidates = FoodItem::with([
                'store' => fn ($q) => $q->withAvg('reviews', 'rating')->withCount('reviews'),
            ])
            ->where('status', 'available')
            ->where('stock', '>', 0)
            ->where('expires_at', '>', $nowAppTz)
            ->whereNotIn('id', $excludeIds->filter()->values()->all())
            ->whereHas('store', fn ($q) => $q->where('is_active', true))
            ->get();

        if ($candidates->isEmpty()) {
            return [];
        }

        $refDiet = is_array($reference->diet_tags) ? $reference->diet_tags : [];
        $refAllergens = is_array($reference->allergens) ? $reference->allergens : [];
        $refKeywords = $reference->is_mystery ? [] : $this->extractKeywords((string) $reference->name);
        $refPrice = $reference->is_donation
            ? 0
            : (int) ($reference->current_price ?? $reference->original_price);

        $scored = $candidates
            ->map(function (FoodItem $candidate) use ($reference, $refDiet, $refAllergens, $refKeywords, $refPrice, $now, $maxPrice) {
                $price = $candidate->is_donation
                    ? 0
                    : (int) $this->discountService->calculatePrice($candidate, $now);

                if ($maxPrice !== null && $price > $maxPrice) {
                    return null;
                }

                $score = 0;
                $reasons = [];

                // Kecocokan mode & jenis
                if ($reference->is_donation && $candidate->is_donation) {
                    $score += 25;
                    $reasons[] = 'Sama-sama donasi';
                } elseif ($reference->is_mystery && $candidate->is_mystery) {
                    $score += 20;
                    $reasons[] = 'Paket misteri';
                }

                if ($candidate->item_type === $reference->item_type) {
                    $score += 20;
                }

                // Kecocokan nama (dilewati untuk paket misteri agar isi tidak bocor)
                if (! $reference->is_mystery && ! $candidate->is_mystery && ! empty($refKeywords)) {
                    $candKeywords = $this->extractKeywords((string) $candidate->name);
                    $overlap = array_intersect($refKeywords, $candKeywords);
                    if (! empty($overlap)) {
                        $score += min(36, count($overlap) * 12);
                        $reasons[] = 'Menu serupa';
                    }
                }

                // Kecocokan harga
                $priceDiff = abs($price - $refPrice);
                if (! $reference->is_donation && ! $candidate->is_donation && $refPrice > 0) {
                    if ($priceDiff <= 5000) {
                        $score += 25;
                        $reasons[] = 'Harga mirip';
                    } elseif ($priceDiff <= 10000) {
                        $score += 15;
                        $reasons[] = 'Harga dekat';
                    } elseif ($priceDiff <= 20000) {
                        $score += 5;
                    }
                }

                // Toko sama memudahkan COD sekali jalan
                if ((int) $candidate->store_id === (int) $reference->store_id) {
                    $score += 15;
                    $reasons[] = 'Toko sama';
                }

                // Irisan diet & keamanan alergen
                $candDiet = is_array($candidate->diet_tags) ? $candidate->diet_tags : [];
                $sharedDiet = array_intersect($refDiet, $candDiet);
                if (! empty($sharedDiet)) {
                    $score += count($sharedDiet) * 10;
                    $reasons[] = 'Diet cocok';
                }

                $candAllergens = is_array($candidate->allergens) ? $candidate->allergens : [];
                if (empty(array_diff($candAllergens, $refAllergens))) {
                    $score += 5;
                }

                if (empty($reasons)) {
                    $reasons[] = $candidate->item_type === 'durable' ? 'Tahan lama' : 'Surplus tersedia';
                }

                $expiresAt = Carbon::parse($candidate->expires_at);

                return [
                    'score' => $score,
                    'price_diff' => $priceDiff,
                    'expires_ts' => $expiresAt->getTimestamp(),
                    'payload' => $this->buildAlternativePayload(
                        $candidate,
                        $price,
                        implode(' • ', array_slice(array_unique($reasons), 0, 2)),
                    ),
                ];
            })
            ->filter()
            ->sort(function ($a, $b) {
                if ($a['score'] !== $b['score']) {
                    return $b['score'] <=> $a['score'];
                }
                if ($a['price_diff'] !== $b['price_diff']) {
                    return $a['price_diff'] <=> $b['price_diff'];
                }
                return $a['expires_ts'] <=> $b['expires_ts'];
            })
            ->take($limit)
            ->pluck('payload')
            ->values()
            ->all();

        return $scored;
    }

    /**
     * Format data alternatif agar cocok dengan modal Detail & Klaim di catalog/index.blade.php.
     *
     * @return array<string, mixed>
     */
    private function buildAlternativePayload(
        FoodItem $item,
        int $unitPrice,
        string $reason,
    ): array {
        $store = $item->store;
        $expiresAt = Carbon::parse($item->expires_at)->setTimezone(DiscountService::TIMEZONE);
        $freshnessWita = $item->freshness_checked_at
            ? Carbon::parse($item->freshness_checked_at)->setTimezone(DiscountService::TIMEZONE)->format('H:i') . ' WITA'
            : null;

        $originalPrice = (int) $item->original_price;
        $discountPercent = (! $item->is_donation && $originalPrice > 0 && $unitPrice < $originalPrice)
            ? (int) round((($originalPrice - $unitPrice) / $originalPrice) * 100)
            : 0;

        $badgeText = match (true) {
            $item->is_mystery => 'Misteri',
            $item->is_donation => 'Donasi',
            $item->item_type === 'durable' => 'Tahan Lama',
            default => 'Harian',
        };

        $description = $item->is_mystery
            ? 'Twist Paket Misteri: isi asli dirahasiakan hingga kamu mengklaim. Estimasi berat ±' . (int) $item->weight_grams . 'g dari stok surplus toko; nama menu asli akan terbuka otomatis di Riwayat Klaim.'
            : ($item->description ?: 'Menu surplus layak konsumsi dari toko mitra SisaRasa.');

        $dietList = array_map(fn ($t) => self::DIET_LABELS[$t] ?? $t, is_array($item->diet_tags) ? $item->diet_tags : []);
        $allergenList = array_map(fn ($a) => self::ALLERGEN_LABELS[$a] ?? $a, is_array($item->allergens) ? $item->allergens : []);

        $avgRating = $store?->reviews_avg_rating;
        $reviewCount = $store?->reviews_count ?? 0;

        return [
            'id' => $item->id,
            'title' => $this->displayTitle($item),
            'store_name' => $store?->name ?? 'Toko Mitra',
            'store_address' => $store?->address ?? '-',
            'reviews_url' => route('reviews.index', ['store_id' => $store?->id]),
            'rating_avg' => $avgRating ? number_format((float) $avgRating, 1) : null,
            'rating_count' => (int) $reviewCount,
            'badge' => $badgeText,
            'is_mystery' => (bool) $item->is_mystery,
            'is_donation' => (bool) $item->is_donation,
            'item_type' => $item->item_type,
            'item_type_label' => $item->item_type === 'durable' ? 'Tahan Lama' : 'Surplus Harian',
            'description' => $description,
            'stock' => (int) $item->stock,
            'weight_grams' => (int) $item->weight_grams,
            'discount_percent' => $discountPercent,
            'original_price' => $originalPrice,
            'floor_price' => (int) $item->floor_price,
            'current_price' => $unitPrice,
            'price_label' => $item->is_donation ? 'GRATIS' : 'Rp' . number_format($unitPrice, 0, ',', '.'),
            'original_price_label' => 'Rp' . number_format($originalPrice, 0, ',', '.'),
            'expires_iso' => $expiresAt->toIso8601String(),
            'expires_wita' => $expiresAt->format('d M Y, H:i'),
            'freshness_wita' => $freshnessWita,
            'diet_list' => $dietList,
            'allergen_list' => $allergenList,
            'photo_url' => (! $item->is_mystery && ! empty($item->photo_path)) ? asset('storage/' . $item->photo_path) : null,
            'claim_url' => route('catalog.claim', $item),
            'reason' => $reason,
        ];
    }

    private function displayTitle(FoodItem $item): string
    {
        return $item->is_mystery
            ? 'Kotak Kejutan ' . ($item->store?->name ?? 'Toko')
            : (string) $item->name;
    }

    /**
     * @return array<int, string>
     */
    private function extractKeywords(string $text): array
    {
        $normalized = mb_strtolower($text);
        $tokens = preg_split('/[^a-z0-9]+/u', $normalized) ?: [];

        return array_values(array_unique(array_filter(
            $tokens,
            fn ($word) => mb_strlen($word) >= 3 && ! in_array($word, self::KEYWORD_STOP_WORDS, true),
        )));
    }

    /**
     * Racik maksimal 3 paket kombo hemat yang muat di dalam budget cap.
     */
    private function buildBudgetCombos($items, int $budget): array
    {
        $candidates = $items
            ->filter(fn (FoodItem $i) => (int) $i->current_price <= $budget)
            ->sortByDesc(fn (FoodItem $i) => (int) $i->original_price - (int) $i->current_price)
            ->take(12)
            ->values();

        if ($candidates->isEmpty()) {
            return [];
        }

        $combos = [];
        $usedSignatures = [];

        // Kombo 1: 2-3 item lintas toko/menu dengan penghematan terbesar
        $picked = [];
        $sumPrice = 0;
        $sumOriginal = 0;
        $sumWeight = 0;

        foreach ($candidates as $item) {
            $price = (int) $item->current_price;
            if (count($picked) < 3 && ($sumPrice + $price) <= $budget) {
                $picked[] = $item;
                $sumPrice += $price;
                $sumOriginal += (int) $item->original_price;
                $sumWeight += (int) $item->weight_grams;
            }
        }

        if (! empty($picked)) {
            $sig = collect($picked)->pluck('id')->implode('-');
            $usedSignatures[$sig] = true;
            $combos[] = [
                'label' => 'Kombo Maksimal Hemat',
                'items' => $picked,
                'ids' => collect($picked)->pluck('id')->all(),
                'total_price' => $sumPrice,
                'original_total' => $sumOriginal,
                'savings' => max(0, $sumOriginal - $sumPrice),
                'total_weight' => $sumWeight,
            ];
        }

        // Kombo 2: Fokus 1 toko (memudahkan COD sekali jalan)
        $byStore = $candidates->groupBy('store_id');
        foreach ($byStore as $storeItems) {
            $sPicked = [];
            $sPrice = 0;
            $sOriginal = 0;
            $sWeight = 0;

            foreach ($storeItems as $item) {
                $price = (int) $item->current_price;
                if (count($sPicked) < 3 && ($sPrice + $price) <= $budget) {
                    $sPicked[] = $item;
                    $sPrice += $price;
                    $sOriginal += (int) $item->original_price;
                    $sWeight += (int) $item->weight_grams;
                }
            }

            if (count($sPicked) >= 2) {
                $sig = collect($sPicked)->pluck('id')->implode('-');
                if (! isset($usedSignatures[$sig])) {
                    $usedSignatures[$sig] = true;
                    $combos[] = [
                        'label' => 'Kombo 1 Toko (COD Praktis)',
                        'items' => $sPicked,
                        'ids' => collect($sPicked)->pluck('id')->all(),
                        'total_price' => $sPrice,
                        'original_total' => $sOriginal,
                        'savings' => max(0, $sOriginal - $sPrice),
                        'total_weight' => $sWeight,
                    ];
                    break;
                }
            }
        }

        // Kombo 3: Porsi terberat / paling mengenyangkan
        $heaviest = $candidates->sortByDesc('weight_grams')->take(2)->values();
        if ($heaviest->sum('current_price') <= $budget && $heaviest->isNotEmpty()) {
            $sig = $heaviest->pluck('id')->implode('-');
            if (! isset($usedSignatures[$sig])) {
                $sumPrice = (int) $heaviest->sum('current_price');
                $sumOriginal = (int) $heaviest->sum('original_price');
                $combos[] = [
                    'label' => 'Kombo Kenyang Maksimal',
                    'items' => $heaviest->all(),
                    'ids' => $heaviest->pluck('id')->all(),
                    'total_price' => $sumPrice,
                    'original_total' => $sumOriginal,
                    'savings' => max(0, $sumOriginal - $sumPrice),
                    'total_weight' => (int) $heaviest->sum('weight_grams'),
                ];
            }
        }

        return array_slice($combos, 0, 3);
    }

    private function generateUniquePickupCode(): string
    {
        do {
            $code = 'SR-' . random_int(1000, 9999);
        } while (Reservation::where('pickup_code', $code)->exists());

        return $code;
    }
}
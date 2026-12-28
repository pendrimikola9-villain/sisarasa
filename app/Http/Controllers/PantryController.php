<?php

namespace App\Http\Controllers;

use App\Models\FoodItem;
use App\Models\PantryItem;
use App\Services\DiscountService;
use App\Services\GeminiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PantryController extends Controller
{
    /**
     * Halaman Smart Pantry (/pantry) khusus Pembeli.
     */
    public function index(DiscountService $discountService): View
    {
        $discountService->syncAllActive();
        $now = Carbon::now(DiscountService::TIMEZONE);

        $items = PantryItem::where('user_id', auth()->id())
            ->orderByRaw("FIELD(status, 'stored', 'used', 'discarded')")
            ->orderBy('expires_at')
            ->get();

        $storedItems = $items->where('status', 'stored');

        $summary = [
            'stored' => $storedItems->count(),
            'urgent' => $storedItems
                ->filter(fn ($item) => $item->expires_at->isPast() || $item->expires_at->diffInDays(now()) <= 2)
                ->count(),
            'used' => $items->where('status', 'used')->count(),
        ];

        // 1. Ekstrak kata kunci dari bahan yang masih tersimpan (stored)
        $stopwords = ['dan', 'atau', 'yang', 'dari', 'untuk', 'dengan', 'lainnya', 'makanan', 'berat', 'pauk', 'putih', 'merah'];

        $keywords = $storedItems
            ->flatMap(function (PantryItem $pantryItem) {
                $raw = mb_strtolower($pantryItem->name . ' ' . ($pantryItem->category ?? ''));
                return preg_split('/[^a-z0-9]+/i', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            })
            ->map(fn ($word) => trim($word))
            ->filter(fn ($word) => strlen($word) >= 3 && ! in_array($word, $stopwords, true))
            ->unique()
            ->take(8)
            ->values();

        // 2. Query dasar menu aktif di katalog
        $baseQuery = FoodItem::with('store')
            ->where('status', 'available')
            ->where('stock', '>', 0)
            ->whereHas('store', fn ($q) => $q->where('is_active', true));

        $recommendedItems = collect();
        $recommendationMode = 'fallback';

        // 3. Cari yang cocok dengan kata kunci (kecualikan Paket Misteri agar namanya tidak bocor)
        if ($keywords->isNotEmpty()) {
            $matched = (clone $baseQuery)
                ->where('is_mystery', false)
                ->where(function ($q) use ($keywords) {
                    foreach ($keywords as $word) {
                        $q->orWhere('name', 'like', "%{$word}%")
                            ->orWhere('description', 'like', "%{$word}%");
                    }
                })
                ->orderBy('expires_at')
                ->limit(3)
                ->get();

            if ($matched->isNotEmpty()) {
                $recommendedItems = $matched;
                $recommendationMode = 'matched';
            }
        }

        // 4. Fallback: tampilkan 3 menu aktif paling segera berakhir
        if ($recommendedItems->isEmpty()) {
            $recommendedItems = (clone $baseQuery)
                ->orderBy('expires_at')
                ->limit(3)
                ->get();
            $recommendationMode = 'fallback';
        }

        // 5. Lengkapi data tampilan (persen diskon, kata kunci cocok, dan jam batas aman)
        $recommendedItems = $recommendedItems->map(function (FoodItem $food) use ($discountService, $now, $keywords, $recommendationMode) {
            $food->discount_percent = $discountService->effectiveDiscountPercent($food, $now);
            $food->expires_label = $food->expires_at->copy()->timezone(DiscountService::TIMEZONE)->format('d M, H:i');
            $food->matched_keyword = null;

            if ($recommendationMode === 'matched' && ! $food->is_mystery) {
                $haystack = mb_strtolower($food->name . ' ' . ($food->description ?? ''));
                $food->matched_keyword = $keywords->first(fn ($word) => str_contains($haystack, $word));
            }

            return $food;
        });

        return view('buyer.pantry', [
            'items' => $items,
            'summary' => $summary,
            'recommendedItems' => $recommendedItems,
            'recommendationMode' => $recommendationMode,
            'hasStoredItems' => $storedItems->isNotEmpty(),
        ]);
    }

    /**
     * Tambah bahan makanan baru ke Smart Pantry.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', 'max:30'],
            'expires_at' => ['required', 'date'],
        ], [
            'name.required' => 'Nama bahan makanan wajib diisi.',
            'expires_at.required' => 'Perkiraan tanggal habis wajib diisi.',
        ]);

        PantryItem::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'category' => $validated['category'] ?: 'Lainnya',
            'quantity' => $validated['quantity'],
            'unit' => $validated['unit'],
            'expires_at' => $validated['expires_at'],
            'status' => 'stored',
        ]);

        return redirect()
            ->route('buyer.pantry')
            ->with('success', 'Bahan berhasil ditambahkan ke Smart Pantry.');
    }

    /**
     * Ubah status bahan (stored / used / discarded).
     */
    public function updateStatus(Request $request, PantryItem $item): RedirectResponse
    {
        abort_if($item->user_id !== auth()->id(), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:stored,used,discarded'],
        ]);

        $item->update(['status' => $validated['status']]);

        return redirect()
            ->route('buyer.pantry')
            ->with('success', 'Status bahan berhasil diperbarui.');
    }

    /**
     * Hapus bahan dari Smart Pantry.
     */
    public function destroy(PantryItem $item): RedirectResponse
    {
        abort_if($item->user_id !== auth()->id(), 403);

        $item->delete();

        return redirect()
            ->route('buyer.pantry')
            ->with('success', 'Bahan berhasil dihapus dari Smart Pantry.');
    }

    /**
     * Generate Saran Olahan Cepat (AI Gemini + Fallback Lokal).
     */
    public function suggestRecipe(PantryItem $item, GeminiService $gemini): RedirectResponse
    {
        abort_if($item->user_id !== auth()->id(), 403);

        $qty = $item->quantity . ' ' . $item->unit;
        $prompt = "Berikan 1 ide resep olahan cepat (maksimal 15 menit, bahan dapur sederhana di Indonesia) untuk memanfaatkan {$qty} {$item->name} agar tidak terbuang. Tulis ringkas dalam Bahasa Indonesia (nama masakan, bahan tambahan, dan 3 langkah singkat).";

        $result = $gemini->generate(
            $prompt,
            $this->localFallbackRecipe($item->name),
            'Rekomendasi Cepat Lokal',
            8
        );

        $item->update(['notes' => $result['text']]);

        return redirect()
            ->route('buyer.pantry')
            ->with('success', "Saran olahan cepat untuk \"{$item->name}\" berhasil dibuat ({$result['source']}).");
    }

    /**
     * Cadangan resep lokal otomatis jika API tidak tersedia / limit.
     */
    private function localFallbackRecipe(string $ingredient): string
    {
        $lower = strtolower($ingredient);

        if (str_contains($lower, 'roti') || str_contains($lower, 'croissant') || str_contains($lower, 'pastry')) {
            return "Roti Panggang Telur Keju (10 menit)\n• Tambahan: 1 butir telur, sedikit mentega/margarin, gula atau keju.\n1. Potong {$ingredient} jadi dadu atau belah dua.\n2. Celupkan ke kocokan telur (bisa tambah sedikit susu/gula).\n3. Panggang di teflon beroles mentega dengan api kecil hingga kecokelatan.";
        }

        if (str_contains($lower, 'nasi') || str_contains($lower, 'lauk') || str_contains($lower, 'ayam')) {
            return "Nasi Goreng Kampung Cepat (10 menit)\n• Tambahan: bawang putih, kecap manis, 1 telur, garam & cabai secukupnya.\n1. Tumis bawang putih hingga harum, masukkan telur dan orak-arik.\n2. Masukkan {$ingredient}, aduk rata di api besar.\n3. Beri kecap manis dan garam, masak 3–4 menit lalu sajikan hangat.";
        }

        if (str_contains($lower, 'sayur') || str_contains($lower, 'kangkung') || str_contains($lower, 'sawi')) {
            return "Tumis Bawang Putih Praktis (8 menit)\n• Tambahan: 2 siung bawang putih, saus tiram, garam & sedikit air.\n1. Tumis irisan bawang putih hingga harum.\n2. Masukkan {$ingredient} dan sedikit air, masak cepat agar tetap renyah.\n3. Bumbui saus tiram dan garam, angkat sebelum terlalu layu.";
        }

        return "Olahan Tumis / Panggang Cepat {$ingredient} (10 menit)\n• Tambahan: bawang putih, sedikit minyak/mentega, kecap/garam, dan lada.\n1. Siapkan dan potong {$ingredient} sesuai ukuran sekali suap.\n2. Panaskan sedikit minyak, tumis bawang putih lalu masukkan {$ingredient}.\n3. Beri bumbu sederhana (garam, lada, atau kecap manis) dan masak 5–7 menit hingga hangat.";
    }
}
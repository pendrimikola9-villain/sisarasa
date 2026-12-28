<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\Store;
use App\Services\DiscountService;
use App\Services\GeminiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiAssistantController extends Controller
{
    /**
     * Fitur #2: Generate deskripsi menu & teks promosi WhatsApp (JSON).
     */
    public function generateCopy(Request $request, GeminiService $gemini): JsonResponse
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun penjual belum terhubung dengan toko UMKM.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'item_type' => ['nullable', 'in:daily,durable'],
            'original_price' => ['nullable', 'integer', 'min:0'],
            'floor_price' => ['nullable', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'string', 'max:50'],
            'is_mystery' => ['nullable', 'boolean'],
            'is_donation' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Isi nama menu terlebih dahulu agar AI bisa membuat deskripsi dan copy WA.',
        ]);

        $name = trim($data['name']);
        $storeName = $store->name ?: 'Toko Mitra SisaRasa';
        $storeAddress = $store->address ? " ({$store->address})" : '';
        $stock = (int) ($data['stock'] ?? 1);
        $isMystery = $request->boolean('is_mystery');
        $isDonation = $request->boolean('is_donation');
        $isDurable = ($data['item_type'] ?? 'daily') === 'durable';

        $originalPrice = (int) ($data['original_price'] ?? 0);
        $floorPrice = (int) ($data['floor_price'] ?? 0);
        $priceText = $isDonation
            ? 'GRATIS (Donasi Rp0)'
            : ($originalPrice > 0
                ? 'Normal Rp' . number_format($originalPrice, 0, ',', '.')
                    . ($floorPrice > 0 && $floorPrice < $originalPrice
                        ? ' (diskon bertingkat hingga Rp' . number_format($floorPrice, 0, ',', '.') . ')'
                        : '')
                : 'Harga hemat penyelamatan');

        $expiresLabel = 'sebelum batas aman berakhir';
        if (! empty($data['expires_at'])) {
            try {
                $expiresLabel = Carbon::parse($data['expires_at'], DiscountService::TIMEZONE)
                    ->format('d M Y, H:i');
            } catch (\Throwable $e) {
                $expiresLabel = 'sebelum batas aman berakhir';
            }
        }

        if ($isMystery) {
            $fallbackDescription = "Paket kejutan spesial dari {$storeName} berisi pilihan menu layak konsumsi"
                . ($isDurable ? ' tahan lama' : ' segar hari ini')
                . ". Isi pastinya rahasia hingga berhasil diklaim. Tersedia {$stock} paket, ambil sebelum {$expiresLabel}.";

            $fallbackWaCopy = "🎁 *PAKET MISTERI HEMAT — {$storeName}*\n"
                . "Siap dapat kejutan menu enak sekaligus bantu cegah food waste?\n"
                . "• Harga: {$priceText}\n"
                . "• Kuota: {$stock} paket\n"
                . "• Ambil sebelum: {$expiresLabel}\n"
                . "Yuk klaim di SisaRasa sebelum kehabisan!{$storeAddress}";
        } elseif ($isDonation) {
            $fallbackDescription = "{$name} segar layak konsumsi dari {$storeName} yang dibagikan gratis untuk mencegah makanan terbuang. "
                . "Tersedia {$stock} porsi dan mohon diambil sebelum {$expiresLabel}.";

            $fallbackWaCopy = "🤝 *BERBAGI MAKANAN GRATIS — {$storeName}*\n"
                . "Menu: *{$name}*\n"
                . "• Harga: GRATIS (Rp0)\n"
                . "• Tersedia: {$stock} porsi\n"
                . "• Ambil sebelum: {$expiresLabel}\n"
                . "Silakan klaim melalui SisaRasa untuk mendapatkan kode ambil SR-XXXX.{$storeAddress}";
        } else {
            $typeLabel = $isDurable ? 'produk tahan lama' : 'menu segar hari ini';
            $fallbackDescription = "{$name} ({$typeLabel}) pilihan dari {$storeName}, tetap layak konsumsi dan siap dinikmati dengan harga hemat. "
                . "Stok terbatas {$stock} porsi, klaim dan ambil sebelum {$expiresLabel}.";

            $fallbackWaCopy = "🔥 *RESCUE MENU HEMAT — {$storeName}*\n"
                . "Menu: *{$name}*\n"
                . "• Harga: {$priceText}\n"
                . "• Sisa stok: {$stock} porsi\n"
                . "• Batas ambil: {$expiresLabel}\n"
                . "Klaim sekarang di SisaRasa dan tunjukkan kode SR-XXXX saat pengambilan!{$storeAddress}";
        }

        $fallbackJson = json_encode([
            'description' => $fallbackDescription,
            'wa_copy' => $fallbackWaCopy,
        ], JSON_UNESCAPED_UNICODE);

        $prompt = "Kamu adalah asisten copywriting ramah untuk UMKM kuliner di platform penyelamat makanan SisaRasa (Indonesia). "
            . "Buatkan deskripsi singkat katalog dan teks promosi WhatsApp untuk data berikut:\n"
            . "- Toko: {$storeName}\n"
            . "- Nama menu: {$name}\n"
            . "- Jenis: " . ($isDurable ? 'Tahan Lama' : 'Harian / Segar') . "\n"
            . "- Mode: " . ($isMystery ? 'Paket Misteri (JANGAN sebut detail isi rahasianya)' : ($isDonation ? 'Donasi Gratis Rp0' : 'Diskon Penyelamatan')) . "\n"
            . "- Harga: {$priceText}\n"
            . "- Stok: {$stock} porsi\n"
            . "- Batas ambil: {$expiresLabel}\n\n"
            . "Balas HANYA dalam format JSON valid tanpa markdown dengan 2 key: "
            . '"description" (maksimal 2 kalimat, maksimal 300 karakter, menarik & jujur) dan '
            . '"wa_copy" (teks singkat siap kirim ke grup WhatsApp, sebut klaim di SisaRasa & kode ambil SR-XXXX).';

        $result = $gemini->generate(
            $prompt,
            $fallbackJson ?: '{"description":"","wa_copy":""}',
            'Template Lokal SisaRasa',
            10
        );

        $raw = trim($result['text']);
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?? $raw;
        $decoded = json_decode(trim($raw), true);

        if (is_array($decoded) && ! empty($decoded['description']) && ! empty($decoded['wa_copy'])) {
            $description = Str::limit(trim((string) $decoded['description']), 480, '');
            $waCopy = trim((string) $decoded['wa_copy']);
            $source = $result['source'];
            $isAi = $result['is_ai'];
        } else {
            $description = Str::limit($fallbackDescription, 480, '');
            $waCopy = $fallbackWaCopy;
            $source = 'Template Lokal SisaRasa';
            $isAi = false;
        }

        return response()->json([
            'description' => $description,
            'wa_copy' => $waCopy,
            'source' => $source,
            'is_ai' => $isAi,
        ]);
    }

    /**
     * Fitur #3: Evaluasi penjualan toko & prediksi porsi besok (JSON).
     */
    public function evaluateSales(Request $request, GeminiService $gemini): JsonResponse
    {
        $store = $request->user()->store;
        abort_if(! $store, 403, 'Akun penjual belum terhubung dengan toko UMKM.');

        $reservations = Reservation::with('foodItem')
            ->where('store_id', $store->id)
            ->get();

        $totalClaims = $reservations->count();
        $completed = $reservations->where('status', 'completed');
        $pending = $reservations->where('status', 'pending');
        $expired = $reservations->where('status', 'expired');

        $completedCount = $completed->count();
        $pendingCount = $pending->count();
        $expiredCount = $expired->count();

        $revenue = (int) $completed->sum('total_price');
        $savedPortions = (int) $completed->sum('quantity');
        $savedKg = round($completed->sum('saved_weight_grams') / 1000, 2);
        $completionRate = $totalClaims > 0 ? (int) round(($completedCount / $totalClaims) * 100) : 0;

        $topMenu = $completed
            ->groupBy(function (Reservation $r) {
                return optional($r->foodItem)->name ?: 'Menu Lainnya';
            })
            ->map(function ($group) {
                return $group->sum('quantity');
            })
            ->sortDesc()
            ->keys()
            ->first() ?: 'Belum ada transaksi selesai';

        $activeDays = max(
            1,
            $completed->map(function (Reservation $r) {
                return $r->created_at ? $r->created_at->toDateString() : null;
            })->filter()->unique()->count()
        );
        $avgPerDay = $savedPortions / $activeDays;
        $recommendedPortions = $totalClaims === 0
            ? 5
            : max(3, (int) round($completionRate >= 80 ? $avgPerDay + 2 : ($completionRate < 50 ? max(2, $avgPerDay - 1) : $avgPerDay)));

        if ($totalClaims === 0) {
            $fallbackSummary = "Toko {$store->name} belum memiliki riwayat klaim dari pembeli. "
                . "Mulailah dengan mengunggah 5 porsi menu surplus harian di jam sore dan bagikan Copy WA ke grup pelanggan.";
        } else {
            $fallbackSummary = "Evaluasi {$store->name}: dari {$totalClaims} klaim, {$completedCount} selesai ({$completionRate}%), "
                . "{$pendingCount} menunggu diambil, dan {$expiredCount} kedaluwarsa. "
                . "Total omzet terselamatkan Rp" . number_format($revenue, 0, ',', '.')
                . " ({$savedPortions} porsi / {$savedKg} kg pangan). Menu paling laris: {$topMenu}.";
        }

        $fallbackRecommendation = "Rekomendasi stok besok: siapkan sekitar {$recommendedPortions} porsi"
            . ($topMenu !== 'Belum ada transaksi selesai' ? " dengan prioritas menu {$topMenu}" : '')
            . ". "
            . ($pendingCount > 0
                ? "Segera ingatkan {$pendingCount} pembeli yang masih menunggu kode SR-XXXX sebelum batas waktu habis."
                : ($expiredCount > 0
                    ? "Aktifkan mode Paket Misteri atau turunkan floor price sedikit agar risiko kedaluwarsa turun."
                    : "Performa pengambilan sudah sehat! Pertahankan konsistensi unggah stok dan promosi WA."));

        $prompt = "Kamu adalah konsultan bisnis UMKM kuliner untuk platform SisaRasa (Indonesia). "
            . "Analisis performa penjualan toko {$store->name} berikut:\n"
            . "- Total klaim: {$totalClaims} (Selesai: {$completedCount}, Menunggu: {$pendingCount}, Kedaluwarsa: {$expiredCount})\n"
            . "- Rasio selesai: {$completionRate}%\n"
            . "- Total omzet selesai: Rp" . number_format($revenue, 0, ',', '.') . "\n"
            . "- Total pangan terselamatkan: {$savedPortions} porsi ({$savedKg} kg)\n"
            . "- Menu terlaris: {$topMenu}\n"
            . "- Estimasi awal stok besok: {$recommendedPortions} porsi\n\n"
            . "Balas HANYA dalam JSON valid tanpa markdown dengan 2 key: "
            . '"summary" (maksimal 2 kalimat evaluasi singkat) dan '
            . '"recommendation" (maksimal 2 kalimat saran stok porsi besok & aksi praktis).';

        $fallbackJson = json_encode([
            'summary' => $fallbackSummary,
            'recommendation' => $fallbackRecommendation,
        ], JSON_UNESCAPED_UNICODE);

        $result = $gemini->generate(
            $prompt,
            $fallbackJson ?: '{"summary":"","recommendation":""}',
            'Analisis Data Lokal',
            10
        );

        $raw = trim($result['text']);
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?? $raw;
        $decoded = json_decode(trim($raw), true);

        if (is_array($decoded) && ! empty($decoded['summary']) && ! empty($decoded['recommendation'])) {
            $summary = trim((string) $decoded['summary']);
            $recommendation = trim((string) $decoded['recommendation']);
            $source = $result['source'];
            $isAi = $result['is_ai'];
        } else {
            $summary = $fallbackSummary;
            $recommendation = $fallbackRecommendation;
            $source = 'Analisis Data Lokal';
            $isAi = false;
        }

        return response()->json([
            'summary' => $summary,
            'recommendation' => $recommendation,
            'metrics' => [
                'completion_rate' => $completionRate,
                'top_menu' => $topMenu,
                'saved_kg' => $savedKg,
                'recommended_portions' => $recommendedPortions,
            ],
            'source' => $source,
            'is_ai' => $isAi,
        ]);
    }

    /**
     * Fitur #4: Analisis sentimen ulasan mitra toko untuk Admin (JSON).
     */
    public function analyzeStoreReviews(Request $request, GeminiService $gemini): JsonResponse
    {
        $data = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
        ]);

        $store = Store::with([
            'owner',
            'reviews' => function ($q) {
                $q->latest()->limit(15);
            },
        ])->findOrFail($data['store_id']);

        $reviews = $store->reviews;
        $totalReviews = $reviews->count();
        $avgRating = $totalReviews > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        $positive = $reviews->where('rating', '>=', 4)->count();
        $neutral = $reviews->where('rating', 3)->count();
        $negative = $reviews->where('rating', '<=', 2)->count();

        $ownerName = optional($store->owner)->name ?: 'Mitra';

        $snippets = $reviews
            ->map(function (Review $r) {
                return "[★{$r->rating}] " . Str::limit(trim((string) ($r->comment ?? '')), 120);
            })
            ->filter()
            ->take(8)
            ->implode("\n");

        if ($totalReviews === 0) {
            $sentimentLabel = 'Belum Ada Ulasan';
            $fallbackSummary = "Mitra {$store->name} belum menerima ulasan pembeli. Dorong pembeli yang sudah menyelesaikan klaim SR-XXXX untuk mengisi ulasan.";
            $fallbackAction = "Pantau konsistensi stok & ketepatan jam ambil di halaman Transaksi sebelum menetapkan status prioritas mitra.";
        } elseif ($avgRating >= 4.2 && $negative === 0) {
            $sentimentLabel = 'Sangat Positif';
            $fallbackSummary = "Dari {$totalReviews} ulasan (rata-rata ★{$avgRating}), sentimen pembeli sangat positif ({$positive} positif, {$neutral} netral, {$negative} negatif).";
            $fallbackAction = "Pertahankan kualitas porsi & layanan; mitra layak dijadikan rekomendasi unggulan di katalog SisaRasa.";
        } elseif ($negative > 0 || $avgRating < 3.5) {
            $sentimentLabel = 'Perlu Perhatian';
            $fallbackSummary = "Dari {$totalReviews} ulasan (rata-rata ★{$avgRating}), terdapat {$negative} ulasan rendah/negatif yang perlu ditindaklanjuti admin.";
            $fallbackAction = "Hubungi pemilik toko ({$ownerName}) untuk mengecek ketepatan batas aman konsumsi, porsi, dan komunikasi kode ambil.";
        } else {
            $sentimentLabel = 'Cukup Positif';
            $fallbackSummary = "Dari {$totalReviews} ulasan (rata-rata ★{$avgRating}), mayoritas pembeli cukup puas ({$positive} positif, {$neutral} netral, {$negative} negatif).";
            $fallbackAction = "Sarankan mitra melengkapi deskripsi menu & foto agar ekspektasi pembeli makin sesuai saat pengambilan.";
        }

        $prompt = "Kamu adalah analis kualitas mitra UMKM untuk platform SisaRasa (Indonesia). "
            . "Analisis ulasan pembeli untuk toko {$store->name}:\n"
            . "- Jumlah ulasan: {$totalReviews}, Rata-rata rating: {$avgRating}/5\n"
            . "- Distribusi: Positif {$positive}, Netral {$neutral}, Negatif {$negative}\n"
            . "- Cuplikan komentar:\n" . ($snippets ?: '(tidak ada komentar tertulis)') . "\n\n"
            . "Balas HANYA dalam JSON valid tanpa markdown dengan 3 key: "
            . '"sentiment" (1 label singkat: Sangat Positif / Cukup Positif / Perlu Perhatian / Belum Ada Ulasan), '
            . '"summary" (maksimal 2 kalimat ringkasan sentimen), '
            . '"action" (1-2 kalimat saran tindak lanjut admin).';

        $fallbackJson = json_encode([
            'sentiment' => $sentimentLabel,
            'summary' => $fallbackSummary,
            'action' => $fallbackAction,
        ], JSON_UNESCAPED_UNICODE);

        $result = $gemini->generate(
            $prompt,
            $fallbackJson ?: '{"sentiment":"","summary":"","action":""}',
            'Analisis Sentimen Lokal',
            10
        );

        $raw = trim($result['text']);
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?? $raw;
        $decoded = json_decode(trim($raw), true);

        if (is_array($decoded) && ! empty($decoded['summary']) && ! empty($decoded['action'])) {
            $sentiment = trim((string) (isset($decoded['sentiment']) ? $decoded['sentiment'] : $sentimentLabel));
            $summary = trim((string) $decoded['summary']);
            $action = trim((string) $decoded['action']);
            $source = $result['source'];
            $isAi = $result['is_ai'];
        } else {
            $sentiment = $sentimentLabel;
            $summary = $fallbackSummary;
            $action = $fallbackAction;
            $source = 'Analisis Sentimen Lokal';
            $isAi = false;
        }

        return response()->json([
            'store_name' => $store->name,
            'stats' => [
                'total' => $totalReviews,
                'avg_rating' => $avgRating,
                'positive' => $positive,
                'neutral' => $neutral,
                'negative' => $negative,
            ],
            'sentiment' => $sentiment,
            'summary' => $summary,
            'action' => $action,
            'source' => $source,
            'is_ai' => $isAi,
        ]);
    }

    /**
     * Fitur #5: Ringkasan eksekutif & saran kebijakan lintas toko untuk Admin (JSON).
     */
    public function summarizeExecutive(Request $request, GeminiService $gemini): JsonResponse
    {
        $totalStores = Store::count();
        $totalClaims = Reservation::count();
        $completed = Reservation::where('status', 'completed')->get();
        $pendingCount = Reservation::where('status', 'pending')->count();
        $expiredCount = Reservation::where('status', 'expired')->count();

        $completedCount = $completed->count();
        $revenue = (int) $completed->sum('total_price');
        $savedPortions = (int) $completed->sum('quantity');
        $savedKg = round($completed->sum('saved_weight_grams') / 1000, 2);
        $completionRate = $totalClaims > 0 ? (int) round(($completedCount / $totalClaims) * 100) : 0;

        $fallbackSummary = "Platform SisaRasa mencatat {$totalStores} mitra toko dan {$totalClaims} klaim "
            . "({$completedCount} selesai / {$completionRate}%, {$pendingCount} menunggu, {$expiredCount} kedaluwarsa). "
            . "Omzet terjaga Rp" . number_format($revenue, 0, ',', '.') . " dengan {$savedPortions} porsi ({$savedKg} kg) pangan terselamatkan.";

        $fallbackPolicy = $expiredCount > $completedCount
            ? "Kebijakan prioritas: percepat jendela diskon mendekati batas aman dan dorong mitra memakai Paket Misteri agar rasio kedaluwarsa turun."
            : ($pendingCount > 0
                ? "Kebijakan prioritas: aktifkan pengingat pengambilan kode SR-XXXX sebelum batas waktu agar klaim pending tidak berubah menjadi kedaluwarsa."
                : "Kebijakan prioritas: pertahankan onboarding UMKM lokal, audit rating ulasan secara berkala, dan siapkan skema insentif donasi.");

        $prompt = "Kamu adalah analis kebijakan publik & operasional untuk platform penyelamat pangan SisaRasa. "
            . "Buat ringkasan eksekutif lintas toko:\n"
            . "- Total mitra: {$totalStores}\n"
            . "- Total klaim: {$totalClaims} (Selesai: {$completedCount}, Menunggu: {$pendingCount}, Kedaluwarsa: {$expiredCount})\n"
            . "- Tingkat selesai: {$completionRate}%\n"
            . "- Omzet selesai: Rp" . number_format($revenue, 0, ',', '.') . "\n"
            . "- Pangan terselamatkan: {$savedPortions} porsi ({$savedKg} kg)\n\n"
            . "Balas HANYA dalam JSON valid tanpa markdown dengan 2 key: "
            . '"summary" (maksimal 2 kalimat) dan "policy" (maksimal 2 kalimat saran kebijakan).';

        $fallbackJson = json_encode([
            'summary' => $fallbackSummary,
            'policy' => $fallbackPolicy,
        ], JSON_UNESCAPED_UNICODE);

        $result = $gemini->generate(
            $prompt,
            $fallbackJson ?: '{"summary":"","policy":""}',
            'Ringkasan Eksekutif Lokal',
            10
        );

        $raw = trim($result['text']);
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?? $raw;
        $decoded = json_decode(trim($raw), true);

        if (is_array($decoded) && ! empty($decoded['summary']) && ! empty($decoded['policy'])) {
            $summary = trim((string) $decoded['summary']);
            $policy = trim((string) $decoded['policy']);
            $source = $result['source'];
            $isAi = $result['is_ai'];
        } else {
            $summary = $fallbackSummary;
            $policy = $fallbackPolicy;
            $source = 'Ringkasan Eksekutif Lokal';
            $isAi = false;
        }

        return response()->json([
            'summary' => $summary,
            'policy' => $policy,
            'metrics' => [
                'stores' => $totalStores,
                'completion_rate' => $completionRate,
                'saved_kg' => $savedKg,
                'revenue' => $revenue,
            ],
            'source' => $source,
            'is_ai' => $isAi,
        ]);
    }
}
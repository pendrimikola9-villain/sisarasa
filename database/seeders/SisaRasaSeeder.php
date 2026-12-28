<?php

namespace Database\Seeders;

use App\Models\FoodItem;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Store;
use App\Models\User;
use App\Services\DiscountService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SisaRasaSeeder extends Seeder
{
    public function run(): void
    {
        $discountService = new DiscountService();
        $now = Carbon::now(DiscountService::TIMEZONE);
        $demoPassword = Hash::make('password');

        // 1. Akun Demo Sandbox + Akun Tambahan
        $admin = $this->createUser('Admin SisaRasa', 'admin@sisarasa.test', 'admin', '081250001000', $demoPassword, $now);
        $primarySeller = $this->createUser('Hendra Wijaya', 'penjual@sisarasa.test', 'seller', '081250001001', $demoPassword, $now);
        $primaryBuyer = $this->createUser('Rina Safitri', 'pembeli@sisarasa.test', 'buyer', '081250002001', $demoPassword, $now);

        $extraSellers = [
            $this->createUser('Hj. Yati Rahmah', 'dapurwadai@sisarasa.test', 'seller', '081250001002', $demoPassword, $now),
            $this->createUser('Ahmad Fauzan', 'warungkuning@sisarasa.test', 'seller', '081250001003', $demoPassword, $now),
            $this->createUser('Nadia Lestari', 'kopisiring@sisarasa.test', 'seller', '081250001004', $demoPassword, $now),
            $this->createUser('Siti Rahmawati', 'dapurrumahan@sisarasa.test', 'seller', '081250001005', $demoPassword, $now),
        ];

        $otherBuyers = [
            $this->createUser('Budi Santoso', 'budi@sisarasa.test', 'buyer', '081250002002', $demoPassword, $now),
            $this->createUser('Citra Dewi', 'citra@sisarasa.test', 'buyer', '081250002003', $demoPassword, $now),
            $this->createUser('Dimas Pratama', 'dimas@sisarasa.test', 'buyer', '081250002004', $demoPassword, $now),
            $this->createUser('Nina Amelia', 'nina@sisarasa.test', 'buyer', '081250002005', $demoPassword, $now),
        ];

        // 2. Lima Toko UMKM Lokal Banjarmasin
        $primaryStore = Store::create([
            'user_id' => $primarySeller->id,
            'name' => 'Toko Roti Kayu Tangi',
            'address' => 'Jl. Brigjen H. Hasan Basry No. 24, Kayu Tangi, Banjarmasin Utara',
            'phone' => '081250001001',
            'description' => 'Bakery rumahan yang memproduksi roti manis, croissant, donat, dan bolu segar setiap pagi.',
            'open_time' => '07:00:00',
            'close_time' => '21:30:00',
            'is_active' => true,
        ]);

        $otherStores = [
            Store::create([
                'user_id' => $extraSellers[0]->id,
                'name' => 'Dapur Wadai Banjar Mama Yati',
                'address' => 'Jl. Sultan Adam No. 18, Surgi Mufti, Banjarmasin Utara',
                'phone' => '081250001002',
                'description' => 'Aneka wadai tradisional Banjar seperti bingka kentang, putri selat, dan lamang bakar.',
                'open_time' => '06:30:00',
                'close_time' => '19:30:00',
                'is_active' => true,
            ]),
            Store::create([
                'user_id' => $extraSellers[1]->id,
                'name' => 'Warung Nasi Kuning Kuripan',
                'address' => 'Jl. A. Yani Km. 2,5 No. 11, Kuripan, Banjarmasin Timur',
                'phone' => '081250001003',
                'description' => 'Nasi kuning khas Banjar lauk masak habang dan ikan haruan, plus paket berkah harian.',
                'open_time' => '07:00:00',
                'close_time' => '20:00:00',
                'is_active' => true,
            ]),
            Store::create([
                'user_id' => $extraSellers[2]->id,
                'name' => 'Kopi & Pastry Tepi Siring',
                'address' => 'Jl. Pierre Tendean No. 45, Siring, Banjarmasin Tengah',
                'phone' => '081250001004',
                'description' => 'Kedai kopi tepi sungai dengan pastry panggang harian dan camilan oat tahan lama.',
                'open_time' => '09:00:00',
                'close_time' => '22:00:00',
                'is_active' => true,
            ]),
            Store::create([
                'user_id' => $extraSellers[3]->id,
                'name' => 'Dapur Rumahan Teluk Dalam',
                'address' => 'Jl. Soetoyo S No. 72, Teluk Dalam, Banjarmasin Tengah',
                'phone' => '081250001005',
                'description' => 'Lauk rumahan siap santap dan gorengan sore untuk mahasiswa dan pekerja sekitar.',
                'open_time' => '10:00:00',
                'close_time' => '21:00:00',
                'is_active' => true,
            ]),
        ];

        // 3. Stok Makanan Toko Utama (semua level urgensi + misteri + donasi + tahan lama + sold_out + expired)
        $primaryItems = [
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Roti Sobek Cokelat Keju',
                'description' => 'Roti sobek lembut isi cokelat lumer dan keju parut, dipanggang pagi ini.',
                'item_type' => 'daily',
                'stock' => 8,
                'weight_grams' => 350,
                'original_price' => 20000,
                'floor_price' => 10000,
                'expires_at' => $now->copy()->addMinutes(360), // > 4 jam (Hijau)
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Croissant Butter Hangat',
                'description' => 'Croissant renyah berlapis mentega, cocok untuk teman kopi sore.',
                'item_type' => 'daily',
                'stock' => 5,
                'weight_grams' => 180,
                'original_price' => 18000,
                'floor_price' => 9000,
                'expires_at' => $now->copy()->addMinutes(180), // 2-4 jam (Warm Amber)
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Donat Kampung Gula Halus (Isi 4)',
                'description' => 'Empat buah donat empuk tabur gula halus klasik.',
                'item_type' => 'daily',
                'stock' => 6,
                'weight_grams' => 220,
                'original_price' => 15000,
                'floor_price' => 7500,
                'expires_at' => $now->copy()->addMinutes(85), // 1-2 jam (Berry Red)
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Paket Roti Manis Sore (Isi 3)',
                'description' => 'Campuran roti srikaya, kelapa, dan pisang cokelat produksi sore.',
                'item_type' => 'daily',
                'stock' => 4,
                'weight_grams' => 300,
                'original_price' => 20000,
                'floor_price' => 10000,
                'expires_at' => $now->copy()->addMinutes(35), // <= 1 jam (Berry Red akhir, tertahan floor_price)
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Kotak Kejutan Bakery: 1 Danish + 1 Roti Abon + 1 Brownies Mini',
                'description' => 'Paket kejutan isi 3 roti dan pastry pilihan dari etalase hari ini.',
                'item_type' => 'daily',
                'stock' => 4,
                'weight_grams' => 400,
                'original_price' => 30000,
                'floor_price' => 15000,
                'is_mystery' => true,
                'expires_at' => $now->copy()->addMinutes(150),
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Roti Tawar Pinggiran Layak Konsumsi',
                'description' => 'Bagian pinggiran roti tawar bersih dan masih segar, gratis untuk diolah kembali.',
                'item_type' => 'daily',
                'stock' => 3,
                'weight_grams' => 300,
                'original_price' => 10000,
                'floor_price' => 0,
                'is_donation' => true,
                'expires_at' => $now->copy()->addMinutes(100),
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Bolu Kering Banjar Toples Mini',
                'description' => 'Bolu kering renyah kemasan kedap udara, aman disimpan beberapa hari.',
                'item_type' => 'durable',
                'stock' => 10,
                'weight_grams' => 250,
                'original_price' => 25000,
                'floor_price' => 18000,
                'expires_at' => $now->copy()->addDays(3),
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Sosis Solo Goreng',
                'description' => 'Snack isi ayam suwir gurih yang telah melewati batas aman konsumsi.',
                'item_type' => 'daily',
                'stock' => 3,
                'weight_grams' => 200,
                'original_price' => 16000,
                'floor_price' => 8000,
                'expires_at' => $now->copy()->subHours(2),
                'status' => 'expired',
            ]),
            $this->createFoodItem($primaryStore, $discountService, $now, [
                'name' => 'Bolu Pandan Santan',
                'description' => 'Bolu pandan harum santan favorit pembeli, stok hari ini sudah habis terjual.',
                'item_type' => 'daily',
                'stock' => 0,
                'weight_grams' => 400,
                'original_price' => 28000,
                'floor_price' => 14000,
                'expires_at' => $now->copy()->subMinutes(45),
                'status' => 'sold_out',
            ]),
        ];

        // 4. Stok Makanan 4 Toko Mitra Lainnya
        $storeItems = [
            0 => [
                $this->createFoodItem($otherStores[0], $discountService, $now, [
                    'name' => 'Bingka Kentang Loyang Kecil',
                    'description' => 'Bingka kentang lembut manis khas Banjar panggang hari ini.',
                    'item_type' => 'daily',
                    'stock' => 5,
                    'weight_grams' => 350,
                    'original_price' => 25000,
                    'floor_price' => 12500,
                    'expires_at' => $now->copy()->addMinutes(195),
                ]),
                $this->createFoodItem($otherStores[0], $discountService, $now, [
                    'name' => 'Paket Wadai Campur: Amparan Tatak, Sari Muka, Kararaban, Putri Selat',
                    'description' => 'Isi 4 potong wadai basah Banjar campuran produksi pagi.',
                    'item_type' => 'daily',
                    'stock' => 4,
                    'weight_grams' => 320,
                    'original_price' => 20000,
                    'floor_price' => 10000,
                    'is_mystery' => true,
                    'expires_at' => $now->copy()->addMinutes(95),
                ]),
                $this->createFoodItem($otherStores[0], $discountService, $now, [
                    'name' => 'Putri Selat Pandan (Isi 3)',
                    'description' => 'Wadai lapis pandan gurih santan dalam kotak mika.',
                    'item_type' => 'daily',
                    'stock' => 7,
                    'weight_grams' => 240,
                    'original_price' => 15000,
                    'floor_price' => 8000,
                    'expires_at' => $now->copy()->addMinutes(310),
                ]),
                $this->createFoodItem($otherStores[0], $discountService, $now, [
                    'name' => 'Lamang Bakar Potong',
                    'description' => 'Ketan bakar bambu gurih, melewati batas simpan harian.',
                    'item_type' => 'daily',
                    'stock' => 2,
                    'weight_grams' => 250,
                    'original_price' => 18000,
                    'floor_price' => 9000,
                    'expires_at' => $now->copy()->subHours(3),
                    'status' => 'expired',
                ]),
            ],
            1 => [
                $this->createFoodItem($otherStores[1], $discountService, $now, [
                    'name' => 'Nasi Kuning Ayam Masak Habang',
                    'description' => 'Porsi lengkap nasi kuning, ayam habang, serundeng, dan sambal.',
                    'item_type' => 'daily',
                    'stock' => 6,
                    'weight_grams' => 350,
                    'original_price' => 22000,
                    'floor_price' => 11000,
                    'expires_at' => $now->copy()->addMinutes(70),
                ]),
                $this->createFoodItem($otherStores[1], $discountService, $now, [
                    'name' => 'Nasi Kuning Telur Haruan',
                    'description' => 'Nasi kuning gurih dengan lauk telur balado dan potongan ikan haruan.',
                    'item_type' => 'daily',
                    'stock' => 4,
                    'weight_grams' => 340,
                    'original_price' => 24000,
                    'floor_price' => 12000,
                    'expires_at' => $now->copy()->addMinutes(170),
                ]),
                $this->createFoodItem($otherStores[1], $discountService, $now, [
                    'name' => 'Kotak Berkah Makan Siang',
                    'description' => 'Surplus nasi kotak utuh dan higienis dibagikan gratis bagi yang membutuhkan.',
                    'item_type' => 'daily',
                    'stock' => 3,
                    'weight_grams' => 350,
                    'original_price' => 18000,
                    'floor_price' => 0,
                    'is_donation' => true,
                    'expires_at' => $now->copy()->addMinutes(55),
                ]),
                $this->createFoodItem($otherStores[1], $discountService, $now, [
                    'name' => 'Lontong Sayur Banjar',
                    'description' => 'Stok sarapan lontong kuah santan nangka telah habis diselamatkan.',
                    'item_type' => 'daily',
                    'stock' => 0,
                    'weight_grams' => 320,
                    'original_price' => 17000,
                    'floor_price' => 9000,
                    'expires_at' => $now->copy()->subHour(),
                    'status' => 'sold_out',
                ]),
            ],
            2 => [
                $this->createFoodItem($otherStores[2], $discountService, $now, [
                    'name' => 'Cinnamon Roll Glaze',
                    'description' => 'Roti gulung kayu manis lembut dengan topping krim gula tipis.',
                    'item_type' => 'daily',
                    'stock' => 5,
                    'weight_grams' => 180,
                    'original_price' => 20000,
                    'floor_price' => 10000,
                    'expires_at' => $now->copy()->addMinutes(160),
                ]),
                $this->createFoodItem($otherStores[2], $discountService, $now, [
                    'name' => 'Mystery Box Pastry Sore: Puff Keju, Choco Tart & Banana Muffin',
                    'description' => 'Tiga buah pastry pilihan barista untuk teman santai sore.',
                    'item_type' => 'daily',
                    'stock' => 3,
                    'weight_grams' => 300,
                    'original_price' => 36000,
                    'floor_price' => 18000,
                    'is_mystery' => true,
                    'expires_at' => $now->copy()->addMinutes(290),
                ]),
                $this->createFoodItem($otherStores[2], $discountService, $now, [
                    'name' => 'Kue Sus Fla Vanila (Isi 3)',
                    'description' => 'Sus lembut berisi fla vanila dingin.',
                    'item_type' => 'daily',
                    'stock' => 4,
                    'weight_grams' => 210,
                    'original_price' => 18000,
                    'floor_price' => 9000,
                    'expires_at' => $now->copy()->addMinutes(65),
                ]),
                $this->createFoodItem($otherStores[2], $discountService, $now, [
                    'name' => 'Granola Oat Rumahan 200g',
                    'description' => 'Campuran oat panggang, kacang mede, dan kismis dalam pouch klip.',
                    'item_type' => 'durable',
                    'stock' => 8,
                    'weight_grams' => 200,
                    'original_price' => 32000,
                    'floor_price' => 24000,
                    'expires_at' => $now->copy()->addDays(14),
                ]),
            ],
            3 => [
                $this->createFoodItem($otherStores[3], $discountService, $now, [
                    'name' => 'Ayam Geprek Sambal Bawang',
                    'description' => 'Nasi hangat dengan ayam krispi geprek dan lalapan.',
                    'item_type' => 'daily',
                    'stock' => 6,
                    'weight_grams' => 350,
                    'original_price' => 18000,
                    'floor_price' => 10000,
                    'expires_at' => $now->copy()->addMinutes(300),
                ]),
                $this->createFoodItem($otherStores[3], $discountService, $now, [
                    'name' => 'Risoles Ragout Isi 4',
                    'description' => 'Risoles kulit lembut isi ayam dan wortel creamy.',
                    'item_type' => 'daily',
                    'stock' => 5,
                    'weight_grams' => 240,
                    'original_price' => 16000,
                    'floor_price' => 8000,
                    'expires_at' => $now->copy()->addMinutes(185),
                ]),
                $this->createFoodItem($otherStores[3], $discountService, $now, [
                    'name' => 'Keripik Tempe Renyah 150g',
                    'description' => 'Keripik tempe tipis berbumbu daun jeruk, tahan simpan.',
                    'item_type' => 'durable',
                    'stock' => 9,
                    'weight_grams' => 150,
                    'original_price' => 15000,
                    'floor_price' => 11000,
                    'expires_at' => $now->copy()->addDays(10),
                ]),
            ],
        ];

        // 5. Riwayat Transaksi (14 hari terakhir agar Chart.js & AI Analisa langsung hidup)
        $codeCounter = 5100;
        $nextCode = function () use (&$codeCounter): string {
            return 'SR-' . (++$codeCounter);
        };

        // 5a. Transaksi khusus Pembeli Demo (pembeli@sisarasa.test)
        $this->createReservation($primaryItems[2], $primaryBuyer, 'SR-4821', 2, 'pending', $now->copy()->subMinutes(15), 12000, 'Ambil sekitar jam pulang kuliah.');
        $this->createReservation($storeItems[0][1], $primaryBuyer, 'SR-5092', 1, 'pending', $now->copy()->subMinutes(20), 12000, 'Titip yang masih hangat ya Bu.');
        // Belum diulas (siap untuk uji tombol "Beri Ulasan")
        $this->createReservation($primaryItems[0], $primaryBuyer, $nextCode(), 1, 'completed', $this->pastTimestamp($now, 1, 16, 20), 14000, 'Rotinya masih empuk sekali.');
        // Sudah diulas oleh pembeli demo
        $demoReviewed1 = $this->createReservation($storeItems[1][0], $primaryBuyer, $nextCode(), 2, 'completed', $this->pastTimestamp($now, 2, 18, 10), 13200, null);
        $demoReviewed2 = $this->createReservation($storeItems[2][1], $primaryBuyer, $nextCode(), 1, 'completed', $this->pastTimestamp($now, 3, 17, 45), 21600, 'Penasaran sama isi kotak kejutan.');
        $this->createReservation($storeItems[3][0], $primaryBuyer, $nextCode(), 1, 'cancelled', $this->pastTimestamp($now, 4, 15, 0), 14400, 'Batal karena hujan deras.');

        // 5b. Transaksi 7 hari terakhir untuk Toko Utama (padat setiap hari untuk grafik Chart.js)
        $dailyPlan = [
            0 => [[0, 2, 16000], [4, 1, 21000]],
            1 => [[8, 2, 19600], [5, 1, 0]],
            2 => [[0, 3, 16000], [1, 2, 14400]],
            3 => [[2, 2, 9000], [4, 2, 18000]],
            4 => [[8, 2, 22400], [3, 2, 10000]],
            5 => [[0, 2, 14000], [5, 2, 0]],
            6 => [[1, 1, 12600], [4, 1, 24000]],
        ];

        $reviewPool = [];

        foreach ($dailyPlan as $daysAgo => $entries) {
            foreach ($entries as $idx => [$itemIdx, $qty, $unitPrice]) {
                $buyer = $otherBuyers[($daysAgo + $idx) % count($otherBuyers)];
                $ts = $this->pastTimestamp($now, $daysAgo, 15 + ($idx * 2), 10 + ($daysAgo * 5));
                $res = $this->createReservation($primaryItems[$itemIdx], $buyer, $nextCode(), $qty, 'completed', $ts, $unitPrice, null);
                $reviewPool[] = $res;
            }
        }

        // 5c. Transaksi lebih lama & campuran status untuk Toko Utama (Riwayat & sinyal AI Analisa)
        $olderPrimary = [
            [8, 3, 22400, 'completed', 8],
            [0, 2, 16000, 'completed', 9],
            [3, 2, 10000, 'completed', 10],
            [2, 2, 9000, 'completed', 11],
            [4, 1, 18000, 'completed', 12],
            [7, 2, 8000, 'expired', 5],
            [1, 1, 14400, 'cancelled', 6],
        ];

        foreach ($olderPrimary as $i => [$itemIdx, $qty, $unitPrice, $status, $daysAgo]) {
            $buyer = $otherBuyers[$i % count($otherBuyers)];
            $ts = $this->pastTimestamp($now, $daysAgo, 17, 15 + $i);
            $res = $this->createReservation($primaryItems[$itemIdx], $buyer, $nextCode(), $qty, $status, $ts, $unitPrice, null);
            if ($status === 'completed') {
                $reviewPool[] = $res;
            }
        }

        // 5d. Transaksi untuk 4 Toko Mitra Lainnya (3 selesai per toko)
        $otherPlans = [
            0 => [[0, 1, 20000, 1], [1, 2, 12000, 3], [2, 2, 12000, 5]],
            1 => [[0, 2, 13200, 0], [1, 1, 19200, 4], [2, 2, 0, 6]],
            2 => [[0, 2, 16000, 1], [2, 1, 10800, 2], [3, 1, 32000, 7]],
            3 => [[0, 2, 14400, 0], [1, 2, 12800, 3], [2, 1, 15000, 6]],
        ];

        foreach ($otherPlans as $storeIdx => $entries) {
            foreach ($entries as $j => [$itemIdx, $qty, $unitPrice, $daysAgo]) {
                $buyer = $otherBuyers[($storeIdx + $j) % count($otherBuyers)];
                $ts = $this->pastTimestamp($now, $daysAgo, 16 + $j, 25);
                $res = $this->createReservation($storeItems[$storeIdx][$itemIdx], $buyer, $nextCode(), $qty, 'completed', $ts, $unitPrice, null);
                $reviewPool[] = $res;
            }
        }

        // 6. Ulasan Terverifikasi (8) & Saran Umum Website (3)
        $this->createReview($demoReviewed1, 5, 'Masak habangnya masih enak dan porsinya pas, hemat banyak buat makan malam.');
        $this->createReview($demoReviewed2, 5, 'Seru banget buka Mystery Box-nya! Dapat 3 pastry utuh dengan harga jauh lebih murah.');

        $verifiedComments = [
            [0, 5, 'Roti sobeknya masih sangat lembut walau diambil sore hari. Pelayanannya cepat pakai kode ambil.'],
            [1, 5, 'Paket kejutan Bakery bikin nagih, cocok banget buat stok sarapan besok pagi di kost.'],
            [2, 5, 'Bolu pandannya wangi banget, pantas cepat habis sebelum jam diskon besar.'],
            [3, 4, 'Program donasi pinggiran rotinya sangat bermanfaat, terima kasih Toko Roti Kayu Tangi!'],
            [4, 5, 'Croissant-nya tetap renyah setelah dihangatkan sebentar. Harga sangat bersahabat.'],
            [11, 5, 'Bingka kentang Mama Yati tetap legit, nggak terasa seperti makanan sisa etalase.'],
        ];

        foreach ($verifiedComments as [$poolIdx, $rating, $comment]) {
            if (isset($reviewPool[$poolIdx])) {
                $this->createReview($reviewPool[$poolIdx], $rating, $comment);
            }
        }

        $suggestions = [
            [$primaryBuyer->id, 'Rina Safitri', 'Tampilan hitung mundurnya sangat membantu jadi tahu kapan waktu paling pas buat ambil makanan.', 1],
            [null, 'Rizky Pratama', 'Saran: ke depannya semoga makin banyak warung makan sekitar Kayu Tangi dan Siring yang bergabung.', 2],
            [null, 'Ayu Lestari', 'Bagus sekali ada label Terverifikasi di ulasan supaya pembeli baru tidak ragu soal kualitas makanan.', 4],
        ];

        foreach ($suggestions as [$userId, $name, $comment, $daysAgo]) {
            $review = new Review([
                'user_id' => $userId,
                'store_id' => null,
                'reservation_id' => null,
                'type' => 'saran',
                'reviewer_name' => $name,
                'rating' => null,
                'comment' => $comment,
                'is_visible' => true,
            ]);
            $ts = $this->pastTimestamp($now, $daysAgo, 19, 10);
            $review->timestamps = false;
            $review->created_at = $ts;
            $review->updated_at = $ts;
            $review->save();
        }
    }

    private function createUser(string $name, string $email, string $role, string $phone, string $passwordHash, Carbon $now): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'phone' => $phone,
            'password' => $passwordHash,
        ]);
        $user->email_verified_at = $now;
        $user->save();

        return $user;
    }

    private function createFoodItem(Store $store, DiscountService $service, Carbon $now, array $data): FoodItem
    {
        $item = new FoodItem(array_merge([
            'store_id' => $store->id,
            'photo_path' => null,
            'is_donation' => false,
            'is_mystery' => false,
            'pickup_start' => $now->copy()->subHour(),
            'status' => 'available',
            'current_price' => $data['original_price'],
        ], $data));

        $item->current_price = $service->calculatePrice($item, $now);
        $item->save();

        return $item;
    }

    private function createReservation(
        FoodItem $item,
        User $buyer,
        string $pickupCode,
        int $qty,
        string $status,
        Carbon $timestamp,
        int $unitPrice,
        ?string $notes,
    ): Reservation {
        $reservation = new Reservation([
            'food_item_id' => $item->id,
            'buyer_id' => $buyer->id,
            'store_id' => $item->store_id,
            'pickup_code' => $pickupCode,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'total_price' => $unitPrice * $qty,
            'original_total_price' => $item->original_price * $qty,
            'saved_weight_grams' => $item->weight_grams * $qty,
            'status' => $status,
            'expires_at' => $status === 'pending' ? $item->expires_at : $timestamp->copy()->addHours(2),
            'picked_up_at' => $status === 'completed' ? $timestamp->copy()->addMinutes(25) : null,
            'notes' => $notes,
        ]);

        $reservation->timestamps = false;
        $reservation->created_at = $timestamp;
        $reservation->updated_at = $status === 'completed' ? $timestamp->copy()->addMinutes(25) : $timestamp;
        $reservation->save();

        return $reservation;
    }

    private function createReview(Reservation $reservation, int $rating, string $comment): void
    {
        $review = new Review([
            'user_id' => $reservation->buyer_id,
            'store_id' => $reservation->store_id,
            'reservation_id' => $reservation->id,
            'type' => 'ulasan',
            'reviewer_name' => $reservation->buyer?->name,
            'rating' => $rating,
            'comment' => $comment,
            'is_visible' => true,
        ]);

        $ts = ($reservation->picked_up_at ?? $reservation->created_at)->copy()->addHour();
        $review->timestamps = false;
        $review->created_at = $ts;
        $review->updated_at = $ts;
        $review->save();
    }

    private function pastTimestamp(Carbon $now, int $daysAgo, int $hour, int $minute): Carbon
    {
        if ($daysAgo === 0) {
            return $now->copy()->subMinutes(rand(35, 110));
        }

        return $now->copy()->subDays($daysAgo)->setTime($hour, $minute);
    }
}
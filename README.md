# SisaRasa

Platform web *self-pickup* penyelamatan surplus pangan harian UMKM (toko roti, warung makan, katering, dan kafe) berbasis di **Banjarmasin, Kalimantan Selatan**.

SisaRasa membantu mitra UMKM menekan kerugian modal dari stok harian yang belum terjual menjelang jam tutup toko melalui **Dynamic Pricing** otomatis berbatas harga minimum (*floor price*), perlindungan keamanan pangan (**Auto-Lock**), serta integrasi kecerdasan buatan untuk Pembeli, Penjual, dan Admin.

---

## Informasi Kompetisi

- **Ajang:** IT Competition 2026 — HIMATIF Politeknik Negeri Indramayu
- **Cabang:** Web Development
- **Tema:** *Empowering Innovation Through Technology*
- **Subtema:** Ekonomi dan Kewirausahaan
- **Nama Tim:** Bismillah Engineer Juara
- **Pengembang:** Pendri Mikola (Universitas Muhammadiyah Banjarmasin)
- **Live Demo / Video Demo:** *(isi tautan aktif / YouTube di sini)*

---

## Fitur Utama

### Publik & Semua Pengguna
- **Katalog Interaktif & Countdown Live** yang sinkron dengan waktu server (`Asia/Makassar` / WITA).
- **Dynamic Pricing Otomatis** untuk item bertipe *Harian*:
  - Sisa > 4 jam: diskon **20%**
  - Sisa 2–4 jam: diskon **40%**
  - Sisa < 2 jam (*Flash Rescue*): diskon **60%**
  - Harga otomatis tertahan pada batas harga minimum (*floor price*) yang ditentukan penjual.
- **Explainable Pricing** ("Mengapa Harga Ini?") untuk menampilkan alur perhitungan diskon secara transparan.
- **Auto-Lock Keamanan Pangan:** Item yang melewati batas aman konsumsi (`safe_until`) otomatis berubah status menjadi *Expired* dan tidak dapat diklaim.
- **Mode Paket Misteri**, **Filter Alergen Aktif** (kacang, gluten, susu, dan lainnya), **Tag Diet** (Halal, Vegetarian, Tidak Pedas), dan **Mode "Tanggal Tua"** (*Budget Cap Combo*).
- **Fast-Forward Time Simulator** khusus mode demo untuk menguji perubahan diskon dan auto-lock tanpa menunggu berjam-jam.
- **Dasbor Dampak Sosial & Ekonomi (`/dampak`)** berbasis Chart.js (kg pangan terselamatkan, estimasi CO₂e dicegah, omzet UMKM terjaga, serta sebaran pengguna).
- **Dukungan Dark Mode & Light Mode.**

### Pembeli
- Klaim *self-pickup* anti-rebutan (`DB::transaction` + `lockForUpdate()` + `throttle`) dengan **QR Code** dan kode ambil unik **`SR-XXXX`**.
- Tombol pintas **WhatsApp (`wa.me`)** untuk mengirim kode ambil ke penjual.
- **Batal Aman 5 Menit** untuk pembatalan cepat tanpa merugikan penjual.
- **Panduan Simpan & Reheat** pasca-klaim serta opsi **Mode BYOC** (Bawa Wadah Sendiri).
- **Smart Pantry AI:** Mencatat bahan makanan di rumah, memberikan saran olahan cepat, dan mencocokkannya dengan menu aktif SisaRasa.
- Riwayat klaim dan pelaporan anomali.

### Penjual (Mitra UMKM)
- Onboarding profil toko dan manajemen stok (*Harian* / *Tahan Lama*, mode *Diskon* / *Paket Misteri* / *Donasi*).
- **Quick-Input:** 1-klik kloning stok dari hari sebelumnya.
- **Checklist Kesegaran 3 Detik** dengan cap waktu verifikasi.
- **Kalkulator Kerugian Before-After** sebelum stok dipublikasikan.
- **AI Deskripsi Menu & Copy Promosi WA** siap salin langsung dari form stok.
- Verifikasi pengambilan via **QR Scanner kamera** maupun input manual kode `SR-XXXX`.
- Grafik tren penjualan (Chart.js), **No-Show Shield** (skor komitmen COD), serta **AI Evaluasi & Prediksi Porsi**.

### Admin
- Verifikasi pendaftaran mitra UMKM (Setujui, Nonaktifkan, Edit via Modal, Hapus).
- Kelola toko dan **AI Analisis Sentimen Ulasan Mitra**.
- Kelola pengguna dilengkapi fitur **Ban Berdurasi** otomatis.
- Penanganan laporan anomali dan **AI Ringkasan Eksekutif Lintas Toko**.

---

## Teknologi & Pustaka

- **Backend:** Laravel (PHP 8.4), arsitektur MVC & Service Layer (`DiscountService`, `GeminiService`)
- **Frontend:** Blade Templating, Tailwind CSS (Responsive & Dark Mode)
- **Database:** MySQL
- **Visualisasi Data:** Chart.js
- **AI Integration:** Google Gemini API (`gemini-2.0-flash`) dengan *fallback* lokal otomatis

---

## Instalasi Lokal

### 1. Clone Repositori
```bash
git clone [https://github.com/pendrimikola9-villain/sisarasa.git](https://github.com/pendrimikola9-villain/sisarasa.git)
cd sisarasa
```

### 2. Pasang Dependensi
```bash
composer install
```

### 3. Konfigurasi Environment
Salin file `.env.example` menjadi `.env`, lalu buat *application key*:
```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database MySQL dan variabel berikut di `.env`:
```env
APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sisarasa
DB_USERNAME=root
DB_PASSWORD=

GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.0-flash
```
> **Catatan:** `GEMINI_API_KEY` bersifat opsional. Apabila dikosongkan atau kuota API habis, seluruh fitur AI tetap berjalan normal menggunakan *fallback* lokal otomatis.

### 4. Migrasi Database & Data Awal (Seeder)
Pastikan database `sisarasa` sudah dibuat di MySQL/phpMyAdmin, lalu jalankan:
```bash
php artisan migrate --seed
php artisan storage:link
```

### 5. Bersihkan Cache & Jalankan Server
```bash
php artisan config:clear
php artisan serve
```

Buka aplikasi melalui browser di `http://127.0.0.1:8000`.

---

## Catatan Keamanan & Pengujian

- Pastikan selalu mengakses aplikasi melalui host yang konsisten sesuai `APP_URL` (`http://127.0.0.1:8000`) agar *session cookie* login tidak terpisah antara `localhost` dan `127.0.0.1`.
- Jangan pernah mengunggah file `.env` atau API key ke repositori publik.
- Seluruh angka pada halaman `/dampak` di lingkungan lokal bersumber dari data pengujian (*seed data*) berbasis konteks UMKM Banjarmasin.

---

## Lisensi

Dikembangkan untuk keperluan **IT Competition 2026**.

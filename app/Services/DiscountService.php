<?php

namespace App\Services;

use App\Models\FoodItem;
use App\Models\Reservation;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class DiscountService
{
    public const TIMEZONE = 'Asia/Makassar';

    /**
     * Hitung sisa detik menuju batas aman konsumsi (WITA).
     * Bernilai <= 0 jika sudah melewati expires_at.
     */
    public function remainingSeconds(FoodItem $item, ?CarbonInterface $now = null): int
    {
        $reference = $this->resolveNow($now);
        $expiresAt = $item->expires_at instanceof CarbonInterface
            ? Carbon::instance($item->expires_at)->setTimezone(self::TIMEZONE)
            : Carbon::parse($item->expires_at, self::TIMEZONE);

        return (int) $reference->diffInSeconds($expiresAt, false);
    }

    /**
     * Hitung sisa menit dibulatkan ke atas agar 45 detik tetap terbaca 1 menit.
     */
    public function remainingMinutes(FoodItem $item, ?CarbonInterface $now = null): int
    {
        $seconds = $this->remainingSeconds($item, $now);

        return $seconds <= 0 ? 0 : (int) ceil($seconds / 60);
    }

    public function isExpired(FoodItem $item, ?CarbonInterface $now = null): bool
    {
        return $this->remainingSeconds($item, $now) <= 0;
    }

    /**
     * Tentukan persentase diskon otomatis berdasarkan sisa waktu & tipe item.
     */
    public function discountPercent(FoodItem $item, ?CarbonInterface $now = null): int
    {
        if ($item->is_donation) {
            return 100;
        }

        if ($item->item_type === 'durable') {
            return 0;
        }

        $seconds = $this->remainingSeconds($item, $now);

        if ($seconds <= 0) {
            return 60;
        }

        $minutes = $seconds / 60;

        return match (true) {
            $minutes > 240 => 0,   // > 4 jam (Hijau - normal)
            $minutes > 120 => 20,  // 2 - 4 jam (Warm Amber - mulai kritis)
            $minutes > 60 => 40,   // 1 - 2 jam (Berry Red - Flash Rescue)
            default => 60,         // <= 1 jam (Berry Red - Flash Rescue akhir)
        };
    }

    /**
     * Hitung harga jual saat ini (Rupiah bulat, tidak pernah turun di bawah floor_price).
     */
    public function calculatePrice(FoodItem $item, ?CarbonInterface $now = null): int
    {
        if ($item->is_donation) {
            return 0;
        }

        $originalPrice = (int) $item->original_price;

        if ($item->item_type === 'durable') {
            return $originalPrice;
        }

        $percent = $this->discountPercent($item, $now);

        if ($percent <= 0) {
            return $originalPrice;
        }

        $discounted = (int) round($originalPrice * (1 - ($percent / 100)));

        // Rapikan ke kelipatan Rp100 terdekat untuk harga >= Rp1.000
        if ($discounted >= 1000) {
            $discounted = (int) round($discounted / 100) * 100;
        }

        // Batas bawah tidak boleh melebihi harga normal
        $safeFloor = min((int) $item->floor_price, $originalPrice);

        return max($safeFloor, min($discounted, $originalPrice));
    }

    /**
     * Persentase diskon aktual setelah memperhitungkan batas floor_price.
     * Dipakai untuk label "Hemat X%" agar selalu jujur sesuai harga nyata.
     */
    public function effectiveDiscountPercent(FoodItem $item, ?CarbonInterface $now = null): int
    {
        if ($item->is_donation) {
            return 100;
        }

        $originalPrice = (int) $item->original_price;

        if ($originalPrice <= 0) {
            return 0;
        }

        $currentPrice = $this->calculatePrice($item, $now);

        return (int) round((($originalPrice - $currentPrice) / $originalPrice) * 100);
    }

    /**
     * Level urgensi untuk indikator warna countdown & status kartu di UI.
     */
    public function urgencyLevel(FoodItem $item, ?CarbonInterface $now = null): string
    {
        if ($item->status === 'sold_out' || $item->stock <= 0) {
            return 'sold_out';
        }

        if ($item->status === 'expired' || $this->isExpired($item, $now)) {
            return 'expired';
        }

        $minutes = $this->remainingSeconds($item, $now) / 60;

        return match (true) {
            $minutes <= 120 => 'critical', // <= 2 jam (Berry Red #E11D48)
            $minutes <= 240 => 'warning',  // 2 - 4 jam (Warm Amber #F59E0B)
            default => 'safe',             // > 4 jam (Emerald)
        };
    }

    /**
     * Sinkronkan satu item ke database (harga terbaru & auto-lock saat kedaluwarsa).
     * Item 'hidden' dan 'sold_out' tidak ditimpa statusnya agar analitik tetap akurat.
     */
    public function sync(FoodItem $item, ?CarbonInterface $now = null): FoodItem
    {
        if (in_array($item->status, ['hidden', 'sold_out'], true)) {
            return $item;
        }

        if ($item->status === 'available' && $item->stock <= 0) {
            $item->status = 'sold_out';
            $item->save();

            return $item;
        }

        if ($item->status === 'available' && $this->isExpired($item, $now)) {
            $item->status = 'expired';
            $item->save();

            return $item;
        }

        if ($item->status === 'available') {
            $newPrice = $this->calculatePrice($item, $now);

            if ((int) $item->current_price !== $newPrice) {
                $item->current_price = $newPrice;
                $item->save();
            }
        }

        return $item;
    }

    /**
     * Tandai klaim 'pending' yang melewati expires_at menjadi 'expired' (no-show).
     * Stok tidak dikembalikan ke 'available' karena item sudah melewati batas aman konsumsi.
     */
    public function syncExpiredReservations(?CarbonInterface $now = null): int
    {
        $reference = $this->resolveNow($now);
        $nowAppTz = $reference->copy()->setTimezone((string) config('app.timezone', 'UTC'));
        $updated = 0;

        Reservation::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->chunkById(100, function ($reservations) use ($reference, $nowAppTz, &$updated) {
                foreach ($reservations as $reservation) {
                    if (! $this->isTimestampExpired($reservation->expires_at, $reference)) {
                        continue;
                    }

                    $affected = Reservation::whereKey($reservation->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'expired',
                            'updated_at' => $nowAppTz,
                        ]);

                    $updated += $affected;
                }
            });

        return $updated;
    }

    /**
     * Sinkronkan semua item 'available' dan klaim 'pending' yang lewat waktu.
     * Mengembalikan total baris (item + reservasi) yang berubah harga atau status.
     */
    public function syncAllActive(?CarbonInterface $now = null): int
    {
        $reference = $this->resolveNow($now);
        $updated = 0;

        FoodItem::where('status', 'available')
            ->chunkById(100, function ($items) use ($reference, &$updated) {
                foreach ($items as $item) {
                    $originalStatus = $item->status;
                    $originalPrice = (int) $item->current_price;

                    $this->sync($item, $reference);

                    if ($item->status !== $originalStatus || (int) $item->current_price !== $originalPrice) {
                        $updated++;
                    }
                }
            });

        $updated += $this->syncExpiredReservations($reference);

        return $updated;
    }

    private function isTimestampExpired(mixed $expiresAt, CarbonInterface $reference): bool
    {
        if (! $expiresAt) {
            return false;
        }

        $target = $expiresAt instanceof CarbonInterface
            ? Carbon::instance($expiresAt)->setTimezone(self::TIMEZONE)
            : Carbon::parse($expiresAt, self::TIMEZONE);

        return (int) $reference->diffInSeconds($target, false) <= 0;
    }

    private function resolveNow(?CarbonInterface $now): Carbon
    {
        return $now
            ? Carbon::instance($now)->setTimezone(self::TIMEZONE)
            : Carbon::now(self::TIMEZONE);
    }
}
<?php

namespace App\Services;

use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NoShowShieldService
{
    public const GRACE_QUOTA = 1;

    public const GRACE_DAYS = 7;

    public const CANCEL_PENALTY = 10;

    public const NO_SHOW_PENALTY = 20;

    /**
     * Hitung status No-Show Shield langsung dari database untuk satu pembeli.
     *
     * @return array<string, mixed>
     */
    public function forBuyer(int $buyerId): array
    {
        $reservations = Reservation::where('buyer_id', $buyerId)->get();

        return $this->calculate($reservations);
    }

    /**
     * Hitung peta No-Show Shield untuk banyak pembeli sekaligus (Seller/Admin).
     *
     * @return array<int, array<string, mixed>>
     */
    public function forBuyers(Collection $buyerIds): array
    {
        if ($buyerIds->isEmpty()) {
            return [];
        }

        $grouped = Reservation::whereIn('buyer_id', $buyerIds)
            ->get()
            ->groupBy('buyer_id');

        $map = [];
        foreach ($buyerIds as $buyerId) {
            $map[(int) $buyerId] = $this->calculate($grouped->get($buyerId, collect()));
        }

        return $map;
    }

    /**
     * Hitung skor No-Show Shield (0-100, Opsi 1: base 100 + kuota batal aman 1x / 7 hari, lewat kuota -10, no-show -20).
     *
     * @return array{
     *     score: int,
     *     label: string,
     *     badge: string,
     *     tone: string,
     *     limit_note: string,
     *     completed: int,
     *     no_show: int,
     *     cancelled: int,
     *     active_count: int,
     *     recent_cancelled: int,
     *     grace_quota: int,
     *     grace_remaining: int,
     *     max_active_claims: int|null,
     *     max_qty_per_claim: int|null,
     *     can_claim_combo: bool
     * }
     */
    public function calculate(Collection $reservations): array
    {
        $graceQuota = self::GRACE_QUOTA;
        $windowStart = Carbon::now(DiscountService::TIMEZONE)->subDays(self::GRACE_DAYS);

        $activeCount = $reservations->where('status', 'pending')->count();
        $completed = $reservations->where('status', 'completed')->count();
        $cancelled = $reservations->where('status', 'cancelled')->count();
        $noShow = $reservations->whereIn('status', ['expired', 'no_show'])->count();

        $recentCancelled = $reservations
            ->where('status', 'cancelled')
            ->filter(function ($r) use ($windowStart) {
                $ts = $r->updated_at ?? $r->created_at;
                return $ts && Carbon::parse($ts)->setTimezone(DiscountService::TIMEZONE)->gte($windowStart);
            })
            ->count();

        $graceRemaining = max(0, $graceQuota - $recentCancelled);
        $graceText = $graceRemaining > 0
            ? "Sisa batal aman 7 hari: {$graceRemaining}/{$graceQuota} (lewat kuota −" . self::CANCEL_PENALTY . ')'
            : "Kuota batal aman 7 hari habis (0/{$graceQuota}) • batal berikutnya −" . self::CANCEL_PENALTY;

        if (($completed + $cancelled + $noShow) === 0) {
            return [
                'score' => 100,
                'label' => 'Baru (Terpercaya)',
                'badge' => 'COD Aman',
                'tone' => 'violet',
                'limit_note' => "Bebas klaim & kombo • {$graceText}",
                'completed' => 0,
                'no_show' => 0,
                'cancelled' => 0,
                'active_count' => $activeCount,
                'recent_cancelled' => 0,
                'grace_quota' => $graceQuota,
                'grace_remaining' => $graceRemaining,
                'max_active_claims' => null,
                'max_qty_per_claim' => null,
                'can_claim_combo' => true,
            ];
        }

        // Hitung kronologis agar bonus +5 tidak menumpuk di atas 100 untuk menutupi no-show.
        $score = 100;
        $recentCancelSeen = 0;

        $ordered = $reservations->sortBy(function ($r) {
            $ts = $r->picked_up_at ?? $r->updated_at ?? $r->created_at;
            return [$ts ? Carbon::parse($ts)->getTimestamp() : 0, (int) $r->id];
        });

        foreach ($ordered as $res) {
            if ($res->status === 'completed') {
                $score = min(100, $score + 5);
            } elseif (in_array($res->status, ['expired', 'no_show'], true)) {
                $score = max(0, $score - self::NO_SHOW_PENALTY);
            } elseif ($res->status === 'cancelled') {
                $ts = $res->updated_at ?? $res->created_at;
                $isRecent = $ts && Carbon::parse($ts)->setTimezone(DiscountService::TIMEZONE)->gte($windowStart);

                if ($isRecent) {
                    $recentCancelSeen++;
                    if ($recentCancelSeen > $graceQuota) {
                        $score = max(0, $score - self::CANCEL_PENALTY);
                    }
                }
            }
        }

        if ($score >= 80) {
            $label = 'Terpercaya';
            $badge = 'COD Aman';
            $tone = 'emerald';
            $limitNote = "Bebas klaim & kombo • {$graceText}";
            $maxActiveClaims = null;
            $maxQtyPerClaim = null;
            $canClaimCombo = true;
        } elseif ($score >= 50) {
            $label = 'Waspada';
            $badge = 'COD Waspada';
            $tone = 'amber';
            $limitNote = "Maks. 2 klaim aktif & kombo dikunci • {$graceText}";
            $maxActiveClaims = 2;
            $maxQtyPerClaim = null;
            $canClaimCombo = false;
        } else {
            $label = 'Risiko No-Show';
            $badge = 'COD Dibatasi';
            $tone = 'rose';
            $limitNote = "Maks. 1 klaim aktif (1 porsi) & kombo dikunci • {$graceText}";
            $maxActiveClaims = 1;
            $maxQtyPerClaim = 1;
            $canClaimCombo = false;
        }

        return [
            'score' => $score,
            'label' => $label,
            'badge' => $badge,
            'tone' => $tone,
            'limit_note' => $limitNote,
            'completed' => $completed,
            'no_show' => $noShow,
            'cancelled' => $cancelled,
            'active_count' => $activeCount,
            'recent_cancelled' => $recentCancelled,
            'grace_quota' => $graceQuota,
            'grace_remaining' => $graceRemaining,
            'max_active_claims' => $maxActiveClaims,
            'max_qty_per_claim' => $maxQtyPerClaim,
            'can_claim_combo' => $canClaimCombo,
        ];
    }
}
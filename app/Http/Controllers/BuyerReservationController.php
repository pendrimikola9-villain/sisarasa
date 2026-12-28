<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BuyerReservationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $query = Reservation::with(['foodItem', 'store', 'review'])
            ->where('buyer_id', $request->user()->id)
            ->latest();

        if (in_array($status, ['pending', 'completed', 'expired'], true)) {
            $query->where('status', $status);
        }

        $reservations = $query->get();

        $byocPortions = (int) Reservation::where('buyer_id', $request->user()->id)
            ->where('is_byoc', true)
            ->whereIn('status', ['pending', 'completed'])
            ->sum('quantity');

        return view('buyer.reservations', [
            'reservations' => $reservations,
            'status' => $status,
            'byocPortions' => $byocPortions,
        ]);
    }
}
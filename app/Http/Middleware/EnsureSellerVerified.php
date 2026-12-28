<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSellerVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSeller()) {
            $store = $user->store;

            if (! $store) {
                return redirect()->route('partner.onboarding')
                    ->with('info', 'Lengkapi profil toko terlebih dahulu sebelum mengakses fitur penjual.');
            }

            if (! $store->is_active) {
                return redirect()->route('partner.pending')
                    ->with('info', 'Toko Anda masih menunggu verifikasi Admin.');
            }
        }

        return $next($request);
    }
}
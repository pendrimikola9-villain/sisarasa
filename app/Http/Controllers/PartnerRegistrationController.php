<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerRegistrationController extends Controller
{
    public function onboarding(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSeller()) {
            return redirect()->route('dashboard');
        }

        $store = $user->store;
        if ($store) {
            return $store->is_active
                ? redirect()->route('dashboard')
                : redirect()->route('partner.pending');
        }

        return view('partner.onboarding', [
            'user' => $user,
        ]);
    }

    public function storeOnboarding(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSeller()) {
            return redirect()->route('dashboard');
        }

        if ($user->store) {
            return redirect()->route('partner.pending');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama toko / UMKM wajib diisi.',
            'address.required' => 'Alamat toko wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'open_time.date_format' => 'Format jam buka harus HH:MM.',
            'close_time.date_format' => 'Format jam tutup harus HH:MM.',
        ]);

        Store::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'description' => $data['description'] ?: 'Mitra UMKM SisaRasa.',
            'open_time' => $data['open_time'] . ':00',
            'close_time' => $data['close_time'] . ':00',
            'is_active' => false, // Menunggu verifikasi Admin
        ]);

        return redirect()->route('partner.pending')
            ->with('success', 'Data toko berhasil dikirim! Menunggu verifikasi Admin.');
    }

    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSeller()) {
            return redirect()->route('dashboard');
        }

        $store = $user->store;
        if (! $store) {
            return redirect()->route('partner.onboarding');
        }

        if ($store->is_active) {
            return redirect()->route('dashboard')
                ->with('success', 'Toko Anda sudah diverifikasi Admin! Selamat berjualan di SisaRasa.');
        }

        return view('partner.pending', [
            'store' => $store,
        ]);
    }
}
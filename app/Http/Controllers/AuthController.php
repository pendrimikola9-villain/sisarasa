<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $user = Auth::user();
        if (! empty($user->is_banned)) {
            $reason = $user->banned_reason ?: 'Akun Anda diblokir oleh Admin.';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => "Akun dibanned: {$reason}"])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($user->isSeller()) {
            $store = $user->store;
            if (! $store) {
                return redirect()->route('partner.onboarding')
                    ->with('info', 'Akun siap. Lengkapi formulir registrasi mitra toko terlebih dahulu.');
            }
            if (! $store->is_active) {
                return redirect()->route('partner.pending')
                    ->with('info', 'Data toko Anda sedang menunggu verifikasi Admin.');
            }
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(['buyer', 'seller'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'is_banned' => false,
            'password' => Hash::make($data['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isSeller()) {
            return redirect()->route('partner.onboarding')
                ->with('success', 'Akun Mitra dibuat! Silakan lengkapi formulir registrasi toko untuk verifikasi Admin.');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat. Selamat datang di SisaRasa!');
    }

    /**
     * Login 1 Klik untuk juri (Demo Sandbox) menggunakan akun hasil seeder.
     */
    public function demoLogin(Request $request, string $role): RedirectResponse
    {
        $map = [
            'buyer' => 'pembeli@sisarasa.test',
            'seller' => 'penjual@sisarasa.test',
            'admin' => 'admin@sisarasa.test',
        ];

        if (! isset($map[$role])) {
            abort(404);
        }

        $user = User::where('email', $map[$role])->first();

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Akun demo belum tersedia. Jalankan php artisan migrate:fresh --seed.');
        }

        if (! empty($user->is_banned)) {
            return redirect()->route('login')
                ->with('error', 'Akun demo ini sedang dibanned.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $label = match ($role) {
            'buyer' => 'Pembeli',
            'seller' => 'Penjual UMKM',
            'admin' => 'Admin',
        };

        return redirect()->route('dashboard')
            ->with('success', "Masuk ke Demo Sandbox sebagai {$label} ({$user->name}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda telah keluar dari akun.');
    }
}
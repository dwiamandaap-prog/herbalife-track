<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Throwable;

/** UC-01 Login dan UC-02 Logout (SD-01). */
class AuthController extends Controller
{
    public function tampilkanLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $pesanUmum = 'Email atau password salah.';

        try {
            $pengguna = Pengguna::where('email', strtolower(trim($data['email'])))->first();
        } catch (Throwable $e) {
            report($e);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Sistem sedang mengalami gangguan. Silakan coba lagi.']);
        }

        // Alur alternatif 4a: pesan sama untuk email salah / password salah / belum punya password.
        if (! $pengguna || $pengguna->password_hash === null
            || ! Hash::check($data['password'], $pengguna->password_hash)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => $pesanUmum]);
        }

        // Alur eksepsi 4b: akun nonaktif.
        if (! $pengguna->status_aktif) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda nonaktif. Silakan hubungi admin.']);
        }

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->intended($this->tujuan($pengguna));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }

    /** Arah awal sesuai peran (langkah 5 UC-01). */
    public function beranda(Request $request): RedirectResponse
    {
        return redirect($this->tujuan($request->user()));
    }

    private function tujuan(Pengguna $pengguna): string
    {
        return $pengguna->adalahAdmin()
            ? route('admin.dashboard')
            : route('riwayat.index');
    }
}

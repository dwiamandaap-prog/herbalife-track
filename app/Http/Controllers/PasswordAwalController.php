<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** UC-05 Atur Password Awal (halaman P-02), dibuka dari tautan email. */
class PasswordAwalController extends Controller
{
    public function tampilkan(string $token): View
    {
        $pengguna = $this->cariPengguna($token);

        return view('auth.atur-password', [
            'token' => $token,
            'tautanValid' => $pengguna !== null,
        ]);
    }

    public function simpan(Request $request, string $token): RedirectResponse
    {
        $pengguna = $this->cariPengguna($token);

        if (! $pengguna) {
            return redirect()->route('password.awal', $token)
                ->withErrors(['password' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta admin mengirim ulang tautan.']);
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.numbers' => 'Password harus mengandung angka.',
        ]);

        $pengguna->aturPassword($data['password']);

        return redirect()->route('login')
            ->with('status', 'Password berhasil dibuat. Silakan masuk.');
    }

    private function cariPengguna(string $token): ?Pengguna
    {
        $pengguna = Pengguna::dariToken($token);

        if (! $pengguna || ! $pengguna->status_aktif || ! $pengguna->tokenMasihBerlaku()) {
            return null;
        }

        return $pengguna;
    }
}

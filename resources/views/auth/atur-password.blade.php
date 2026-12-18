@extends('layouts.guest')
@section('judul', 'Atur Password - HerbaLife Track')

@section('isi')
    <h1 class="mb-2 text-lg font-bold">Buat Password Akun</h1>

    @if (! $tautanValid)
        <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
            Tautan tidak valid atau sudah kedaluwarsa. Silakan minta admin mengirim ulang tautan pembuatan password.
        </div>
        <a href="{{ route('login') }}" class="mt-4 inline-block text-sm text-sky-700 underline">Ke halaman masuk</a>
    @else
        <p class="mb-4 text-sm text-slate-600">Akun Anda sudah didaftarkan admin. Buat password untuk memakai aplikasi.</p>

        <form method="POST" action="{{ route('password.awal.simpan', $token) }}" class="space-y-4" novalidate>
            @csrf
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password baru (minimal 8 karakter, huruf dan angka)</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium">Konfirmasi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
            </div>

            @if ($errors->any())
                <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ $errors->first() }}</div>
            @endif

            <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan Password</button>
        </form>
    @endif
@endsection

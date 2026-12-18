@extends('layouts.guest')
@section('judul', 'Masuk - HerbaLife Track')

@section('isi')
    <h1 class="mb-4 text-lg font-bold">Masuk ke HerbaLife Track</h1>

    <form method="POST" action="{{ route('login.proses') }}" class="space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
        </div>

        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Masuk</button>
        <p class="text-xs text-slate-500">Lupa password? Hubungi admin komunitas.</p>
    </form>
@endsection

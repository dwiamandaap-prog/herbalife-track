<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'HerbaLife Track')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <header class="bg-slate-900 px-4 py-3 text-sm font-semibold text-white">HerbaLife Track</header>
    <main class="mx-auto flex w-full max-w-md flex-col px-4 py-10">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            @include('partials.pesan')
            @yield('isi')
        </div>
    </main>
</body>
</html>

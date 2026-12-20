@props(['id', 'name' => null, 'autocomplete' => 'current-password'])

<div class="relative">
    <input id="{{ $id }}" name="{{ $name ?? $id }}" type="password" autocomplete="{{ $autocomplete }}" required
           class="w-full rounded-md border border-slate-300 px-3 py-2 pr-24 text-sm focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
    <button type="button" data-toggle-password="{{ $id }}" aria-controls="{{ $id }}" aria-pressed="false"
            class="absolute inset-y-0 right-0 rounded-r-md px-3 text-xs font-medium text-slate-500 hover:text-slate-900 focus:outline-none focus:ring-1 focus:ring-sky-500">Tampilkan</button>
</div>

@once
    <script>
        document.addEventListener('click', function (e) {
            var tombol = e.target.closest('[data-toggle-password]');
            if (!tombol) return;
            var input = document.getElementById(tombol.dataset.togglePassword);
            if (!input) return;
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.textContent = tampil ? 'Sembunyikan' : 'Tampilkan';
            tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        });
    </script>
@endonce
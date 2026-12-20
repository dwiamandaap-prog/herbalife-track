{{-- Panduan arti physique rating 1-9. Variabel opsional: $ratingSaatIni (angka atau null). --}}
@php
    $sel = [
        1 => ['Lemak tinggi, otot rendah', 'Perlu menurunkan lemak dan membangun otot'],
        2 => ['Lemak tinggi, otot standar', 'Otot cukup, lemak berlebih'],
        3 => ['Lemak tinggi, otot tinggi', 'Berotot, tetapi lemak masih tinggi'],
        4 => ['Lemak standar, otot rendah', 'Lemak normal, otot perlu ditambah'],
        5 => ['Lemak standar, otot standar', 'Komposisi seimbang'],
        6 => ['Lemak standar, otot tinggi', 'Berotot dengan lemak normal'],
        7 => ['Lemak rendah, otot rendah', 'Ramping, otot perlu ditambah'],
        8 => ['Lemak rendah, otot standar', 'Ramping dan bugar'],
        9 => ['Lemak rendah, otot tinggi', 'Atletis: lemak rendah, otot tinggi'],
    ];
    $baris = [0 => 'Lemak tinggi', 1 => 'Lemak standar', 2 => 'Lemak rendah'];
    $kolom = ['Otot rendah', 'Otot standar', 'Otot tinggi'];
@endphp

<div class="mt-4">
    <h3 class="mb-1 text-sm font-semibold">Arti angka physique rating</h3>
    <p class="mb-2 text-xs text-slate-500">
        Angka menggambarkan perpaduan kadar lemak (baris) dan massa otot (kolom). Makin besar angkanya, makin rendah lemak dan makin tinggi otot.
        Ketuk satu kotak untuk memilihnya sebagai target.
    </p>

    <div class="overflow-x-auto">
        <div class="grid min-w-[30rem] grid-cols-[5.5rem_repeat(3,minmax(0,1fr))] gap-1.5 text-xs">
            <div></div>
            @foreach ($kolom as $k)
                <div class="px-1 pb-1 text-center font-medium text-slate-500">{{ $k }}</div>
            @endforeach

            @foreach ($baris as $i => $namaBaris)
                <div class="flex items-center pr-1 font-medium text-slate-500">{{ $namaBaris }}</div>
                @foreach (range(0, 2) as $j)
                    @php $n = $i * 3 + $j + 1; @endphp
                    <button type="button" data-pilih-rating="{{ $n }}"
                            class="rounded-md border border-slate-200 bg-slate-50 p-2 text-left hover:border-sky-400 hover:bg-sky-50 focus:outline-none focus:ring-2 focus:ring-sky-500 {{ (int) ($ratingSaatIni ?? 0) === $n ? 'ring-2 ring-amber-400' : '' }}">
                        <span class="flex items-center gap-1.5">
                            <span class="text-lg font-bold text-slate-900">{{ $n }}</span>
                            @if ((int) ($ratingSaatIni ?? 0) === $n)
                                <span class="rounded bg-amber-100 px-1 text-[10px] font-semibold text-amber-900">Kondisi Anda</span>
                            @endif
                        </span>
                        <span class="mt-0.5 block font-medium text-slate-700">{{ $sel[$n][0] }}</span>
                        <span class="block text-slate-500">{{ $sel[$n][1] }}</span>
                    </button>
                @endforeach
            @endforeach
        </div>
    </div>

    <p class="mt-2 text-xs text-slate-500">
        Pilih target yang realistis. Angka 9 tidak selalu cocok untuk semua orang; diskusikan dengan admin komunitas bila ragu.
    </p>
</div>

<script>
    (function () {
        var pilih = document.getElementById('physique_target');
        var tombol = document.querySelectorAll('[data-pilih-rating]');
        if (!pilih) return;

        function tandai() {
            tombol.forEach(function (b) {
                var aktif = b.dataset.pilihRating === pilih.value;
                b.classList.toggle('border-sky-600', aktif);
                b.classList.toggle('bg-sky-100', aktif);
                b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
        }
        tombol.forEach(function (b) {
            b.addEventListener('click', function () { pilih.value = b.dataset.pilihRating; tandai(); });
        });
        pilih.addEventListener('change', tandai);
        tandai();
    })();
</script>
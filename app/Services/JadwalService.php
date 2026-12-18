<?php

namespace App\Services;

use App\Models\JadwalPemeriksaan;
use App\Models\Komunitas;
use App\Support\Tanggal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class JadwalService
{
    public function __construct(private PengingatService $pengingat)
    {
    }

    /**
     * FR-15 (buatJadwalDefault): melengkapi sesi default mendatang. Idempoten:
     * tanggal default yang sudah punya baris (termasuk yang sudah digeser) dilewati.
     */
    public function pastikanJadwalDefault(Komunitas $komunitas): void
    {
        $hari = Tanggal::nomorHari($komunitas->hari_default);
        if ($hari === null) {
            Log::warning('hari_default komunitas tidak dikenali: '.$komunitas->hari_default);

            return;
        }

        $sudahAda = JadwalPemeriksaan::where('id_komunitas', $komunitas->id_komunitas)
            ->whereNotNull('tanggal_default')
            ->pluck('tanggal_default')
            ->map(fn ($t) => substr((string) $t, 0, 10))
            ->all();

        $kandidat = [];
        $hari_ini = today();
        while (count($kandidat) < (int) config('jadwal.jumlah_mendatang')) {
            if ($hari_ini->dayOfWeekIso === $hari) {
                $kandidat[] = $hari_ini->toDateString();
            }
            $hari_ini = $hari_ini->copy()->addDay();
        }

        foreach ($kandidat as $tanggal) {
            if (in_array($tanggal, $sudahAda, true)) {
                continue;
            }

            JadwalPemeriksaan::create([
                'id_komunitas' => $komunitas->id_komunitas,
                'tanggal' => $tanggal,
                'waktu' => $komunitas->jam_default,
                'lokasi' => $komunitas->lokasi,
                'jenis_jadwal' => 'default',
                'tanggal_default' => $tanggal,
            ]);
        }
    }

    /** UC-15 (getMendatang): jadwal hari ini dan seterusnya, urut tanggal. */
    public function mendatang(Komunitas $komunitas): Collection
    {
        return JadwalPemeriksaan::where('id_komunitas', $komunitas->id_komunitas)
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')->orderBy('waktu')
            ->get();
    }

    /**
     * FR-16 (override). Mengembalikan jumlah pengingat yang direset ke belum_dikirim.
     * Bila hasil ubahan sama dengan jadwal default aslinya, jenis kembali menjadi default.
     */
    public function perbarui(Komunitas $komunitas, JadwalPemeriksaan $jadwal, string $tanggal, string $waktu): int
    {
        return DB::transaction(function () use ($komunitas, $jadwal, $tanggal, $waktu) {
            $sepertiDefault = $tanggal === substr((string) $jadwal->tanggal_default, 0, 10)
                && $waktu === substr((string) $komunitas->jam_default, 0, 5);

            $jadwal->update([
                'tanggal' => $tanggal,
                'waktu' => $waktu.':00',
                'jenis_jadwal' => $sepertiDefault ? 'default' : 'override',
            ]);

            return $this->pengingat->sinkronkanSetelahJadwalBerubah($komunitas, $jadwal->refresh());
        });
    }
}
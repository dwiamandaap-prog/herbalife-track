<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_keanggotaan', function (Blueprint $t) {
            $t->increments('id_periode');
            $t->unsignedInteger('id_anggota');
            $t->date('tanggal_aktif');
            $t->date('tanggal_nonaktif')->nullable(); // null = periode masih berjalan
            $t->foreign('id_anggota')->references('id_pengguna')->on('anggota');
            $t->index(['id_anggota', 'tanggal_aktif']);
        });

        // Anggota yang sudah ada: tanggal aktif diperkirakan dari pemeriksaan pertama (atau hari ini),
        // tanggal nonaktif (bila akun sudah nonaktif) tidak diketahui sehingga diisi hari ini.
        $hariIni = now()->toDateString();

        $anggota = DB::table('anggota')
            ->join('pengguna', 'pengguna.id_pengguna', '=', 'anggota.id_pengguna')
            ->select('anggota.id_pengguna', 'pengguna.status_aktif')
            ->get();

        foreach ($anggota as $a) {
            $pertama = DB::table('hasil_pemeriksaan')->where('id_anggota', $a->id_pengguna)->min('tanggal_pemeriksaan');
            $aktif = $pertama ? min(substr((string) $pertama, 0, 10), $hariIni) : $hariIni;

            DB::table('periode_keanggotaan')->insert([
                'id_anggota' => $a->id_pengguna,
                'tanggal_aktif' => $aktif,
                'tanggal_nonaktif' => $a->status_aktif ? null : $hariIni,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_keanggotaan');
    }
};
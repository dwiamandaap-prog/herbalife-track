<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_pemeriksaan', function (Blueprint $t) {
            $t->increments('id_pemeriksaan');
            $t->unsignedInteger('id_anggota');
            $t->unsignedInteger('id_admin');
            $t->unsignedInteger('id_jadwal')->nullable();
            $t->date('tanggal_pemeriksaan');
            $t->unsignedTinyInteger('usia');
            $t->decimal('tinggi_badan', 4, 1);
            $t->decimal('berat_badan', 5, 1);
            $t->decimal('lemak_tubuh', 4, 1);
            $t->decimal('kadar_air', 4, 1);
            $t->decimal('massa_otot', 4, 1);
            $t->unsignedTinyInteger('physique_rating');
            $t->unsignedSmallInteger('kalori_istirahat');
            $t->unsignedTinyInteger('usia_metabolisme');
            $t->decimal('massa_tulang', 3, 1);
            $t->unsignedTinyInteger('lemak_perut');
            $t->boolean('status_hapus')->default(false);
            $t->foreign('id_anggota')->references('id_pengguna')->on('anggota');
            $t->foreign('id_admin')->references('id_pengguna')->on('pengguna');
            $t->foreign('id_jadwal')->references('id_jadwal')->on('jadwal_pemeriksaan');
            $t->index(['id_anggota', 'tanggal_pemeriksaan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_pemeriksaan');
    }
};

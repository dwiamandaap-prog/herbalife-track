<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan', function (Blueprint $t) {
            $t->increments('id_laporan');
            $t->unsignedInteger('id_pengguna');
            $t->unsignedInteger('id_anggota')->nullable();
            $t->enum('jenis_laporan', ['pemeriksaan_pribadi', 'pemeriksaan_anggota', 'analitik_komunitas']);
            $t->enum('format', ['pdf', 'xlsx']);
            $t->date('rentang_awal')->nullable();
            $t->date('rentang_akhir')->nullable();
            $t->dateTime('tanggal_dibuat');
            $t->foreign('id_pengguna')->references('id_pengguna')->on('pengguna');
            $t->foreign('id_anggota')->references('id_pengguna')->on('anggota');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};

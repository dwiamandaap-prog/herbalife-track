<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengingat_jadwal', function (Blueprint $t) {
            $t->increments('id_pengingat');
            $t->unsignedInteger('id_jadwal');
            $t->unsignedInteger('id_anggota');
            $t->unsignedInteger('id_admin')->nullable();
            $t->unsignedInteger('id_template');
            $t->enum('jenis', ['H-1', 'HARI-H']);
            $t->text('isi_pesan');
            $t->enum('status_kirim', ['belum_dikirim', 'sudah_dikirim', 'dilewati', 'kedaluwarsa'])
                ->default('belum_dikirim');
            $t->dateTime('waktu_status')->nullable();
            $t->unique(['id_jadwal', 'id_anggota', 'jenis']);
            $t->foreign('id_jadwal')->references('id_jadwal')->on('jadwal_pemeriksaan');
            $t->foreign('id_anggota')->references('id_pengguna')->on('anggota');
            $t->foreign('id_admin')->references('id_pengguna')->on('pengguna');
            $t->foreign('id_template')->references('id_template')->on('template_pesan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_jadwal');
    }
};

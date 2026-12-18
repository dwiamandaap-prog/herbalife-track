<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_bentuk_badan', function (Blueprint $t) {
            $t->increments('id_target');
            $t->unsignedInteger('id_anggota');
            $t->unsignedTinyInteger('physique_target');
            $t->boolean('status_aktif')->default(true);
            $t->date('tanggal_dipilih');
            $t->foreign('id_anggota')->references('id_pengguna')->on('anggota');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_bentuk_badan');
    }
};

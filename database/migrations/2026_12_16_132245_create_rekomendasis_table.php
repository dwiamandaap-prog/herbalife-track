<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekomendasi', function (Blueprint $t) {
            $t->increments('id_rekomendasi');
            $t->unsignedInteger('id_target');
            $t->unsignedInteger('id_pemeriksaan');
            $t->unsignedInteger('id_aturan');
            $t->unsignedTinyInteger('gap_score');
            $t->string('alasan', 255);
            $t->dateTime('tanggal_dibuat');
            $t->foreign('id_target')->references('id_target')->on('target_bentuk_badan');
            $t->foreign('id_pemeriksaan')->references('id_pemeriksaan')->on('hasil_pemeriksaan');
            $t->foreign('id_aturan')->references('id_aturan')->on('aturan_rekomendasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekomendasi');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_rekomendasi', function (Blueprint $t) {
            $t->increments('id_aturan');
            $t->string('kategori_gap', 30);
            $t->unsignedTinyInteger('gap_min');
            $t->unsignedTinyInteger('gap_max');
            $t->string('jenis_olahraga', 100);
            $t->string('porsi', 100);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_rekomendasi');
    }
};

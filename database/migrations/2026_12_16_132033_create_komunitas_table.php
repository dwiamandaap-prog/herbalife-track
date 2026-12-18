<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komunitas', function (Blueprint $t) {
            $t->increments('id_komunitas');
            $t->string('nama_komunitas', 100);
            $t->unsignedInteger('id_admin')->unique();
            $t->string('hari_default', 10);
            $t->time('jam_default');
            $t->string('lokasi', 150);
            $t->foreign('id_admin')->references('id_pengguna')->on('pengguna');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komunitas');
    }
};

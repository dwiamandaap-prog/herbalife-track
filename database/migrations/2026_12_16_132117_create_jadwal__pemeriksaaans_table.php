<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pemeriksaan', function (Blueprint $t) {
            $t->increments('id_jadwal');
            $t->unsignedInteger('id_komunitas');
            $t->date('tanggal');
            $t->time('waktu');
            $t->string('lokasi', 150)->nullable();
            $t->enum('jenis_jadwal', ['default', 'override'])->default('default');
            $t->date('tanggal_default')->nullable();
            $t->foreign('id_komunitas')->references('id_komunitas')->on('komunitas');
            $t->unique(['id_komunitas', 'tanggal_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pemeriksaan');
    }
};

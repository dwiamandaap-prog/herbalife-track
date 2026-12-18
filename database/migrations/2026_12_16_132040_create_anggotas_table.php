<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota', function (Blueprint $t) {
            $t->unsignedInteger('id_pengguna')->primary();
            $t->unsignedInteger('id_komunitas');
            $t->date('tanggal_lahir');
            $t->enum('jenis_kelamin', ['L', 'P']);
            $t->string('nomor_whatsapp', 20);
            $t->foreign('id_pengguna')->references('id_pengguna')->on('pengguna');
            $t->foreign('id_komunitas')->references('id_komunitas')->on('komunitas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota');
    }
};

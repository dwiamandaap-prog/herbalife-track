<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $t) {
            $t->increments('id_pengguna');
            $t->string('nama', 100);
            $t->string('email', 100)->unique();
            $t->string('password_hash', 255)->nullable();
            $t->enum('peran', ['admin', 'anggota']);
            $t->boolean('status_aktif')->default(true);
            $t->string('token_password', 100)->nullable()->index();
            $t->dateTime('token_kedaluwarsa')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengguna');
    }
};

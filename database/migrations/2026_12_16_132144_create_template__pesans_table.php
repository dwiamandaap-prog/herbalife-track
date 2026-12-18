<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_pesan', function (Blueprint $t) {
            $t->increments('id_template');
            $t->unsignedInteger('id_komunitas');
            $t->enum('jenis', ['H-1', 'HARI-H']);
            $t->text('isi_template');
            $t->dateTime('diperbarui_pada')->nullable();
            $t->unique(['id_komunitas', 'jenis']);
            $t->foreign('id_komunitas')->references('id_komunitas')->on('komunitas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_pesan');
    }
};

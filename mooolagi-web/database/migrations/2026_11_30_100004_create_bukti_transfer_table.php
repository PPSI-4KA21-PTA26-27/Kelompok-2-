<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_transfer', function (Blueprint $table) {
            $table->increments('id_bukti');
            $table->unsignedInteger('id_pesanan')->unique();   // relasi 1:1
            $table->string('nama_berkas', 100);
            $table->dateTime('tanggal_unggah');
            $table->dateTime('tanggal_validasi')->nullable();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_transfer');
    }
};

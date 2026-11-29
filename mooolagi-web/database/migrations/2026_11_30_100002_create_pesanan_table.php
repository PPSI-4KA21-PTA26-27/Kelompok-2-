<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->increments('id_pesanan');
            $table->string('kode_pesanan', 18)->unique();
            $table->unsignedInteger('id_pelanggan');
            $table->unsignedTinyInteger('id_rekening');
            $table->unsignedTinyInteger('id_admin')->nullable();
            $table->dateTime('tanggal');
            $table->text('alamat');          // alamat email tujuan pengiriman file (KF-09)
            $table->text('catatan')->nullable();
            $table->unsignedInteger('total');
            $table->enum('status_pesanan', ['Menunggu', 'Diproses', 'Selesai'])->default('Menunggu');
            $table->enum('status_pembayaran', ['Belum dibayar', 'Menunggu validasi', 'Valid', 'Ditolak'])->default('Belum dibayar');
            $table->text('catatan_penolakan')->nullable();

            $table->foreign('id_pelanggan')->references('id_pelanggan')->on('akun_pelanggan');
            $table->foreign('id_rekening')->references('id_rekening')->on('rekening_pembayaran');
            $table->foreign('id_admin')->references('id_admin')->on('admin')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};

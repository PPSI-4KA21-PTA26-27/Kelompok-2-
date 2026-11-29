<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekening_pembayaran', function (Blueprint $table) {
            $table->tinyIncrements('id_rekening');
            $table->string('nama_bank', 30);
            $table->string('nomor_rekening', 25);
            $table->string('atas_nama', 60);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekening_pembayaran');
    }
};

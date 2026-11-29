<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan', function (Blueprint $table) {
            $table->increments('id_item');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedSmallInteger('id_produk');
            $table->unsignedInteger('jumlah');        // >= 1, divalidasi di controller
            $table->unsignedInteger('harga_satuan');  // snapshot harga saat checkout
            $table->unsignedInteger('subtotal');

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->onDelete('cascade');
            // RESTRICT: produk yang sudah pernah dipesan tidak bisa dihapus (SRS UC-07 3b)
            $table->foreign('id_produk')->references('id_produk')->on('produk')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan');
    }
};

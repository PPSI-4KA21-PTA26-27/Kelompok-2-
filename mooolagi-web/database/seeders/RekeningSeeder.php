<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RekeningSeeder extends Seeder
{
    /**
     * DATA CONTOH. Ganti dengan rekening resmi milik klien (Nalla Herbaria)
     * setelah diterima, lalu jalankan: php artisan db:seed --class=RekeningSeeder
     */
    public function run(): void
    {
        DB::table('rekening_pembayaran')->updateOrInsert(
            ['id_rekening' => 1],
            ['nama_bank' => 'Bank BCA', 'nomor_rekening' => '1234567890', 'atas_nama' => 'Mooolagi Creative Studio']
        );
    }
}

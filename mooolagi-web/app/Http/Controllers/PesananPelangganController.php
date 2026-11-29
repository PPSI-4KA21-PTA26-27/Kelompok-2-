<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Invoice dan status pesanan milik pelanggan (UC-03/UC-04).
 * Setiap akses difilter dengan id pelanggan yang sedang login (KF-28).
 */
class PesananPelangganController extends Controller
{
    /** Halaman Invoice / Rincian Tagihan (L-08). */
    public function invoice(string $kode): View
    {
        $pesanan = Pesanan::with(['item.produk', 'rekening', 'pelanggan', 'bukti'])
            ->where('kode_pesanan', $kode)
            ->where('id_pelanggan', Auth::guard('pelanggan')->id())
            ->firstOrFail(); // pesanan orang lain tidak bisa dibuka

        return view('pesanan.invoice', compact('pesanan'));
    }
}

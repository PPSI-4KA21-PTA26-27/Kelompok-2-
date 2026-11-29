<?php

namespace App\Http\Controllers;

use App\Models\ItemPesanan;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RekeningPembayaran;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Keranjang belanja dan checkout (UC-03, KF-08 s.d. KF-11, KF-28).
 * Keranjang disimpan di session (belum ada tabel keranjang pada SDD);
 * data baru masuk basis data saat pelanggan menekan "Buat Pesanan".
 */
class KeranjangCheckoutController extends Controller
{
    /** Membaca isi keranjang dari session dan mencocokkannya dengan data produk terbaru. */
    private function ambilItem(): array
    {
        $keranjang = session('keranjang', []);
        $produkList = Produk::with('kategori')->whereIn('id_produk', array_keys($keranjang))->get()->keyBy('id_produk');

        $item = [];
        $total = 0;
        foreach ($keranjang as $idProduk => $jumlah) {
            $produk = $produkList->get($idProduk);
            if (! $produk) {
                continue; // produk sudah dihapus dari katalog
            }
            $subtotal = $produk->harga * $jumlah;
            $total += $subtotal;
            $item[] = ['produk' => $produk, 'jumlah' => $jumlah, 'subtotal' => $subtotal];
        }

        return [$item, $total];
    }

    /** Menambah produk ke keranjang (KF-08). */
    public function addToCart(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ], [
            'jumlah.min' => 'Jumlah minimal 1.',
            'jumlah.integer' => 'Jumlah harus berupa angka bulat.',
        ]);

        $produk = Produk::find($id);
        if (! $produk) {
            return redirect()->route('katalog')->with('error', 'Produk tidak tersedia.');
        }

        $keranjang = session('keranjang', []);
        $baru = ($keranjang[$id] ?? 0) + ($data['jumlah'] ?? 1);
        $keranjang[$id] = min($baru, 9999);
        session(['keranjang' => $keranjang]);

        return redirect()->route('keranjang.index')->with('success', '"' . $produk->nama . '" ditambahkan ke keranjang.');
    }

    /** Halaman Keranjang Belanja (L-06). */
    public function keranjang(): View
    {
        [$item, $total] = $this->ambilItem();

        return view('keranjang.index', compact('item', 'total'));
    }

    /** Mengubah jumlah item; jumlah harus bilangan bulat >= 1 (KF-08). */
    public function ubahJumlah(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:9999'],
        ], [
            'jumlah.min' => 'Jumlah minimal 1.',
        ]);

        $keranjang = session('keranjang', []);
        if (isset($keranjang[$id])) {
            $keranjang[$id] = (int) $data['jumlah'];
            session(['keranjang' => $keranjang]);
        }

        return redirect()->route('keranjang.index');
    }

    /** Menghapus satu item dari keranjang. */
    public function hapusItem(int $id): RedirectResponse
    {
        $keranjang = session('keranjang', []);
        unset($keranjang[$id]);
        session(['keranjang' => $keranjang]);

        return redirect()->route('keranjang.index')->with('success', 'Item dihapus dari keranjang.');
    }

    /** Halaman Checkout / Data Pemesan (L-07). */
    public function checkout(): View|RedirectResponse
    {
        [$item, $total] = $this->ambilItem();
        if (empty($item)) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang masih kosong.');
        }

        $pelanggan = Auth::guard('pelanggan')->user();

        return view('checkout.index', compact('item', 'total', 'pelanggan'));
    }

    /**
     * Menyimpan pesanan: kode MLG-YYYYMMDD-XXXX, harga disalin ke harga_satuan,
     * semuanya dalam satu transaksi (UC-03, KF-09 s.d. KF-11, KNF-06).
     */
    public function simpanPesanan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'alamat'  => ['required', 'email', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'alamat.required' => 'Alamat email tujuan wajib diisi.',
            'alamat.email'    => 'Format alamat email tidak valid.',
        ]);

        [$item, $total] = $this->ambilItem();
        if (empty($item)) {
            return redirect()->route('keranjang.index')->with('error', 'Keranjang masih kosong.');
        }

        $rekening = RekeningPembayaran::orderBy('id_rekening')->first();
        if (! $rekening) {
            return redirect()->route('keranjang.index')->with('error', 'Rekening pembayaran belum tersedia. Silakan hubungi admin.');
        }

        $idPelanggan = Auth::guard('pelanggan')->id();

        $pesanan = DB::transaction(function () use ($data, $item, $total, $rekening, $idPelanggan) {
            $sekarang = Carbon::now('Asia/Jakarta');

            // Nomor urut harian = jumlah pesanan hari ini + 1, dikunci agar tidak bentrok;
            // indeks UNIQUE pada kode_pesanan menjadi pengaman terakhir.
            $urut = Pesanan::whereDate('tanggal', $sekarang->toDateString())
                ->lockForUpdate()
                ->pluck('id_pesanan')
                ->count() + 1;
            $kode = 'MLG-' . $sekarang->format('Ymd') . '-' . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);

            $pesanan = Pesanan::create([
                'kode_pesanan' => $kode,
                'id_pelanggan' => $idPelanggan,
                'id_rekening'  => $rekening->id_rekening,
                'tanggal'      => $sekarang->toDateTimeString(),
                'alamat'       => $data['alamat'],
                'catatan'      => $data['catatan'] ?? null,
                'total'        => $total,
            ]);

            foreach ($item as $baris) {
                ItemPesanan::create([
                    'id_pesanan'   => $pesanan->id_pesanan,
                    'id_produk'    => $baris['produk']->id_produk,
                    'jumlah'       => $baris['jumlah'],
                    'harga_satuan' => $baris['produk']->harga, // snapshot harga saat checkout
                    'subtotal'     => $baris['subtotal'],
                ]);
            }

            return $pesanan;
        });

        session()->forget('keranjang');

        return redirect()->route('pesanan.invoice', $pesanan->kode_pesanan)
            ->with('success', 'Pesanan berhasil dibuat. Silakan lakukan transfer sesuai invoice.');
    }
}

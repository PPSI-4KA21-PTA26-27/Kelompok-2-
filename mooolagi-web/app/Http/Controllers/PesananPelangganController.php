<?php

namespace App\Http\Controllers;

use App\Models\BuktiTransfer;
use App\Models\Pesanan;
use App\Models\ProfilKontak;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Invoice, unggah bukti transfer, dan daftar pesanan milik pelanggan
 * (UC-03, UC-04, KF-12, KF-15, KF-28). Semua akses difilter dengan id pelanggan
 * yang sedang login, sehingga pesanan orang lain tidak dapat dibuka.
 */
class PesananPelangganController extends Controller
{
    /** Mengambil pesanan milik pelanggan yang login; 404 bila bukan miliknya. */
    private function milikSaya(string $kode): Pesanan
    {
        return Pesanan::with(['item.produk', 'rekening', 'pelanggan', 'bukti'])
            ->where('kode_pesanan', $kode)
            ->where('id_pelanggan', Auth::guard('pelanggan')->id())
            ->firstOrFail();
    }

    /** Tautan WhatsApp admin; nomor diambil dari profil_kontak (nomor pelanggan tidak disimpan, KNF-10). */
    private function linkWa(string $pesan): string
    {
        $digit = preg_replace('/\D/', '', ProfilKontak::first()->nomor_wa ?? '6289603961169');
        if (str_starts_with($digit, '0')) {
            $digit = '62' . substr($digit, 1);
        }

        return 'https://wa.me/' . $digit . '?text=' . rawurlencode($pesan);
    }

    /** Halaman Invoice dan unggah bukti (L-08). */
    public function invoice(string $kode): View
    {
        $pesanan = $this->milikSaya($kode);
        $linkWa = $this->linkWa('Halo Admin Mooolagi, saya sudah melakukan pembayaran untuk pesanan ' . $pesanan->kode_pesanan . '.');

        return view('pesanan.invoice', compact('pesanan', 'linkWa'));
    }

    /**
     * Menyimpan bukti transfer: hanya .jpg/.png, maks 2 MB, nama acak, MIME divalidasi,
     * disimpan di storage privat (UC-04, KF-12, KF-15, KNF-02).
     */
    public function simpanBukti(Request $request, string $kode): RedirectResponse
    {
        $pesanan = $this->milikSaya($kode);

        if (! in_array($pesanan->status_pembayaran, ['Belum dibayar', 'Ditolak'], true)) {
            return redirect()->route('pesanan.invoice', $kode)
                ->with('error', 'Bukti transfer tidak dapat diunggah pada status pembayaran saat ini.');
        }

        $request->validate([
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:2048'],
        ], [
            'bukti.required'  => 'Pilih berkas bukti transfer terlebih dahulu.',
            'bukti.file'      => 'Berkas tidak valid.',
            'bukti.uploaded'  => 'Ukuran berkas maksimal 2 MB.',
            'bukti.max'       => 'Ukuran berkas maksimal 2 MB.',
            'bukti.mimes'     => 'Format berkas harus .jpg atau .png.',
            'bukti.mimetypes' => 'Format berkas harus .jpg atau .png.',
        ]);

        $berkas = $request->file('bukti');
        $ekstensi = $berkas->guessExtension() === 'png' ? 'png' : 'jpg'; // dari isi berkas, bukan nama berkas
        $sekarang = Carbon::now('Asia/Jakarta');
        $nama = 'bkt_' . $sekarang->format('Ymd') . '_' . Str::lower(Str::random(8)) . '.' . $ekstensi;

        DB::transaction(function () use ($pesanan, $berkas, $nama, $sekarang) {
            $lama = $pesanan->bukti;
            Storage::disk('local')->putFileAs('bukti', $berkas, $nama);

            BuktiTransfer::updateOrCreate(
                ['id_pesanan' => $pesanan->id_pesanan],
                [
                    'nama_berkas'      => 'bukti/' . $nama,
                    'tanggal_unggah'   => $sekarang->toDateTimeString(),
                    'tanggal_validasi' => null,
                ]
            );

            $pesanan->update([
                'status_pembayaran' => 'Menunggu validasi',
                'catatan_penolakan' => null,
            ]);

            if ($lama && $lama->nama_berkas) {
                Storage::disk('local')->delete($lama->nama_berkas); // unggah ulang: hapus berkas lama
            }
        });

        return redirect()->route('pesanan.invoice', $kode)
            ->with('success', 'Bukti transfer berhasil dikirim. Mohon tunggu validasi dari Admin.');
    }

    /** Halaman Pesanan Saya dengan tab status (L-09, UC-04). */
    public function pesananSaya(Request $request): View
    {
        $semua = Pesanan::with(['item.produk', 'bukti'])
            ->where('id_pelanggan', Auth::guard('pelanggan')->id())
            ->orderByDesc('tanggal')->orderByDesc('id_pesanan')
            ->get();

        $filter = [
            'semua'    => fn ($p) => true,
            'validasi' => fn ($p) => $p->status_pembayaran === 'Menunggu validasi',
            'proses'   => fn ($p) => $p->status_pesanan === 'Diproses',
            'selesai'  => fn ($p) => $p->status_pesanan === 'Selesai',
        ];
        $hitung = [];
        foreach ($filter as $kunci => $fn) {
            $hitung[$kunci] = $semua->filter($fn)->count();
        }

        $tab = array_key_exists($request->query('tab'), $filter) ? $request->query('tab') : 'semua';
        $daftar = $semua->filter($filter[$tab])->values();

        $linkWa = $this->linkWa('Halo Admin Mooolagi, saya ingin menanyakan pesanan saya.');

        return view('pesanan.saya', compact('daftar', 'hitung', 'tab', 'linkWa'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Antrean pesanan dan validasi bukti transfer oleh Admin (UC-09, UC-10, KF-21 s.d. KF-23).
 * Seluruh rute dilindungi middleware auth:admin.
 */
class AdminPesananController extends Controller
{
    /** Daftar antrean pesanan + panel inspeksi bukti (UC-09). */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $query = Pesanan::with('pelanggan');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('kode_pesanan', 'like', '%' . $q . '%')
                  ->orWhereHas('pelanggan', fn ($p) => $p->where('username_nama', 'like', '%' . $q . '%'));
            });
        }
        if (in_array($status, ['Belum dibayar', 'Menunggu validasi', 'Valid', 'Ditolak'], true)) {
            $query->where('status_pembayaran', $status);
        }

        // Yang menunggu validasi tampil paling atas, sisanya terbaru lebih dulu
        $daftar = $query
            ->orderByRaw("status_pembayaran = 'Menunggu validasi' desc")
            ->orderByDesc('tanggal')
            ->paginate(10)
            ->withQueryString();

        $terpilih = null;
        if ($request->filled('buka')) {
            $terpilih = Pesanan::with(['item.produk', 'bukti', 'pelanggan', 'rekening'])->find($request->query('buka'));
        }

        return view('admin.pesanan.index', compact('daftar', 'terpilih', 'q', 'status'));
    }

    /** Menayangkan berkas bukti transfer dari storage privat (hanya untuk Admin). */
    public function bukti(int $id)
    {
        $pesanan = Pesanan::with('bukti')->findOrFail($id);
        $berkas = $pesanan->bukti?->nama_berkas;

        abort_unless($berkas && Storage::disk('local')->exists($berkas), 404);

        return response()->file(Storage::disk('local')->path($berkas));
    }

    /** Menerima bukti: pembayaran menjadi Valid, pesanan menjadi Diproses (UC-10, KF-22). */
    public function terima(int $id): RedirectResponse
    {
        $hasil = DB::transaction(function () use ($id) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($id);
            if ($pesanan->status_pembayaran !== 'Menunggu validasi') {
                return false;
            }

            $pesanan->update([
                'status_pembayaran' => 'Valid',
                'status_pesanan'    => 'Diproses',
                'id_admin'          => Auth::guard('admin')->id(),
                'catatan_penolakan' => null,
            ]);
            $pesanan->bukti?->update(['tanggal_validasi' => Carbon::now('Asia/Jakarta')->toDateTimeString()]);

            return $pesanan->kode_pesanan;
        });

        if ($hasil === false) {
            return redirect()->route('admin.pesanan.index')->with('error', 'Pesanan ini sudah tidak berstatus Menunggu validasi.');
        }

        return redirect()->route('admin.pesanan.index')
            ->with('success', "Bukti pesanan {$hasil} diterima. Pembayaran Valid dan pesanan kini Diproses.");
    }

    /** Menolak bukti: catatan penolakan wajib diisi (UC-10, KF-23). */
    public function tolak(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'catatan_penolakan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'catatan_penolakan.required' => 'Catatan penolakan wajib diisi.',
            'catatan_penolakan.min'      => 'Catatan penolakan minimal 5 karakter.',
        ]);

        $hasil = DB::transaction(function () use ($id, $data) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($id);
            if ($pesanan->status_pembayaran !== 'Menunggu validasi') {
                return false;
            }

            $pesanan->update([
                'status_pembayaran' => 'Ditolak',
                'id_admin'          => Auth::guard('admin')->id(),
                'catatan_penolakan' => $data['catatan_penolakan'],
            ]);
            $pesanan->bukti?->update(['tanggal_validasi' => Carbon::now('Asia/Jakarta')->toDateTimeString()]);

            return $pesanan->kode_pesanan;
        });

        if ($hasil === false) {
            return redirect()->route('admin.pesanan.index')->with('error', 'Pesanan ini sudah tidak berstatus Menunggu validasi.');
        }

        return redirect()->route('admin.pesanan.index')
            ->with('success', "Bukti pesanan {$hasil} ditolak. Pelanggan dapat mengunggah ulang bukti.");
    }
}

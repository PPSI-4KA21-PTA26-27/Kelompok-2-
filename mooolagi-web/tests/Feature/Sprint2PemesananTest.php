<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AkunPelanggan;
use App\Models\BuktiTransfer;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RekeningPembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uji fitur Sprint 2: UC-03 (keranjang dan checkout), UC-04 (bukti transfer),
 * UC-09 (antrean Admin), UC-10 (validasi bukti).
 * Kasus uji merujuk ke Bab 8.2 Dokumen Implementasi.
 */
class Sprint2PemesananTest extends TestCase
{
    use RefreshDatabase;

    /** Pengaman: uji hanya boleh berjalan pada SQLite (:memory:), bukan database mooolagi_db. */
    protected function beforeRefreshingDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            throw new \RuntimeException(
                'Tes dibatalkan: koneksi uji harus sqlite (:memory:). Periksa DB_CONNECTION di phpunit.xml.'
            );
        }
    }

    // ------------------------------------------------------------------ pembantu

    private function buatPelanggan(string $email = 'uji@mooolagi.test'): AkunPelanggan
    {
        return AkunPelanggan::create([
            'username_nama'  => 'Pelanggan Uji',
            'email'          => $email,
            'kata_sandi'     => Hash::make('sandi12345'),
            'tanggal_daftar' => now(),
        ]);
    }

    private function buatAdmin(): Admin
    {
        return Admin::create([
            'nama'       => 'Admin Uji',
            'email'      => 'admin@uji.test',
            'kata_sandi' => Hash::make('admin12345'),
        ]);
    }

    private function buatProduk(int $harga = 135000): Produk
    {
        $kat = Kategori::firstOrCreate(['nama_kategori' => 'Blind Box']);

        return Produk::create([
            'id_kategori' => $kat->id_kategori,
            'nama'        => 'Mystery Box Uji',
            'deskripsi'   => 'Produk untuk pengujian',
            'harga'       => $harga,
            'gambar'      => 'images/produk-blindbox.jpg',
        ]);
    }

    private function buatRekening(): RekeningPembayaran
    {
        return RekeningPembayaran::firstOrCreate(
            ['nomor_rekening' => '1234567890'],
            ['nama_bank' => 'Bank BCA', 'atas_nama' => 'Mooolagi Creative Studio']
        );
    }

    /** Membuat pesanan langsung di basis data (tanpa lewat checkout). */
    private function buatPesanan(AkunPelanggan $pelanggan, string $statusBayar = 'Belum dibayar', string $kode = 'MLG-20261129-0001'): Pesanan
    {
        $produk = $this->buatProduk();
        $pesanan = Pesanan::create([
            'kode_pesanan'      => $kode,
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_rekening'       => $this->buatRekening()->id_rekening,
            'tanggal'           => now()->toDateTimeString(),
            'alamat'            => 'tujuan@uji.test',
            'total'             => 135000,
            'status_pembayaran' => $statusBayar,
        ]);
        ItemPesanan::create([
            'id_pesanan'   => $pesanan->id_pesanan,
            'id_produk'    => $produk->id_produk,
            'jumlah'       => 1,
            'harga_satuan' => 135000,
            'subtotal'     => 135000,
        ]);

        return $pesanan;
    }

    private function buatBukti(Pesanan $pesanan, string $berkas = 'bukti/bkt_uji.png'): BuktiTransfer
    {
        return BuktiTransfer::create([
            'id_pesanan'     => $pesanan->id_pesanan,
            'nama_berkas'    => $berkas,
            'tanggal_unggah' => now()->toDateTimeString(),
        ]);
    }

    // ------------------------------------------------------------ UC-03 keranjang

    public function test_keranjang_dan_checkout_wajib_login(): void
    {
        foreach (['/keranjang', '/checkout', '/pesanan'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_produk_dapat_ditambahkan_ke_keranjang(): void
    {
        $produk = $this->buatProduk();
        $pelanggan = $this->buatPelanggan();

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('keranjang.tambah', $produk->id_produk), ['jumlah' => 2])
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('keranjang', [$produk->id_produk => 2]);

        $this->actingAs($pelanggan, 'pelanggan')
            ->get('/keranjang')
            ->assertOk()
            ->assertSee('Mystery Box Uji')
            ->assertSee('270.000');
    }

    public function test_jumlah_kurang_dari_1_ditolak(): void
    {
        $produk = $this->buatProduk();
        $pelanggan = $this->buatPelanggan();

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('keranjang.tambah', $produk->id_produk), ['jumlah' => 0])
            ->assertSessionHasErrors('jumlah');
        $this->assertNull(session('keranjang'));

        $this->actingAs($pelanggan, 'pelanggan')
            ->withSession(['keranjang' => [$produk->id_produk => 2]])
            ->patch(route('keranjang.ubah', $produk->id_produk), ['jumlah' => 0])
            ->assertSessionHasErrors('jumlah');
        $this->assertSame([$produk->id_produk => 2], session('keranjang'));
    }

    public function test_menambah_produk_yang_tidak_ada_kembali_ke_katalog(): void
    {
        $this->actingAs($this->buatPelanggan(), 'pelanggan')
            ->post(route('keranjang.tambah', 9999), ['jumlah' => 1])
            ->assertRedirect(route('katalog'))
            ->assertSessionHas('error', 'Produk tidak tersedia.');
    }

    // ------------------------------------------------------------- UC-03 checkout

    public function test_checkout_dengan_keranjang_kosong_ditolak(): void
    {
        $this->actingAs($this->buatPelanggan(), 'pelanggan')
            ->post('/checkout', ['alamat' => 'tujuan@uji.test'])
            ->assertRedirect(route('keranjang.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_alamat_email_tujuan_wajib_diisi_dan_valid(): void
    {
        $produk = $this->buatProduk();
        $this->buatRekening();
        $pelanggan = $this->buatPelanggan();

        foreach (['', 'bukan-email'] as $alamat) {
            $this->actingAs($pelanggan, 'pelanggan')
                ->withSession(['keranjang' => [$produk->id_produk => 1]])
                ->post('/checkout', ['alamat' => $alamat])
                ->assertSessionHasErrors('alamat');
        }

        $this->assertSame(0, Pesanan::count());
    }

    public function test_checkout_membuat_pesanan_dengan_kode_total_dan_snapshot_harga(): void
    {
        $produk = $this->buatProduk(135000);
        $this->buatRekening();
        $pelanggan = $this->buatPelanggan();
        $kodeAwal = 'MLG-' . now('Asia/Jakarta')->format('Ymd') . '-0001';

        $this->actingAs($pelanggan, 'pelanggan')
            ->withSession(['keranjang' => [$produk->id_produk => 2]])
            ->post('/checkout', ['alamat' => 'tujuan@uji.test', 'catatan' => 'Tema pastel'])
            ->assertRedirect(route('pesanan.invoice', $kodeAwal))
            ->assertSessionMissing('keranjang');

        $pesanan = Pesanan::where('kode_pesanan', $kodeAwal)->firstOrFail();
        $this->assertSame(17, strlen($pesanan->kode_pesanan));
        $this->assertSame(270000, (int) $pesanan->total);
        $this->assertSame('Menunggu', $pesanan->status_pesanan);
        $this->assertSame('Belum dibayar', $pesanan->status_pembayaran);
        $this->assertNull($pesanan->id_admin);
        $this->assertSame('tujuan@uji.test', $pesanan->alamat);

        // Harga disalin saat checkout: perubahan harga katalog tidak mengubah tagihan
        $produk->update(['harga' => 999000]);
        $item = ItemPesanan::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();
        $this->assertSame(135000, (int) $item->harga_satuan);
        $this->assertSame(270000, (int) $item->subtotal);
    }

    public function test_nomor_urut_kode_pesanan_bertambah_pada_hari_yang_sama(): void
    {
        $produk = $this->buatProduk();
        $this->buatRekening();
        $pelanggan = $this->buatPelanggan();
        $tanggal = now('Asia/Jakarta')->format('Ymd');

        foreach ([1, 2, 3] as $urut) {
            $this->actingAs($pelanggan, 'pelanggan')
                ->withSession(['keranjang' => [$produk->id_produk => 1]])
                ->post('/checkout', ['alamat' => 'tujuan@uji.test']);
        }

        $this->assertSame(
            ["MLG-{$tanggal}-0001", "MLG-{$tanggal}-0002", "MLG-{$tanggal}-0003"],
            Pesanan::orderBy('id_pesanan')->pluck('kode_pesanan')->all()
        );
    }

    // --------------------------------------------------- KF-28 kepemilikan pesanan

    public function test_pelanggan_hanya_dapat_membuka_pesanannya_sendiri(): void
    {
        $pemilik = $this->buatPelanggan('pemilik@uji.test');
        $lain = $this->buatPelanggan('lain@uji.test');
        $pesanan = $this->buatPesanan($pemilik);

        $this->actingAs($pemilik, 'pelanggan')
            ->get(route('pesanan.invoice', $pesanan->kode_pesanan))
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('1234567890');

        $this->actingAs($lain, 'pelanggan')
            ->get(route('pesanan.invoice', $pesanan->kode_pesanan))
            ->assertNotFound();

        $this->actingAs($lain, 'pelanggan')
            ->get('/pesanan')
            ->assertOk()
            ->assertDontSee($pesanan->kode_pesanan);
    }

    // --------------------------------------------------------- UC-04 bukti transfer

    public function test_unggah_bukti_png_berhasil_dengan_nama_acak(): void
    {
        Storage::fake('local');
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pesanan.bukti', $pesanan->kode_pesanan), [
                'bukti' => UploadedFile::fake()->create('struk-asli.png', 500, 'image/png'),
            ])
            ->assertRedirect(route('pesanan.invoice', $pesanan->kode_pesanan))
            ->assertSessionHas('success');

        $bukti = BuktiTransfer::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();
        $this->assertStringStartsWith('bukti/bkt_', $bukti->nama_berkas);
        $this->assertStringNotContainsString('struk-asli', $bukti->nama_berkas);
        Storage::disk('local')->assertExists($bukti->nama_berkas);
        $this->assertSame('Menunggu validasi', $pesanan->fresh()->status_pembayaran);
    }

    public function test_bukti_pdf_dan_lebih_dari_2_mb_ditolak(): void
    {
        Storage::fake('local');
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pesanan.bukti', $pesanan->kode_pesanan), [
                'bukti' => UploadedFile::fake()->create('struk.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('bukti');

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pesanan.bukti', $pesanan->kode_pesanan), [
                'bukti' => UploadedFile::fake()->create('besar.png', 3000, 'image/png'),
            ])
            ->assertSessionHasErrors('bukti');

        $this->assertSame(0, BuktiTransfer::count());
        $this->assertSame('Belum dibayar', $pesanan->fresh()->status_pembayaran);
    }

    public function test_unggah_bukti_pada_pesanan_orang_lain_ditolak(): void
    {
        Storage::fake('local');
        $pemilik = $this->buatPelanggan('pemilik@uji.test');
        $lain = $this->buatPelanggan('lain@uji.test');
        $pesanan = $this->buatPesanan($pemilik);

        $this->actingAs($lain, 'pelanggan')
            ->post(route('pesanan.bukti', $pesanan->kode_pesanan), [
                'bukti' => UploadedFile::fake()->create('struk.png', 100, 'image/png'),
            ])
            ->assertNotFound();

        $this->assertSame(0, BuktiTransfer::count());
    }

    public function test_bukti_tidak_dapat_diunggah_saat_menunggu_validasi_atau_valid(): void
    {
        Storage::fake('local');
        $pelanggan = $this->buatPelanggan();

        foreach (['Menunggu validasi' => 'MLG-20261129-0001', 'Valid' => 'MLG-20261129-0002'] as $status => $kode) {
            $pesanan = $this->buatPesanan($pelanggan, $status, $kode);

            $this->actingAs($pelanggan, 'pelanggan')
                ->post(route('pesanan.bukti', $pesanan->kode_pesanan), [
                    'bukti' => UploadedFile::fake()->create('struk.png', 100, 'image/png'),
                ])
                ->assertRedirect(route('pesanan.invoice', $kode))
                ->assertSessionHas('error');
        }

        $this->assertSame(0, BuktiTransfer::count());
    }

    // ------------------------------------------------------- UC-09 antrean Admin

    public function test_antrean_admin_terproteksi(): void
    {
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan, 'Menunggu validasi');

        $this->get('/admin/pesanan')->assertRedirect(route('admin.login'));
        $this->actingAs($pelanggan, 'pelanggan')->get('/admin/pesanan')->assertRedirect(route('admin.login'));
        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('admin.pesanan.terima', $pesanan->id_pesanan))
            ->assertRedirect(route('admin.login'));

        $this->assertSame('Menunggu validasi', $pesanan->fresh()->status_pembayaran);
    }

    public function test_admin_melihat_antrean_dan_panel_inspeksi_bukti(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti/bkt_uji.png', 'isi-gambar');
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan, 'Menunggu validasi');
        $this->buatBukti($pesanan);
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSee($pesanan->kode_pesanan)
            ->assertSee('Inspeksi');

        $this->actingAs($admin, 'admin')
            ->get('/admin/pesanan?buka=' . $pesanan->id_pesanan)
            ->assertOk()
            ->assertSee('PANEL INSPEKSI BUKTI TRANSFER');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pesanan.bukti', $pesanan->id_pesanan))
            ->assertOk();

        // Tanpa login Admin, berkas bukti tidak dapat diambil
        auth('admin')->logout();
        $this->get(route('admin.pesanan.bukti', $pesanan->id_pesanan))->assertRedirect(route('admin.login'));
    }

    // ------------------------------------------------------- UC-10 validasi bukti

    public function test_admin_menerima_bukti_pembayaran_valid_dan_pesanan_diproses(): void
    {
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan, 'Menunggu validasi');
        $this->buatBukti($pesanan);
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pesanan.terima', $pesanan->id_pesanan))
            ->assertRedirect(route('admin.pesanan.index'))
            ->assertSessionHas('success');

        $pesanan->refresh();
        $this->assertSame('Valid', $pesanan->status_pembayaran);
        $this->assertSame('Diproses', $pesanan->status_pesanan);
        $this->assertSame($admin->id_admin, $pesanan->id_admin);
        $this->assertNotNull($pesanan->bukti->tanggal_validasi);
    }

    public function test_menolak_bukti_tanpa_catatan_gagal_dan_status_tidak_berubah(): void
    {
        $pesanan = $this->buatPesanan($this->buatPelanggan(), 'Menunggu validasi');
        $this->buatBukti($pesanan);

        $this->actingAs($this->buatAdmin(), 'admin')
            ->post(route('admin.pesanan.tolak', $pesanan->id_pesanan), ['catatan_penolakan' => ''])
            ->assertSessionHasErrors('catatan_penolakan');

        $this->assertSame('Menunggu validasi', $pesanan->fresh()->status_pembayaran);
    }

    public function test_tolak_dengan_catatan_lalu_pelanggan_unggah_ulang(): void
    {
        Storage::fake('local');
        $pelanggan = $this->buatPelanggan();
        $pesanan = $this->buatPesanan($pelanggan, 'Menunggu validasi');
        $this->buatBukti($pesanan);
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pesanan.tolak', $pesanan->id_pesanan), ['catatan_penolakan' => 'Gambar buram, mohon unggah ulang'])
            ->assertSessionHas('success');

        $pesanan->refresh();
        $this->assertSame('Ditolak', $pesanan->status_pembayaran);
        $this->assertSame('Gambar buram, mohon unggah ulang', $pesanan->catatan_penolakan);
        $this->assertSame('Menunggu', $pesanan->status_pesanan);

        // Pelanggan melihat alasan penolakan, lalu mengunggah ulang
        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pesanan.invoice', $pesanan->kode_pesanan))
            ->assertSee('Gambar buram, mohon unggah ulang');

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pesanan.bukti', $pesanan->kode_pesanan), [
                'bukti' => UploadedFile::fake()->create('struk-baru.jpg', 200, 'image/jpeg'),
            ])
            ->assertSessionHas('success');

        $pesanan->refresh();
        $this->assertSame('Menunggu validasi', $pesanan->status_pembayaran);
        $this->assertNull($pesanan->catatan_penolakan);
        $this->assertSame(1, BuktiTransfer::where('id_pesanan', $pesanan->id_pesanan)->count()); // relasi 1:1
    }

    public function test_pesanan_yang_tidak_menunggu_validasi_tidak_dapat_diputuskan(): void
    {
        $pesanan = $this->buatPesanan($this->buatPelanggan(), 'Belum dibayar');
        $admin = $this->buatAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pesanan.terima', $pesanan->id_pesanan))
            ->assertSessionHas('error');
        $this->actingAs($admin, 'admin')
            ->post(route('admin.pesanan.tolak', $pesanan->id_pesanan), ['catatan_penolakan' => 'Catatan uji penolakan'])
            ->assertSessionHas('error');

        $pesanan->refresh();
        $this->assertSame('Belum dibayar', $pesanan->status_pembayaran);
        $this->assertSame('Menunggu', $pesanan->status_pesanan);
    }
}

@php
    $bisaValidasi = $p->status_pembayaran === 'Menunggu validasi';
    $kelas = ['Valid' => 'ok', 'Ditolak' => 'bad'][$p->status_pembayaran] ?? '';
@endphp
<div class="adm-panel">
    <span class="adm-tag">PANEL INSPEKSI BUKTI TRANSFER TERPILIH</span>
    <h4 class="fw-bold mt-2 mb-0" style="font-family:'Plus Jakarta Sans',sans-serif">Pesanan #{{ $p->kode_pesanan }} &bull; {{ $p->pelanggan->username_nama }}</h4>
    <div class="small mb-3">Nominal Tagihan: Rp {{ number_format($p->total, 0, ',', '.') }} &bull; Bank Tujuan: {{ $p->rekening->nama_bank }} &bull; Email tujuan file: {{ $p->alamat }}</div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="adm-prev">
                @if($p->bukti)
                    <div class="d-flex justify-content-between small mb-2">
                        <span>[ File: {{ basename($p->bukti->nama_berkas) }} ]</span>
                        <span>Diunggah {{ $p->bukti->tanggal_unggah->format('d/m/Y H:i') }} WIB</span>
                    </div>
                    <a href="{{ route('admin.pesanan.bukti', $p->id_pesanan) }}" target="_blank" rel="noopener">
                        <img src="{{ route('admin.pesanan.bukti', $p->id_pesanan) }}" alt="Bukti transfer {{ $p->kode_pesanan }}">
                    </a>
                @else
                    <div class="text-center py-5 small">Pelanggan belum mengunggah bukti transfer.</div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="adm-box mb-3">
                <div class="small fw-bold mb-1">HASIL VERIFIKASI MUTASI BANK:</div>
                <div class="small">Periksa mutasi rekening {{ $p->rekening->nama_bank }} Mooolagi apakah nominal
                    <strong>Rp {{ number_format($p->total, 0, ',', '.') }}</strong> dengan nama pengirim
                    <strong>{{ $p->pelanggan->username_nama }}</strong> sudah masuk ke rekening.</div>
            </div>

            @if($bisaValidasi)
                <form action="{{ route('admin.pesanan.terima', $p->id_pesanan) }}" method="POST" class="mb-3"
                      onsubmit="return confirm('Terima bukti ini? Pembayaran akan menjadi Valid dan pesanan Diproses.');">
                    @csrf
                    <button type="submit" class="adm-btn grape w-100 py-2">Terima Bukti: Ubah Pembayaran Menjadi VALID &amp; Pesanan DIPROSES</button>
                </form>

                <form action="{{ route('admin.pesanan.tolak', $p->id_pesanan) }}" method="POST" class="adm-box">
                    @csrf
                    <label class="small fw-bold mb-1" for="catatan_penolakan">Tolak Bukti Transfer (catatan wajib diisi):</label>
                    <input type="text" id="catatan_penolakan" name="catatan_penolakan" class="mo-input" maxlength="500"
                           placeholder="Contoh: Gambar buram / nama rekening pengirim tidak sesuai mutasi bank."
                           value="{{ old('catatan_penolakan') }}" required>
                    @error('catatan_penolakan')<div class="small mt-1" style="color:#b3261e">{{ $message }}</div>@enderror
                    <button type="submit" class="adm-btn w-100 mt-2" style="background:#F3E8F7">Kirim Penolakan ke Pelanggan</button>
                </form>
            @else
                <div class="adm-box small">
                    <div>Status pembayaran: <span class="mo-badge {{ $kelas }}">{{ $p->status_pembayaran }}</span></div>
                    <div class="mt-1">Status pesanan: <strong>{{ $p->status_pesanan }}</strong></div>
                    @if($p->bukti && $p->bukti->tanggal_validasi)
                        <div class="mt-1">Divalidasi: {{ $p->bukti->tanggal_validasi->format('d/m/Y H:i') }} WIB @if($p->admin) oleh {{ $p->admin->nama }} @endif</div>
                    @endif
                    @if($p->catatan_penolakan)
                        <div class="mt-1">Catatan penolakan: {{ $p->catatan_penolakan }}</div>
                    @endif
                    @if($p->status_pembayaran === 'Belum dibayar')
                        <div class="mt-1">Pelanggan belum mengunggah bukti transfer.</div>
                    @endif
                </div>
            @endif

            <div class="adm-box mt-3 small">
                <div class="fw-bold mb-1">Item pesanan:</div>
                @foreach($p->item as $i)
                    <div>&bull; {{ $i->jumlah }}x {{ $i->produk->nama ?? 'Produk dihapus' }} &mdash; Rp {{ number_format($i->subtotal, 0, ',', '.') }}</div>
                @endforeach
                @if($p->catatan)<div class="mt-2"><strong>Catatan pelanggan:</strong> {{ $p->catatan }}</div>@endif
            </div>
        </div>
    </div>
</div>

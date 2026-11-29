@extends('layouts.app')
@section('title', 'Invoice ' . $pesanan->kode_pesanan . ' — Mooolagi')

@section('content')
<h1 class="mo-page-title">Detail Pesanan</h1>
<p class="mo-page-sub">Periksa kembali belanjaan Anda</p>

@php
    $kelasBayar = ['Valid' => 'ok', 'Ditolak' => 'bad'][$pesanan->status_pembayaran] ?? '';
    $bisaUnggah = in_array($pesanan->status_pembayaran, ['Belum dibayar', 'Ditolak'], true);
@endphp

<div class="mo-wrap">
<div class="mo-panel">

    <div class="d-flex justify-content-between flex-wrap gap-3">
        <div>
            <span class="mo-invoice-tag">INVOICE DIGITAL RESMI</span>
            <h3 class="fw-bold mt-2 mb-1" style="color:#2d1f3a">{{ $pesanan->kode_pesanan }}</h3>
            <div class="small">Tanggal Pesanan: {{ $pesanan->tanggal->locale('id')->translatedFormat('d F Y') }} &bull; Jam: {{ $pesanan->tanggal->format('H:i') }} WIB</div>
            <div class="small">Nama Pemesan: {{ $pesanan->pelanggan->username_nama }}</div>
            <div class="small">Email tujuan file: {{ $pesanan->alamat }}</div>
        </div>
        <div class="small text-md-end">
            <div class="mb-1">Status Pesanan: <span class="mo-badge">{{ $pesanan->status_pesanan }}</span></div>
            <div>Status Pembayaran: <span class="mo-badge {{ $kelasBayar }}">{{ $pesanan->status_pembayaran }}</span></div>
        </div>
    </div>

    <div class="mo-section-h">RINCIAN BARANG YANG DIPESAN:</div>
    <table class="mo-table">
        <thead><tr><th class="text-start">Nama Produk</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
        @foreach($pesanan->item as $i)
            <tr>
                <td><strong>{{ $i->produk->nama ?? 'Produk dihapus' }}</strong>
                    <div class="small text-muted">Rp {{ number_format($i->harga_satuan, 0, ',', '.') }} / unit</div></td>
                <td class="text-center">{{ $i->jumlah }}</td>
                <td class="text-end mo-price text-nowrap">Rp {{ number_format($i->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="2">Total yang Harus Ditransfer</td><td class="text-end mo-price text-nowrap" style="font-size:1.1rem">Rp {{ number_format($pesanan->total, 0, ',', '.') }}</td></tr></tfoot>
    </table>

    @if($pesanan->catatan)
        <div class="small mt-3"><strong>Catatan Anda:</strong> {{ $pesanan->catatan }}</div>
    @endif

    <div class="mo-section-h">PETUNJUK REKENING TUJUAN TRANSFER:</div>
    <div class="mo-rek d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="small">{{ $pesanan->rekening->nama_bank }}</div>
            <div class="nomor" id="noRek">{{ $pesanan->rekening->nomor_rekening }}</div>
            <div class="small">Atas Nama: {{ $pesanan->rekening->atas_nama }}</div>
        </div>
        <button type="button" class="mo-btn mo-btn-ghost" id="btnSalin">Salin No. Rekening</button>
    </div>

    <div class="mo-panel mt-4" style="border-radius:16px">
        <h5 class="fw-bold mb-1" style="color:#2d1f3a">Unggah Bukti Transfer Manual</h5>
        <div class="small mb-3">Ketentuan berkas: hanya format .jpg atau .png dengan ukuran maksimal 2 MB.</div>

        @if($pesanan->status_pembayaran === 'Ditolak')
            <div class="mo-alert-bad mb-3">
                <strong>Bukti transfer ditolak Admin.</strong>
                <div>Alasan: {{ $pesanan->catatan_penolakan }}</div>
                <div class="small mt-1">Silakan unggah ulang bukti transfer yang benar.</div>
            </div>
        @endif

        @if($pesanan->status_pembayaran === 'Menunggu validasi')
            <div class="mo-alert-info">Bukti transfer sudah dikirim
                @if($pesanan->bukti) pada {{ $pesanan->bukti->tanggal_unggah->format('d/m/Y H:i') }} WIB @endif
                dan sedang menunggu validasi Admin.</div>
        @elseif($pesanan->status_pembayaran === 'Valid')
            <div class="mo-alert-ok">Pembayaran sudah <strong>divalidasi</strong>. Pesanan Anda sedang diproses.</div>
        @endif

        @if($bisaUnggah)
        <form action="{{ route('pesanan.bukti', $pesanan->kode_pesanan) }}" method="POST" enctype="multipart/form-data" id="formBukti">
            @csrf
            <div class="mo-drop">
                <div class="fw-bold small">Pilih berkas struk transfer ATM / m-Banking</div>
                <div class="small my-1" id="infoBerkas" style="opacity:.7">Belum ada berkas dipilih</div>
                <label class="mo-btn mo-btn-ghost mb-0">Pilih Berkas...
                    <input type="file" name="bukti" id="inputBukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" hidden>
                </label>
            </div>
            @error('bukti')<div class="small mt-2" style="color:#b3261e">{{ $message }}</div>@enderror
            <div class="small mt-2" id="errBerkas" style="color:#b3261e"></div>
            <div class="d-flex gap-2 flex-wrap mt-3">
                <button type="submit" class="mo-btn mo-btn-grape">Kirim Bukti Pembayaran ke Admin</button>
                <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="mo-btn mo-btn-ghost">Konfirmasi via WhatsApp Admin</a>
            </div>
        </form>
        @else
        <div class="d-flex gap-2 flex-wrap mt-3">
            <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="mo-btn mo-btn-ghost">Hubungi Admin via WhatsApp</a>
        </div>
        @endif

        <div class="mt-3"><a href="{{ route('pesanan.saya') }}" class="mo-btn mo-btn-ghost">Lihat Halaman Pesanan Saya</a></div>
    </div>
</div>
</div>

<script>
document.getElementById('btnSalin').addEventListener('click', function () {
    var teks = document.getElementById('noRek').textContent.trim();
    var tombol = this;
    var selesai = function () { tombol.textContent = 'Tersalin ✓'; setTimeout(function () { tombol.textContent = 'Salin No. Rekening'; }, 1800); };
    if (navigator.clipboard) { navigator.clipboard.writeText(teks).then(selesai); }
    else { var t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); selesai(); }
});

var inputBukti = document.getElementById('inputBukti');
if (inputBukti) {
    inputBukti.addEventListener('change', function () {
        var f = this.files[0], info = document.getElementById('infoBerkas'), err = document.getElementById('errBerkas');
        err.textContent = '';
        if (!f) { info.textContent = 'Belum ada berkas dipilih'; return; }
        info.textContent = 'Berkas terpilih: ' + f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB)';
        if (!/\.(jpe?g|png)$/i.test(f.name)) { err.textContent = 'Format berkas harus .jpg atau .png.'; this.value = ''; }
        else if (f.size > 2 * 1048576) { err.textContent = 'Ukuran berkas maksimal 2 MB.'; this.value = ''; }
    });
}
</script>
@endsection

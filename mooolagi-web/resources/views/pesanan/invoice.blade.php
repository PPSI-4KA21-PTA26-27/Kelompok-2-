@extends('layouts.app')
@section('title', 'Invoice ' . $pesanan->kode_pesanan . ' — Mooolagi')

@section('content')
<h1 class="mo-page-title">Detail Pesanan</h1>
<p class="mo-page-sub">Periksa kembali belanjaan Anda</p>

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
            @php
                $kelasBayar = ['Valid' => 'ok', 'Ditolak' => 'bad'][$pesanan->status_pembayaran] ?? '';
            @endphp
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
                <td class="text-end mo-price">Rp {{ number_format($i->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="2">Total yang Harus Ditransfer</td><td class="text-end mo-price" style="font-size:1.1rem">Rp {{ number_format($pesanan->total, 0, ',', '.') }}</td></tr></tfoot>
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

    <div class="mt-4 d-flex gap-2 flex-wrap">
        <a href="{{ route('katalog') }}" class="mo-btn mo-btn-ghost">Lanjut Belanja</a>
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
</script>
@endsection

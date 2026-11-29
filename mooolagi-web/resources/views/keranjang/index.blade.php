@extends('layouts.app')
@section('title', 'Keranjang Belanja — Mooolagi')

@php $gambarProduk = fn ($g) => str_starts_with($g, 'http') ? $g : asset($g); @endphp

@section('content')
<h1 class="mo-page-title">Keranjang Belanja</h1>
<p class="mo-page-sub">Periksa kembali belanjaan Anda</p>

<div class="mo-wrap">
<div class="mo-panel">
@if(empty($item))
    <div class="text-center py-5">
        <p class="mb-3">Keranjang Anda masih kosong.</p>
        <a href="{{ route('katalog') }}" class="mo-btn mo-btn-green">Lihat Katalog</a>
    </div>
@else
    <div class="mo-bar"><span>Daftar Item ({{ count($item) }} Produk)</span><span>Harga &amp; Kuantitas</span></div>

    @foreach($item as $b)
    <div class="mo-line">
        <div class="thumb" style="background-image:url('{{ $gambarProduk($b['produk']->gambar) }}')"></div>
        <div class="flex-grow-1">
            <span class="mo-kat">{{ $b['produk']->kategori->nama_kategori ?? '-' }}</span>
            <div class="nama">{{ $b['produk']->nama }}</div>
            <div class="meta fw-semibold">Rp {{ number_format($b['produk']->harga, 0, ',', '.') }} / unit</div>
        </div>
        <div class="text-end">
            <form action="{{ route('keranjang.ubah', $b['produk']->id_produk) }}" method="POST" class="d-inline-block">
                @csrf @method('PATCH')
                <div class="mo-qty">
                    <button type="submit" name="jumlah" value="{{ max(1, $b['jumlah'] - 1) }}" @disabled($b['jumlah'] <= 1) aria-label="Kurangi">-</button>
                    <span>{{ $b['jumlah'] }}</span>
                    <button type="submit" name="jumlah" value="{{ min(9999, $b['jumlah'] + 1) }}" aria-label="Tambah">+</button>
                </div>
            </form>
            <div class="mo-price my-1">Rp {{ number_format($b['subtotal'], 0, ',', '.') }}</div>
            <form action="{{ route('keranjang.hapus', $b['produk']->id_produk) }}" method="POST">
                @csrf @method('DELETE')
                <button type="submit" class="mo-link-btn">[Hapus Item]</button>
            </form>
        </div>
    </div>
    @endforeach

    <div class="mo-panel mt-4" style="border-radius:16px">
        <h5 class="fw-bold mb-0" style="color:#2d1f3a">Ringkasan Belanja</h5>
        <small>{{ count($item) }} produk siap dikonfirmasi</small>
        <div class="mo-sum-row mt-3"><span>Subtotal Produk</span><span class="mo-price">Rp {{ number_format($total, 0, ',', '.') }}</span></div>
        <div class="mo-sum-total"><span>Total Sementara</span><span class="mo-price">Rp {{ number_format($total, 0, ',', '.') }}</span></div>

        <a href="{{ route('checkout.form') }}" class="mo-btn mo-btn-grape w-100 mt-3">Lanjut ke Checkout &rarr;</a>
        <a href="{{ route('katalog') }}" class="mo-btn mo-btn-ghost w-100 mt-2">&larr; Lanjut Eksplorasi Katalog</a>
        <p class="text-center small mt-3 mb-0" style="color:#555">Pembayaran diverifikasi manual oleh Admin melalui transfer bank.</p>
    </div>
@endif
</div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Checkout — Mooolagi')

@section('content')
<h1 class="mo-page-title">Detail Pesanan</h1>
<p class="mo-page-sub">Periksa kembali belanjaan Anda</p>

<div class="mo-wrap">
<form action="{{ route('checkout.simpan') }}" method="POST" novalidate>
@csrf
<div class="mo-panel">

    <div class="mo-panel mb-3" style="border-radius:16px">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <strong style="color:#2d1f3a">1. Data Pemesan (Customer Terdaftar)</strong>
            <span class="mo-pill">Akun Terverifikasi</span>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="mo-form-label">Nama Pemesan</label>
                <input type="text" class="mo-input" value="{{ $pelanggan->username_nama }}" readonly>
            </div>
            <div class="col-md-6">
                <label class="mo-form-label" for="alamat">Email Tujuan Pengiriman File *</label>
                <input type="email" id="alamat" name="alamat" class="mo-input @error('alamat') is-invalid @enderror"
                       value="{{ old('alamat', $pelanggan->email) }}" required>
                @error('alamat')<div class="small mt-1" style="color:#b3261e">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="mo-form-label" for="catatan">Catatan Pesanan (opsional)</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="mo-input"
                          placeholder="Contoh: tema pastel, tambahkan nama penerima ...">{{ old('catatan') }}</textarea>
                @error('catatan')<div class="small mt-1" style="color:#b3261e">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="mo-panel" style="border-radius:16px">
        <h5 class="fw-bold mb-3" style="color:#2d1f3a">Pesanan Anda</h5>
        @foreach($item as $b)
        <div class="d-flex justify-content-between border-bottom py-2 small">
            <div><strong>{{ $b['produk']->nama }} &times; {{ $b['jumlah'] }}</strong></div>
            <span class="mo-price">Rp {{ number_format($b['subtotal'], 0, ',', '.') }}</span>
        </div>
        @endforeach
        <div class="mo-sum-row mt-2"><span>Subtotal Produk</span><span>Rp {{ number_format($total, 0, ',', '.') }}</span></div>
        <div class="mo-sum-total"><span>Total Tagihan Akhir</span><span class="mo-price">Rp {{ number_format($total, 0, ',', '.') }}</span></div>

        <button type="submit" class="mo-btn mo-btn-grape w-100 mt-3">Buat Pesanan &amp; Dapatkan Invoice &rarr;</button>
        <p class="text-center small mt-2 mb-0" style="color:#555">Setelah klik, invoice dan nomor rekening transfer akan ditampilkan.</p>
        <a href="{{ route('keranjang.index') }}" class="mo-back">&larr; Kembali ke Keranjang</a>
    </div>

</div>
</form>
</div>
@endsection

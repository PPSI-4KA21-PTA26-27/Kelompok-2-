@extends('layouts.admin')
@section('title', 'Dashboard Admin — Mooolagi')

@section('content')
<div class="adm-crumb">Dashboard</div>
<h1 class="adm-title">Dashboard</h1>
<p>Selamat datang, <strong>{{ Auth::guard('admin')->user()->nama }}</strong>.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="adm-stat"><strong>{{ $menungguValidasi }}</strong>Menunggu Validasi</div></div>
    <div class="col-6 col-lg-3"><div class="adm-stat"><strong>{{ $sedangDiproses }}</strong>Sedang Diproses</div></div>
    <div class="col-6 col-lg-2"><div class="adm-stat"><strong>{{ $totalProduk }}</strong>Total Produk</div></div>
    <div class="col-6 col-lg-2"><div class="adm-stat"><strong>{{ $totalKategori }}</strong>Total Kategori</div></div>
    <div class="col-12 col-lg-2"><div class="adm-stat"><strong>{{ $totalPelanggan }}</strong>Pelanggan</div></div>
</div>

<div class="adm-card">
    <div class="p-3 d-flex justify-content-between align-items-center">
        <strong>Antrean Bukti Menunggu Validasi</strong>
        <a href="{{ route('admin.pesanan.index') }}" class="adm-btn">Lihat Semua Order</a>
    </div>
    <table class="adm-table">
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Total</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($antreanTerbaru as $p)
            <tr>
                <td><strong>{{ $p->kode_pesanan }}</strong></td>
                <td>{{ $p->pelanggan->username_nama }}</td>
                <td class="text-nowrap">Rp {{ number_format($p->total, 0, ',', '.') }}</td>
                <td class="text-end"><a class="adm-btn grape" href="{{ route('admin.pesanan.index', ['buka' => $p->id_pesanan]) }}">Inspeksi</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center py-4">Tidak ada bukti yang menunggu validasi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

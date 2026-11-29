@extends('layouts.admin')
@section('title', 'Order — Admin Mooolagi')

@php
    $kelas = fn ($s) => ['Valid' => 'ok', 'Ditolak' => 'bad', 'Menunggu validasi' => ''][$s] ?? 'gray';
@endphp

@section('content')
<div class="adm-crumb">Order &gt; List</div>
<h1 class="adm-title">Order</h1>

<div class="adm-card">
    <form method="GET" action="{{ route('admin.pesanan.index') }}" class="adm-tools">
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status bayar</option>
            @foreach(['Belum dibayar', 'Menunggu validasi', 'Valid', 'Ditolak'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode / nama pelanggan">
        <button class="adm-btn" type="submit">Cari</button>
    </form>

    <table class="adm-table">
        <thead>
            <tr><th>Kode</th><th>Nama Pelanggan</th><th>Total Tagihan</th><th>Status Bayar</th><th>Status Pesanan</th><th class="text-end">Aksi</th></tr>
        </thead>
        <tbody>
        @forelse($daftar as $p)
            @php $dipilih = $terpilih && $terpilih->id_pesanan === $p->id_pesanan; @endphp
            <tr class="{{ $dipilih ? 'dipilih' : '' }}">
                <td><strong>{{ $p->kode_pesanan }}</strong></td>
                <td>{{ $p->pelanggan->username_nama }}</td>
                <td class="text-nowrap mo-price">Rp {{ number_format($p->total, 0, ',', '.') }}</td>
                <td><span class="mo-badge {{ $kelas($p->status_pembayaran) }}">{{ $p->status_pembayaran }}</span></td>
                <td>{{ $p->status_pesanan }}</td>
                <td class="text-end">
                    @if($p->status_pembayaran === 'Menunggu validasi')
                        <a class="adm-btn grape" href="{{ route('admin.pesanan.index', array_merge(request()->query(), ['buka' => $p->id_pesanan])) }}">Inspeksi</a>
                    @else
                        <a class="adm-btn" href="{{ route('admin.pesanan.index', array_merge(request()->query(), ['buka' => $p->id_pesanan])) }}">Detail</a>
                    @endif
                </td>
            </tr>

            @if($dipilih)
            <tr><td colspan="6" class="p-0">
                @include('admin.pesanan._panel', ['p' => $terpilih])
            </td></tr>
            @endif
        @empty
            <tr><td colspan="6" class="text-center py-5">Belum ada pesanan.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small>Menampilkan {{ $daftar->count() }} dari {{ $daftar->total() }} pesanan</small>
        {{ $daftar->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection

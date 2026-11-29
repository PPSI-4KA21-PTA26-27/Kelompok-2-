@extends('layouts.app')
@section('title', 'Pesanan Saya — Mooolagi')

@section('content')
<h1 class="mo-page-title">Pesanan Saya</h1>
<p class="mo-page-sub">Pantau status pesanan Anda</p>

@php
    $tabs = ['semua' => 'Semua Pesanan', 'validasi' => 'Menunggu Validasi', 'proses' => 'Sedang Diproses', 'selesai' => 'Selesai'];
@endphp

<div class="mo-wrap">
<div class="mo-panel">
    <div class="d-flex justify-content-center gap-2 flex-wrap mb-3">
        @foreach($tabs as $k => $label)
            <a href="{{ route('pesanan.saya', ['tab' => $k]) }}" class="mo-tab {{ $tab === $k ? 'active' : '' }}">{{ $label }} ({{ $hitung[$k] }})</a>
        @endforeach
    </div>

    @forelse($daftar as $p)
        @php
            $valid = $p->status_pembayaran === 'Valid';
            $adaBukti = (bool) $p->bukti;
            $selesai = $p->status_pesanan === 'Selesai';
            $diproses = $p->status_pesanan === 'Diproses';
            // keadaan tiap tahap: done | active | wait
            $tahap = [
                ['Pesanan Dibuat', 'done'],
                ['Bukti Diunggah', ($adaBukti && $p->status_pembayaran !== 'Ditolak') ? 'done' : 'active'],
                ['Pembayaran Valid', $valid ? 'done' : (($adaBukti && $p->status_pembayaran !== 'Ditolak') ? 'active' : 'wait')],
                ['Pembuatan', $selesai ? 'done' : ($diproses ? 'active' : 'wait')],
                ['Pengiriman File', $selesai ? 'done' : 'wait'],
            ];
            $kelasBayar = ['Valid' => 'ok', 'Ditolak' => 'bad'][$p->status_pembayaran] ?? '';
        @endphp
        <div class="mo-order">
            <div class="mo-order-head d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <div class="small">Kode Pesanan</div>
                    <div class="fw-bold" style="font-size:1.05rem;color:#2d1f3a">{{ $p->kode_pesanan }}</div>
                    <div class="small" style="opacity:.7">Dipesan pada {{ $p->tanggal->locale('id')->translatedFormat('d F Y') }}</div>
                </div>
                <div class="text-end">
                    <span class="mo-badge gray">Pesanan: {{ $p->status_pesanan }}</span>
                    <span class="mo-badge {{ $kelasBayar }}">Pembayaran: {{ $p->status_pembayaran }}</span>
                </div>
            </div>

            <div class="mo-order-body">
                <div class="mo-section-h mt-0">TIMELINE PROGRES PESANAN:</div>
                <div class="mo-steps">
                    @foreach($tahap as $n => $t)
                        <div class="mo-step {{ $t[1] }}">
                            <b>[{{ $n + 1 }}] {{ $t[1] === 'done' ? 'SELESAI' : ($t[1] === 'active' ? 'AKTIF' : 'MENUNGGU') }}</b>
                            <span>{{ $t[0] }}</span>
                        </div>
                    @endforeach
                </div>

                @if($p->status_pembayaran === 'Ditolak')
                    <div class="mo-alert-bad mt-3"><strong>Bukti ditolak:</strong> {{ $p->catatan_penolakan }}</div>
                @endif

                <div class="fw-bold mt-3 mb-1">Item yang Dipesan:</div>
                @foreach($p->item as $i)
                    <div class="small">&bull; {{ $i->jumlah }}x {{ $i->produk->nama ?? 'Produk dihapus' }}</div>
                @endforeach

                <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mt-3 pt-3 border-top">
                    <div><div class="small">Total Tagihan:</div><div class="mo-price text-nowrap" style="font-size:1.1rem">Rp {{ number_format($p->total, 0, ',', '.') }}</div></div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('pesanan.invoice', $p->kode_pesanan) }}" class="mo-btn mo-btn-ghost">
                            {{ in_array($p->status_pembayaran, ['Belum dibayar', 'Ditolak']) ? 'Bayar / Unggah Bukti' : 'Lihat Rincian Invoice' }}</a>
                        <a href="{{ $linkWa }}" target="_blank" rel="noopener" class="mo-btn mo-btn-ghost">Hubungi Admin WhatsApp</a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="text-center py-5">
            <p class="mb-3">Belum ada pesanan pada kategori ini.</p>
            <a href="{{ route('katalog') }}" class="mo-btn mo-btn-green">Lihat Katalog</a>
        </div>
    @endforelse
</div>
</div>
@endsection

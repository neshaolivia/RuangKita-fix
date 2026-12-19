@extends('layouts.app')
@section('title', 'Daftar Pesanan')
@section('content')
<h1>Daftar Pesanan</h1>
<p>
  <a class="btn {{ $status ? 'sec' : '' }} sm" href="{{ route('pesanan.index') }}">Semua</a>
  <a class="btn {{ $status === 'aktif' ? '' : 'sec' }} sm" href="{{ route('pesanan.index', ['status' => 'aktif']) }}">Aktif</a>
  <a class="btn {{ $status === 'batal' ? '' : 'sec' }} sm" href="{{ route('pesanan.index', ['status' => 'batal']) }}">Dibatalkan</a>
</p>

@if($pesanan->isEmpty())
  <div class="card empty">Belum ada pesanan. <a href="{{ route('beranda') }}">Pesan ruang sekarang</a>.</div>
@else
<div class="scroll">
<table>
  <tr><th>Kode</th><th>Ruang</th><th>Pemesan</th><th>Waktu</th><th>Total</th><th>Status</th><th></th></tr>
  @foreach($pesanan as $b)
    <tr>
      <td>#{{ $b->id }}</td>
      <td>{{ $b->ruang->nama ?? '-' }}</td>
      <td>{{ $b->nama_pemesan }}</td>
      <td>{{ $b->waktu_mulai->translatedFormat('d M Y') }}<br><span class="muted">{{ $b->waktu_mulai->format('H:i') }} - {{ $b->waktu_selesai->format('H:i') }}</span></td>
      <td>{{ \App\Support\Format::rupiah($b->total_harga) }}</td>
      <td>@if($b->status === 'aktif')<span class="badge ok">Aktif</span>@else<span class="badge bad">Dibatalkan</span>@endif</td>
      <td><a class="btn sec sm" href="{{ route('pesanan.show', $b) }}">Detail</a></td>
    </tr>
  @endforeach
</table>
</div>
<div class="pager">
  @if($pesanan->previousPageUrl())<a class="btn sec sm" href="{{ $pesanan->previousPageUrl() }}">&laquo; Sebelumnya</a>@endif
  @if($pesanan->nextPageUrl())<a class="btn sec sm" href="{{ $pesanan->nextPageUrl() }}">Berikutnya &raquo;</a>@endif
</div>
@endif
@endsection

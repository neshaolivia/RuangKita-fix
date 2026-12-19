@extends('layouts.app')
@section('title', 'Pesanan #' . $booking->id)
@section('content')
<p><a href="{{ route('pesanan.index') }}">&larr; Semua pesanan</a></p>
<div class="card" style="max-width:640px">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
    <h2 style="margin:0">Pesanan #{{ $booking->id }}</h2>
    @if($booking->status === 'aktif')<span class="badge ok">Aktif</span>@else<span class="badge bad">Dibatalkan</span>@endif
  </div>
  <table style="margin-top:12px">
    <tr><th>Ruang</th><td>{{ $booking->ruang->nama }}</td></tr>
    <tr><th>Pemesan</th><td>{{ $booking->nama_pemesan }}</td></tr>
    <tr><th>Peserta</th><td>{{ $booking->jumlah_peserta }} orang</td></tr>
    <tr><th>Tanggal</th><td>{{ \App\Support\Format::tanggal($booking->waktu_mulai) }}</td></tr>
    <tr><th>Jam</th><td>{{ $booking->waktu_mulai->format('H:i') }} - {{ $booking->waktu_selesai->format('H:i') }} WIB</td></tr>
    <tr><th>Total</th><td class="price">{{ \App\Support\Format::rupiah($booking->total_harga) }}</td></tr>
    @if($booking->status === 'batal')
      <tr><th>Denda pembatalan</th><td>{{ \App\Support\Format::rupiah($booking->denda) }}</td></tr>
    @endif
  </table>

  @if($bisaDibatalkan)
    <p class="muted" style="margin-top:14px">
      @if($dendaJikaBatal > 0)
        <b style="color:#b45309">Perhatian:</b> kurang dari 2 jam sebelum mulai, pembatalan sekarang dikenai denda 50% ({{ \App\Support\Format::rupiah($dendaJikaBatal) }}).
      @else
        Pembatalan hingga 2 jam sebelum mulai tidak dikenai denda.
      @endif
    </p>
    <form method="post" action="{{ route('pesanan.batal', $booking) }}"
          onsubmit="return confirm('Yakin batalkan pesanan ini?{{ $dendaJikaBatal > 0 ? ' Denda akan dikenakan.' : '' }}')">
      @csrf
      <button class="btn danger">Batalkan Pesanan</button>
    </form>
  @endif
</div>
@endsection

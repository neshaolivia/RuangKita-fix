@extends('layouts.app')
@section('title', 'Ruang Meeting')
@section('content')
<div class="hero">
  <h1>Booking ruang meeting &amp; coworking</h1>
  <p>Pilih ruang, lihat jam yang masih kosong, lalu pesan dalam hitungan detik.</p>
</div>

<form class="filter" method="get" action="{{ route('beranda') }}">
  <div><label>Cari ruang</label><input name="q" value="{{ request('q') }}" placeholder="Misalnya: Kolaborasi"></div>
  <div><label>Kapasitas minimal</label><input type="number" name="kapasitas" min="1" value="{{ request('kapasitas') }}" placeholder="orang"></div>
  <div><label>Tanggal</label><input type="date" name="tanggal" value="{{ $tanggal }}"></div>
  <div><button class="btn">Cari</button></div>
</form>

<p class="muted">Menampilkan ketersediaan untuk <b>{{ \App\Support\Format::tanggal($tanggal) }}</b></p>

@if($ruangs->isEmpty())
  <div class="card empty">Tidak ada ruang yang cocok. Coba ubah pencarian atau <a href="{{ route('kelola.ruang.create') }}">tambah ruang baru</a>.</div>
@else
<div class="grid">
@foreach($ruangs as $r)
  @php $sisa = $tersedia[$r->id] ?? 0; @endphp
  <div class="card hover">
    <h3>{{ $r->nama }}</h3>
    <div class="muted">Kapasitas {{ $r->kapasitas }} orang</div>
    <div style="margin:8px 0">
      @foreach(array_slice($r->fasilitas ?? [], 0, 5) as $f)<span class="chip">{{ $f }}</span>@endforeach
    </div>
    <div class="price">{{ \App\Support\Format::rupiah($r->harga_per_jam) }} <span class="muted">/ jam</span></div>
    <div style="margin:10px 0">
      @if($sisa === 0)<span class="badge bad">Penuh</span>
      @elseif($sisa < 5)<span class="badge warn">Tinggal {{ $sisa }} jam</span>
      @else<span class="badge ok">{{ $sisa }} dari {{ $totalSlot }} jam tersedia</span>@endif
    </div>
    <a class="btn" href="{{ route('ruang.show', ['ruang' => $r, 'tanggal' => $tanggal]) }}">Lihat &amp; Booking</a>
  </div>
@endforeach
</div>
@endif
@endsection

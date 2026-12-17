@extends('layouts.app')
@section('title', $ruang->nama)
@section('content')
<p><a href="{{ route('beranda', ['tanggal' => $tanggal]) }}">&larr; Semua ruang</a></p>
<h1>{{ $ruang->nama }}</h1>
<p class="muted">Kapasitas {{ $ruang->kapasitas }} orang &middot; <span class="price">{{ \App\Support\Format::rupiah($ruang->harga_per_jam) }} / jam</span></p>
<div style="margin-bottom:14px">@foreach($ruang->fasilitas ?? [] as $f)<span class="chip">{{ $f }}</span>@endforeach</div>

<div class="two">
  <div class="card">
    <h3>1. Pilih tanggal &amp; jam</h3>
    <form method="get" action="{{ route('ruang.show', $ruang) }}">
      <label>Tanggal</label>
      <input type="date" name="tanggal" value="{{ $tanggal }}" min="{{ now()->format('Y-m-d') }}" onchange="this.form.submit()">
    </form>
    <p class="muted" style="margin:10px 0 0">{{ \App\Support\Format::tanggal($tanggal) }}</p>
    <div class="legend"><span><i class="dot" style="background:#86efac"></i>Tersedia (klik untuk memilih)</span><span><i class="dot" style="background:#fca5a5"></i>Terpakai</span></div>
    <div class="slots">
      @foreach($slot as $s)
        @if($s['tersedia'])
          <button type="button" class="slot free" data-jam="{{ $s['mulai'] }}">{{ $s['mulai'] }}</button>
        @else
          <span class="slot busy" title="Dipesan oleh {{ $s['pemesan'] }}">{{ $s['mulai'] }}</span>
        @endif
      @endforeach
    </div>
    @if($bookings->isNotEmpty())
      <h3 style="margin-top:14px">Sudah dipesan</h3>
      @foreach($bookings as $b)
        <div class="muted">{{ $b->waktu_mulai->format('H:i') }} - {{ $b->waktu_selesai->format('H:i') }} &middot; {{ $b->nama_pemesan }}</div>
      @endforeach
    @endif
  </div>

  <div class="card" id="form-booking">
    <h3>2. Isi data pemesan</h3>
    <form method="post" action="{{ route('pesanan.store', $ruang) }}">
      @csrf
      <label>Nama pemesan</label>
      <input name="nama_pemesan" value="{{ old('nama_pemesan') }}" required>
      <div class="row">
        <div><label>Jumlah peserta (maks. {{ $ruang->kapasitas }})</label>
          <input type="number" name="jumlah_peserta" min="1" max="{{ $ruang->kapasitas }}" value="{{ old('jumlah_peserta', 1) }}" required></div>
        <div><label>Tanggal</label>
          <input type="date" name="tanggal" min="{{ now()->format('Y-m-d') }}" value="{{ old('tanggal', $tanggal) }}" required></div>
      </div>
      <div class="row">
        <div><label>Jam mulai</label>
          <select name="jam_mulai" id="jam_mulai">
            @for($h = 8; $h <= 20; $h++)
              @php $t = sprintf('%02d:00', $h); @endphp
              <option value="{{ $t }}" @selected(old('jam_mulai', $jam ?: '09:00') === $t)>{{ $t }}</option>
            @endfor
          </select></div>
        <div><label>Durasi</label>
          <select name="durasi" id="durasi">
            @for($d = 1; $d <= 8; $d++)
              <option value="{{ $d }}" @selected((int) old('durasi', 1) === $d)>{{ $d }} jam</option>
            @endfor
          </select></div>
      </div>
      <div class="summary" id="ringkasan"></div>
      <button class="btn">Pesan Sekarang</button>
    </form>
  </div>
</div>

<script>
(function () {
  var harga = {{ (float) $ruang->harga_per_jam }};
  var jam = document.getElementById('jam_mulai');
  var dur = document.getElementById('durasi');
  var out = document.getElementById('ringkasan');
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function update() {
    var h = parseInt(jam.value.split(':')[0], 10);
    var d = parseInt(dur.value, 10);
    var end = h + d;
    var msg = 'Selesai pukul <b>' + pad(end) + ':00</b> &middot; Total <b>Rp ' + (harga * d).toLocaleString('id-ID') + '</b>';
    if (end > 21) { msg += '<br><b style="color:#b91c1c">Melewati jam tutup 21.00. Pilih jam mulai lebih awal atau durasi lebih pendek.</b>'; }
    out.innerHTML = msg;
  }
  jam.addEventListener('change', update);
  dur.addEventListener('change', update);
  document.querySelectorAll('[data-jam]').forEach(function (el) {
    el.addEventListener('click', function () {
      jam.value = el.getAttribute('data-jam');
      update();
      document.getElementById('form-booking').scrollIntoView({ behavior: 'smooth' });
    });
  });
  update();
})();
</script>
@endsection

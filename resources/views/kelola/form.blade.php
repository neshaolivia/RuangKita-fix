@extends('layouts.app')
@section('title', $ruang->exists ? 'Edit Ruang' : 'Tambah Ruang')
@section('content')
<p><a href="{{ route('kelola.ruang.index') }}">&larr; Kelola ruang</a></p>
<div class="card" style="max-width:560px">
  <h2>{{ $ruang->exists ? 'Edit Ruang' : 'Tambah Ruang' }}</h2>
  <form method="post" action="{{ $ruang->exists ? route('kelola.ruang.update', $ruang) : route('kelola.ruang.store') }}">
    @csrf
    @if($ruang->exists) @method('PUT') @endif
    <label>Nama ruang</label>
    <input name="nama" value="{{ old('nama', $ruang->nama) }}" required>
    <div class="row">
      <div><label>Kapasitas (orang)</label><input type="number" name="kapasitas" min="1" value="{{ old('kapasitas', $ruang->kapasitas) }}" required></div>
      <div><label>Harga per jam (Rp)</label><input type="number" name="harga_per_jam" min="0" value="{{ old('harga_per_jam', $ruang->exists ? (int) $ruang->harga_per_jam : '') }}" required></div>
    </div>
    <label>Fasilitas <span class="muted">(pisahkan dengan koma)</span></label>
    <input name="fasilitas" value="{{ old('fasilitas', implode(', ', $ruang->fasilitas ?? [])) }}" placeholder="AC, TV, Whiteboard, WiFi">
    <p style="margin-top:16px"><button class="btn">Simpan</button> <a class="btn sec" href="{{ route('kelola.ruang.index') }}">Batal</a></p>
  </form>
</div>
@endsection

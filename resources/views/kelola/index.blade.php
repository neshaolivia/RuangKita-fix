@extends('layouts.app')
@section('title', 'Kelola Ruang')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px">
  <h1 style="margin:0">Kelola Ruang</h1>
  <a class="btn" href="{{ route('kelola.ruang.create') }}">+ Tambah Ruang</a>
</div>
@if($ruangs->isEmpty())
  <div class="card empty">Belum ada ruang. Klik "Tambah Ruang" untuk memulai.</div>
@else
<div class="scroll">
<table>
  <tr><th>Nama</th><th>Kapasitas</th><th>Fasilitas</th><th>Harga / jam</th><th>Booking aktif</th><th></th></tr>
  @foreach($ruangs as $r)
    <tr>
      <td><b>{{ $r->nama }}</b></td>
      <td>{{ $r->kapasitas }} orang</td>
      <td>@foreach($r->fasilitas ?? [] as $f)<span class="chip">{{ $f }}</span>@endforeach</td>
      <td>{{ \App\Support\Format::rupiah($r->harga_per_jam) }}</td>
      <td>{{ $r->booking_aktif }}</td>
      <td style="white-space:nowrap">
        <a class="btn sec sm" href="{{ route('kelola.ruang.edit', $r) }}">Edit</a>
        <form method="post" action="{{ route('kelola.ruang.destroy', $r) }}" style="display:inline"
              onsubmit="return confirm('Hapus ruang {{ $r->nama }}?')">
          @csrf @method('DELETE')
          <button class="btn danger sm">Hapus</button>
        </form>
      </td>
    </tr>
  @endforeach
</table>
</div>
@endif
@endsection

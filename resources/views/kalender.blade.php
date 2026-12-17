@extends('layouts.app')
@section('title', 'Kalender')
@section('content')
@php
  $kemarin = \Carbon\Carbon::parse($tanggal)->subDay()->toDateString();
  $besok = \Carbon\Carbon::parse($tanggal)->addDay()->toDateString();
@endphp
<h1>Kalender Pemakaian Ruang</h1>
<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:10px 0 14px">
  <a class="btn sec sm" href="{{ route('kalender', ['tanggal' => $kemarin]) }}">&laquo; Sebelumnya</a>
  <form method="get" action="{{ route('kalender') }}" style="margin:0"><input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()"></form>
  <a class="btn sec sm" href="{{ route('kalender', ['tanggal' => $besok]) }}">Berikutnya &raquo;</a>
  <b>{{ \App\Support\Format::tanggal($tanggal) }}</b>
</div>
<div class="legend"><span><i class="dot" style="background:#fecaca"></i>Terpakai</span><span><i class="dot" style="background:#dcfce7"></i>Tersedia (klik untuk booking)</span></div>

@if($grid->isEmpty())
  <div class="card empty">Belum ada ruang.</div>
@else
<div class="scroll">
<table class="cal">
  <tr>
    <th>Ruang</th>
    @foreach($grid->first()['slot'] as $s)<th>{{ substr($s['mulai'], 0, 2) }}</th>@endforeach
  </tr>
  @foreach($grid as $baris)
    <tr>
      <td class="name"><a href="{{ route('ruang.show', ['ruang' => $baris['ruang'], 'tanggal' => $tanggal]) }}">{{ $baris['ruang']->nama }}</a></td>
      @foreach($baris['slot'] as $s)
        @if($s['tersedia'])
          <td class="free"><a href="{{ route('ruang.show', ['ruang' => $baris['ruang'], 'tanggal' => $tanggal, 'jam' => $s['mulai']]) }}" title="Tersedia {{ $s['jam'] }}">+</a></td>
        @else
          <td class="busy" title="{{ $s['pemesan'] }}">{{ \Illuminate\Support\Str::limit($s['pemesan'], 4, '') }}</td>
        @endif
      @endforeach
    </tr>
  @endforeach
</table>
</div>
<p class="muted">Kolom menunjukkan jam mulai (08 = 08.00 - 09.00).</p>
@endif
@endsection

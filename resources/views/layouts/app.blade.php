<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'RuangKita') - Booking Ruang Meeting</title>
<style>
:root{--primary:#4f46e5;--primary-d:#4338ca;--teal:#0d9488;--bg:#f5f7fb;--card:#fff;--ink:#1f2937;--muted:#6b7280;--line:#e5e7eb;--ok:#15803d;--bad:#b91c1c;--warn:#b45309}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--ink);line-height:1.5}
a{color:var(--primary);text-decoration:none}
h1,h2,h3{line-height:1.25;margin:0 0 .5rem}
.nav{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:10}
.nav .in{max-width:1100px;margin:auto;padding:10px 16px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.brand{font-weight:800;font-size:1.25rem;color:var(--ink);margin-right:16px}.brand span{color:var(--primary)}
.nav a.link{color:var(--muted);font-weight:600;padding:7px 12px;border-radius:8px}
.nav a.link:hover,.nav a.on{background:#eef2ff;color:var(--primary)}
.wrap{max-width:1100px;margin:22px auto;padding:0 16px}
.hero{background:linear-gradient(135deg,#4f46e5,#0d9488);color:#fff;border-radius:16px;padding:26px;margin-bottom:18px}
.hero p{margin:.25rem 0 0;opacity:.92}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:16px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px}
.card.hover:hover{box-shadow:0 6px 20px rgba(79,70,229,.12)}
.muted{color:var(--muted);font-size:.92rem}
.price{color:var(--primary);font-weight:800;font-size:1.1rem}
.chip{display:inline-block;background:#eef2ff;color:var(--primary-d);border-radius:999px;padding:2px 10px;font-size:.8rem;margin:2px 4px 2px 0}
.badge{display:inline-block;border-radius:999px;padding:2px 10px;font-size:.8rem;font-weight:700}
.badge.ok{background:#dcfce7;color:var(--ok)}.badge.bad{background:#fee2e2;color:var(--bad)}.badge.warn{background:#fef3c7;color:var(--warn)}
.btn{display:inline-block;background:var(--primary);color:#fff;border:0;border-radius:10px;padding:10px 16px;font:inherit;font-weight:600;cursor:pointer}
.btn:hover{background:var(--primary-d)}
.btn.sec{background:#eef2ff;color:var(--primary-d)}.btn.danger{background:var(--bad)}.btn.sm{padding:6px 12px;font-size:.88rem}
label{display:block;font-weight:600;margin:12px 0 4px}
input,select{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;background:#fff}
input:focus,select:focus{outline:2px solid #c7d2fe;border-color:var(--primary)}
.row{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.filter{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:10px;align-items:end;margin-bottom:18px}
.filter label{margin-top:0}
@media(max-width:720px){.filter{grid-template-columns:1fr 1fr}}
.alert{padding:12px 14px;border-radius:10px;margin-bottom:14px}
.alert.ok{background:#dcfce7;border:1px solid #86efac;color:#14532d}
.alert.err{background:#fee2e2;border:1px solid #fca5a5;color:#7f1d1d}
table{border-collapse:collapse;width:100%;background:#fff;border-radius:12px;overflow:hidden}
th,td{padding:10px 12px;border-bottom:1px solid var(--line);text-align:left;font-size:.94rem}
th{background:#f8fafc;color:var(--muted);font-weight:700}
.scroll{overflow-x:auto;border:1px solid var(--line);border-radius:12px}
.slots{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}
.slot{border-radius:10px;padding:8px 12px;font-weight:700;font-size:.9rem;border:1px solid transparent}
.slot.free{background:#dcfce7;color:var(--ok);border-color:#86efac;cursor:pointer}
.slot.free:hover{background:#bbf7d0}
.slot.busy{background:#fee2e2;color:var(--bad);border-color:#fca5a5}
.legend{display:flex;gap:14px;font-size:.85rem;color:var(--muted);margin-bottom:6px}
.dot{display:inline-block;width:11px;height:11px;border-radius:3px;margin-right:5px;vertical-align:middle}
.cal td{text-align:center;padding:6px 4px;min-width:44px;font-size:.8rem}
.cal td.name{text-align:left;font-weight:700;min-width:150px;font-size:.92rem}
.cal td.free a{display:block;color:var(--ok)}.cal td.free{background:#f0fdf4}
.cal td.busy{background:#fecaca;color:var(--bad);font-weight:700}
.two{display:grid;grid-template-columns:1.1fr .9fr;gap:18px}
@media(max-width:860px){.two{grid-template-columns:1fr}}
.summary{background:#f8fafc;border:1px dashed #c7d2fe;border-radius:10px;padding:10px 12px;margin:14px 0}
.empty{text-align:center;padding:36px 16px;color:var(--muted)}
.pager{display:flex;gap:10px;justify-content:center;margin-top:14px}
footer{text-align:center;color:var(--muted);padding:26px 16px;font-size:.88rem}
</style>
</head>
<body>
<header class="nav"><div class="in">
  <a class="brand" href="{{ route('beranda') }}">Ruang<span>Kita</span></a>
  <a class="link {{ request()->routeIs('beranda','ruang.show') ? 'on' : '' }}" href="{{ route('beranda') }}">Ruang</a>
  <a class="link {{ request()->routeIs('kalender') ? 'on' : '' }}" href="{{ route('kalender') }}">Kalender</a>
  <a class="link {{ request()->routeIs('pesanan.*') ? 'on' : '' }}" href="{{ route('pesanan.index') }}">Pesanan</a>
  <a class="link {{ request()->routeIs('kelola.*') ? 'on' : '' }}" href="{{ route('kelola.ruang.index') }}">Kelola Ruang</a>
</div></header>

<main class="wrap">
  @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
  @if($errors->any())
    <div class="alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
  @endif
  @yield('content')
</main>

<footer>RuangKita &middot; Jam operasional 08.00 - 21.00 WIB &middot; Pembatalan kurang dari 2 jam sebelum mulai dikenai denda 50%</footer>
</body>
</html>

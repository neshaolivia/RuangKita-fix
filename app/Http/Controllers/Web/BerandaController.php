<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ruang;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function beranda(Request $request, AvailabilityService $availability)
    {
        $tanggal = $availability->tanggal($request->query('tanggal'));

        $ruangs = Ruang::query()
            ->when($request->filled('q'), fn ($q) => $q->where('nama', 'like', '%' . $request->query('q') . '%'))
            ->when($request->filled('kapasitas'), fn ($q) => $q->where('kapasitas', '>=', (int) $request->query('kapasitas')))
            ->orderBy('nama')
            ->get();

        $bookings = $availability->bookingAktif($tanggal);
        $tersedia = $ruangs->mapWithKeys(fn ($r) => [
            $r->id => collect($availability->slot($tanggal, $bookings->get($r->id, collect())))
                ->where('tersedia', true)->count(),
        ]);

        return view('beranda', [
            'ruangs' => $ruangs,
            'tanggal' => $tanggal,
            'tersedia' => $tersedia,
            'totalSlot' => $availability->totalSlot(),
        ]);
    }

    public function ruang(Request $request, Ruang $ruang, AvailabilityService $availability)
    {
        $tanggal = $availability->tanggal($request->query('tanggal'));
        $bookings = $availability->bookingAktif($tanggal)->get($ruang->id, collect());

        return view('ruang.show', [
            'ruang' => $ruang,
            'tanggal' => $tanggal,
            'bookings' => $bookings,
            'slot' => $availability->slot($tanggal, $bookings),
            'jam' => $request->query('jam'),
        ]);
    }

    public function kalender(Request $request, AvailabilityService $availability)
    {
        $tanggal = $availability->tanggal($request->query('tanggal'));
        $bookings = $availability->bookingAktif($tanggal);

        $grid = Ruang::orderBy('nama')->get()->map(fn ($r) => [
            'ruang' => $r,
            'slot' => $availability->slot($tanggal, $bookings->get($r->id, collect())),
        ]);

        return view('kalender', compact('tanggal', 'grid'));
    }
}

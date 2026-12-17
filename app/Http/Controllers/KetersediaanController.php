<?php

namespace App\Http\Controllers;

use App\Models\Ruang;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class KetersediaanController extends Controller
{
    // GET /api/ruangs/{ruang}/ketersediaan?tanggal=YYYY-MM-DD
    public function ruang(Request $request, Ruang $ruang, AvailabilityService $availability)
    {
        $tanggal = $this->tanggal($request, $availability);
        $bookings = $availability->bookingAktif($tanggal)->get($ruang->id, collect());

        return response()->json([
            'ruang' => $ruang->nama,
            'tanggal' => $tanggal,
            'booking' => $bookings->map(fn ($b) => [
                'id' => $b->id,
                'nama_pemesan' => $b->nama_pemesan,
                'mulai' => $b->waktu_mulai->format('H:i'),
                'selesai' => $b->waktu_selesai->format('H:i'),
            ])->values(),
            'slot' => $availability->slot($tanggal, $bookings),
        ]);
    }

    // GET /api/kalender?tanggal=YYYY-MM-DD (pemakaian semua ruang pada satu hari)
    public function kalender(Request $request, AvailabilityService $availability)
    {
        $tanggal = $this->tanggal($request, $availability);
        $bookings = $availability->bookingAktif($tanggal);

        return response()->json([
            'tanggal' => $tanggal,
            'data' => Ruang::orderBy('nama')->get()->map(fn ($r) => [
                'ruang_id' => $r->id,
                'ruang' => $r->nama,
                'slot' => $availability->slot($tanggal, $bookings->get($r->id, collect())),
            ])->values(),
        ]);
    }

    private function tanggal(Request $request, AvailabilityService $availability): string
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        return $availability->tanggal($request->query('tanggal'));
    }
}

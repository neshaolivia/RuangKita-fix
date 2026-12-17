<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ruang;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $pesanan = Booking::with('ruang')
            ->when(in_array($status, ['aktif', 'batal'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('waktu_mulai')
            ->simplePaginate(15)
            ->withQueryString();

        return view('pesanan.index', compact('pesanan', 'status'));
    }

    public function store(Request $request, Ruang $ruang, BookingService $service)
    {
        $data = $request->validate([
            'nama_pemesan' => 'required|string|max:100',
            'jumlah_peserta' => 'required|integer|min:1',
            'tanggal' => 'required|date_format:Y-m-d',
            'jam_mulai' => 'required|date_format:H:i',
            'durasi' => 'required|integer|min:1|max:8',
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'date_format' => 'Format :attribute tidak valid.',
        ], [
            'nama_pemesan' => 'Nama pemesan',
            'jumlah_peserta' => 'Jumlah peserta',
            'tanggal' => 'Tanggal',
            'jam_mulai' => 'Jam mulai',
            'durasi' => 'Durasi',
        ]);

        $mulai = Carbon::createFromFormat('Y-m-d H:i', $data['tanggal'] . ' ' . $data['jam_mulai']);
        if ($mulai->lte(Carbon::now())) {
            return back()->withErrors(['booking' => 'Waktu mulai sudah lewat. Pilih jam yang masih akan datang.'])->withInput();
        }
        $selesai = $mulai->copy()->addHours((int) $data['durasi']);

        try {
            $booking = $service->buat($ruang, $data['nama_pemesan'], (int) $data['jumlah_peserta'], $mulai, $selesai);
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()])->withInput();
        }

        return redirect()->route('pesanan.show', $booking)
            ->with('ok', 'Booking berhasil! Simpan kode pesananmu: #' . $booking->id);
    }

    public function show(Booking $booking)
    {
        $booking->load('ruang');

        return view('pesanan.show', [
            'booking' => $booking,
            'dendaJikaBatal' => BookingService::hitungDenda((float) $booking->total_harga, $booking->waktu_mulai, Carbon::now()),
            'bisaDibatalkan' => $booking->status === 'aktif' && $booking->waktu_mulai->isFuture(),
        ]);
    }

    public function batal(Booking $booking, BookingService $service)
    {
        try {
            $service->batalkan($booking);
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        $pesan = (float) $booking->denda > 0
            ? 'Booking dibatalkan. Denda pembatalan: Rp ' . number_format((float) $booking->denda, 0, ',', '.')
            : 'Booking dibatalkan tanpa denda.';

        return redirect()->route('pesanan.show', $booking)->with('ok', $pesan);
    }
}

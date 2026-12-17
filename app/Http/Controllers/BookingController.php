<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Ruang;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function store(Request $request, BookingService $service)
    {
        $validated = $request->validate([
            'ruang_id' => 'required|exists:ruangs,id',
            'nama_pemesan' => 'required|string|max:255',
            'jumlah_peserta' => 'required|integer|min:1',
            'waktu_mulai' => 'required|date',
            'waktu_selesai' => 'required|date|after:waktu_mulai',
        ]);

        $ruang = Ruang::findOrFail($validated['ruang_id']);

        try {
            $booking = $service->buat(
                $ruang,
                $validated['nama_pemesan'],
                (int) $validated['jumlah_peserta'],
                Carbon::parse($validated['waktu_mulai']),
                Carbon::parse($validated['waktu_selesai'])
            );
        } catch (BookingException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json($booking, 201);
    }

    public function cancel($id, BookingService $service)
    {
        $booking = Booking::findOrFail($id);

        try {
            $service->batalkan($booking);
        } catch (BookingException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        return response()->json([
            'message' => 'Batal',
            'denda' => $booking->denda,
        ]);
    }
}

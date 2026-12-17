<?php

namespace App\Services;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /** Validasi tanggal dari query string; bila kosong/salah, pakai hari ini. */
    public function tanggal(?string $input): string
    {
        if ($input && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) && strtotime($input)) {
            return $input;
        }

        return now()->toDateString();
    }

    /** Booking aktif pada satu tanggal, dikelompokkan per ruang_id. */
    public function bookingAktif(string $tanggal): Collection
    {
        return Booking::where('status', 'aktif')
            ->whereDate('waktu_mulai', $tanggal)
            ->orderBy('waktu_mulai')
            ->get()
            ->groupBy('ruang_id');
    }

    /** Slot per jam (08.00-21.00). tersedia = false bila beririsan dengan booking aktif. */
    public function slot(string $tanggal, Collection $bookings): array
    {
        $slot = [];
        for ($jam = BookingService::JAM_BUKA; $jam < BookingService::JAM_TUTUP; $jam++) {
            $mulai = Carbon::parse($tanggal)->setTime($jam, 0);
            $selesai = $mulai->copy()->addHour();
            $booking = $bookings->first(
                fn ($b) => $b->waktu_mulai->lt($selesai) && $b->waktu_selesai->gt($mulai)
            );
            $slot[] = [
                'jam' => $mulai->format('H:i') . '-' . $selesai->format('H:i'),
                'mulai' => $mulai->format('H:i'),
                'tersedia' => $booking === null,
                'pemesan' => $booking?->nama_pemesan,
            ];
        }

        return $slot;
    }

    public function totalSlot(): int
    {
        return BookingService::JAM_TUTUP - BookingService::JAM_BUKA;
    }
}

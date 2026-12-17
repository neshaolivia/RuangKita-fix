<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Ruang;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bisnis K10 RuangKita (dipakai bersama oleh API dan halaman web):
 *  1. Dua booking pada ruang yang sama tidak boleh tumpang tindih (termasuk irisan sebagian).
 *  2. Jumlah peserta tidak boleh melebihi kapasitas ruang.
 *  3. Durasi 1-8 jam pada jam operasional 08.00-21.00 (dan selesai di hari yang sama).
 *  4. Pembatalan kurang dari 2 jam sebelum mulai dikenai denda 50%.
 */
class BookingService
{
    public const JAM_BUKA = 8;
    public const JAM_TUTUP = 21;
    public const DURASI_MIN_MENIT = 60;
    public const DURASI_MAX_MENIT = 480;
    public const BATAS_BATAL_JAM = 2;
    public const PERSEN_DENDA = 50;

    public function buat(Ruang $ruang, string $namaPemesan, int $jumlahPeserta, Carbon $mulai, Carbon $selesai): Booking
    {
        if ($jumlahPeserta > $ruang->kapasitas) {
            throw new BookingException(
                "Jumlah peserta ($jumlahPeserta) melebihi kapasitas ruang ({$ruang->kapasitas} orang)."
            );
        }

        if (! $mulai->isSameDay($selesai)) {
            throw new BookingException('Booking harus dimulai dan selesai di hari yang sama.');
        }

        $durasiMenit = (int) round(($selesai->getTimestamp() - $mulai->getTimestamp()) / 60);
        if ($durasiMenit < self::DURASI_MIN_MENIT || $durasiMenit > self::DURASI_MAX_MENIT) {
            throw new BookingException('Durasi booking harus antara 1 sampai 8 jam.');
        }

        $buka = $mulai->copy()->setTime(self::JAM_BUKA, 0);
        $tutup = $mulai->copy()->setTime(self::JAM_TUTUP, 0);
        if ($mulai->lt($buka) || $selesai->gt($tutup)) {
            throw new BookingException('Booking hanya bisa dilakukan pada jam operasional 08.00 - 21.00.');
        }

        return DB::transaction(function () use ($ruang, $namaPemesan, $jumlahPeserta, $mulai, $selesai, $durasiMenit) {
            // kunci baris ruang supaya dua permintaan bersamaan diproses bergantian
            Ruang::whereKey($ruang->id)->lockForUpdate()->first();

            $bentrok = Booking::where('ruang_id', $ruang->id)
                ->where('status', 'aktif')
                ->where('waktu_mulai', '<', $selesai)
                ->where('waktu_selesai', '>', $mulai)
                ->exists();

            if ($bentrok) {
                throw new BookingException('Ruang sudah terpakai pada sebagian atau seluruh jam yang dipilih.');
            }

            return Booking::create([
                'ruang_id' => $ruang->id,
                'nama_pemesan' => $namaPemesan,
                'jumlah_peserta' => $jumlahPeserta,
                'waktu_mulai' => $mulai,
                'waktu_selesai' => $selesai,
                'total_harga' => ($durasiMenit / 60) * (float) $ruang->harga_per_jam,
            ]);
        });
    }

    public function batalkan(Booking $booking): Booking
    {
        if ($booking->status === 'batal') {
            throw new BookingException('Booking ini sudah dibatalkan.');
        }

        $booking->denda = self::hitungDenda((float) $booking->total_harga, $booking->waktu_mulai, Carbon::now());
        $booking->status = 'batal';
        $booking->save();

        return $booking;
    }

    /** Denda 50% bila pembatalan dilakukan kurang dari 2 jam sebelum waktu mulai. */
    public static function hitungDenda(float $totalHarga, DateTimeInterface $mulai, DateTimeInterface $sekarang): float
    {
        $selisihDetik = $mulai->getTimestamp() - $sekarang->getTimestamp();

        return ($selisihDetik >= 0 && $selisihDetik < self::BATAS_BATAL_JAM * 3600)
            ? $totalHarga * self::PERSEN_DENDA / 100
            : 0.0;
    }
}

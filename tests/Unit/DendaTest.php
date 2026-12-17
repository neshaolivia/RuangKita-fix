<?php

namespace Tests\Unit;

use App\Services\BookingService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/** Aturan bisnis: pembatalan kurang dari 2 jam sebelum mulai dikenai denda 50%. */
class DendaTest extends TestCase
{
    private function mulai(): Carbon
    {
        return Carbon::parse('2026-12-10 10:00:00');
    }

    public function test_denda_50_persen_bila_batal_1_5_jam_sebelum_mulai(): void
    {
        $sekarang = Carbon::parse('2026-12-10 08:30:00');
        $this->assertSame(100000.0, BookingService::hitungDenda(200000, $this->mulai(), $sekarang));
    }

    public function test_tanpa_denda_bila_batal_tepat_2_jam_sebelum_mulai(): void
    {
        $sekarang = Carbon::parse('2026-12-10 08:00:00');
        $this->assertSame(0.0, BookingService::hitungDenda(200000, $this->mulai(), $sekarang));
    }

    public function test_tanpa_denda_bila_batal_sehari_sebelumnya(): void
    {
        $sekarang = Carbon::parse('2026-12-09 10:00:00');
        $this->assertSame(0.0, BookingService::hitungDenda(200000, $this->mulai(), $sekarang));
    }
}

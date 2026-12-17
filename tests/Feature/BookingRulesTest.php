<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Ruang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aturan bisnis K10 RuangKita: durasi, jam operasional, tumpang tindih, pembatalan. */
class BookingRulesTest extends TestCase
{
    use RefreshDatabase;

    private Ruang $ruang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ruang = Ruang::create(['nama' => 'Ruang A', 'kapasitas' => 6, 'harga_per_jam' => 100000]);
    }

    private function pesan(string $mulai, string $selesai, int $peserta = 4)
    {
        return $this->postJson('/api/bookings', [
            'ruang_id' => $this->ruang->id,
            'nama_pemesan' => 'Budi',
            'jumlah_peserta' => $peserta,
            'waktu_mulai' => $mulai,
            'waktu_selesai' => $selesai,
        ]);
    }

    public function test_total_harga_dihitung_dari_durasi_dan_tarif(): void
    {
        $this->pesan('2026-12-01 09:00:00', '2026-12-01 11:00:00')->assertStatus(201);

        $this->assertDatabaseHas('bookings', ['ruang_id' => $this->ruang->id, 'total_harga' => 200000]);
    }

    public function test_booking_yang_menyambung_tepat_diperbolehkan(): void
    {
        $this->pesan('2026-12-01 09:00:00', '2026-12-01 11:00:00')->assertStatus(201);
        $this->pesan('2026-12-01 11:00:00', '2026-12-01 12:00:00')->assertStatus(201);

        $this->assertSame(2, Booking::count());
    }

    public function test_tumpang_tindih_sebagian_ditolak(): void
    {
        $this->pesan('2026-12-01 10:00:00', '2026-12-01 12:00:00')->assertStatus(201);
        $this->pesan('2026-12-01 09:00:00', '2026-12-01 11:00:00')->assertStatus(400);

        $this->assertSame(1, Booking::count());
    }

    public function test_durasi_kurang_dari_1_jam_ditolak(): void
    {
        $this->pesan('2026-12-01 09:00:00', '2026-12-01 09:30:00')->assertStatus(400);
    }

    public function test_durasi_lebih_dari_8_jam_ditolak(): void
    {
        $this->pesan('2026-12-01 09:00:00', '2026-12-01 18:00:00')->assertStatus(400);
    }

    public function test_durasi_tepat_8_jam_diperbolehkan(): void
    {
        $this->pesan('2026-12-01 09:00:00', '2026-12-01 17:00:00')->assertStatus(201);
    }

    public function test_sebelum_jam_buka_ditolak(): void
    {
        $this->pesan('2026-12-01 07:00:00', '2026-12-01 09:00:00')->assertStatus(400);
    }

    public function test_melewati_jam_tutup_ditolak(): void
    {
        $this->pesan('2026-12-01 20:00:00', '2026-12-01 22:00:00')->assertStatus(400);
    }

    public function test_booking_melewati_tengah_malam_ditolak(): void
    {
        // 8 jam, mulai >= 08:00, tetapi selesai di hari berikutnya
        $this->pesan('2026-12-01 20:00:00', '2026-12-02 04:00:00')->assertStatus(400);
    }

    public function test_batal_jauh_sebelum_mulai_tanpa_denda(): void
    {
        $booking = Booking::create([
            'ruang_id' => $this->ruang->id, 'nama_pemesan' => 'Rani', 'jumlah_peserta' => 3,
            'waktu_mulai' => now()->addDays(2), 'waktu_selesai' => now()->addDays(2)->addHours(2),
            'total_harga' => 200000,
        ]);

        $res = $this->postJson("/api/bookings/{$booking->id}/cancel")->assertStatus(200);

        $this->assertEquals(0, (float) $res->json('denda'));
        $this->assertSame('batal', $booking->fresh()->status);
    }

    public function test_batal_dua_kali_ditolak(): void
    {
        $id = $this->pesan('2026-12-01 09:00:00', '2026-12-01 11:00:00')->json('id');

        $this->postJson("/api/bookings/{$id}/cancel")->assertStatus(200);
        $this->postJson("/api/bookings/{$id}/cancel")->assertStatus(400);
    }

    public function test_slot_kembali_terbuka_setelah_batal(): void
    {
        $id = $this->pesan('2026-12-01 09:00:00', '2026-12-01 11:00:00')->json('id');
        $this->postJson("/api/bookings/{$id}/cancel");

        $this->pesan('2026-12-01 09:00:00', '2026-12-01 11:00:00')->assertStatus(201);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Ruang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KetersediaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_ketersediaan_menandai_slot_yang_terpakai(): void
    {
        $ruang = Ruang::create(['nama' => 'Ruang A', 'kapasitas' => 6, 'harga_per_jam' => 100000]);
        Booking::create([
            'ruang_id' => $ruang->id, 'nama_pemesan' => 'Budi', 'jumlah_peserta' => 3,
            'waktu_mulai' => '2026-12-01 09:00:00', 'waktu_selesai' => '2026-12-01 11:00:00',
            'total_harga' => 200000,
        ]);

        $res = $this->getJson("/api/ruangs/{$ruang->id}/ketersediaan?tanggal=2026-12-01")->assertOk();
        $slot = collect($res->json('slot'));

        $this->assertFalse($slot->firstWhere('jam', '09:00-10:00')['tersedia']);
        $this->assertFalse($slot->firstWhere('jam', '10:00-11:00')['tersedia']);
        $this->assertTrue($slot->firstWhere('jam', '11:00-12:00')['tersedia']);
    }

    public function test_kalender_menampilkan_semua_ruang(): void
    {
        Ruang::create(['nama' => 'Ruang A', 'kapasitas' => 6, 'harga_per_jam' => 100000]);
        Ruang::create(['nama' => 'Ruang B', 'kapasitas' => 8, 'harga_per_jam' => 120000]);

        $this->getJson('/api/kalender?tanggal=2026-12-01')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}

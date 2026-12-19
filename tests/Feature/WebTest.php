<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Ruang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menguji halaman web RuangKita (alur pengguna: lihat ruang, booking, batal, kelola ruang). */
class WebTest extends TestCase
{
    use RefreshDatabase;

    private function ruang(string $nama = 'Ruang A', int $kapasitas = 6, int $harga = 100000): Ruang
    {
        return Ruang::create(['nama' => $nama, 'kapasitas' => $kapasitas, 'fasilitas' => ['AC', 'TV'], 'harga_per_jam' => $harga]);
    }

    private function tanggal(): string
    {
        return now()->addDays(3)->format('Y-m-d');
    }

    private function form(array $override = []): array
    {
        return array_merge([
            'nama_pemesan' => 'Budi',
            'jumlah_peserta' => 4,
            'tanggal' => $this->tanggal(),
            'jam_mulai' => '09:00',
            'durasi' => 2,
        ], $override);
    }

    public function test_beranda_menampilkan_daftar_ruang(): void
    {
        $this->ruang('Ruang Melati');

        $this->get('/')->assertOk()->assertSee('Ruang Melati')->assertSee('Rp 100.000');
    }

    public function test_beranda_bisa_difilter_berdasarkan_kapasitas(): void
    {
        $this->ruang('Ruang Kecil', 4);
        $this->ruang('Ruang Besar', 20);

        $this->get('/?kapasitas=10')->assertOk()->assertSee('Ruang Besar')->assertDontSee('Ruang Kecil');
    }

    public function test_halaman_detail_ruang_tampil(): void
    {
        $ruang = $this->ruang();

        $this->get("/ruang/{$ruang->id}?tanggal=" . $this->tanggal())
            ->assertOk()->assertSee('Ruang A')->assertSee('Pesan Sekarang');
    }

    public function test_booking_lewat_form_berhasil(): void
    {
        $ruang = $this->ruang();

        $res = $this->post("/ruang/{$ruang->id}/pesan", $this->form());

        $booking = Booking::firstOrFail();
        $res->assertRedirect("/pesanan/{$booking->id}");
        $this->assertEquals(200000, (float) $booking->total_harga); // 2 jam x 100.000
        $this->get("/pesanan/{$booking->id}")->assertOk()->assertSee('Budi');
    }

    public function test_booking_bentrok_ditolak_dengan_pesan_jelas(): void
    {
        $ruang = $this->ruang();
        $this->post("/ruang/{$ruang->id}/pesan", $this->form());

        $this->post("/ruang/{$ruang->id}/pesan", $this->form(['jam_mulai' => '10:00']))
            ->assertSessionHasErrors('booking');

        $this->assertSame(1, Booking::count());
    }

    public function test_booking_melebihi_kapasitas_ditolak(): void
    {
        $ruang = $this->ruang('Ruang A', 6);

        $this->post("/ruang/{$ruang->id}/pesan", $this->form(['jumlah_peserta' => 9]))
            ->assertSessionHasErrors('booking');

        $this->assertSame(0, Booking::count());
    }

    public function test_booking_melewati_jam_tutup_ditolak(): void
    {
        $ruang = $this->ruang();

        $this->post("/ruang/{$ruang->id}/pesan", $this->form(['jam_mulai' => '20:00', 'durasi' => 2]))
            ->assertSessionHasErrors('booking');
    }

    public function test_booking_di_masa_lalu_ditolak(): void
    {
        $ruang = $this->ruang();

        $this->post("/ruang/{$ruang->id}/pesan", $this->form(['tanggal' => now()->subDay()->format('Y-m-d')]))
            ->assertSessionHasErrors('booking');
    }

    public function test_batal_jauh_hari_tanpa_denda(): void
    {
        $ruang = $this->ruang();
        $this->post("/ruang/{$ruang->id}/pesan", $this->form());
        $booking = Booking::firstOrFail();

        $this->post("/pesanan/{$booking->id}/batal")->assertRedirect("/pesanan/{$booking->id}");

        $booking->refresh();
        $this->assertSame('batal', $booking->status);
        $this->assertEquals(0, (float) $booking->denda);
    }

    public function test_batal_mepet_dikenai_denda_50_persen(): void
    {
        $ruang = $this->ruang();
        $booking = Booking::create([
            'ruang_id' => $ruang->id, 'nama_pemesan' => 'Rani', 'jumlah_peserta' => 3,
            'waktu_mulai' => now()->addHour(), 'waktu_selesai' => now()->addHours(3), 'total_harga' => 200000,
        ]);

        $this->post("/pesanan/{$booking->id}/batal");

        $this->assertEquals(100000, (float) $booking->fresh()->denda);
    }

    public function test_kalender_dan_daftar_pesanan_tampil(): void
    {
        $this->ruang();

        $this->get('/kalender?tanggal=' . $this->tanggal())->assertOk()->assertSee('Kalender Pemakaian Ruang');
        $this->get('/pesanan')->assertOk()->assertSee('Daftar Pesanan');
    }

    public function test_kelola_ruang_menyimpan_fasilitas_sebagai_daftar(): void
    {
        $this->post('/kelola/ruang', [
            'nama' => 'Ruang Baru', 'kapasitas' => 8, 'harga_per_jam' => 75000, 'fasilitas' => 'AC, TV , WiFi',
        ])->assertRedirect('/kelola/ruang');

        $this->assertSame(['AC', 'TV', 'WiFi'], Ruang::firstWhere('nama', 'Ruang Baru')->fasilitas);
    }

    public function test_ruang_dengan_booking_aktif_tidak_bisa_dihapus(): void
    {
        $ruang = $this->ruang();
        $this->post("/ruang/{$ruang->id}/pesan", $this->form());

        $this->delete("/kelola/ruang/{$ruang->id}")->assertSessionHasErrors('ruang');

        $this->assertDatabaseHas('ruangs', ['id' => $ruang->id]);
    }
}

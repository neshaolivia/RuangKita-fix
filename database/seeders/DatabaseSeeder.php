<?php

namespace Database\Seeders;

use App\Models\Ruang;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang (dipanggil setiap container start): memakai firstOrCreate.
     */
    public function run(): void
    {
        $data = [
            ['Ruang Kolaborasi A', 6, ['TV', 'Whiteboard', 'AC', 'WiFi'], 50000],
            ['Ruang Kolaborasi B', 8, ['Proyektor', 'Whiteboard', 'AC', 'WiFi'], 70000],
            ['Ruang Rapat Eksekutif', 12, ['Proyektor', 'Video Conference', 'AC', 'WiFi'], 120000],
            ['Ruang Fokus 1', 2, ['Meja kerja', 'AC', 'WiFi'], 25000],
            ['Aula Mini', 30, ['Proyektor', 'Sound System', 'AC', 'WiFi'], 250000],
        ];

        foreach ($data as [$nama, $kapasitas, $fasilitas, $harga]) {
            Ruang::firstOrCreate(
                ['nama' => $nama],
                ['kapasitas' => $kapasitas, 'fasilitas' => $fasilitas, 'harga_per_jam' => $harga]
            );
        }
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuangTest extends TestCase
{
    // PERBAIKAN: tanpa RefreshDatabase tabel "ruangs" tidak ada pada SQLite in-memory.
    use RefreshDatabase;

    public function test_daftar_ruang_dapat_diakses(): void
    {
        $this->getJson('/api/ruangs')->assertStatus(200);
    }

    public function test_tambah_ruang_berhasil(): void
    {
        $this->postJson('/api/ruangs', [
            'nama' => 'Ruang X',
            'kapasitas' => 8,
            'fasilitas' => ['AC', 'TV'],
            'harga_per_jam' => 75000,
        ])->assertStatus(201);

        $this->assertDatabaseHas('ruangs', ['nama' => 'Ruang X', 'kapasitas' => 8]);
    }
}

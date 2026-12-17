<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ruang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KelolaRuangController extends Controller
{
    public function index()
    {
        return view('kelola.index', [
            'ruangs' => Ruang::withCount(['bookings as booking_aktif' => fn ($q) => $q->where('status', 'aktif')])
                ->orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('kelola.form', ['ruang' => new Ruang()]);
    }

    public function store(Request $request)
    {
        Ruang::create($this->data($request));

        return redirect()->route('kelola.ruang.index')->with('ok', 'Ruang berhasil ditambahkan.');
    }

    public function edit(Ruang $ruang)
    {
        return view('kelola.form', compact('ruang'));
    }

    public function update(Request $request, Ruang $ruang)
    {
        $ruang->update($this->data($request, $ruang));

        return redirect()->route('kelola.ruang.index')->with('ok', 'Ruang berhasil diperbarui.');
    }

    public function destroy(Ruang $ruang)
    {
        $masihAda = $ruang->bookings()
            ->where('status', 'aktif')
            ->where('waktu_selesai', '>', now())
            ->exists();

        if ($masihAda) {
            return back()->withErrors(['ruang' => 'Ruang tidak bisa dihapus karena masih memiliki booking aktif. Batalkan booking-nya dulu.']);
        }

        $ruang->delete();

        return redirect()->route('kelola.ruang.index')->with('ok', 'Ruang dihapus.');
    }

    private function data(Request $request, ?Ruang $ruang = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('ruangs', 'nama')->ignore($ruang?->id)],
            'kapasitas' => 'required|integer|min:1|max:500',
            'fasilitas' => 'nullable|string|max:255',
            'harga_per_jam' => 'required|integer|min:0',
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute terlalu besar/panjang (maksimal :max).',
            'unique' => ':attribute sudah dipakai ruang lain.',
        ], [
            'nama' => 'Nama ruang',
            'kapasitas' => 'Kapasitas',
            'fasilitas' => 'Fasilitas',
            'harga_per_jam' => 'Harga per jam',
        ]);

        // "AC, TV, WiFi" -> ['AC','TV','WiFi']
        $data['fasilitas'] = array_values(array_filter(array_map('trim', explode(',', $data['fasilitas'] ?? ''))));

        return $data;
    }
}

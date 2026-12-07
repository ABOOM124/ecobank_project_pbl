<?php

namespace App\Http\Controllers;

use App\Models\WasteType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Mengelola katalog jenis sampah dan harga per kilogram pada halaman Layanan & Harga Admin.
 */
class JenisSampahController extends Controller
{
    /**
     * Menampilkan daftar jenis sampah aktif yang dikelompokkan per kategori dengan fitur pencarian `?q=`.
     */
    public function index(Request $request): View
    {
        $pencarian = trim((string) $request->query('q', ''));

        $semuaSampah = WasteType::where('aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_sampah')
            ->get();

        $kataKunci = mb_strtolower($pencarian, 'UTF-8');
        $sampahTersaring = collect();

        foreach ($semuaSampah as $item) {
            if ($kataKunci === '') {
                $sampahTersaring->push($item);
                continue;
            }

            $teksPencarian = mb_strtolower("{$item->nama_sampah} {$item->kategori}", 'UTF-8');
            if (str_contains($teksPencarian, $kataKunci)) {
                $sampahTersaring->push($item);
            }
        }

        $jumlahPerKategori = [];
        foreach ($semuaSampah as $item) {
            $kategori = $item->kategori;
            $jumlahPerKategori[$kategori] = ($jumlahPerKategori[$kategori] ?? 0) + 1;
        }

        return view('admin.prices', [
            'totalAktif' => $semuaSampah->count(),
            'jumlahPerKategori' => $jumlahPerKategori,
            'sampahPerKategori' => $sampahTersaring->groupBy('kategori'),
            'pencarian' => $pencarian,
        ]);
    }

    /**
     * Menambahkan jenis sampah baru beserta harga per kilogram ke katalog aktif.
     */
    public function simpan(Request $request): RedirectResponse
    {
        $data = $this->validasiJenisSampah($request);

        if ($this->sudahTerdaftar($data['category'], $data['name'])) {
            return redirect()->route('admin.prices')
                ->withErrors(['name' => 'Jenis sampah tersebut sudah terdaftar.'])
                ->withInput();
        }

        $item = WasteType::create([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
            'aktif' => true,
        ]);

        $hargaFormat = number_format((int) $item->harga_per_kg, 0, ',', '.');

        return redirect()->route('admin.prices')
            ->with('success', "{$item->nama_sampah} disimpan dengan harga Rp {$hargaFormat}/kg.");
    }

    /**
     * Memperbarui nama, kategori, atau harga per kilogram pada jenis sampah yang dipilih.
     */
    public function ubah(Request $request, int $id): RedirectResponse
    {
        $item = WasteType::where('aktif', true)->find($id);
        if (! $item) {
            abort(404);
        }

        $data = $this->validasiJenisSampah($request);

        if ($this->sudahTerdaftar($data['category'], $data['name'], $item->id_sampah)) {
            return redirect()->route('admin.prices')
                ->withErrors(['name' => 'Jenis sampah tersebut sudah terdaftar.'])
                ->withInput();
        }

        $item->update([
            'nama_sampah' => $data['name'],
            'kategori' => $data['category'],
            'harga_per_kg' => $data['price'],
        ]);

        $hargaFormat = number_format((int) $item->harga_per_kg, 0, ',', '.');

        return redirect()->route('admin.prices')
            ->with('success', "{$item->nama_sampah} disimpan dengan harga Rp {$hargaFormat}/kg.");
    }

    /**
     * Menghapus jenis sampah jika belum pernah dipakai pada riwayat transaksi mana pun.
     */
    public function hapus(int $id): RedirectResponse
    {
        // Kunci baris jenis sampah dalam transaksi agar tidak dihapus bersamaan saat dipakai setoran baru.
        $hasil = DB::transaction(function () use ($id): array {
            $item = WasteType::where('aktif', true)->lockForUpdate()->find($id);
            if (! $item) {
                abort(404);
            }

            $jumlahDipakai = DB::table('detail_transaksi')->where('id_sampah', $id)->count();
            if ($jumlahDipakai > 0) {
                return [
                    'galat' => "{$item->nama_sampah} tidak dapat dihapus karena sudah dipakai {$jumlahDipakai} transaksi. Riwayat transaksi harus dipertahankan.",
                ];
            }

            $namaTerhapus = $item->nama_sampah;
            $item->delete();

            return ['namaTerhapus' => $namaTerhapus];
        });

        if (isset($hasil['galat'])) {
            return redirect()->route('admin.prices')
                ->withErrors(['price' => $hasil['galat']]);
        }

        return redirect()->route('admin.prices')
            ->with('success', "{$hasil['namaTerhapus']} berhasil dihapus.");
    }

    /**
     * Memvalidasi input tambah/ubah jenis sampah.
     */
    private function validasiJenisSampah(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(config('ecobank.kategori_sampah'))],
            'price' => ['required', 'integer', 'min:1', 'max:10000000'],
        ]);
    }

    /**
     * Memeriksa apakah kombinasi kategori dan nama sampah sudah ada di database.
     */
    private function sudahTerdaftar(string $kategori, string $nama, ?int $abaikanId = null): bool
    {
        $query = WasteType::where('kategori', $kategori)
            ->where('nama_sampah', $nama);

        if ($abaikanId !== null) {
            $query->whereKeyNot($abaikanId);
        }

        return $query->exists();
    }
}

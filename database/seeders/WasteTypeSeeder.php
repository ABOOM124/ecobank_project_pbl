<?php

namespace Database\Seeders;

use App\Models\WasteType;
use Illuminate\Database\Seeder;

/**
 * Seeder katalog awal jenis sampah dan harga per kilogram untuk EcoBank.
 */
class WasteTypeSeeder extends Seeder
{
    /**
     * Mengisi daftar jenis sampah awal per kategori secara idempoten (tidak menduplikasi data).
     */
    public function run(): void
    {
        $daftarKategori = [
            'Plastik' => [
                'Botol plastik' => 6500,
                'Tutup botol' => 7200,
                'Gelas plastik' => 4800,
                'Plastik kemasan' => 3800,
                'Kantong plastik' => 2800,
            ],
            'Kertas' => [
                'Kardus' => 3800,
                'Kertas HVS' => 3500,
                'Koran' => 2900,
                'Majalah' => 2600,
                'Buku bekas' => 3000,
            ],
            'Logam' => [
                'Kaleng aluminium' => 8500,
                'Besi bekas' => 4200,
                'Tembaga' => 56000,
                'Baja ringan' => 3500,
            ],
            'Kaca' => [
                'Botol kaca bening' => 1800,
                'Botol kaca warna' => 1500,
                'Toples kaca' => 2000,
                'Pecahan kaca' => 800,
            ],
        ];

        foreach ($daftarKategori as $kategori => $daftarSampah) {
            foreach ($daftarSampah as $nama => $harga) {
                WasteType::firstOrCreate(
                    ['kategori' => $kategori, 'nama_sampah' => $nama],
                    ['harga_per_kg' => $harga, 'aktif' => true],
                );
            }
        }
    }
}

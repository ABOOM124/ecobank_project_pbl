<?php

namespace Database\Seeders;

use App\Models\Pengurus;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder utama EcoBank: mengisi katalog jenis sampah dan akun admin bawaan untuk demo lokal.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(WasteTypeSeeder::class);

        // Buat akun admin bawaan beserta baris pengurus aktif jika belum ada (aman dijalankan berulang kali).
        $admin = User::firstOrCreate(
            ['email' => 'admin@ecobank.id'],
            [
                'nama' => 'Admin EcoBank',
                'alamat' => 'Bank Sampah EcoBank, Batam Kota',
                'telepon' => '081200000001',
                'kecamatan' => 'Batam Kota',
                'password' => 'admin12345',
                'peran' => 'admin',
            ],
        );

        Pengurus::firstOrCreate(
            ['id_pengguna' => $admin->id_pengguna],
            [
                'jabatan' => 'Admin Bank Sampah',
                'aktif' => true,
            ],
        );
    }
}

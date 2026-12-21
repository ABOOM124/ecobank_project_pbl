<?php

namespace Tests\Feature;

use Database\Seeders\WasteTypeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EcoBankSchemaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_migrations_create_indonesian_erd_schema(): void
    {
        $tabelWajib = [
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'sessions',
            'pengguna',
            'pengurus',
            'jenis_sampah',
            'transaksi',
            'detail_transaksi',
            'penarikan_saldo',
        ];

        foreach ($tabelWajib as $tabel) {
            $this->assertTrue(Schema::hasTable($tabel), "Tabel [{$tabel}] harus ada.");
        }

        $this->assertContains('nama', Schema::getColumnListing('pengguna'));
        $this->assertContains('password', Schema::getColumnListing('pengguna'));
        $this->assertContains('saldo', Schema::getColumnListing('pengguna'));
        $this->assertContains('peran', Schema::getColumnListing('pengguna'));
        $this->assertContains('remember_token', Schema::getColumnListing('pengguna'));
        $this->assertContains('tahap_proses', Schema::getColumnListing('transaksi'));
        $this->assertContains('metode_pengiriman', Schema::getColumnListing('transaksi'));
        $this->assertContains('berat_kg', Schema::getColumnListing('detail_transaksi'));
        $this->assertContains('harga_saat_transaksi', Schema::getColumnListing('detail_transaksi'));
        $this->assertContains('kode_penarikan', Schema::getColumnListing('penarikan_saldo'));
        $this->assertContains('jabatan', Schema::getColumnListing('pengurus'));

        // Pastikan tabel lama yang redundan / berbahasa Inggris tidak dibuat lagi.
        $this->assertFalse(Schema::hasTable('user'));
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('withdrawals'));

        app(WasteTypeSeeder::class)->run();

        $this->assertDatabaseHas('jenis_sampah', [
            'kategori' => 'Kertas',
            'nama_sampah' => 'Kardus',
            'harga_per_kg' => 3800,
        ]);
    }

    public function test_transaksi_status_only_accepts_enum_values(): void
    {
        $this->expectException(QueryException::class);

        DB::table('transaksi')->insert([
            'kode_transaksi' => 'EB-INVALID-ENUM',
            'nama_pelanggan' => 'Tester',
            'tanggal' => now(),
            'status' => 'weighing',
            'tahap_proses' => 'weighing',
            'metode_pengiriman' => 'self_delivery',
        ]);
    }
}

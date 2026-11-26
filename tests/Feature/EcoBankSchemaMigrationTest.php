<?php

namespace Tests\Feature;

use Database\Seeders\WasteTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EcoBankSchemaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_migrations_create_the_schema_used_by_the_application()
    {
        $tables = ['user', 'Pengurus', 'Sampah', 'Transaksi', 'Detail_Transaksi', 'withdrawals'];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        $this->assertContains('Nama', Schema::getColumnListing('user'));
        $this->assertContains('Password', Schema::getColumnListing('user'));
        $this->assertContains('Total_Saldo', Schema::getColumnListing('user'));
        $this->assertContains('request_group_code', Schema::getColumnListing('Transaksi'));
        $this->assertContains('process_stage', Schema::getColumnListing('Transaksi'));
        $this->assertContains('Berat_Kg', Schema::getColumnListing('Detail_Transaksi'));
        $this->assertContains('Harga_Saat_Transaksi', Schema::getColumnListing('Detail_Transaksi'));

        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('transactions'));
        $this->assertFalse(Schema::hasTable('waste_types'));

        app(WasteTypeSeeder::class)->run();

        $this->assertDatabaseHas('Sampah', [
            'category' => 'Kertas',
            'Jenis_Sampah' => 'Kardus',
            'Harga_Per_Kg' => 3800,
        ]);
    }
}

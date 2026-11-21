<?php

namespace Tests\Feature;

use Database\Seeders\WasteTypeSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EcoBankSchemaMigrationTest extends TestCase
{
    public function test_existing_data_is_moved_to_laravel_tables_without_losing_accounting_values(): void
    {
        config([
            'database.connections.schema_migration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('schema_migration_test');
        $previousConnection = DB::getDefaultConnection();
        DB::setDefaultConnection('schema_migration_test');

        try {
            $this->createLegacySchema();
            DB::table('users')->insert([
                [
                    'id' => 1,
                    'name' => 'Eco Member',
                    'address' => 'Jl. Melati',
                    'email' => 'member@example.test',
                    'password_hash' => 'member-password-hash',
                    'role' => 'user',
                    'phone' => '081234567890',
                    'district' => 'Batam Kota',
                    'payout_bank' => null,
                    'payout_account_number' => null,
                    'payout_account_name' => null,
                    'created_at' => '2026-10-01 10:00:00',
                ],
                [
                    'id' => 2,
                    'name' => 'Eco Admin',
                    'address' => 'Batam Kota',
                    'email' => 'admin@example.test',
                    'password_hash' => 'admin-password-hash',
                    'role' => 'admin',
                    'phone' => '081234567891',
                    'district' => 'Batam Kota',
                    'payout_bank' => null,
                    'payout_account_number' => null,
                    'payout_account_name' => null,
                    'created_at' => '2026-10-01 10:00:00',
                ],
            ]);
            DB::table('waste_types')->insert([
                'id' => 3,
                'name' => 'Botol plastik',
                'category' => 'Plastik',
                'price' => 6500,
                'is_active' => true,
                'created_at' => '2026-10-01 10:00:00',
                'updated_at' => '2026-10-01 10:00:00',
            ]);
            DB::table('transactions')->insert([
                'id' => 4,
                'transaction_code' => 'EB-MIGRATION-TEST',
                'request_group_code' => 'EBG-MIGRATION-TEST',
                'customer_name' => 'Eco Member',
                'user_id' => 1,
                'managed_by' => 2,
                'waste_type_id' => 3,
                'weight_kg' => 2,
                'total_value' => 13000,
                'unit_price' => 6500,
                'status' => 'approved',
                'process_stage' => 'completed',
                'delivery_method' => 'self_delivery',
                'pickup_address' => null,
                'created_at' => '2026-10-02 10:00:00',
                'updated_at' => '2026-10-02 10:00:00',
            ]);
            DB::table('withdrawals')->insert([
                'id' => 5,
                'withdrawal_code' => 'WD-MIGRATION-TEST',
                'user_id' => 1,
                'amount' => 3000,
                'payout_bank' => 'BCA',
                'payout_account_number' => '12345678',
                'payout_account_name' => 'Eco Member',
                'status' => 'pending',
                'rejection_reason' => null,
                'transfer_reference' => null,
                'reviewed_at' => null,
                'paid_at' => null,
                'created_at' => '2026-10-03 10:00:00',
                'updated_at' => '2026-10-03 10:00:00',
            ]);

            $migration = require database_path('migrations/2026_10_31_000003_move_ecobank_data_to_erd_tables.php');
            $migration->up();
            $standardizeMigration = require database_path('migrations/2026_11_21_000001_standardize_ecobank_tables.php');
            $standardizeMigration->up();

            $this->assertDatabaseHas('users', [
                'id' => 1,
                'name' => 'Eco Member',
                'address' => 'Jl. Melati',
                'password' => 'member-password-hash',
                'total_balance' => 10000,
            ]);
            $this->assertDatabaseHas('managers', [
                'id' => 2,
                'user_id' => 2,
                'password' => 'admin-password-hash',
            ]);
            $this->assertDatabaseHas('transactions', [
                'id' => 4,
                'user_id' => 1,
                'manager_id' => 2,
                'status' => 'approved',
            ]);
            $this->assertDatabaseHas('transaction_details', [
                'id' => 4,
                'waste_type_id' => 3,
                'weight_kg' => 2,
                'subtotal' => 13000,
            ]);
            $this->assertDatabaseHas('withdrawals', [
                'id' => 5,
                'user_id' => 1,
                'amount' => 3000,
            ]);
            app(WasteTypeSeeder::class)->run();
            $this->assertDatabaseHas('waste_types', [
                'category' => 'Kertas',
                'name' => 'Kardus',
                'price' => 3800,
            ]);
            foreach (['user', 'Pengurus', 'Sampah', 'Transaksi', 'Detail_Transaksi'] as $legacyTable) {
                $this->assertFalse(Schema::hasTable($legacyTable));
            }
        } finally {
            DB::setDefaultConnection($previousConnection);
            DB::purge('schema_migration_test');
        }
    }

    private function createLegacySchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('email');
            $table->string('password_hash');
            $table->string('role');
            $table->string('phone');
            $table->string('district');
            $table->string('payout_bank')->nullable();
            $table->text('payout_account_number')->nullable();
            $table->text('payout_account_name')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('waste_types', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->string('category');
            $table->unsignedInteger('price');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('transactions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('transaction_code');
            $table->string('request_group_code')->nullable();
            $table->string('customer_name');
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('managed_by')->nullable();
            $table->unsignedInteger('waste_type_id');
            $table->decimal('weight_kg', 10, 2);
            $table->unsignedBigInteger('total_value');
            $table->unsignedInteger('unit_price')->nullable();
            $table->string('status');
            $table->string('process_stage')->nullable();
            $table->string('delivery_method')->nullable();
            $table->string('pickup_address')->nullable();
            $table->timestamps();
        });
        Schema::create('withdrawals', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('withdrawal_code');
            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('amount');
            $table->string('payout_bank');
            $table->text('payout_account_number');
            $table->text('payout_account_name');
            $table->string('status');
            $table->string('rejection_reason')->nullable();
            $table->string('transfer_reference')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }
}

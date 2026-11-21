<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'address')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('address', 255)->nullable();
            });
        }

        if (Schema::hasTable('transactions') && ! Schema::hasColumn('transactions', 'managed_by')) {
            Schema::table('transactions', function (Blueprint $table): void {
                $table->unsignedInteger('managed_by')->nullable();
                $table->foreign('managed_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        $quote = DB::getDriverName() === 'mysql'
            ? static fn(string $identifier): string => '`' . $identifier . '`'
            : static fn(string $identifier): string => '"' . $identifier . '"';

        $views = [
            'USER' => <<<'SQL'
                SELECT
                    users.id AS ID_USER,
                    users.name AS Nama,
                    COALESCE(NULLIF(users.address, ''), users.district) AS Alamat,
                    users.email AS Email,
                    users.password_hash AS Password,
                    CASE
                        WHEN COALESCE((
                            SELECT SUM(transactions.total_value)
                            FROM transactions
                            WHERE transactions.user_id = users.id
                                AND transactions.status = 'approved'
                        ), 0) > COALESCE((
                            SELECT SUM(withdrawals.amount)
                            FROM withdrawals
                            WHERE withdrawals.user_id = users.id
                                AND withdrawals.status IN ('pending', 'approved', 'paid')
                        ), 0)
                        THEN COALESCE((
                            SELECT SUM(transactions.total_value)
                            FROM transactions
                            WHERE transactions.user_id = users.id
                                AND transactions.status = 'approved'
                        ), 0) - COALESCE((
                            SELECT SUM(withdrawals.amount)
                            FROM withdrawals
                            WHERE withdrawals.user_id = users.id
                                AND withdrawals.status IN ('pending', 'approved', 'paid')
                        ), 0)
                        ELSE 0
                    END AS Total_Saldo
                FROM users
                SQL,
            'Pengurus' => <<<'SQL'
                SELECT
                    users.id AS ID_Pengurus,
                    users.id AS ID_USER,
                    users.name AS Nama,
                    users.email AS Email,
                    users.password_hash AS Password,
                    users.role AS Role
                FROM users
                WHERE users.role = 'admin'
                SQL,
            'Transaksi' => <<<'SQL'
                SELECT
                    MIN(transactions.id) AS ID_Transaksi,
                    MIN(transactions.user_id) AS ID_USER,
                    MAX(transactions.managed_by) AS ID_Pengurus,
                    MIN(transactions.created_at) AS Tanggal,
                    COALESCE(transactions.request_group_code, transactions.transaction_code) AS Kode_Transaksi,
                    MAX(transactions.request_group_code) AS Kode_Grup,
                    MAX(transactions.status) AS Status,
                    MAX(transactions.process_stage) AS Tahap_Proses,
                    MAX(transactions.delivery_method) AS Metode_Pengiriman,
                    MAX(transactions.pickup_address) AS Alamat_Penjemputan
                FROM transactions
                GROUP BY COALESCE(transactions.request_group_code, transactions.transaction_code)
                SQL,
            'Sampah' => <<<'SQL'
                SELECT
                    waste_types.id AS ID_Sampah,
                    waste_types.name AS Jenis_Sampah,
                    waste_types.price AS Harga_Per_Kg,
                    waste_types.category AS Kategori,
                    waste_types.is_active AS Aktif
                FROM waste_types
                SQL,
            'Detail_Transaksi' => <<<'SQL'
                SELECT
                    transactions.id AS ID_Detail_Transaksi,
                    (
                        SELECT MIN(grouped_transactions.id)
                        FROM transactions AS grouped_transactions
                        WHERE COALESCE(grouped_transactions.request_group_code, grouped_transactions.transaction_code)
                            = COALESCE(transactions.request_group_code, transactions.transaction_code)
                    ) AS ID_Transaksi,
                    transactions.waste_type_id AS ID_Sampah,
                    transactions.weight_kg AS Berat_Kg,
                    transactions.total_value AS Subtotal,
                    COALESCE(transactions.unit_price, waste_types.price) AS Harga_Saat_Transaksi
                FROM transactions
                LEFT JOIN waste_types ON waste_types.id = transactions.waste_type_id
                SQL,
        ];

        foreach ($views as $name => $query) {
            if (Schema::hasTable($name)) {
                throw new RuntimeException("Cannot create ERD view [{$name}] because a database object with that name already exists.");
            }

            DB::statement('CREATE VIEW ' . $quote($name) . ' AS ' . $query);
        }
    }

    public function down(): void
    {
        $quote = DB::getDriverName() === 'mysql'
            ? static fn(string $identifier): string => '`' . $identifier . '`'
            : static fn(string $identifier): string => '"' . $identifier . '"';

        foreach (['Detail_Transaksi', 'Sampah', 'Transaksi', 'Pengurus', 'USER'] as $name) {
            DB::statement('DROP VIEW IF EXISTS ' . $quote($name));
        }
    }
};

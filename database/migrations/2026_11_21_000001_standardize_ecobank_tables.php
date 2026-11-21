<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameTable('user', 'users');
        $this->renameTable('Pengurus', 'managers');
        $this->renameTable('Sampah', 'waste_types');
        $this->renameTable('Transaksi', 'transactions');
        $this->renameTable('Detail_Transaksi', 'transaction_details');

        $this->renameColumns('users', [
            'ID_User' => 'id',
            'Nama' => 'name',
            'Alamat' => 'address',
            'Email' => 'email',
            'Password' => 'password',
            'Total_Saldo' => 'total_balance',
            'Role' => 'role',
            'Phone' => 'phone',
            'District' => 'district',
        ]);
        $this->renameColumns('managers', [
            'ID_Pengurus' => 'id',
            'ID_User' => 'user_id',
            'Nama' => 'name',
            'Email' => 'email',
            'Password' => 'password',
            'Role' => 'role',
        ]);
        $this->renameColumns('waste_types', [
            'ID_Sampah' => 'id',
            'Jenis_Sampah' => 'name',
            'Harga_Per_Kg' => 'price',
        ]);

        if (Schema::hasColumn('transactions', 'Tanggal')) {
            DB::table('transactions')
                ->whereNull('created_at')
                ->update(['created_at' => DB::raw('Tanggal')]);
            Schema::table('transactions', function (Blueprint $table): void {
                $table->dropColumn('Tanggal');
            });
        }

        $this->renameColumns('transactions', [
            'ID_Transaksi' => 'id',
            'ID_User' => 'user_id',
            'ID_Pengurus' => 'manager_id',
        ]);
        $this->renameColumns('transaction_details', [
            'ID_Detail_Transaksi' => 'id',
            'ID_Transaksi' => 'transaction_id',
            'ID_Sampah' => 'waste_type_id',
            'Berat_Kg' => 'weight_kg',
            'Harga_Saat_Transaksi' => 'unit_price',
            'Subtotal' => 'subtotal',
        ]);

        if (! Schema::hasColumn('users', 'updated_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (! Schema::hasColumn('transaction_details', 'created_at')) {
            Schema::table('transaction_details', function (Blueprint $table): void {
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transaction_details', 'created_at')) {
            Schema::table('transaction_details', function (Blueprint $table): void {
                $table->dropTimestamps();
            });
        }

        if (Schema::hasColumn('users', 'updated_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('updated_at');
            });
        }

        $this->renameColumns('transaction_details', [
            'id' => 'ID_Detail_Transaksi',
            'transaction_id' => 'ID_Transaksi',
            'waste_type_id' => 'ID_Sampah',
            'weight_kg' => 'Berat_Kg',
            'unit_price' => 'Harga_Saat_Transaksi',
            'subtotal' => 'Subtotal',
        ]);
        $this->renameColumns('transactions', [
            'id' => 'ID_Transaksi',
            'user_id' => 'ID_User',
            'manager_id' => 'ID_Pengurus',
        ]);
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dateTime('Tanggal')->nullable();
        });
        DB::table('transactions')->update(['Tanggal' => DB::raw('created_at')]);

        $this->renameColumns('waste_types', [
            'id' => 'ID_Sampah',
            'name' => 'Jenis_Sampah',
            'price' => 'Harga_Per_Kg',
        ]);
        $this->renameColumns('managers', [
            'id' => 'ID_Pengurus',
            'user_id' => 'ID_User',
            'name' => 'Nama',
            'email' => 'Email',
            'password' => 'Password',
            'role' => 'Role',
        ]);
        $this->renameColumns('users', [
            'id' => 'ID_User',
            'name' => 'Nama',
            'address' => 'Alamat',
            'email' => 'Email',
            'password' => 'Password',
            'total_balance' => 'Total_Saldo',
            'role' => 'Role',
            'phone' => 'Phone',
            'district' => 'District',
        ]);

        $this->renameTable('transaction_details', 'Detail_Transaksi');
        $this->renameTable('transactions', 'Transaksi');
        $this->renameTable('waste_types', 'Sampah');
        $this->renameTable('managers', 'Pengurus');
        $this->renameTable('users', 'user');
    }

    private function renameTable(string $from, string $to): void
    {
        if (! Schema::hasTable($from)) {
            return;
        }

        if (Schema::hasTable($to)) {
            throw new RuntimeException("Cannot rename [{$from}] to [{$to}] because both tables exist.");
        }

        Schema::rename($from, $to);
    }

    private function renameColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $from => $to) {
            if (! Schema::hasColumn($table, $from)) {
                continue;
            }

            if (Schema::hasColumn($table, $to) && strtolower($from) !== strtolower($to)) {
                throw new RuntimeException("Cannot rename [{$table}.{$from}] because [{$table}.{$to}] already exists.");
            }

            Schema::table($table, function (Blueprint $blueprint) use ($from, $to): void {
                $blueprint->renameColumn($from, $to);
            });
        }
    }
};

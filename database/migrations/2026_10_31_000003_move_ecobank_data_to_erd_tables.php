<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropViewIfPresent('Detail_Transaksi');
        $this->dropViewIfPresent('Transaksi');
        $this->dropViewIfPresent('Pengurus');
        $this->dropViewIfPresent('Sampah');
        $this->dropViewIfPresent('USER');

        foreach (['user', 'Pengurus', 'Sampah', 'Transaksi', 'Detail_Transaksi'] as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Cannot migrate EcoBank data because [{$table}] already exists.");
            }
        }

        Schema::create('user', function (Blueprint $table): void {
            $table->increments('ID_User');
            $table->string('Nama', 100);
            $table->string('Alamat', 255)->nullable();
            $table->string('Email', 254)->unique();
            $table->string('Password', 255);
            $table->decimal('Total_Saldo', 15, 2)->default(0);
            $table->string('Role', 50)->default('user');
            $table->string('Phone', 20)->nullable();
            $table->string('District', 30)->nullable();
            $table->string('payout_bank', 30)->nullable();
            $table->text('payout_account_number')->nullable();
            $table->text('payout_account_name')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('Pengurus', function (Blueprint $table): void {
            $table->increments('ID_Pengurus');
            $table->unsignedInteger('ID_User')->unique();
            $table->string('Nama', 100);
            $table->string('Email', 254)->unique();
            $table->string('Password', 255);
            $table->string('Role', 50);
            $table->foreign('ID_User')->references('ID_User')->on('user')->cascadeOnDelete();
        });

        Schema::create('Sampah', function (Blueprint $table): void {
            $table->increments('ID_Sampah');
            $table->string('Jenis_Sampah', 100);
            $table->string('category', 20)->default('Plastik');
            $table->decimal('Harga_Per_Kg', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['category', 'Jenis_Sampah'], 'uq_sampah_category_name');
        });

        Schema::create('Transaksi', function (Blueprint $table): void {
            $table->bigIncrements('ID_Transaksi');
            $table->unsignedInteger('ID_User')->nullable();
            $table->unsignedInteger('ID_Pengurus')->nullable();
            $table->dateTime('Tanggal');
            $table->string('transaction_code', 24)->unique();
            $table->string('request_group_code', 32)->nullable()->index();
            $table->string('customer_name', 100);
            $table->string('status', 20)->default('pending');
            $table->string('process_stage', 30)->default('requested');
            $table->string('delivery_method', 20)->default('self_delivery');
            $table->string('pickup_address', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('ID_User')->references('ID_User')->on('user')->nullOnDelete();
            $table->foreign('ID_Pengurus')->references('ID_Pengurus')->on('Pengurus')->nullOnDelete();
            $table->index(['status', 'created_at'], 'idx_erd_transaction_status_created');
        });

        Schema::create('Detail_Transaksi', function (Blueprint $table): void {
            $table->increments('ID_Detail_Transaksi');
            $table->unsignedBigInteger('ID_Transaksi')->index();
            $table->unsignedInteger('ID_Sampah');
            $table->decimal('Berat_Kg', 10, 2);
            $table->decimal('Harga_Saat_Transaksi', 15, 2);
            $table->decimal('Subtotal', 15, 2);
            $table->foreign('ID_Transaksi')->references('ID_Transaksi')->on('Transaksi')->cascadeOnDelete();
            $table->foreign('ID_Sampah')->references('ID_Sampah')->on('Sampah')->restrictOnDelete();
        });

        $users = Schema::hasTable('users') ? DB::table('users')->orderBy('id')->get() : collect();
        $managerIds = $users->where('role', 'admin')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        foreach ($users as $user) {
            DB::table('user')->insert([
                'ID_User' => $user->id,
                'Nama' => $user->name,
                'Alamat' => $user->address ?: $user->district,
                'Email' => $user->email,
                'Password' => $user->password_hash,
                'Total_Saldo' => 0,
                'Role' => $user->role,
                'Phone' => $user->phone,
                'District' => $user->district,
                'payout_bank' => $user->payout_bank ?? null,
                'payout_account_number' => $user->payout_account_number ?? null,
                'payout_account_name' => $user->payout_account_name ?? null,
                'created_at' => $user->created_at,
            ]);

            if ($user->role === 'admin') {
                DB::table('Pengurus')->insert([
                    'ID_Pengurus' => $user->id,
                    'ID_User' => $user->id,
                    'Nama' => $user->name,
                    'Email' => $user->email,
                    'Password' => $user->password_hash,
                    'Role' => 'admin',
                ]);
            }
        }

        $wasteTypes = Schema::hasTable('waste_types') ? DB::table('waste_types')->orderBy('id')->get() : collect();
        foreach ($wasteTypes as $wasteType) {
            DB::table('Sampah')->insert([
                'ID_Sampah' => $wasteType->id,
                'Jenis_Sampah' => $wasteType->name,
                'category' => $wasteType->category,
                'Harga_Per_Kg' => $wasteType->price,
                'is_active' => $wasteType->is_active,
                'created_at' => $wasteType->created_at,
                'updated_at' => $wasteType->updated_at,
            ]);
        }

        $transactions = Schema::hasTable('transactions') ? DB::table('transactions')->orderBy('id')->get() : collect();
        foreach ($transactions as $transaction) {
            $transactionDate = $transaction->created_at ?? $transaction->updated_at ?? now();
            $managerId = $transaction->managed_by !== null
                && in_array((int) $transaction->managed_by, $managerIds, true)
                ? (int) $transaction->managed_by
                : null;
            DB::table('Transaksi')->insert([
                'ID_Transaksi' => $transaction->id,
                'ID_User' => $transaction->user_id,
                'ID_Pengurus' => $managerId,
                'Tanggal' => $transactionDate,
                'transaction_code' => $transaction->transaction_code,
                'request_group_code' => $transaction->request_group_code ?? null,
                'customer_name' => $transaction->customer_name,
                'status' => $transaction->status,
                'process_stage' => $transaction->process_stage ?? 'requested',
                'delivery_method' => $transaction->delivery_method ?? 'self_delivery',
                'pickup_address' => $transaction->pickup_address ?? null,
                'created_at' => $transactionDate,
                'updated_at' => $transaction->updated_at,
            ]);

            DB::table('Detail_Transaksi')->insert([
                'ID_Detail_Transaksi' => $transaction->id,
                'ID_Transaksi' => $transaction->id,
                'ID_Sampah' => $transaction->waste_type_id,
                'Berat_Kg' => $transaction->weight_kg,
                'Harga_Saat_Transaksi' => $transaction->unit_price ?? DB::table('Sampah')
                    ->where('ID_Sampah', $transaction->waste_type_id)->value('Harga_Per_Kg'),
                'Subtotal' => $transaction->total_value,
            ]);
        }

        $this->migrateWithdrawals();

        foreach ($users as $user) {
            $earned = (float) DB::table('Detail_Transaksi')
                ->join('Transaksi', 'Transaksi.ID_Transaksi', '=', 'Detail_Transaksi.ID_Transaksi')
                ->where('Transaksi.ID_User', $user->id)
                ->where('Transaksi.status', 'approved')
                ->sum('Detail_Transaksi.Subtotal');
            $reservedOrPaid = (float) DB::table('withdrawals')
                ->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved', 'paid'])
                ->sum('amount');

            DB::table('user')->where('ID_User', $user->id)->update([
                'Total_Saldo' => max(0, $earned - $reservedOrPaid),
            ]);
        }

        Schema::disableForeignKeyConstraints();
        foreach (['transactions', 'waste_types', 'users'] as $legacyTable) {
            if (Schema::hasTable($legacyTable)) {
                Schema::drop($legacyTable);
            }
        }
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        throw new RuntimeException('This data migration cannot be rolled back automatically. Restore a pre-migration backup instead.');
    }

    private function migrateWithdrawals(): void
    {
        if (! Schema::hasTable('withdrawals')) {
            $this->createWithdrawalsTable();

            return;
        }

        $withdrawals = DB::table('withdrawals')->get();
        Schema::disableForeignKeyConstraints();
        Schema::drop('withdrawals');
        $this->createWithdrawalsTable();
        foreach ($withdrawals as $withdrawal) {
            DB::table('withdrawals')->insert((array) $withdrawal);
        }
        Schema::enableForeignKeyConstraints();
    }

    private function createWithdrawalsTable(): void
    {
        Schema::create('withdrawals', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('withdrawal_code', 30)->unique();
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('ID_User')->on('user')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('payout_bank', 30);
            $table->text('payout_account_number');
            $table->text('payout_account_name');
            $table->string('status', 20)->default('pending');
            $table->string('rejection_reason', 255)->nullable();
            $table->string('transfer_reference', 100)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status'], 'idx_erd_withdrawals_user_status');
            $table->index(['status', 'created_at'], 'idx_erd_withdrawals_status_created');
        });
    }

    private function dropViewIfPresent(string $name): void
    {
        $isView = match (DB::getDriverName()) {
            'sqlite' => DB::table('sqlite_master')
                ->where('type', 'view')
                ->where('name', $name)
                ->exists(),
            'mysql' => DB::table('information_schema.views')
                ->where('table_schema', DB::raw('DATABASE()'))
                ->where('table_name', $name)
                ->exists(),
            default => false,
        };

        if (! $isView) {
            return;
        }

        $quotedName = DB::getDriverName() === 'mysql' ? '`'.$name.'`' : '"'.$name.'"';
        DB::statement('DROP VIEW '.$quotedName);
    }
};

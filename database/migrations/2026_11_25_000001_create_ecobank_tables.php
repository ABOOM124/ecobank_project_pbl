<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('user', function (Blueprint $table) {
            $table->increments('ID_User');
            $table->string('Nama', 100);
            $table->string('Alamat', 255)->nullable();
            $table->string('Email', 254)->unique('uq_user_email');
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

        Schema::create('Pengurus', function (Blueprint $table) {
            $table->increments('ID_Pengurus');
            $table->unsignedInteger('ID_User')->unique('uq_pengurus_user');
            $table->string('Nama', 100);
            $table->string('Email', 254)->unique('uq_pengurus_email');
            $table->string('Password', 255);
            $table->string('Role', 50);
            $table->foreign('ID_User', 'fk_pengurus_user')
                ->references('ID_User')
                ->on('user')
                ->cascadeOnDelete();
        });

        Schema::create('Sampah', function (Blueprint $table) {
            $table->increments('ID_Sampah');
            $table->string('Jenis_Sampah', 100);
            $table->string('category', 20)->default('Plastik');
            $table->decimal('Harga_Per_Kg', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['category', 'Jenis_Sampah'], 'uq_sampah_category_name');
        });

        Schema::create('Transaksi', function (Blueprint $table) {
            $table->bigIncrements('ID_Transaksi');
            $table->unsignedInteger('ID_User')->nullable();
            $table->unsignedInteger('ID_Pengurus')->nullable();
            $table->dateTime('Tanggal');
            $table->string('transaction_code', 24)->unique('uq_transaction_code');
            $table->string('request_group_code', 32)->nullable();
            $table->string('customer_name', 100);
            $table->string('status', 20)->default('pending');
            $table->string('process_stage', 30)->default('requested');
            $table->string('delivery_method', 20)->default('self_delivery');
            $table->string('pickup_address', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('ID_User', 'fk_transaksi_user')
                ->references('ID_User')
                ->on('user')
                ->nullOnDelete();
            $table->foreign('ID_Pengurus', 'fk_transaksi_pengurus')
                ->references('ID_Pengurus')
                ->on('Pengurus')
                ->nullOnDelete();
            $table->index('request_group_code', 'idx_transaksi_group_code');
            $table->index(['status', 'created_at'], 'idx_erd_transaction_status_created');
        });

        Schema::create('Detail_Transaksi', function (Blueprint $table) {
            $table->increments('ID_Detail_Transaksi');
            $table->unsignedBigInteger('ID_Transaksi');
            $table->unsignedInteger('ID_Sampah');
            $table->decimal('Berat_Kg', 10, 2);
            $table->decimal('Harga_Saat_Transaksi', 15, 2);
            $table->decimal('Subtotal', 15, 2);
            $table->foreign('ID_Transaksi', 'fk_detail_transaksi_transaksi')
                ->references('ID_Transaksi')
                ->on('Transaksi')
                ->cascadeOnDelete();
            $table->foreign('ID_Sampah', 'fk_detail_transaksi_sampah')
                ->references('ID_Sampah')
                ->on('Sampah')
                ->restrictOnDelete();
            $table->index('ID_Transaksi', 'idx_detail_transaksi_transaksi');
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('withdrawal_code', 30)->unique('uq_withdrawal_code');
            $table->unsignedInteger('user_id');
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
            $table->foreign('user_id', 'fk_withdrawals_user')
                ->references('ID_User')
                ->on('user')
                ->cascadeOnDelete();
            $table->index(['user_id', 'status'], 'idx_withdrawals_user_status');
            $table->index(['status', 'created_at'], 'idx_withdrawals_status_created');
        });
    }

    public function down()
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('Detail_Transaksi');
        Schema::dropIfExists('Transaksi');
        Schema::dropIfExists('Sampah');
        Schema::dropIfExists('Pengurus');
        Schema::dropIfExists('user');
    }
};

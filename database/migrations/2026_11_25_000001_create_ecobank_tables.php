<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel utama akun (anggota dan pengurus/admin dibedakan lewat kolom `peran`).
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->increments('id_pengguna');
            $table->string('nama', 100);
            $table->string('alamat', 255)->nullable();
            $table->string('email', 254)->unique('uq_pengguna_email');
            $table->string('password', 255);
            $table->string('telepon', 20)->nullable();
            $table->string('kecamatan', 30)->nullable();
            $table->string('peran', 20)->default('pengguna');
            $table->decimal('saldo', 15, 2)->default(0);
            $table->string('bank_tujuan', 30)->nullable();
            $table->text('nomor_rekening')->nullable();
            $table->text('nama_rekening')->nullable();
            $table->rememberToken();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        // Profil khusus admin/pengurus (berelasi 1-ke-1 ke tabel `pengguna` tanpa menduplikasi email/password).
        Schema::create('pengurus', function (Blueprint $table): void {
            $table->increments('id_pengurus');
            $table->unsignedInteger('id_pengguna')->unique('uq_pengurus_pengguna');
            $table->string('jabatan', 60)->default('Admin Bank Sampah');
            $table->boolean('aktif')->default(true);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->foreign('id_pengguna', 'fk_pengurus_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->cascadeOnDelete();
        });

        // Katalog jenis sampah dan harga per kilogram yang aktif.
        Schema::create('jenis_sampah', function (Blueprint $table): void {
            $table->increments('id_sampah');
            $table->string('nama_sampah', 100);
            $table->string('kategori', 20)->default('Plastik');
            $table->decimal('harga_per_kg', 15, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->unique(['kategori', 'nama_sampah'], 'uq_jenis_sampah_kategori_nama');
        });

        // Header transaksi setoran sampah (1 transaksi bisa memiliki banyak detail jenis sampah).
        Schema::create('transaksi', function (Blueprint $table): void {
            $table->bigIncrements('id_transaksi');
            $table->string('kode_transaksi', 24)->unique('uq_kode_transaksi');
            $table->unsignedInteger('id_pengguna')->nullable();
            $table->unsignedInteger('id_pengurus')->nullable();
            $table->string('nama_pelanggan', 100);
            $table->dateTime('tanggal');
            $table->enum('status', ['pending', 'approved', 'cancelled'])->default('pending');
            $table->string('tahap_proses', 30)->default('requested');
            $table->string('metode_pengiriman', 20)->default('self_delivery');
            $table->string('alamat_jemput', 255)->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->foreign('id_pengguna', 'fk_transaksi_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->nullOnDelete();
            $table->foreign('id_pengurus', 'fk_transaksi_pengurus')
                ->references('id_pengurus')
                ->on('pengurus')
                ->nullOnDelete();

            $table->index(['status', 'tanggal'], 'idx_transaksi_status_tanggal');
        });

        // Rincian tiap jenis sampah di dalam satu transaksi setoran.
        Schema::create('detail_transaksi', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedBigInteger('id_transaksi');
            $table->unsignedInteger('id_sampah');
            $table->decimal('berat_kg', 10, 2)->default(0);
            $table->decimal('harga_saat_transaksi', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);

            $table->foreign('id_transaksi', 'fk_detail_transaksi_transaksi')
                ->references('id_transaksi')
                ->on('transaksi')
                ->cascadeOnDelete();
            $table->foreign('id_sampah', 'fk_detail_transaksi_sampah')
                ->references('id_sampah')
                ->on('jenis_sampah')
                ->restrictOnDelete();

            $table->index('id_transaksi', 'idx_detail_id_transaksi');
        });

        // Permintaan penarikan saldo oleh anggota menuju rekening bank atau e-wallet.
        Schema::create('penarikan_saldo', function (Blueprint $table): void {
            $table->bigIncrements('id_penarikan');
            $table->string('kode_penarikan', 30)->unique('uq_kode_penarikan');
            $table->unsignedInteger('id_pengguna');
            $table->unsignedBigInteger('jumlah');
            $table->string('bank_tujuan', 30);
            $table->text('nomor_rekening');
            $table->text('nama_rekening');
            $table->string('status', 20)->default('pending');
            $table->string('alasan_penolakan', 255)->nullable();
            $table->string('referensi_transfer', 100)->nullable();
            $table->timestamp('ditinjau_pada')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->foreign('id_pengguna', 'fk_penarikan_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->cascadeOnDelete();

            $table->index(['id_pengguna', 'status'], 'idx_penarikan_pengguna_status');
            $table->index(['status', 'dibuat_pada'], 'idx_penarikan_status_dibuat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penarikan_saldo');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('jenis_sampah');
        Schema::dropIfExists('pengurus');
        Schema::dropIfExists('pengguna');
    }
};

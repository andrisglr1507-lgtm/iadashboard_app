<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tbl_konfirmasi_faktur', function (Blueprint $table) {
            $table->id();
            $table->string('cabang', 50)->index();
            $table->string('customer_code', 50)->index();
            $table->string('customer_name', 150);
            $table->string('invoice_no', 50)->index();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('sisa_ar_system', 15, 2)->default(0);

            // Hasil Konfirmasi Audit
            $table->string('status_konfirmasi', 50)->index(); // Diakui, Dilunasi ke Collector, Transfer Bank, Sengketa Retur, Toko Tutup, Tidak Diakui, dll.
            $table->decimal('nominal_diakui', 15, 2)->default(0);
            $table->date('tanggal_konfirmasi');
            $table->date('tanggal_bayar_klaim')->nullable(); // Jika toko mengaku sudah bayar
            $table->string('auditor', 100)->index();
            $table->text('ket_lain')->nullable();

            // Geotag & Bukti Kunjungan Lapangan
            $table->decimal('audit_lat', 10, 8)->nullable();
            $table->decimal('audit_lng', 11, 8)->nullable();
            $table->decimal('master_lat', 10, 8)->nullable();
            $table->decimal('master_lng', 11, 8)->nullable();
            $table->decimal('distance_meters', 10, 2)->nullable(); // Selisih jarak dari titik master toko
            $table->boolean('is_geotag_valid')->default(false); // Flag apakah dalam radius toleransi (misal <= 100m)
            
            // Dokumentasi & Tanda Tangan
            $table->string('foto_kunjungan')->nullable(); // Path foto toko
            $table->string('foto_bukti_bayar')->nullable(); // Path foto bukti transfer/kwitansi titip bayar
            $table->string('nama_pic', 100)->nullable(); // Nama yang ditemui di toko (Owner/Kasir)
            $table->longText('ttd_pic')->nullable(); // Signature canvas data
            $table->timestamps();

            // Composite index untuk query reporting audit
            $table->index(['cabang', 'customer_code', 'tanggal_konfirmasi'], 'idx_konfirmasi_branch_cust_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_konfirmasi_faktur');
    }
};


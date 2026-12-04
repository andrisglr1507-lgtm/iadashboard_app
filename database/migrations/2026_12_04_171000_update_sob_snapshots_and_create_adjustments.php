<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Update sob_stock_snapshots, sob_reconciliations, and create sob_stock_adjustments.
     */
    public function up(): void
    {
        // 1. Lengkapi tabel sob_stock_snapshots dengan no_urut, product_name, dan uom
        Schema::table('sob_stock_snapshots', function (Blueprint $table) {
            if (!Schema::hasColumn('sob_stock_snapshots', 'no_urut')) {
                $table->integer('no_urut')->default(0)->after('branch_code');
            }
            if (!Schema::hasColumn('sob_stock_snapshots', 'product_name')) {
                $table->string('product_name', 255)->nullable()->after('product_id');
            }
            if (!Schema::hasColumn('sob_stock_snapshots', 'uom')) {
                $table->integer('uom')->default(1)->after('product_name');
            }
            $table->index(['session_id', 'no_urut'], 'idx_sob_snapshot_session_urut');
            $table->index(['session_id', 'product_id'], 'idx_sob_snapshot_session_product');
        });

        // 2. Tabel faktor pengurang & penambah fisik (Cut-off: SO/DO Before-After, Pending Kirim, dll)
        if (!Schema::hasTable('sob_stock_adjustments')) {
            Schema::create('sob_stock_adjustments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id');
                $table->string('product_id', 50)->index();
                $table->string('category', 30)->index(); // SO_BEFORE, SO_AFTER, DO_BEFORE, DO_AFTER, PENDING_KIRIM, OTHER
                $table->string('doc_number', 100)->nullable()->index();
                $table->enum('effect', ['MINUS', 'PLUS'])->default('MINUS');
                $table->integer('qty')->default(0);
                $table->string('notes', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('session_id')->references('id')->on('sob_opname_sessions')->onDelete('cascade');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->index(['session_id', 'product_id'], 'idx_sob_adj_session_product');
            });
        }

        // 3. Lengkapi tabel sob_reconciliations untuk transparansi perhitungan fisik bersih
        Schema::table('sob_reconciliations', function (Blueprint $table) {
            if (!Schema::hasColumn('sob_reconciliations', 'no_urut')) {
                $table->integer('no_urut')->default(0)->after('product_id');
            }
            if (!Schema::hasColumn('sob_reconciliations', 'raw_physical_qty')) {
                $table->integer('raw_physical_qty')->default(0)->after('system_qty');
            }
            if (!Schema::hasColumn('sob_reconciliations', 'minus_adjustment_qty')) {
                $table->integer('minus_adjustment_qty')->default(0)->after('raw_physical_qty');
            }
            if (!Schema::hasColumn('sob_reconciliations', 'plus_adjustment_qty')) {
                $table->integer('plus_adjustment_qty')->default(0)->after('minus_adjustment_qty');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sob_reconciliations', function (Blueprint $table) {
            $cols = ['no_urut', 'raw_physical_qty', 'minus_adjustment_qty', 'plus_adjustment_qty'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('sob_reconciliations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('sob_stock_adjustments');

        Schema::table('sob_stock_snapshots', function (Blueprint $table) {
            $table->dropIndex('idx_sob_snapshot_session_urut');
            $table->dropIndex('idx_sob_snapshot_session_product');
            $cols = ['no_urut', 'product_name', 'uom'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('sob_stock_snapshots', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

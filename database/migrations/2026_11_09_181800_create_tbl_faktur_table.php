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
        Schema::create('tbl_faktur', function (Blueprint $table) {
            $table->id();
            $table->string('cabang', 50)->index();
            $table->date('listbill_date')->nullable();
            $table->string('listbill_no', 50)->nullable()->index();
            $table->string('customer_code', 50)->index();
            $table->string('customer_name', 150);
            $table->string('invoice_no', 50)->unique();
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('invoice_value', 15, 2)->default(0);
            $table->decimal('sisa_ar', 15, 2)->default(0);
            $table->string('collector', 100)->nullable()->index();
            $table->string('coll_admin', 100)->nullable();
            $table->timestamps();

            // Composite index untuk pencarian cepat per cabang dan customer
            $table->index(['cabang', 'customer_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_faktur');
    }
};


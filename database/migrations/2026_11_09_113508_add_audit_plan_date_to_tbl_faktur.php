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
        Schema::table('tbl_faktur', function (Blueprint $table) {
            $table->date('audit_plan_date')->nullable()->after('coll_admin')->index();
            $table->string('import_batch_no', 50)->nullable()->after('audit_plan_date')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tbl_faktur', function (Blueprint $table) {
            $table->dropIndex(['audit_plan_date']);
            $table->dropIndex(['import_batch_no']);
            $table->dropColumn(['audit_plan_date', 'import_batch_no']);
        });
    }
};

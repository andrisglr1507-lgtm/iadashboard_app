<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TblFaktur extends Model
{
    protected $table = 'tbl_faktur';

    protected $fillable = [
        'cabang',
        'listbill_date',
        'listbill_no',
        'customer_code',
        'customer_name',
        'invoice_no',
        'invoice_date',
        'due_date',
        'invoice_value',
        'sisa_ar',
        'collector',
        'coll_admin',
        'audit_plan_date',
        'import_batch_no',
    ];

    protected $casts = [
        'listbill_date' => 'date',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'audit_plan_date' => 'date',
        'invoice_value' => 'decimal:2',
        'sisa_ar' => 'decimal:2',
    ];

    public function konfirmasi()
    {
        return $this->hasMany(TblKonfirmasiFaktur::class, 'invoice_no', 'invoice_no');
    }
}


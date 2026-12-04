<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TblKonfirmasiFaktur extends Model
{
    protected $table = 'tbl_konfirmasi_faktur';

    protected $fillable = [
        'cabang',
        'customer_code',
        'customer_name',
        'invoice_no',
        'invoice_date',
        'due_date',
        'sisa_ar_system',
        'status_konfirmasi',
        'nominal_diakui',
        'tanggal_konfirmasi',
        'tanggal_bayar_klaim',
        'auditor',
        'ket_lain',
        'audit_lat',
        'audit_lng',
        'master_lat',
        'master_lng',
        'distance_meters',
        'is_geotag_valid',
        'foto_kunjungan',
        'foto_bukti_bayar',
        'nama_pic',
        'ttd_pic',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'tanggal_konfirmasi' => 'date',
        'tanggal_bayar_klaim' => 'date',
        'sisa_ar_system' => 'decimal:2',
        'nominal_diakui' => 'decimal:2',
        'audit_lat' => 'decimal:8',
        'audit_lng' => 'decimal:8',
        'master_lat' => 'decimal:8',
        'master_lng' => 'decimal:8',
        'distance_meters' => 'decimal:2',
        'is_geotag_valid' => 'boolean',
    ];

    public function faktur()
    {
        return $this->belongsTo(TblFaktur::class, 'invoice_no', 'invoice_no');
    }
}


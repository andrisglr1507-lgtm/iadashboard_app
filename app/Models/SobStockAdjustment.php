<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SobStockAdjustment extends Model
{
    protected $table = 'sob_stock_adjustments';
    protected $guarded = [];

    public const CATEGORIES = [
        'SO_BEFORE' => [
            'label' => 'SO Before (Sudah release/potong on-hand, belum dipicking)',
            'short' => 'SO Before',
            'default_effect' => 'MINUS',
        ],
        'SO_AFTER' => [
            'label' => 'SO After (Sudah dipicking/pisah, belum create DO)',
            'short' => 'SO After',
            'default_effect' => 'PLUS',
        ],
        'DO_BEFORE' => [
            'label' => 'DO Before (DO ada, belum ada armada/plan kirim)',
            'short' => 'DO Before',
            'default_effect' => 'MINUS',
        ],
        'DO_AFTER' => [
            'label' => 'DO After (Sudah ada armada, barang masih di gudang)',
            'short' => 'DO After',
            'default_effect' => 'PLUS',
        ],
        'PENDING_KIRIM' => [
            'label' => 'Pending Kirim (Faktur potong stok, belum kirim ke pelanggan)',
            'short' => 'Pending Kirim',
            'default_effect' => 'MINUS',
        ],
        'OTHER' => [
            'label' => 'Faktur / Penyesuaian Lainnya',
            'short' => 'Lainnya',
            'default_effect' => 'MINUS',
        ],
    ];

    public static function defaultEffectFor(string $category): string
    {
        return self::CATEGORIES[strtoupper($category)]['default_effect'] ?? 'MINUS';
    }

    public function session()
    {
        return $this->belongsTo(SobOpnameSession::class, 'session_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'sku_code');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

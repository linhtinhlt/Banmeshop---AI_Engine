<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceipt extends Model
{
    protected $table = 'stock_receipts';

    protected $fillable = [
        'receipt_code',
        'supplier_id',
        'warehouse_id',
        'created_by',
        'note'
    ];

    public function items()
{
    return $this->hasMany(StockReceiptItem::class, 'receipt_id');
}
public function supplier()
{
    return $this->belongsTo(\App\Models\User::class, 'supplier_id');
}
}

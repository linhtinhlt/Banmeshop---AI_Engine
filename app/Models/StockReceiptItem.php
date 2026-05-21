<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReceiptItem extends Model
{
    protected $table = 'stock_receipt_items';

    protected $fillable = [
        'receipt_id',
        'product_id',
        'quantity'
    ];

    public function product()
{
    return $this->belongsTo(Product::class, 'product_id');
}
}
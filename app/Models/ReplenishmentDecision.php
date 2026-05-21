<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReplenishmentDecision extends Model
{
    use HasFactory;

    // Khai báo tên bảng (Mặc định Laravel tự hiểu class ReplenishmentDecision -> bảng replenishment_decisions, nhưng ghi ra cho chắc chắn)
    protected $table = 'replenishment_decisions';

    // Các cột được phép insert/update hàng loạt (Mass Assignment)
    protected $fillable = [
        'product_id',
        'product_group',
        'forecast_week_start_date',
        'opening_stock',
        'forecast',
        'safety_stock',
        'target_level',
        'final_order_qty',
    ];

    /**
     * Mối quan hệ với bảng products
     * 1 Đề xuất (ReplenishmentDecision) sẽ thuộc về 1 Sản phẩm (Product)
     */
    public function product()
    {
        // belongsTo(Tên_Model_Đích, 'khoá_ngoại_ở_bảng_này', 'khoá_chính_ở_bảng_đích')
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleProgramItem extends Model
{
    protected $table='sale_program_items';


    protected $fillable = [

        'sale_program_id',

        'product_id',

        'item_type',

        'parent_item_id',

        'gift_qty',

        'original_price',

        'cost_price',

        'discount_pct',

        'sale_price'

    ];


    public function program()
    {
        return $this->belongsTo(
            SaleProgram::class,
            'sale_program_id'
        );
    }


    public function product()
    {
        return $this->belongsTo(
            Product::class,
            'product_id'
        );
    }
}
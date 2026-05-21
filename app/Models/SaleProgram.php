<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleProgram extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'status'
    ];


    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];


    public function items()
    {
        return $this->hasMany(
            SaleProgramItem::class,
            'sale_program_id'
        );
    }


    // chỉ đếm sale
    public function saleItems()
    {
        return $this->hasMany(
            SaleProgramItem::class,
            'sale_program_id'
        )
        ->where(
            'item_type',
            'sale'
        );
    }
}
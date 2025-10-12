<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class VatInvoiceOut extends Model
{
    //
         use HasFactory;
 protected $table = 'vat_invoice_outs';

    protected $fillable = [
        'code',
        'order_code',
        'wo_id',
        'serial',
        'symbol',
        'date_export',
        'currency',
        'discount',
        'vat_rate',
        'vat_amount',
        'total',
        'amount',
        'amount_in_words',
        'payment_type',
        'cus_name',
        'cus_buyer',
        'cus_address',
        'cus_phone',
        'cus_tax_code',
        'raw_response',
        'is_signed',
        'inv_code',
        'inv_serial',
        'pdf_url',
        'view_url',
        'xml',
        'id_attr',
        'nextaction',
        'lookup_code',
        'status',
    ];

    protected $casts = [
        'date_export' => 'date',
        'is_signed' => 'boolean',
        'discount' => 'float',
        'vat_rate' => 'float',
        'vat_amount' => 'float',
        'total' => 'float',
        'amount' => 'float',
    ];
 
    public function logs()
    {
        return $this->hasMany(VatInvoiceLog::class, 'invoice_id');
    }
     // Quan hệ: nếu bạn có model WarehouseOut
    public function warehouseout()
    {
        return $this->belongsTo(Warehouseout::class, 'wo_id');
    }
    public function details()
    {
        // return $this->hasMany(WarehouseoutDetail::class, 'wo_id', 'wo_id')
        //     ->where('doc_type', 'wo')  // chỉ lấy chi tiết xuất kho thực tế
        //     ->where('is_deleted', 0);
        return Warehouseout::find($this->wo_id)->details();
        // return WarehouseoutDetail::where('wo_id',$this->wo_id) ->where('doc_type', 'wo') 
        //   ->where('is_deleted', 0)->get();
    }
}

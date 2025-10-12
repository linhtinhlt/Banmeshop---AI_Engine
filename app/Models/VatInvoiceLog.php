<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VatInvoiceLog extends Model
{
    //
      use HasFactory;

    protected $table = 'vat_invoice_logs';

    protected $fillable = [
        'invoice_id',
        'user_id',
        'action',
        'reason',
        'old_data',
        'new_data'
    ];

    public function invoice()
    {
        return $this->belongsTo(VatInvoiceOut::class, 'invoice_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

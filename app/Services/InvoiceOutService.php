<?php

namespace App\Services;

use App\Models\VatInvoiceOut;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\{User, Inventory, Warehouseout, WarehouseoutDetail, InventoryDetail, Product, SupTransaction, BankTransaction, FreeTransaction, SettingDetail, WarehouseinDetailSeries,WarehouseoutDetailSeries, WarehouseInDetail, Log};

class InvoiceOutService
{
    /**
     * Tạo và lưu hóa đơn vào cơ sở dữ liệu
     */
     
    public function convertNumberToWords($number)
    {
        $units = ['','một','hai','ba','bốn','năm','sáu','bảy','tám','chín'];
        $levels = ['','nghìn','triệu','tỷ'];

        if ($number == 0) return 'Không đồng';

        $number = (string) $number;
        $chunks = [];
        $n = 0;
        while (strlen($number) > 0) {
            $chunks[] = substr($number, -3);
            $number = substr($number, 0, -3);
             $n += 1;
        }

        $words = [];
       
        foreach ($chunks as $i => $chunk) {
           
            $chunk = str_pad($chunk, 3, '0', STR_PAD_LEFT);
            $a = (int) $chunk[0]; // trăm
            $b = (int) $chunk[1]; // chục
            $c = (int) $chunk[2]; // đơn vị
            $temp = '';

           if ($a > 0) {
                $temp .= $units[$a] . ' trăm ';
            } elseif (($b > 0 || $c > 0) && $i != 0 && $i + 1< $n) {
                $temp .= 'không trăm ';
            }

            if ($b > 1) {
                $temp .= $units[$b] . ' mươi ';
                if ($c == 1) $temp .= 'mốt ';
                elseif ($c == 5) $temp .= 'lăm ';
                elseif ($c > 0) $temp .= $units[$c] . ' ';
            } elseif ($b == 1) {
                $temp .= 'mười ';
                if ($c == 5) $temp .= 'lăm ';
                elseif ($c > 0) $temp .= $units[$c] . ' ';
            } elseif ($a > 0&& $b == 0 && $c > 0) {
                $temp .= 'lẻ ' . $units[$c] . ' ';
            }elseif($b == 0 && $c > 0)
            {
                $temp .=   $units[$c] . ' ';
            }

            if (trim($temp) != '') {
                $words[] = trim($temp) . ' ' . $levels[$i];
            }
        }

        $words = array_reverse($words);
        $result = implode(' ', $words);
        $result = preg_replace('/\s+/', ' ', $result);

        return ucfirst(trim($result)) . ' đồng';
    }
    public function deleteInvoice($id)
    {
        
    }
    public function storeToDatabaseFromWarehouseOut(Warehouseout $wo, array $invoiceInfo = []): VatInvoiceOut
    {
        DB::beginTransaction();
        $invoice = new VatInvoiceOut();

        $invoice->code = 'INV' . now()->format('YmdHis') . Str::random(3); // Mã nội bộ
        $invoice->order_code = $wo->code;
        $invoice->wo_id = $wo->id;
        $invoice->serial = $invoiceInfo['serial'] ?? '1C25TBM';
        $invoice->symbol = $invoiceInfo['init_invoice'] ?? 'HDGTGT';
        $invoice->date_export = Carbon::parse($invoiceInfo['date_export'] ?? now());
        $invoice->currency = $invoiceInfo['currency'] ?? 'VND';

        $invoice->discount = $wo->discount_amount ?? 0;
        $invoice->vat_rate = $wo->vat_rate ?? 10;
        $invoice->vat_amount = $wo->vat_amount ?? 0;
        $invoice->total = $wo->final_amount - $invoice->vat_amount;
        $invoice->amount = $wo->final_amount;
        $invoice->amount_in_words =   $this->convertNumberToWords($wo->final_amount);
        $bank_id = \App\Models\Bankaccount::find($wo->bank_id)->id;
        
        $invoice->payment_type =$bank_id ==1?1: 4;
        if ($invoice->amount > 20000000)
             $invoice->payment_type = 4;
        // Khách hàng
        $invoice->cus_name = $invoiceInfo['cus_name'] ??optional($wo->customer)->taxname;
        $invoice->cus_buyer = $invoiceInfo['cus_buyer'] ??  optional($wo->customer)->full_name;
        $invoice->cus_address = $invoiceInfo['cus_address'] ?? (optional($wo->customer)->taxaddress??optional($wo->customer)->address);
        $invoice->cus_phone = $invoiceInfo['cus_phone'] ?? optional($wo->customer)->phone;
        $invoice->cus_tax_code = $invoiceInfo['cus_tax_code'] ?? optional($wo->customer)->taxcode;
        $invoice->is_signed = false;

        $invoice->save();
        DB::commit();
        return $invoice;
    }
}

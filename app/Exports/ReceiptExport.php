<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class ReceiptExport implements FromArray
{
    protected $receipt;

    public function __construct($receipt)
    {
        $this->receipt = $receipt;
    }

    public function array(): array
    {
        $rows = [];

        $rows[] = ['PHIẾU ĐẶT HÀNG'];
        $rows[] = ['Mã phiếu', $this->receipt->receipt_code];
        $rows[] = ['Nhà cung cấp', $this->receipt->supplier->full_name];
        $rows[] = ['Ngày tạo', $this->receipt->created_at];
        $rows[] = [];

        $rows[] = [
            'STT',
            'Sản phẩm',
            'Số lượng'
        ];

        foreach($this->receipt->items as $index => $item){

            $rows[] = [

                $index + 1,

                $item->product->title ?? '',

                $item->quantity

            ];
        }

        return $rows;
    }
}
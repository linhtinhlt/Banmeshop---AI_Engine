@extends('backend.layouts.master')
@section('content')
<div class="content">
    @include('backend.layouts.notification')
    <div class="intro-y box py-10 px-5 mt-5">
        <h2 class="text-2xl font-medium text-center">THÔNG TIN HÓA ĐƠN</h2>
        <div class="mt-5">
            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-6">
                    <strong>Mã hóa đơn:</strong> {{ $invoice->code }}<br>
                    <strong>Ký hiệu:</strong> {{ $invoice->symbol }}<br>
                    <strong>Ngày xuất:</strong> {{ $invoice->date_export }}<br>
                    <strong>Đơn vị mua hàng:</strong> {{ $invoice->cus_name }}<br>
                    <strong>Người mua:</strong> {{ $invoice->cus_buyer }}<br>
                    <strong>Địa chỉ:</strong> {{ $invoice->cus_address }}<br>
                    <strong>Mã số thuế:</strong> {{ $invoice->cus_tax_code }}<br>
                    <strong>Điện thoại:</strong> {{ $invoice->cus_phone }}<br>
                </div>
                <div class="col-span-6 text-right">
                    <strong>Tổng tiền hàng:</strong> {{ number_format($invoice->total, 0, ',', '.') }}<br>
                    <strong>Giảm giá:</strong> {{ number_format($invoice->discount, 0, ',', '.') }}<br>
                    <strong>VAT:</strong> {{ $invoice->vat_rate }}% ({{ number_format($invoice->vat_amount, 0, ',', '.') }})<br>
                    <strong>Tổng cộng:</strong> {{ number_format($invoice->amount, 0, ',', '.') }}<br>
                    <strong>Bằng chữ:</strong> {{ $invoice->amount_in_words }}<br>
                    <strong>Thanh toán:</strong> {{ $invoice->payment_type == 4 ? 'Chuyển khoản' : 'Tiền mặt' }}<br>
                    <strong>Nội dung đã cập nhập với phiếu xuất:</strong> {!! $invoice->nextaction!=''||$invoice->nextaction != null ? '<span class="text-warning">Chưa cập nhật</span>' : '<span class="text-success">Đã cập nhật</span>' !!}<br>
                    
                    <strong>Trạng thái:</strong> {!! $invoice->is_signed ? '<span class="text-success">Đã ký</span>' : '<span class="text-warning">Chưa ký</span>' !!}<br>
                </div>
            </div>
            <hr class="my-5">
            <h3 class="text-xl font-bold mb-2">Chi tiết hóa đơn</h3>
            <div class="overflow-x-auto">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Tên hàng hóa</th>
                            {{-- <th>Mã hàng</th> --}}
                            <th>Đơn vị</th>
                            <th>Số lượng</th>
                            <th>Đơn giá</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->details as $key => $item)
                        <tr>
                            <td>{{ $key + 1 }}</td>
                            <td>{{ $item->title }}</td>
                            {{-- <td>{{ $item->code }}</td> --}}
                            <td>{{ $item->unit }}</td>
                            <td class="text-right">{{ $item->quantity }}</td>
                            <td class="text-right">{{ number_format($item->price, 0, ',', '.') }}</td>
                            <td class="text-right">{{ number_format(($item->price*$item->quantity), 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @if ($invoice->pdf_url)
        <div class="text-center mt-6">
            <a href="{{ $invoice->pdf_url }}" target="_blank" class="btn btn-primary">Xem PDF</a>
        </div>
        @endif
        <div class="mt-6 text-center">
            @if($invoice->status)
            <a href="{{ route('invoiceout.edituser', $invoice->id)}}" class="btn btn-warning mr-2">Chỉnh thông tin KH</a>
            <a href="{{  route('invoiceout.editwarehouse', $invoice->id) }}" class="btn btn-secondary mr-2">Chỉnh sản phẩm</a>
            <a href="{{  route('invoiceout.makeinvoice', $invoice->id) }}" class="btn btn-secondary mr-2">
                {!! !$invoice->id_attr ? '<span class="text-success">Tạo hoá đơn</span>' : '<span class="text-warning">Cập nhật hoá đơn</span>' !!}
                
            </a>
           @endif
            <a href="{{ url()->previous() }}" class="btn btn-outline-primary">← Quay lại</a>
            
        </div>
    </div>
</div>
@endsection

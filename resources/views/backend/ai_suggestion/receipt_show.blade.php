@extends('backend.layouts.master')
@section('content')

<div class="content">

    <!-- 🔥 NÚT IN -->
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <div class="w-full sm:w-auto flex items-center mt-4 sm:mt-0">
            <button id="btnprint" class="btn btn-primary shadow-md mr-2">
                Print
            </button>
            <a href="{{ route('aisuggestion.export',$receipt->id) }}" class="btn bg-green-600 text-white shadow-md hover:bg-green-700">
                Excel
            </a>
        </div>
    </div>

    <!-- 🔥 KHỐI IN -->
    <div id="divprint" class="intro-y box overflow-hidden mt-5 px-10 p-5">

        <!-- HEADER -->
        <div class="border-b text-center sm:text-left py-4">
            <table style="width:100%">
                <tr>
                    <!-- TRÁI -->
                    <td style="width:50%">
                        <div class="text-primary font-semibold text-2xl">
                            PHIẾU ĐẶT HÀNG
                        </div>
                        <div class="mt-2">
                            Mã: <b>{{ $receipt->receipt_code }}</b>
                        </div>
                        <div class="mt-1">
                            Ngày lập: {{ $receipt->created_at }}
                        </div>
                    </td>

                    <!-- PHẢI -->
                    <?php $detail = \App\Models\SettingDetail::find(1); ?>
                    <td style="width:50%" class="text-center">
                        <div class="text-primary font-semibold text-2xl">
                            {{ $detail->company_name }}
                        </div>
                        <div class="mt-2">
                            {{ $detail->phone }} - {{ $detail->address }}
                        </div>

                        <div class="mt-2 flex justify-center">
                            <img src="{{ $detail->logo }}" style="width:50px;">
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- NCC -->
        <div class="py-4">
            <table style="width:100%">
                <tr>
                    <td style="width:50%">
                        <div class="text-base text-slate-500">Nhà cung cấp</div>
                        <div class="text-lg font-medium text-primary mt-2">
                            {{ $receipt->supplier->full_name ?? '' }}
                        </div>
                        <div class="mt-1">
                            {{ $receipt->supplier->phone ?? '' }}
                        </div>
                        <div class="mt-1">
                            {{ $receipt->supplier->address ?? '' }}
                        </div>
                    </td>

                    <td class="text-right">
                        <div class="text-base text-slate-500">Người lập</div>
                        <div class="text-lg font-medium text-primary mt-2">
                            {{ \App\Models\User::where('id',auth()->id())->value('full_name') }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- 🔥 BẢNG SẢN PHẨM -->
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Hàng hóa</th>
                        <th class="text-right">Số lượng</th>
                    </tr>
                </thead>

                <tbody>
                    @php $i = 1; @endphp
                    @foreach($receipt->items as $it)
                    <tr>
                        <td>{{ $i++ }}</td>

                        <td>
                            {{ $it->product->title ?? '' }}
                        </td>

                        <td class="text-right">
                            {{ $it->quantity }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- FOOTER -->
        <div class="mt-10">
            <table style="width:100%">
                <tr>
                    <td style="width:50%">
                        <div class="text-left">
                            Người lập
                            <br><br><br>
                            {{ \App\Models\User::where('id',auth()->id())->value('full_name') }}
                        </div>
                    </td>

                    <td class="text-right">
                        <div>
                            (Ký, ghi rõ họ tên)
                        </div>
                    </td>
                </tr>
            </table>
        </div>

    </div>

</div>

@endsection


@section('scripts')
<script>
$("#btnprint").on("click", function(){

    var divToPrint = document.getElementById('divprint');

    var newWin = window.open('', 'Print-Window');

    newWin.document.open();

    newWin.document.write(`
        <link rel="stylesheet" href="{{ asset('backend/assets/dist/css/app.css') }}">
        <style>
            body { padding:20px }
        </style>
        <body onload="window.print()">
            ${divToPrint.innerHTML}
        </body>
    `);

    newWin.document.close();

    setTimeout(function(){
        newWin.close();
    }, 50);
});
</script>
@endsection
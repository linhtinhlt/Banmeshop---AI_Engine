@extends('backend.layouts.master')

@section('content')

@include('backend.ai_suggestion._style')

<div class="content">

    <div class="flex flex-col sm:flex-row items-center justify-between mt-8 mb-6">
        <div class="mr-auto">
            <h2 class="text-2xl font-bold text-slate-800 flex items-center">
                <i data-lucide="sparkles" class="w-6 h-6 mr-2 text-indigo-500"></i>
                Đề xuất nhập hàng thông minh
            </h2>
            <p class="text-slate-500 mt-1 ml-8">
                Tuần dự báo:
                <span class="font-semibold text-indigo-600">
                    {{ $forecastStartDate->format('d/m') }}
                    -
                    {{ $forecastEndDate->format('d/m/Y') }}
                </span>
            </p>
        </div>

        <div class=" text-green-600 font-semibold">
            Đã chọn: <span id="selected-count">0</span>
        </div>
        <button id="btn-preview" class="btn-3d btn-main flex items-center mt-4 ml-4 sm:mt-0">
            <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
            Duyệt & xem trước
        </button>
        <a href="{{ route('aisuggestion.details') }} " class="btn-3d btn-main ml-4">
            📄 Xem danh sách phiếu nhập
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-5">
        {{-- CARD 1 --}}
        <div class="bg-white border-l-4 border-cyan-500 rounded-2xl px-6 py-9 shadow-sm hover:shadow-md hover:-translate-y-1 transition duration-300 min-h-[140px]">
            <div class="flex items-center gap-6 h-full">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-cyan-500 to-blue-500 text-white flex items-center justify-center shadow-md flex-shrink-0">
                    <i data-lucide="box" class="w-7 h-7"></i>
                </div>
                <div class="flex-1">
                    <div class="text-2xl font-extrabold text-cyan-700 leading-none">
                        {{ number_format($totalProducts) }}
                    </div>
                    <div class="mt-3 text-sm font-medium text-slate-500">
                        Tổng sản phẩm cần nhập
                    </div>
                </div>
            </div>
        </div>
        {{-- CARD 2 --}}
        <div class="bg-white border-l-4 border-amber-500 rounded-2xl px-6 py-9 shadow-sm hover:shadow-md hover:-translate-y-1 transition duration-300 min-h-[140px]">
            <div class="flex items-center gap-6 h-full">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-md flex-shrink-0">
                    <i data-lucide="layers" class="w-7 h-7"></i>
                </div>
                <div class="flex-1">
                    <div class="text-2xl font-extrabold text-amber-700 leading-none">
                        {{ number_format($totalQuantity) }}
                    </div>
                    <div class="mt-3 text-sm font-medium text-slate-500">
                        Tổng số lượng đề xuất
                    </div>
                </div>
            </div>
        </div>
        {{-- CARD 3 --}}
        <div class="bg-white border-l-4 border-emerald-500 rounded-2xl px-6 py-9 shadow-sm hover:shadow-md hover:-translate-y-1 transition duration-300 min-h-[140px]">
            <div class="flex items-center gap-6 h-full">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-500 to-green-600 text-white flex items-center justify-center shadow-md flex-shrink-0">
                    <i data-lucide="wallet" class="w-7 h-7"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-2xl font-extrabold text-emerald-700 leading-none break-all">
                        {{ number_format($totalEstimatedCost,0,',','.') }} đ
                    </div>
                    <div class="mt-3 text-sm font-medium text-slate-500">
                        Tổng chi phí dự kiến
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6">

        <div class="
            bg-white
            rounded-3xl
            shadow-sm
            border
            border-slate-200
            p-6
        ">

            {{-- title --}}
            <div class="flex justify-between items-center mb-6">

                <div>

                    <div class="text-lg font-bold text-slate-800">
                        📦 Tình trạng tồn kho tuần này
                    </div>

                    <div class="text-sm text-slate-500 mt-1">
                        Các mã hàng AI đang theo dõi
                    </div>

                </div>

                <div class="
                    px-4 py-2
                    rounded-full
                    bg-indigo-50
                    text-indigo-700
                    text-sm
                    font-semibold
                ">

                    Tổng
                    {{ array_sum($stockSummary) }}
                    mã

                </div>

            </div>



            {{-- content --}}
            <div class="
                grid
                grid-cols-2
                md:grid-cols-4
                gap-5
            ">


                {{-- empty --}}
                <div class="text-center">

                    <div class="text-4xl mb-2">
                        ❌
                    </div>

                    <div class="
                        text-3xl
                        font-extrabold
                        text-red-600
                    ">
                        {{ $stockSummary['empty'] }}
                    </div>

                    <div class="text-sm text-slate-500 mt-1">
                        Hết hàng
                    </div>

                </div>



                {{-- low --}}
                <div class="text-center">

                    <div class="text-4xl mb-2">
                        ⚠️
                    </div>

                    <div class="
                        text-3xl
                        font-extrabold
                        text-amber-600
                    ">
                        {{ $stockSummary['low'] }}
                    </div>

                    <div class="text-sm text-slate-500 mt-1">
                        Sắp hết
                    </div>

                </div>



                {{-- ok --}}
                <div class="text-center">

                    <div class="text-4xl mb-2">
                        ✔
                    </div>

                    <div class="
                        text-3xl
                        font-extrabold
                        text-green-600
                    ">
                        {{ $stockSummary['ok'] }}
                    </div>

                    <div class="text-sm text-slate-500 mt-1">
                        Còn hàng
                    </div>

                </div>


            </div>

        </div>

    </div>    
    {{-- FILTER PANEL --}}
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 mt-6">


        {{-- TITLE --}}
        <div class="flex items-center gap-2 mb-4">
            <div>
                <div class="font-bold text-base text-blue-800">
                    Bộ lọc thông minh
                </div>
                <div class="text-xs text-slate-500">
                    Lọc nhanh sản phẩm theo AI và trạng thái tồn kho
                </div>
            </div>
        </div>



        {{-- FILTER --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- search --}}
            <div class="relative">
                <label class="block text-sm font-medium text-slate-600 mb-2">
                    Tìm kiếm sản phẩm
                </label>

                <input
                    type="text"
                    id="product_search"
                    placeholder="+ Thêm sản phẩm..."

                    class="
                        w-full
                        rounded-xl
                        border
                        border-slate-300
                        px-4
                        py-3
                        focus:ring-2
                        focus:ring-indigo-500
                        focus:border-indigo-500
                    "
                >

                <div
                    id="search-result"

                    class="
                        hidden
                        absolute
                        top-full
                        left-0
                        right-0
                        bg-white
                        border
                        border-slate-200
                        rounded-xl
                        shadow-lg
                        z-50
                        max-h-[250px]
                        overflow-auto
                        mt-1
                    ">
                </div>
            </div>


            {{-- AI action --}}
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-2">
                    Loại đề xuất
                </label>

                <select
                    id="filter-action"

                    class="
                        w-full
                        rounded-xl
                        border
                        border-slate-300
                        px-4
                        py-3
                        focus:ring-2
                        focus:ring-indigo-500
                    "
                >

                    <option value="all">
                        Tất cả
                    </option>

                    <option value="restock">
                        Cần nhập hàng
                    </option>

                    <option value="signal">
                        Có tín hiệu bán
                    </option>

                </select>

            </div>

            {{-- stock --}}
            <div>
                <label class="block text-sm font-medium text-slate-600 mb-2">
                    Trạng thái tồn kho
                </label>

                <select
                    id="filter-stock"

                    class="
                        w-full
                        rounded-xl
                        border
                        border-slate-300
                        px-4
                        py-3
                        focus:ring-2
                        focus:ring-indigo-500
                    "
                >

                    <option value="all">
                        Tất cả
                    </option>

                    <option value="empty">
                        Hết hàng
                    </option>

                    <option value="low">
                        Sắp hết
                    </option>

                    <option value="ok">
                        Còn hàng
                    </option>

                </select>
            </div>
        </div>

    {{-- TAB --}}
    <div class="flex gap-4 mt-5 flex-wrap">


        {{-- forecast --}}
        <button

            class="
                group-tab
                px-5
                py-3
                rounded-xl
                font-medium
                transition-all
                duration-300

                shadow-sm
                bg-gradient-to-r
                from-blue-400
                to-blue-500
                text-white
            "

            data-target="forecast-table"
        >

            📦 Nhóm có dự báo

            ({{ $forecastSuggestions->count() }} mã hàng)

        </button>





        {{-- signal --}}
        <button

            class="
                group-tab

                px-5
                py-3

                rounded-xl

                font-medium

                transition-all
                duration-300

                shadow-sm


                bg-slate-100
                text-slate-700
                hover:bg-slate-200
            "

            data-target="signal-table"
        >

            ⚡ Nhóm bán chậm có tín hiệu bán

            ({{ $signalSuggestions->count() }} cân nhắc khi nhập)

        </button>


    </div>
    </div>

    <div class="grid grid-cols-10 gap-6 mt-6">


        {{-- TREND --}}
        <div class="col-span-10 lg:col-span-7 bg-white rounded-2xl shadow-sm p-5">

            <div class="font-bold text-slate-800 mb-4">
                📈 Toàn cảnh sức mua thị trường
            </div>
            <div class="text-right">
                <div class="text-2xl font-extrabold text-red-600">
                    {{ number_format($forecastSuggestions->sum('forecast')) }} sản phẩm
                </div>
                <div class="text-xs text-slate-500">
                    Dự báo tuần tới sẽ bán
                </div>
            </div>

            <div class="h-[320px]">

                <canvas id="marketTrendChart"></canvas>

            </div>

        </div>



        {{-- TOP SELL --}}
        <div class="col-span-10 lg:col-span-3 bg-white rounded-2xl shadow-sm p-5">

            <div class="font-bold text-slate-800 mb-4">
                🔥 Top bán chạy
            </div>
            <div class="space-y-4">
                @php
                    $maxSale =
                        collect($topSellingProducts)
                            ->max('total');
                @endphp
                @foreach($topSellingProducts as $index => $item)

                    <div
                        class="
                            p-1
                            rounded-xl
                            hover:bg-slate-50
                            transition
                        ">


                        {{-- title --}}
                        <div class="flex justify-between items-center mb-2">


                            {{-- product --}}
                            <div
                                class="
                                    flex
                                    items-center
                                    gap-2
                                    min-w-0
                                    flex-1
                                ">


                                {{-- rank --}}
                                <div
                                    class="
                                        w-6
                                        flex-shrink-0
                                        text-sm
                                        font-bold
                                        text-orange-500
                                    ">

                                    @if($index == 0)
                                        🥇
                                    @elseif($index == 1)
                                        🥈
                                    @elseif($index == 2)
                                        🥉
                                    @else
                                        {{ $index+1 }}.
                                    @endif

                                </div>



                                {{-- name --}}
                                <div
                                    class="
                                        text-sm
                                        font-medium
                                        text-slate-700
                                        truncate
                                        cursor-pointer
                                    "

                                    title="{{ $item->title }}"
                                >

                                    {{ $item->title }}

                                </div>

                            </div>
                            {{-- total --}}
                            <div
                                class="
                                    ml-3
                                    text-sm
                                    font-bold
                                    text-slate-800
                                    flex-shrink-0
                                ">

                                {{ number_format($item->total) }}

                            </div>

                        </div>
                        {{-- bar --}}
                        <div
                            class="
                                w-full
                                h-3
                                bg-slate-100
                                rounded-full
                                overflow-hidden
                            ">
                            <div
                                class="
                                    h-full
                                    rounded-full
                                    bg-gradient-to-r
                                    from-green-400
                                    to-green-500
                                "

                                style="
                                    width:
                                    {{
                                        $maxSale > 0
                                        ?
                                        ($item->total / $maxSale) * 100
                                        :
                                        0
                                    }}%;
                                ">
                            </div>

                        </div>


                    </div>

                @endforeach


            </div>

        </div>


    </div>

    <div id="forecast-table" class="suggestion-table">
        <div class="intro-y box mt-6 rounded-xl shadow-sm">
            <div class="overflow-x-auto p-5" style="overflow-x:auto; overflow-y:visible;">
                <div class="p-5 border-b border-slate-200 flex items-center">
                    <h3 class="font-bold text-lg text-slate-700 flex items-center mb-4 text-lg">
                        <i data-lucide="clipboard-list" class="w-5 h-5 mr-2 text-indigo-500"></i>
                        Danh sách đề xuất chi tiết
                    </h3>
                </div>
                
                <table class="table table-report table-modern -mt-2">
                    <thead>
                        <tr>
                            <th style="width: 50px;"><input type="checkbox" id="check-all"></th>
                            <th style="width: 500px;">Sản phẩm</th>
                            <th style="width: 100px;" class="text-center">Tồn kho</th>
                            <th style="width: 140px;" class="text-center">Dự báo tuần</th>
                            <th style="width: 160px;" class="text-center">Đề xuất nhập thêm</th>
                            <th style="width: 120px;" class="text-center">Đơn giá nhập</th>
                            <th style="width: 200px;">Nhà cung cấp</th>
                            <th style="width: 200px;" class="text-center">Điều chỉnh số lượng</th>
                        </tr>
                    </thead>
                    <tbody id="extra-products"></tbody>

                    <tbody>
                    @foreach($suggestions as $item)
                    <tr class="intro-x item-row {{ $item->row_color ?? '' }} transition duration-200"

                        data-id="{{ $item->id }}"

                        data-product="{{ $item->product_id }}"

                        data-forecast="{{ $item->forecast }}"

                        data-order="{{ $item->suggest_qty }}"

                        data-stock="{{ $item->current_stock }}"
                        data-target="{{ $item->target_level }}"
                        <td style="width: 50px;"><input type="checkbox" class="check-item form-check-input"></td>

                        <td style="width:500px; min-width:500px;">
                            <div class="flex items-center">
                                @if(!empty($item->product->photo))
                                    <img 
                                        src="{{ explode(',', $item->product->photo)[0] }}"
                                        class="w-10 h-10 rounded-lg mr-3 object-cover"
                                    >
                                @else
                                    <div class="w-10 h-10 rounded-lg mr-3 flex items-center justify-center bg-slate-200 text-slate-500 text-xs font-bold">
                                        NO IMG
                                    </div>
                                @endif

                                <div>
                                    <div class="product-name font-medium">
                                        {{ $item->product->title ?? 'Sản phẩm lỗi' }}
                                    </div>
                                    <div class="text-xs text-slate-400 flex items-center gap-2 mt-0.5">
                                        {{ $item->product->code ?? '' }}
                                        @php
                                            // 🔥 LẤY TỪ BẢNG MỚI (QUAN TRỌNG)
                                            $abc = strtoupper($item->abc_class ?? '');
                                            $xyz = strtoupper($item->xyz_class ?? '');

                                            $abcLabel = [
                                                'A' => 'Nhóm lợi nhuận cao',
                                                'B' => 'Nhóm lợi nhuận trung bình',
                                                'C' => 'Nhóm lợi nhuận thấp'
                                            ];

                                            $xyzLabel = [
                                                'X' => 'Bán nhanh',
                                                'Y' => 'Bán ổn định',
                                                'Z' => 'Bán chậm'
                                            ];

                                            $abcDesc = [
                                                'A' => 'Nhóm A: đóng góp ~80% lợi nhuận',
                                                'B' => 'Nhóm B: ~15%',
                                                'C' => 'Nhóm C: ~5%'
                                            ];

                                            $xyzDesc = [
                                                'X' => 'Tần suất bán cao',
                                                'Y' => 'Tần suất trung bình',
                                                'Z' => 'Bán chậm'
                                            ];

                                            // 🎨 MÀU XỊN HƠN
                                            $abcColor = [
                                                'A' => '#ef4444', // đỏ
                                                'B' => '#3b82f6', // xanh dương
                                                'C' => '#22c55e'  // xanh lá
                                            ];

                                            $xyzColor = [
                                                'X' => '#16a34a', // xanh đậm
                                                'Y' => '#f59e0b', // vàng
                                                'Z' => '#ef4444'  // đỏ
                                            ];
                                        @endphp

                                        @if(!$abc || !$xyz)
                                            {{-- ❓ CHƯA PHÂN LOẠI --}}
                                            <span class="px-2 py-1 rounded bg-slate-100 text-slate-500 text-xs">
                                                ❓ Chưa phân loại
                                            </span>
                                        @else

                                            <span style="
                                                display:inline-flex;
                                                align-items:center;
                                                gap:6px;
                                                padding:4px 10px;
                                                font-size:12px;
                                                font-weight:600;
                                        
                                            
                                            "
                                            title="{{ $abcDesc[$abc] ?? '' }}&#10;{{ $xyzDesc[$xyz] ?? '' }}">

                                                {{-- ICON --}}
                                                @if($xyz == 'X') 🔥
                                                @elseif($xyz == 'Y') ⚖️
                                                @else 🐢
                                                @endif

                                                {{-- ABC --}}
                                                <span style="color: {{ $abcColor[$abc] }}">
                                                    {{ $abcLabel[$abc] }}
                                                </span>

                                                <span style="color:#94a3b8;">•</span>

                                                {{-- XYZ --}}
                                                <span style="color: {{ $xyzColor[$xyz] }}">
                                                    {{ $xyzLabel[$xyz] }}
                                                </span>

                                            </span>

                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="text-center" style="width:100px;">
                            @php
                                $stock = $item->current_stock ?? 0;
                                $target = max(1, $item->target_level ?? 1);
                            @endphp

                            <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">

                                <div style="font-weight:600; font-size:14px;">
                                    {{ $stock }}
                                </div>

                                @if($stock <= 0)

                                    <span style="
                                        border:1px solid #fca5a5;
                                        color:#dc2626;
                                        padding:2px 10px;
                                        border-radius:20px;
                                        font-size:11px;
                                        background:#fff;
                                    ">
                                        ❌ Hết hàng
                                    </span>

                                @elseif($stock <= $target)

                                    <span style="
                                        border:1px solid #fde68a;
                                        color:#d97706;
                                        padding:2px 10px;
                                        border-radius:20px;
                                        font-size:11px;
                                        background:#fffbeb;
                                    ">
                                        ⚠️ Sắp hết
                                    </span>

                                @else

                                    <span style="
                                        border:1px solid #86efac;
                                        color:#16a34a;
                                        padding:2px 10px;
                                        border-radius:20px;
                                        font-size:11px;
                                        background:#f0fdf4;
                                    ">
                                        ✔ Còn hàng
                                    </span>

                                @endif

                            </div>                        
                        </td>

                        <td class="text-center font-bold col-forecast" style="width:140px;">
                            <div class="relative group flex justify-center items-center gap-1">
                                @php
                                $group = strtoupper(($item->abc_class ?? '') . ($item->xyz_class ?? ''));
                                @endphp

                                @if(in_array($group, ['BZ', 'CZ']))

                                    <span class="
                                        px-3 py-1 rounded-full text-xs font-semibold
                                        {{ $item->sale_signal == 1
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-slate-100 text-slate-500' }}">
                                        {{ $item->sale_signal_text }}
                                    </span>

                                @else

                                    <span class="forecast-badge text-red-600 mx-1">
                                        {{ $item->forecast }}
                                    </span>

                                @endif

                                @if($item->trend == 'up')
                                    <svg class="w-5 h-5 text-green-500 inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 17L17 7M17 7H8M17 7V16"/></svg>
                                @elseif($item->trend == 'down')
                                    <svg class="w-5 h-5 text-red-500 inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 7L17 17M17 17H8M17 17V8"/></svg>
                                @else
                                    <svg class="w-5 h-5 text-gray-400 inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12H19"/></svg>
                                @endif

                                @php
                                    $max = collect($item->weekly_sales)->max('total') ?: 1;
                                @endphp

                                <div class="trend-tooltip">
                                    <canvas id="chart-{{ $item->id }}" height="200"></canvas>
                                    <script>
                                    window.chartData = window.chartData || {};

                                    window.chartData["{{ $item->id }}"] = {

                                        labels: @json( collect($item->weekly_sales)->pluck('week')),
                                        actual:@json(collect($item->weekly_sales)->pluck('total')),
                                        forecast: @json(collect($item->weekly_forecasts)->pluck('total'))
                                    };
                                    </script>
                                    <div class="text-[10px] text-center mt-1 text-slate-500">12 tuần gần nhất</div>
                                </div>
                            </div>
                        </td>
                        
                        <td class="text-center font-bold" style=" color:#033d9a; width:160px;">{{ $item->suggest_qty }}</td>
                        <td class="text-right text-rose-500 font-semibold" style="width:120px;">{{ number_format($item->product->price_in ?? 0, 0, ',', '.') }}</td>

                        <td style="width:200px;">
                            <select class="form-select sup-select w-full max-w-full bg-white/80">
                                <option value="">-- NCC --</option>
                                @foreach($suppliers as $sup)
                                    <option value="{{ $sup->id }}" {{ $item->last_supplier_id == $sup->id ? 'selected' : '' }}>
                                        {{ $sup->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>

                        <td style="width:200px;">
                            <input type="number" class="form-control text-center final-qty bg-white/80" value="{{ $item->suggest_qty}}" min="1">  
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="signal-table" class="suggestion-table hidden">
        <div class="intro-y box mt-6 rounded-xl shadow-sm">

            <div class="overflow-x-auto p-5"
                style="overflow-x:auto; overflow-y:visible;">

                <div class="p-5 border-b border-slate-200 flex items-center">
                    <h3 class="font-bold text-lg text-slate-700 flex items-center mb-4">
                        <i data-lucide="activity"
                        class="w-5 h-5 mr-2 text-amber-500"></i>
                        Danh sách nhóm có tín hiệu (cân nhắc khi nhập)
                    </h3>
                </div>

                <table class="table table-report table-modern -mt-2">

                    <thead>
                    <tr>

                        <th style="width:50px;">
                            <input type="checkbox"
                                id="check-all-signal">
                        </th>

                        <th style="width:500px;">
                            Sản phẩm
                        </th>

                        <th style="width:100px;"
                            class="text-center">
                            Tồn kho
                        </th>


                        <th style="width:120px;"
                            class="text-center">
                            Đơn giá nhập
                        </th>

                        <th style="width:200px;">
                            Nhà cung cấp
                        </th>

                        <th style="width:200px;"
                            class="text-center">
                            nhập số lượng
                        </th>

                    </tr>
                    </thead>



                    <tbody>

                    @foreach($signalSuggestions as $item)

                        <tr class="intro-x item-row
                                {{ $item->row_color ?? '' }}
                                transition duration-200">

                            <td>
                                <input type="checkbox"
                                    class="check-item form-check-input">
                            </td>



                            {{-- sản phẩm --}}
                            <td style="width:500px; min-width:500px;">

                                <div class="flex items-center">

                                    @if(!empty($item->product->photo))

                                        <img
                                            src="{{ explode($item->product->photo, ',')[0] }}"
                                            class="w-10 h-10 rounded-lg mr-3 object-cover">

                                    @else

                                        <div class="w-10 h-10 rounded-lg mr-3
                                                    flex items-center justify-center
                                                    bg-slate-200 text-slate-500
                                                    text-xs font-bold">
                                            NO IMG
                                        </div>

                                    @endif



                                    <div>

                                        <div class="product-name font-medium">
                                            {{ $item->product->title ?? 'Sản phẩm lỗi' }}
                                        </div>



                                        <div class="text-xs text-slate-400
                                                    flex items-center gap-2 mt-0.5">

                                            {{ $item->product->code ?? '' }}

                                            @php

                                                $abc = strtoupper($item->abc_class ?? '');
                                                $xyz = strtoupper($item->xyz_class ?? '');

                                                $abcLabel = [
                                                    'A'=>'Nhóm lợi nhuận cao',
                                                    'B'=>'Nhóm lợi nhuận trung bình',
                                                    'C'=>'Nhóm lợi nhuận thấp'
                                                ];

                                                $xyzLabel = [
                                                    'X'=>'Bán nhanh',
                                                    'Y'=>'Bán ổn định',
                                                    'Z'=>'Bán chậm'
                                                ];

                                                $abcColor = [
                                                    'A'=>'#ef4444',
                                                    'B'=>'#3b82f6',
                                                    'C'=>'#22c55e'
                                                ];

                                                $xyzColor = [
                                                    'X'=>'#16a34a',
                                                    'Y'=>'#f59e0b',
                                                    'Z'=>'#ef4444'
                                                ];

                                            @endphp


                                            <span style="
                                                display:inline-flex;
                                                align-items:center;
                                                gap:6px;
                                                padding:4px 10px;
                                                font-size:12px;
                                                font-weight:600;
                                            ">

                                                @if($xyz=='X')
                                                    🔥
                                                @elseif($xyz=='Y')
                                                    ⚖️
                                                @else
                                                    🐢
                                                @endif


                                                <span style="color:{{ $abcColor[$abc] }}">
                                                    {{ $abcLabel[$abc] }}
                                                </span>

                                                <span style="color:#94a3b8;">
                                                    •
                                                </span>

                                                <span style="color:{{ $xyzColor[$xyz] }}">
                                                    {{ $xyzLabel[$xyz] }}
                                                </span>

                                            </span>

                                        </div>

                                    </div>

                                </div>

                            </td>



                            {{-- tồn --}}
                            <td class="text-center"
                                style="width:100px;">

                                <div style="
                                    display:flex;
                                    flex-direction:column;
                                    align-items:center;
                                    gap:4px;
                                ">

                                    <div style="
                                        font-weight:600;
                                        font-size:14px;
                                    ">
                                        {{ $item->opening_stock }}
                                    </div>

                                    @if($item->opening_stock <= 0)

                                        <span style="
                                            border:1px solid #fca5a5;
                                            color:#dc2626;
                                            padding:2px 10px;
                                            border-radius:20px;
                                            font-size:11px;
                                            background:#fff;
                                        ">
                                            ❌ Hết hàng
                                        </span>

                                    @elseif($item->opening_stock < 5)

                                        <span style="
                                            border:1px solid #fde68a;
                                            color:#d97706;
                                            padding:2px 10px;
                                            border-radius:20px;
                                            font-size:11px;
                                            background:#fffbeb;
                                        ">
                                            ⚠️ Sắp hết
                                        </span>

                                    @else

                                        <span style="
                                            border:1px solid #86efac;
                                            color:#16a34a;
                                            padding:2px 10px;
                                            border-radius:20px;
                                            font-size:11px;
                                            background:#f0fdf4;
                                        ">
                                            ✔ Còn hàng
                                        </span>

                                    @endif

                                </div>

                            </td>

                            {{-- giá --}}
                            <td class="text-right
                                    text-rose-500
                                    font-semibold"
                                style="width:120px;">

                                {{ number_format(
                                    $item->product->price_in ?? 0,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </td>



                            {{-- NCC --}}
                            <td style="width:200px;">

                                <select class="form-select
                                            sup-select
                                            w-full
                                            max-w-full
                                            bg-white/80">

                                    <option value="">
                                        -- NCC --
                                    </option>

                                    @foreach($suppliers as $sup)

                                        <option value="{{ $sup->id }}"
                                                {{ $item->last_supplier_id == $sup->id ? 'selected' : '' }}>

                                            {{ $sup->full_name }}

                                        </option>

                                    @endforeach

                                </select>

                            </td>



                            {{-- qty --}}
                            <td style="width:200px;">

                                <input type="number"
                                    class="form-control
                                            text-center
                                            final-qty
                                            bg-white/80"
                                    value="1"
                                    min="1">

                            </td>

                        </tr>

                    @endforeach

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <div id="preview-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: none; align-items: center; justify-content: center; z-index: 9999;">
        <div style="width: 800px; max-height: 80vh; background: white; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.2); animation: fadeIn 0.25s; display: flex; flex-direction: column; overflow: hidden;">
            
            <div style="padding: 16px 20px; border-bottom: 1px solid #eee; font-size: 18px; font-weight: 600;">
                📊 Xem trước phiếu nhập
            </div>

            <div style="padding: 16px 20px; overflow-y: auto; max-height: 55vh;">
                <div id="preview-content"></div>
            </div>

            <div style="padding: 12px 20px; border-top: 1px solid #eee; text-align: right;">
                <button id="btn-close-preview" style="padding:6px 14px; background:#e5e7eb; border-radius:8px; margin-right:6px;">Đóng</button>
                <button id="btn-confirm-preview" style="padding:6px 14px; background:#16a34a; color:white; border-radius:8px;">Xác nhận</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    @include('backend.ai_suggestion._script')
@endsection
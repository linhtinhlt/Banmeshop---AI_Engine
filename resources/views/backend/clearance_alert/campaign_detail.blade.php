@extends('backend.layouts.master')

@section('content')
<div class="content">
    {{-- HEADER --}}
    <div class="flex items-center justify-between mt-8 mb-8">
        <div>
            {{-- Tiêu đề cấp 1: Lớn nhất --}}
            <h1 class="text-3xl font-extrabold text-slate-800">{{ $program->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">Theo dõi hiệu quả chiến dịch xả hàng theo thời gian thực</p>
        </div>
        <a href="{{ route('clearance.campaign.list') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-medium hover:bg-slate-50 transition-colors">
            ← Quay lại
        </a>
    </div>
    <div class="mt-4 mb-5">
        <div class="countdown-clock flex items-center gap-2" data-end="{{ $program->end_timestamp }}" data-status="{{ $program->status }}">

            <span class="cd-box flex items-center justify-center min-w-[40px] h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-extrabold text-sm shadow-sm hover:bg-indigo-100 hover:-translate-y-0.5 transition-all">00</span>

            <span class="cd-sep text-slate-400 font-bold text-base">:</span>

            <span class="cd-box flex items-center justify-center min-w-[40px] h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-extrabold text-sm shadow-sm hover:bg-indigo-100 hover:-translate-y-0.5 transition-all">00</span>

            <span class="cd-sep text-slate-400 font-bold text-base">:</span>

            <span class="cd-box flex items-center justify-center min-w-[40px] h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-extrabold text-sm shadow-sm hover:bg-indigo-100 hover:-translate-y-0.5 transition-all">00</span>

            <span class="cd-sep text-slate-400 font-bold text-base">:</span>

            <span class="cd-box flex items-center justify-center min-w-[40px] h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-extrabold text-sm shadow-sm hover:bg-indigo-100 hover:-translate-y-0.5 transition-all">00</span>

        </div>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        {{-- Card 1 --}}
        <div class="bg-white py-7 px-6 min-h-[150px] border-l-4 border-indigo-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
            <div class="h-full flex flex-col items-center justify-center text-center">
                <div class="text-3xl font-extrabold text-indigo-700 mb-2">
                    {{ number_format($totalStockStart) }}
                    /
                    {{ number_format($totalSold) }}
                </div>
                <div class="text-sm font-semibold text-slate-600">
                    Tồn đầu / Đã bán
                </div>
            </div>
        </div>
        {{-- Card 2 --}}
        <div class="bg-white py-7 px-6 min-h-[150px] border-l-4 border-emerald-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
            <div class="h-full flex flex-col items-center justify-center text-center">
                <div class="text-3xl font-extrabold text-emerald-700 mb-2">
                    {{ number_format($totalRevenue) }}đ
                    /
                    {{ number_format($totalProfit) }}đ
                </div>
                <div class="text-sm font-semibold text-slate-600">
                    Doanh thu / Lợi nhuận
                </div>
            </div>
        </div>
        {{-- Card 3 --}}
        <div class="bg-white py-7 px-6 min-h-[150px] border-l-4 border-orange-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
            <div class="h-full flex flex-col items-center justify-center text-center">
                <div class="text-3xl font-extrabold text-orange-600 mb-2">
                    {{ number_format($totalCapitalLocked) }}đ / {{ number_format($totalRecover) }}đ
                </div>
                <div class="text-sm font-semibold text-slate-600">
                    Vốn đầu / Thu hồi
                </div>
            </div>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            {{-- Tiêu đề cấp 2 --}}
            <h2 class="text-xl font-bold text-slate-800">Chi tiết chiến dịch</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse">
                <thead class="bg-slate-50/80 text-slate-600 uppercase tracking-tight">
                    <tr>
                        <th class="px-6 py-3 text-left font-bold w-1/3 max-w-[280px] text-sm">Sản phẩm</th>
                        <th class="px-3 py-3 text-center font-bold border-l border-slate-100 text-sm">Giá chốt</th>
                        <th class="px-3 py-3 text-center font-bold border-l border-slate-100 text-sm">Tồn đầu</th>
                        <th class="px-3 py-3 text-center font-bold border-l border-slate-100 text-sm">Đã bán</th>
                        <th class="px-3 py-3 text-center font-bold border-l border-slate-100 text-sm">Quà tặng</th>
                        <th class="px-3 py-3 text-center font-bold border-l border-slate-100 text-sm">Tồn hiện tại</th>
                        <th class="px-3 py-3 text-center font-bold border-l border-slate-100 text-sm">Doanh thu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($items as $item)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex gap-3">
                                <img src="{{ $item->photo }}" class="w-12 h-12 min-w-[48px] rounded-xl object-cover border border-slate-100">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="px-1.5 py-0.5 rounded bg-red-50 text-red-600 font-bold text-[10px] whitespace-nowrap">🔥 SALE</span>
                                        <span class="font-bold text-slate-800 truncate block text-sm" title="{{ $item->title }}">{{ $item->title }}</span>
                                    </div>
                                    <div class="text-sm text-slate-400">#{{ $item->product_id }}</div>
                                    
                                    {{-- Quà tặng --}}
                                    <div class="mt-2 ml-2 space-y-1">
                                        @forelse($item->gifts as $gift)
                                        <div class="flex items-center gap-2 bg-indigo-50/40 border border-indigo-100/50 rounded-lg px-2 py-1">
                                            <img src="{{ $gift->photo }}" class="w-5 h-5 rounded object-cover">
                                            <span class="text-sm font-medium text-indigo-700 truncate">🎁 {{ $gift->title }}</span>
                                            <span class="ml-auto text-sm font-black text-indigo-800">x{{ $gift->gift_qty }}</span>
                                        </div>
                                        @empty
                                        <div class="text-[11px] text-slate-300 italic">Không có quà</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="px-3 py-4 text-center font-bold text-indigo-700 border-l border-slate-50 text-sm">
                            {{ number_format($item->sale_price) }}đ
                        </td>
                        <td class="px-3 py-4 text-center font-semibold text-slate-700 border-l border-slate-50 text-sm">
                            {{ number_format($item->stock_start) }}
                        </td>
                        <td class="px-3 py-4 text-center border-l border-slate-50 text-sm">
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold">
                                {{ number_format($item->qty_sold) }}
                            </span>
                        </td>
                        <td class="px-3 py-4 text-center border-l border-slate-50 text-sm">
                            <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-600 font-bold">
                                {{ number_format($item->gift_qty_given) }}
                            </span>
                        </td>
                        <td class="px-3 py-4 text-center font-semibold text-slate-700 border-l border-slate-50 text-sm">
                            {{ number_format($item->stock_now) }}
                        </td>
                        <td class="px-3 py-4 text-center font-bold text-emerald-600 border-l border-slate-50 text-sm">
                            {{ number_format($item->revenue_sale) }}đ
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const boxClass =
        "flex items-center justify-center min-w-[40px] h-10 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 font-extrabold text-sm shadow-sm hover:bg-indigo-100 hover:-translate-y-0.5 transition-all";

    const sepClass =
        "text-slate-400 font-bold text-base";


    function pad(n){
        return String(n).padStart(2,"0");
    }


    function updateClock(){

        document
            .querySelectorAll(".countdown-clock")
            .forEach(function(el){

                
                const end =
                    parseInt(el.dataset.end) * 1000;

                const status =
                    el.dataset.status;

                let diff =
                    end - Date.now();

                if(status === 'inactive'){

                el.innerHTML =
                  '<span class="px-3 py-2 rounded-xl bg-slate-100 text-slate-500 font-bold text-sm">⏸ Đã dừng</span>';

                    return;
                }

                if(status === 'expired'){

                    el.innerHTML =
                        '<span class="px-3 py-2 rounded-xl bg-red-50 text-red-600 font-bold text-sm">⛔ Hết hạn</span>';

                    return;
                }
                                if(diff <= 0){

                    el.innerHTML =
                        '<span class="px-3 py-2 rounded-xl bg-red-50 text-red-600 font-bold text-sm">⛔ Đã kết thúc</span>';

                    return;
                }


                const days =
                    Math.floor(diff / 86400000);

                diff %= 86400000;


                const hours =
                    Math.floor(diff / 3600000);

                diff %= 3600000;


                const mins =
                    Math.floor(diff / 60000);

                diff %= 60000;


                const secs =
                    Math.floor(diff / 1000);


                el.innerHTML =

                    `<span class="${boxClass}">${pad(days)}</span>`+

                    `<span class="${sepClass}">:</span>`+

                    `<span class="${boxClass}">${pad(hours)}</span>`+

                    `<span class="${sepClass}">:</span>`+

                    `<span class="${boxClass}">${pad(mins)}</span>`+

                    `<span class="${sepClass}">:</span>`+

                    `<span class="${boxClass}">${pad(secs)}</span>`;

            });

    }


    updateClock();

    setInterval(updateClock,1000);

});
</script>
@endsection
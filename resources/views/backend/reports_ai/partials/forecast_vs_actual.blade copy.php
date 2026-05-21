<div class="glass-card p-8 h-full">
    <h3 class="font-bold text-slate-800 text-lg mb-6">
        📊 Hiệu quả đề xuất nhập hàng (AI)
    </h3>

    @php
        $max = collect($chartData)->flatMap(fn($i) => [
            $i['forecast'],
            $i['actual_total']
        ])->max() ?: 1;
    @endphp

    <div class="flex items-end justify-between h-80 gap-10">

        @foreach($chartData as $item)

            @php
                $start = \Carbon\Carbon::parse($item['week']);
                $end = $start->copy()->addDays(6);

                // 🎯 Fulfillment (hiển thị % cho dễ hiểu)
                $rate = $item['forecast'] > 0
                    ? round(($item['actual_match'] / $item['forecast']) * 100, 1)
                    : 0;

                // 🔥 Nhận xét tự động
                if ($item['actual_match'] > $item['forecast']) {
                    $comment = "⚠ Thiếu hàng (bán vượt dự kiến)";
                } elseif ($item['actual_match'] < $item['forecast']) {
                    $comment = "📦 Dư hàng (bán chưa hết)";
                } else {
                    $comment = "✔ Dự báo chính xác";
                }
            @endphp

            <div class="flex flex-col items-center gap-2 group relative">

                {{-- TOOLTIP (DỄ HIỂU) --}}
                <div class="absolute bottom-full mb-3 hidden group-hover:block 
                            bg-slate-900 text-white text-[11px] px-3 py-2 rounded-lg shadow-xl w-56 z-10">

                    <div>📊 AI dự kiến bán: {{ number_format($item['forecast']) }}</div>

                    <div class="text-emerald-400">
                        ✔ Đã bán từ hàng đề xuất: {{ number_format($item['actual_match']) }}
                    </div>

                    <div class="text-rose-400">
                        ⚠ Bán thêm ngoài đề xuất: {{ number_format($item['missed']) }}
                    </div>

                    <div class="border-t border-gray-600 my-1"></div>

                    <div>📦 Tổng bán thực tế: {{ number_format($item['actual_total']) }}</div>

                    <div class="mt-1 font-bold text-yellow-300">
                        👉 {{ $comment }}
                    </div>
                </div>

                {{-- 2 CỘT --}}
                <div class="flex items-end gap-3 h-64">

                    {{-- 🔵 AI DỰ KIẾN --}}
                    <div class="w-6 bg-indigo-500 rounded"
                        style="height: {{ ($item['forecast'] / $max) * 200 }}px">
                    </div>

                    {{-- 🟩🟥 THỰC TẾ (CHỒNG) --}}
                    <div class="flex flex-col justify-end w-6 h-full">

                        {{-- 🟩 BÁN TỪ HÀNG AI --}}
                        <div class="bg-emerald-500"
                            style="height: {{ ($item['actual_match'] / $max) * 200 }}px">
                        </div>

                        {{-- 🟥 BÁN NGOÀI --}}
                        <div class="bg-rose-400 rounded-t"
                            style="height: {{ ($item['missed'] / $max) * 200 }}px">
                        </div>

                    </div>

                </div>

                {{-- LABEL --}}
                <div class="text-[11px] text-gray-500 text-center mt-2">
                    {{ $start->format('d/m') }} - {{ $end->format('d/m') }}
                </div>

                {{-- % + NHẬN XÉT NHANH --}}
                <div class="text-[11px] font-bold text-indigo-600">
                    {{ $rate }}%
                </div>

                <div class="text-[10px] text-gray-400 text-center">
                    {{ $item['missed'] > 0 ? '⚠ Có bán ngoài dự báo' : '✔ Ổn định' }}
                </div>

            </div>

        @endforeach

    </div>

    {{-- LEGEND (ĐỔI NGÔN NGỮ) --}}
    <div class="flex justify-center gap-6 mt-6 text-xs">
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 bg-indigo-500 rounded"></span> AI dự kiến bán
        </div>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 bg-emerald-500 rounded"></span> Đã bán từ hàng đề xuất
        </div>
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 bg-rose-400 rounded"></span> Bán ngoài đề xuất
        </div>
    </div>
</div>
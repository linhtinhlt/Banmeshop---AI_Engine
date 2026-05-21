<div class="bg-white border border-slate-100 rounded-3xl p-8 h-full shadow-sm overflow-visible relative z-[100]">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <h3 class="font-bold text-slate-800 text-lg flex items-center gap-2 whitespace-nowrap">
            📊 Hiệu quả đề xuất nhập hàng (AI)
        </h3>
        
        <div class="flex flex-wrap items-center gap-2 md:gap-3">
            {{-- BADGE CHÚ THÍCH NHÓM HÀNG --}}
            <span class="text-[11px] font-medium text-amber-700 bg-amber-50 px-2.5 py-1 rounded-md border border-amber-200/60 flex items-center gap-1">
                ⚠ Chỉ phân tích 7 nhóm hàng (trừ BZ, CZ)
            </span>
            
            {{-- BADGE SỐ LƯỢNG MẶT HÀNG --}}
            <span class="text-xs font-semibold text-slate-600 bg-slate-50 px-3 py-1 rounded-md border border-slate-200 flex items-center gap-1.5 shadow-sm">
                📦 <span class="text-indigo-600 font-bold text-[13px]">{{ $analyzedItemsCount}}</span> / {{ $totalItemsCount}} mặt hàng
            </span>
        </div>
    </div>

    @php
        $max = collect($chartData)->flatMap(fn($i) => [
            $i['forecast'],
            $i['actual_total'],
            $i['outside_ai_sales']
        ])->max() ?: 1;
    @endphp

    <div class="flex items-end justify-between h-80 gap-6 px-2 relative overflow-visible z-50">

        @foreach($chartData as $item)

            @php
                $start = \Carbon\Carbon::parse($item['week']);
                $end = $start->copy()->addDays(6);

                $rate = $item['forecast'] > 0
                    ? round(($item['actual_match'] / $item['forecast']) * 100, 1)
                    : 0;

                if ($item['actual_match'] > $item['forecast']) {
                    $comment = "⚠ Thiếu hàng (bán vượt dự kiến)";
                } elseif ($item['actual_match'] < $item['forecast']) {
                    $comment = "📦 Dư hàng (bán chưa hết)";
                } else {
                    $comment = "✔ Dự báo chính xác";
                }
            @endphp

            <div class="flex-1 flex flex-col items-center group relative z-50 group-hover:z-[9999] overflow-visible">
                
                {{-- TOOLTIP (ĐÃ FORMAT CLASS & THÊM MÀU SẮC LÀM NỔI BẬT) --}}
                <div class="absolute bottom-full mb-3 left-1/2 -translate-x-1/2 hidden group-hover:block z-[999999]">
                    <div class="bg-slate-900/95 backdrop-blur-md text-white text-[11px] p-4 rounded-2xl shadow-2xl w-[650px] ring-1 ring-white/10">

                        {{-- TITLE --}}
                        <div class="text-cyan-300 font-bold text-sm mb-3">
                            📊 Phân tích hiệu quả đề xuất
                        </div>

                        {{-- =========================== --}}
                        {{-- AI RESULT --}}
                        {{-- =========================== --}}
                        <div class="bg-slate-800/40 rounded-xl p-3 border border-slate-700/50">

                            <div class="text-cyan-300 font-bold mb-3">
                                🤖 Dự báo / Đề xuất
                            </div>

                            {{-- qty --}}
                            <div class="flex justify-between mb-1.5">
                                <span class="text-slate-400">Số lượng dự báo / đề xuất</span>
                                <span class="font-semibold text-blue-300">
                                    {{ number_format($item['forecast']) }} / {{ number_format($item['suggest_total']) }}
                                </span>
                            </div>

                            {{-- sold --}}
                            <div class="flex justify-between mb-1.5">
                                <span class="text-slate-400">Bán được dự báo / đề xuất</span>
                                <span class="font-semibold text-emerald-400">
                                    {{ number_format($item['actual_match']) }} / {{ number_format($item['suggest_match']) }}
                                </span>
                            </div>

                            {{-- stockout --}}
                            <div class="flex justify-between mb-1.5">
                                <span class="text-slate-400">Thiếu dự báo / đề xuất</span>
                                <span class="font-semibold text-red-400">
                                    {{ number_format($item['oversold']) }} / {{ number_format($item['suggest_stockout']) }}
                                </span>
                            </div>

                            {{-- service --}}
                            <div class="flex justify-between mb-1.5">
                                <span class="text-slate-400">Service dự báo / đề xuất</span>
                                <span class="font-semibold text-cyan-300">
                                    {{ $item['service_rate'] }}% / {{ $item['suggest_service_rate'] }}%
                                </span>
                            </div>

                            <div class="border-t border-slate-700 my-2"></div>

                            {{-- revenue --}}
                            <div class="flex justify-between mb-1.5">
                                <span class="text-yellow-300">💰 Revenue forecast / suggest</span>
                                <span class="font-semibold text-yellow-300">
                                    {{ number_format($item['forecast_revenue']) }} / {{ number_format($item['suggest_revenue']) }}
                                </span>
                            </div>

                            {{-- profit --}}
                            <div class="flex justify-between mb-1.5">
                                <span class="text-green-400">💸 Profit forecast / suggest</span>
                                <span class="font-semibold text-green-400">
                                    {{ number_format($item['forecast_profit']) }} / {{ number_format($item['suggest_profit']) }}
                                </span>
                            </div>

                            {{-- rate (Hiệu quả - Nổi bật) --}}
                            <div class="flex justify-between mt-3 pt-3 border-t border-slate-600 border-dashed">
                                <span class="text-pink-400 font-bold text-xs">🎯 Hiệu quả forecast / suggest</span>
                                <span class="font-bold text-amber-300 text-xs">
                                    {{ $item['forecast_revenue_rate'] }}% / {{ $item['forecast_profit_rate'] }}%
                                    <span class="text-slate-500 font-normal mx-1">|</span>
                                    <span class="text-fuchsia-300">{{ $item['suggest_revenue_rate'] }}% / {{ $item['suggest_profit_rate'] }}%</span>
                                </span>
                            </div>

                            <div class="text-[10px] text-slate-400 text-right mt-1">
                                doanh thu / lợi nhuận
                            </div>

                        </div>

                        {{-- =========================== --}}
                        {{-- ACTUAL --}}
                        {{-- =========================== --}}
                        <div class="border-t border-slate-700 mt-4 pt-3">

                            <div class="text-orange-300 font-bold mb-2">
                                💰 Kết quả thực tế
                            </div>

                            <div class="font-bold text-center text-[13px]">
                                <span class="text-blue-300">{{ number_format($item['actual_total']) }}</span>
                                <span class="text-slate-500 mx-1">/</span>
                                <span class="text-yellow-400">{{ number_format($item['actual_revenue']) }}</span>
                                <span class="text-slate-500 mx-1">/</span>
                                <span class="text-green-400">{{ number_format($item['actual_profit']) }}</span>
                            </div>

                            <div class="text-[10px] text-slate-400 text-center mt-1.5">
                                số lượng / doanh thu / lợi nhuận
                            </div>

                        </div>

                    </div>

                    {{-- mũi tên --}}
                    <div class="w-2 h-2 bg-slate-900/95 rotate-45 mx-auto -mt-1"></div>

                </div>

                {{-- 2 CỘT (THIẾT KẾ MẢNH & HIỆN ĐẠI) --}}
                <div class="flex items-end gap-3 h-56 w-full justify-center">

                    {{-- 🔮 AI DỰ KIẾN --}}
                    <div class="w-10 bg-violet-600/90 rounded-md transition-all duration-300 group-hover:ring-4 group-hover:ring-violet-300/30" style="height: {{ ($item['forecast'] / $max) * 100 }}%">
                    </div>

                    {{-- 📊 THỰC TẾ (CHỒNG) --}}
                    <div class="flex flex-col justify-end w-10 h-full overflow-hidden">

                        {{-- ⚫ BÁN NGOÀI AI --}}
                        <div class="bg-zinc-400/80 w-full rounded-t-md" style="height: {{ ($item['outside_ai_sales'] / $max) * 100 }}%">
                        </div>

                        {{-- 🔷 BÁN VƯỢT --}}
                        <div class="bg-sky-400/80 w-full" style="height: {{ ($item['oversold'] / $max) * 100 }}%">
                        </div>

                        {{-- 🟣 BÁN ĐÚNG --}}
                        <div class="bg-indigo-500/100 w-full rounded-b-md" style="height: {{ ($item['actual_match'] / $max) * 100 }}%">
                        </div>

                    </div>

                </div>

                {{-- LABEL --}}
                <div class="text-[10px] font-medium text-slate-400 mt-4 tracking-tight">
                    {{ $start->format('d/m') }} - {{ $end->format('d/m') }}
                </div>

                {{-- % + NHẬN XÉT NHANH --}}
                <div class="text-[12px] font-bold text-indigo-600 mt-1">
                    {{ $item['suggest_profit_rate'] }}%
                </div>

                <div class="text-[10px] text-slate-400 text-center leading-tight h-4">
                    💰 AI giữ được lợi nhuận
                </div>

            </div>

        @endforeach

    </div>

    {{-- LEGEND (GIỮ NGUYÊN CHỮ) --}}
    <div class="flex flex-wrap justify-center gap-x-8 gap-y-2 mt-10 pt-6 border-t border-zinc-200/60 text-[11px] font-medium text-zinc-500">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 bg-violet-600 rounded-full"></span> 
            AI dự kiến bán
        </div>

        <div class="flex items-center gap-2">
            <span class="w-2 h-2 bg-indigo-500 rounded-full"></span> 
            Bán đúng dự báo
        </div>

        <div class="flex items-center gap-2">
            <span class="w-2 h-2 bg-sky-400 rounded-full"></span> 
            Bán vượt dự báo (thiếu hàng)
        </div>

        <div class="flex items-center gap-2">
            <span class="w-2 h-2 bg-zinc-400 rounded-full"></span> 
            Bán ngoài AI (không dự báo)
        </div>
    </div>
</div>
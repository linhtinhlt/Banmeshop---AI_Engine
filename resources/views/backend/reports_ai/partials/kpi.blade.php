<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    {{-- Card 1: Tồn lâu cần xả --}}
    <div class="bg-white p-6 border-l-4 border-rose-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
        <div class="flex flex-col items-center justify-center text-center">
            <div class="text-2xl font-extrabold text-red-700 mb-2">
                {{ number_format($longStockCount) }}
            </div>
            <div class="flex items-center gap-2 text-slate-500 font-medium text-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                Tồn lâu cần xả
            </div>
        </div>
    </div>

    {{-- Card 2: Sản phẩm cần nhập --}}
    <div class="bg-white p-6 border-l-4 border-emerald-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
        <div class="flex flex-col items-center justify-center text-center">
            <div class="text-2xl font-extrabold text-green-700 mb-2">
                {{ number_format($suggestCount) }}
            </div>
            <div class="flex items-center gap-2 text-slate-500 font-medium text-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Phát hiện hàng cần nhập thêm
            </div>
        </div>
    </div>

    {{-- Card 3: Forecast tuần --}}
    <div class="bg-white p-6 border-l-4 border-amber-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
        <div class="flex flex-col items-center justify-center text-center">
            <div class="text-2xl font-extrabold text-amber-600 mb-2">
                {{ number_format($forecastTotal) }}
            </div>
            <div class="flex items-center gap-2 text-slate-500 font-medium text-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                Dự báo số lượng sản phẩm bán được
            </div>
        </div>
    </div>
</div>
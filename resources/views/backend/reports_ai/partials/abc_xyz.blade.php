<div class="bg-white p-8 rounded-[2rem] shadow-xl border border-slate-100 h-full">
    {{-- Header --}}
    <div class="mb-10">
        <h3 class="font-extrabold text-slate-800 text-xl flex items-center gap-3">
            <span class="w-2 h-6 bg-black rounded-full shadow-lg shadow-black/30"></span>
            Phân tích Nhóm Hàng
        </h3>
        <p class="text-sm text-slate-400 ml-5">Tối ưu lợi nhuận & Dòng vòng quay tồn kho</p>
    </div>

    {{-- Ma trận Heatmap --}}
    <div class="relative px-2">
        {{-- Header cột: Tốc độ bán --}}
        <div class="grid grid-cols-10 mb-6">
            <div class="col-span-1"></div>
            <div class="col-span-3 text-center text-sm font-black text-slate-800">Nhanh</div>
            <div class="col-span-3 text-center text-sm font-black text-slate-800">Ổn định</div>
            <div class="col-span-3 text-center text-sm font-black text-slate-800">Chậm</div>
        </div>

            <div class="grid grid-cols-10 gap-2 mb-5 items-center">
                <div class="col-span-1 text-sm font-black text-slate-500 uppercase text-center">A</div>

                @foreach(['AX', 'AY', 'AZ'] as $code)
                    <a href="{{ route('ai.group.detail', $code) }}" class="col-span-3">
                        <div class="
                            bg-emerald-50 border-2 border-emerald-200 rounded-xl py-6 text-center 
                            shadow-sm shadow-emerald-100 
                            transition-all duration-200 
                            hover:scale-105 hover:shadow-emerald-200 hover:border-emerald-400
                            cursor-pointer
                        ">
                            <div class="text-xl font-black text-emerald-600">
                                {{ number_format($abcxyzFull[$code] ?? 0) }}
                            </div>

                            <div class="text-xs text-gray-400 mt-1">
                                sản phẩm
                            </div>

                            {{-- label nhỏ --}}
                            <div class="text-[11px] mt-1 font-semibold text-emerald-500">
                                {{ $code }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>


            <div class="grid grid-cols-10 gap-2 mb-5 items-center">
                <div class="col-span-1 text-sm font-black text-slate-500 uppercase text-center">B</div>

                @foreach(['BX', 'BY', 'BZ'] as $code)
                    <a href="{{ route('ai.group.detail', $code) }}" class="col-span-3">
                        <div class="
                            bg-amber-50 border-2 border-amber-200 rounded-xl py-6 text-center 
                            shadow-sm shadow-amber-100 
                            transition-all duration-200 
                            hover:scale-105 hover:shadow-amber-200 hover:border-amber-400
                            cursor-pointer
                        ">
                            <div class="text-xl font-black text-amber-600">
                                {{ number_format($abcxyzFull[$code] ?? 0) }}
                            </div>

                            <div class="text-xs text-gray-400 mt-1">
                                sản phẩm
                            </div>

                            <div class="text-[11px] mt-1 font-semibold text-amber-500">
                                {{ $code }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>


            <div class="grid grid-cols-10 gap-2 items-center">
                <div class="col-span-1 text-sm font-black text-slate-500 uppercase text-center">C</div>

                @foreach(['CX', 'CY', 'CZ'] as $code)
                    <a href="{{ route('ai.group.detail', $code) }}" class="col-span-3">
                        <div class="
                            bg-rose-50 border-2 border-rose-200 rounded-xl py-6 text-center 
                            shadow-sm shadow-rose-100 
                            transition-all duration-200 
                            hover:scale-105 hover:shadow-rose-200 hover:border-rose-400
                            cursor-pointer
                        ">
                            <div class="text-xl font-black text-rose-600">
                                {{ number_format($abcxyzFull[$code] ?? 0) }}
                            </div>

                            <div class="text-xs text-gray-400 mt-1">
                                sản phẩm
                            </div>

                            <div class="text-[11px] mt-1 font-semibold text-rose-500">
                                {{ $code }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
    </div>

    {{-- Chú thích --}}
    <div class="mt-5 space-y-4 pt-6 border-t-2 border-dashed border-slate-100">
        <div class="flex items-center justify-between p-3 bg-emerald-50/30 rounded-2xl">
            <div class="flex items-center gap-3">
                <div class="w-4 h-4 rounded-full bg-emerald-500 shadow-lg shadow-emerald-200"></div>
                <span class="text-sm font-black text-slate-700">Nhóm A</span>
            </div>
            <span class="text-xs font-bold text-emerald-700">Đóng góp 80% lợi nhuận</span>
        </div>
        <div class="flex items-center justify-between p-3 bg-amber-50/30 rounded-2xl">
            <div class="flex items-center gap-3">
                <div class="w-4 h-4 rounded-full bg-amber-500 shadow-lg shadow-amber-200"></div>
                <span class="text-sm font-black text-slate-700">Nhóm B</span>
            </div>
            <span class="text-xs font-bold text-amber-700">Đóng góp 15% lợi nhuận</span>
        </div>
        <div class="flex items-center justify-between p-3 bg-rose-50/30 rounded-2xl">
            <div class="flex items-center gap-3">
                <div class="w-4 h-4 rounded-full bg-rose-500 shadow-lg shadow-rose-200"></div>
                <span class="text-sm font-black text-slate-700">Nhóm C</span>
            </div>
            <span class="text-xs font-bold text-rose-700">Đóng góp 5% lợi nhuận</span>
        </div>
    </div>
</div>
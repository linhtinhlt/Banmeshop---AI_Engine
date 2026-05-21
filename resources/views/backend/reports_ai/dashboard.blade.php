@extends('backend.layouts.master')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>
<style>
    body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
    .glass-card { 
        background: rgba(255, 255, 255, 0.9); 
        backdrop-filter: blur(10px); 
        border: 1px solid rgba(255, 255, 255, 0.2);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        border-radius: 1.5rem;
    }
   
</style>

<div class="content">
    {{-- Header --}}
    <div class="mt-5 flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                <span class="text-slate-800">BÁO CÁO PHÂN TÍCH DỮ LIỆU TỒN KHO</span>
            </h2>
            <p class="text-slate-500 mt-1">Dự báo thông minh & Phân tích tồn kho tối ưu.</p>
        </div>

        <div class="flex items-center gap-3">
            <span class="text-sm font-medium text-slate-600">Chọn tuần:</span>
            <form method="GET">
                <select name="week" onchange="this.form.submit()"
                    class="px-4 py-2.5 rounded-xl border-none shadow-sm bg-white focus:ring-2 focus:ring-indigo-500 text-slate-700 font-semibold cursor-pointer">
                    @foreach($weeks as $w)
                        <option value="{{ $w }}" {{ $selectedWeek == $w ? 'selected' : '' }}>
                           
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- Tầng KPI --}}
    @include('backend.reports_ai.partials.kpi')

    {{-- Tầng Biểu đồ & ABC/XYZ --}}
    <div class="grid grid-cols-12 gap-8 mt-10 relative z-[100]"> 
        <div class="col-span-12 lg:col-span-8">
            @include('backend.reports_ai.partials.forecast_vs_actual')
        </div>
        <div class="col-span-12 lg:col-span-4">
            @include('backend.reports_ai.partials.abc_xyz')
        </div>
    </div>

    {{-- Tầng Chi tiết & Cảnh báo --}}
    <div class="grid grid-cols-12 gap-8 mt-10 relative z-0">
        <div class="col-span-12">
            @include('backend.reports_ai.partials.alerts')
        </div>
    </div>
</div>
@endsection
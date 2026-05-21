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

    .row-hover:hover {
        background: #f1f5f9;
        cursor: pointer;
    }
</style>

<div class="content">

    {{-- HEADER --}}
    <div class="mt-5 mb-8">
        <h2 class="text-2xl font-extrabold text-slate-800">
            Nhóm {{ $group }}
        </h2>
        <p class="text-slate-500 mt-1">
            Danh sách sản phẩm & phân tích AI
        </p>
    </div>

    {{-- ACTION --}}
    <div class="glass-card p-4 mb-6">
        <div class="text-sm text-slate-400">Gợi ý hệ thống</div>
        <div class="text-red-500 font-semibold mt-1">
            {{ $action }}
        </div>
    </div>

    {{-- TABLE --}}
    <div class="glass-card p-4">

        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 border-b">
                    <th class="py-3 w-12">#</th>
                    <th>Sản phẩm</th>
                    <th class="text-center">Tồn kho</th>
                    <th class="text-center w-32">Hành động</th>
                </tr>
            </thead>

            <tbody>

                @forelse($products as $index => $p)

                {{-- ROW --}}
                <tr class="border-b row-hover"
                    onclick="toggleChart({{ $p->id }})">

                    <td class="py-3 text-slate-400">
                        {{ $index + 1 }}
                    </td>

                    <td class="font-medium text-slate-700">
                        {{ $p->title }}
                    </td>

                    <td class="text-center text-slate-500">
                        {{ number_format($p->stock) }}
                    </td>

                    <td class="text-center text-indigo-500 text-xs">
                        Xem biểu đồ
                    </td>
                </tr>

                {{-- CHART --}}
                <tr id="chart_row_{{ $p->id }}" class="hidden">
                    <td colspan="4" class="p-4 bg-slate-50">
                        <div style="height:200px">
                            <canvas id="chart_{{ $p->id }}"></canvas>
                        </div>
                    </td>
                </tr>

                @empty

                <tr>
                    <td colspan="4" class="text-center py-6 text-slate-400">
                        Không có sản phẩm trong nhóm {{ $group }}
                    </td>
                </tr>

                @endforelse

            </tbody>
        </table>

    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

let chartInstances = {};

function toggleChart(productId){

    let row = document.getElementById('chart_row_' + productId);

    if(!row){
        console.error('Không có row');
        return;
    }

    // toggle mở / đóng
    if(!row.classList.contains('hidden')){
        row.classList.add('hidden');
        return;
    }

    row.classList.remove('hidden');

    // đã vẽ rồi thì không vẽ lại
    if(chartInstances[productId]) return;

    fetch(`/admin/ai/product-chart/${productId}`)
    .then(res => res.json())
    .then(data => {

        console.log('DATA:', data);

        if(!data || !data.labels || data.labels.length === 0){
            alert('Không có dữ liệu để vẽ biểu đồ');
            return;
        }

        let canvas = document.getElementById('chart_' + productId);

        if(!canvas){
            console.error('Không tìm thấy canvas');
            return;
        }

        let ctx = canvas.getContext('2d');

        chartInstances[productId] = new Chart(ctx, {
            type: 'line',

            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'AI dự báo',
                        data: data.forecast,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59,130,246,0.1)',
                        tension: 0.4,
                        pointRadius: 4,
                        fill: true
                    },
                    {
                        label: 'Thực tế',
                        data: data.actual,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239,68,68,0.1)',
                        tension: 0.4,
                        pointRadius: 4,
                        fill: true
                    }
                ]
            },

            options: {
                responsive: true,
                plugins: {
                    legend: { display: true }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            },

            // 🔥 CUSTOM VẼ SỐ (CHUẨN NHƯ BÊN KIA)
            plugins: [{
                id: 'valueLabel',

                afterDatasetsDraw(chart) {
                    const { ctx } = chart;

                    chart.data.datasets.forEach((dataset, i) => {
                        const meta = chart.getDatasetMeta(i);

                        meta.data.forEach((point, index) => {

                            const value = dataset.data[index];

                            // bỏ số 0 cho đỡ rối
                            if(value > 0){

                                ctx.save();

                                ctx.fillStyle = i === 0 
                                    ? '#3b82f6'   // AI
                                    : '#ef4444';  // thực tế

                                ctx.font = '10px sans-serif';
                                ctx.textAlign = 'center';

                                ctx.fillText(
                                    value,
                                    point.x,
                                    point.y - 8
                                );

                                ctx.restore();
                            }
                        });
                    });
                }
            }]
        });

    })
    .catch(err => {
        console.error('Fetch lỗi:', err);
    });
}

</script>
@endsection
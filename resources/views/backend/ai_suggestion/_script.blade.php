<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
/* =========================================================================
   PHẦN 1: CẤU HÌNH & BIẾN TOÀN CỤC
   ========================================================================= */
let extraProducts = [];

$.ajaxSetup({
    headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
});

const supplierOptionsHtml = `
    @foreach($suppliers as $sup)
        <option value="{{ $sup->id }}">{{ $sup->full_name }}</option>
    @endforeach
`;

/* =========================================================================
   PHẦN 2: HÀM VẼ BIỂU ĐỒ (CHART.JS)
   ========================================================================= */
function initHoverChart(canvas, dataId) {
    if (canvas.chartInstance) return;

    let data = window.chartData[dataId];
    if (!data) return;

    canvas.chartInstance = new Chart(canvas, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets:[

                {
                    label:'Thực tế',
                    data:data.actual,

                    borderColor:'#dc2626',
                    backgroundColor:'#dc2626',

                    borderWidth:2,
                    tension:0.4
                },

                {
                    label:'Dự báo AI',
                    data:data.forecast,

                    borderColor:'#2563eb',
                    backgroundColor:'#2563eb',

                    borderWidth:2,
                    tension:0.4
                }

            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display:true, position:'top', labels:{ boxWidth:12, usePointStyle:true    }},
                tooltip: {
                    enabled: true,
                    callbacks: { llabel: (ctx) => {return ctx.dataset.label + ": " + ctx.raw;} }
                }
            },
            scales: {
                x: { display: true },
                y: {
                    display: false,
                    beginAtZero: true,
                    suggestedMax: Math.max(...data.actual,...data.forecast) * 1.3 || 10
                }
            }
        },
        plugins: [{
            id: 'valueLabel',
            afterDatasetsDraw(chart) {

                const { ctx } = chart;

                chart.data.datasets.forEach((dataset, i) => {

                    const meta =
                        chart.getDatasetMeta(i);

                    meta.data.forEach((point, index) => {

                        const value =
                            dataset.data[index];

            
                         let offset = -12;


                        ctx.fillStyle =
                            i == 0
                            ?
                            '#dc2626'
                            :
                            '#2563eb';


                        ctx.font =
                            'bold 10px sans-serif';

                        ctx.textAlign =
                            'center';


                        ctx.fillText(

                            value,

                            point.x,

                            Math.max(
                                point.y + offset,
                                15
                                )

                        );

                    });

                });

            }
        }]
    });
}

/* =========================================================================
   PHẦN 3: RENDER SẢN PHẨM THÊM TAY
   ========================================================================= */
function renderExtraProducts(){
    let html = '';

    extraProducts.forEach((p, index) => {
        let extraDataId = "extra-" + index;

        // ===== ABC XYZ =====
        let abc = (p.abc || '').toUpperCase();
        let xyz = (p.xyz || '').toUpperCase();

        let abcLabel = {
            A: 'Nhóm lợi nhuận cao',
            B: 'Nhóm lợi nhuận trung bình',
            C: 'Nhóm lợi nhuận thấp'
        };

        let xyzLabel = {
            X: 'Bán nhanh',
            Y: 'Bán ổn định',
            Z: 'Bán chậm'
        };

        let abcColor = {
            A: '#dc2626',
            B: '#3b82f6',
            C: '#16a34a'
        };

        let xyzColor = {
            X: '#16a34a',
            Y: '#3b82f6',
            Z: '#ef4444'
        };

        let icon = xyz === 'X' ? '🔥' : (xyz === 'Y' ? '⚖️' : '🐢');

        let groupHtml = '';

        if (abc && xyz) {
            groupHtml = `
                <span style="display:inline-flex; align-items:center; gap:6px; padding:4px 8px; font-size:12px; font-weight:600;">
                    ${icon}
                    <span style="color:${abcColor[abc] || '#64748b'}">${abcLabel[abc] || ''}</span>
                    <span style="color:#94a3b8;">•</span>
                    <span style="color:${xyzColor[xyz] || '#64748b'}">${xyzLabel[xyz] || ''}</span>
                </span>
            `;
        }

        html += `
            <tr class="intro-x item-row bg-blue-50 transition duration-200" data-id="0" data-product="${p.id}">
                
                <td style="width: 50px;">
                    <input type="checkbox" class="check-item form-check-input" checked>
                </td>

                <td style="width:500px; min-width:500px;">
                    <div class="flex items-center">
                        <img src="{{ asset('backend/assets/images/default-image.jpg') }}" class="w-10 h-10 rounded-lg mr-3">

                        <div>
                            <div class="product-name font-medium text-blue-600">
                                ${p.name}
                            </div>

                            <div class="text-xs text-slate-400 flex items-center gap-2 mt-0.5">

                                <span>${p.code || ''}</span>

                                ${groupHtml || '<span>Sản phẩm thêm thủ công</span>'}

                            </div>
                        </div>
                    </div>
                </td>

                <td class="text-center" style="width:100px;">
                    <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                    
                        <span style="color: black; padding:2px 10px; border-radius:20px; font-size:15px; background:#f9fafb;">
                            ${p.stock ?? 0}
                        </span>
                    </div>
                </td>

                <td class="text-center font-bold col-forecast" style="width:140px;">
                    <div class="relative group flex justify-center items-center gap-1">
                        <span class="forecast-badge text-red-600 mx-1"> ${p.forecast ?? 0}</span>

                        <svg class="w-5 h-5 text-gray-400 inline" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M5 12H19"/>
                        </svg>

                        <div class="trend-tooltip">
                            <canvas id="chart-${extraDataId}" height="120"></canvas>
                            <div class="text-[10px] text-center mt-1 text-slate-500">
                                12 tuần gần nhất
                            </div>
                        </div>
                    </div>
                </td>

                <td class="text-center font-bold" style="color:#033d9a; width:160px;">0</td>

                <td class="text-right text-rose-500 font-semibold">
                    ${Number(p.price || 0).toLocaleString('vi-VN')}
                </td>

                <td style="width:200px;">
                    <select class="form-select sup-select w-full max-w-full bg-white/80">
                        <option value="">-- NCC --</option>
                        ${supplierOptionsHtml}
                    </select>
                </td>

                <td style="width:200px;">
                    <div class="flex items-center justify-center gap-2">
                        <input type="number"
                               class="form-control text-center final-qty bg-white/80"
                               value="${p.qty}"
                               min="0"
                               onchange="extraProducts[${index}].qty = this.value">

                        <button class="text-red-500 font-bold ml-2"
                                onclick="removeExtra(${index})"
                                title="Xóa">❌</button>
                    </div>
                </td>

            </tr>
        `;
    });

    $('#extra-products').html(html);

    // ===== GẮN DATA CHO CHART =====
    extraProducts.forEach((p, index) => {

        let extraDataId = "extra-" + index;

        window.chartData = window.chartData || {};

        window.chartData[extraDataId] = {

            labels:
                p.chartLabels
                ||
                ['T1','T2','T3','T4','T5','T6',
                'T7','T8','T9','T10','T11','T12'],

            // bán thật từ backend
            actual:
                p.chartData
                ||
                [0,0,0,0,0,0,0,0,0,0,0,0],

            // sản phẩm thêm tay chưa có forecast
            forecast:
                p.forecastData
                ||
                [0,0,0,0,0,0,0,0,0,0,0,0]

        };

        let canvas = document.getElementById(`chart-${extraDataId}`);

        if(canvas){
            let parent = canvas.closest('.group');

            parent.addEventListener('mouseenter', () => {
                initHoverChart(canvas, extraDataId);
            });
        }
    });
}



function removeExtra(index){
    extraProducts.splice(index, 1);
    renderExtraProducts();
}

/* =========================================================================
   PHẦN 4: SỰ KIỆN GIAO DIỆN CHÍNH
   ========================================================================= */
$(document).ready(function() {

    // Khởi tạo biểu đồ AI
    document.querySelectorAll(".trend-tooltip canvas").forEach(canvas => {
        let parent = canvas.closest('.group');
        parent.addEventListener('mouseenter', () => {
            let id = canvas.id.replace('chart-', '');
            initHoverChart(canvas, id);
        });
    });

    // Tìm kiếm sản phẩm
    $('#product_search').on('keyup', function(){
        let keyword = $(this).val();
        if(keyword.length < 2){
            $('#search-result').hide();
            return;
        }

        $.ajax({
            url: "{{ route('product.jsearchwi') }}",
            data: { data: keyword, warehouse_id: 1 },
            success:function(res){

                let html = '';



                if(
                    res.msg &&
                    res.msg.length > 0
                ){

                    res.msg.forEach(function(p){


                        let photo =

                            p.photo

                            ?

                            p.photo

                            :

                            "{{ asset('backend/assets/images/default-image.jpg') }}";



                        let stock =

                            p.quantity ?? 0;



                        let price =

                            p.price ?? 0;



                        let unit =

                            p.unit ?? '';




                        html += `

                            <div

                                class="

                                    search-item

                                    flex

                                    items-center

                                    gap-3

                                    px-4

                                    py-3

                                    border-b

                                    border-slate-100

                                    hover:bg-blue-50

                                    cursor-pointer

                                    transition

                                "


                                data-id="${p.id}"


                                data-name="${p.title}">



                                <img

                                    src="${photo}"

                                    class="

                                        w-12

                                        h-12

                                        rounded-full

                                        object-cover

                                        border

                                        border-slate-200

                                        shadow-sm

                                    ">




                                <div class="flex-1 min-w-0">



                                    <div

                                        class="

                                            text-sm

                                            font-semibold

                                            text-slate-800

                                            truncate

                                        ">

                                        ${p.title}

                                    </div>




                                    <div

                                        class="

                                            flex

                                            gap-4

                                            mt-1

                                            text-xs

                                            text-slate-500

                                        ">



                                        <span>

                                            Tồn:

                                            <b>

                                                ${stock}

                                            </b>

                                            ${unit}

                                        </span>




                                        <span>

                                            Giá nhập:

                                            <b>

                                                ${Number(price)

                                                    .toLocaleString(
                                                        'vi-VN'
                                                    )}

                                            </b>

                                        </span>



                                    </div>


                                </div>


                            </div>

                        `;

                    });

                }
                else{

                    html = `

                        <div

                            class="

                                px-4

                                py-3

                                text-sm

                                text-slate-500

                            ">

                            Không tìm thấy

                        </div>

                    `;

                }



                $('#search-result')

                    .html(html)

                    .removeClass('hidden')

                    .show();

            }
        });
    });

    // 🔥 GỌI AJAX LẤY DATA BIỂU ĐỒ KHI THÊM SẢN PHẨM TAY 🔥
    $(document).on('click', '.search-item', function(){
        let id = $(this).data('id');
        let name = $(this).data('name');

        if(extraProducts.find(p => p.id == id)){
            alert('Sản phẩm đã có trong danh sách!');
            return;
        }

        // Tạm ẩn khung search
        $('#search-result').hide();
        $('#product_search').val('Đang tải dữ liệu...');

        // Xin Backend mảng 12 tuần của sản phẩm này
        $.ajax({
            url: "{{ route('aisuggestion.get_chart') }}", // Gọi vào route mới tạo
            type: "GET",
            data: {
                product_id: id,
                latest_week: "{{ $latestWeek }}"
            },
            success: function(res) {
                // Nhét dữ liệu thật vào mảng
                extraProducts.push({ 
                    id: id, 
                    name: name, 
                    code: res.code,
                    stock:res.stock,
                    forecast: res.forecast,
                    forecastData: res.forecastData,
                    qty: 1,
                    chartLabels: res.labels,
                    chartData: res.data,
                    abc: res.abc,
                    xyz: res.xyz,
                    price: res.price_in
                    
                });
                
                renderExtraProducts(); // Vẽ ra bảng
                $('#product_search').val(''); // Xóa text
            },
            error: function() {
                alert("Lỗi tải biểu đồ, sử dụng mảng trắng mặc định.");
                extraProducts.push({ id: id, name: name, qty: 1 });
                renderExtraProducts();
                $('#product_search').val('');
            }
        });
    });

    // Xử lý Checkbox & Đếm số lượng
    function updateSelectedCount() {
        $('#selected-count').text($('.check-item:checked').length);
    }

    $('#check-all').change(function () {
        const checked = $(this).prop('checked');
        $('#forecast-table tr:visible .check-item').prop('checked', checked);
        $('#signal-table tr:visible .check-item').prop('checked', checked);
        updateSelectedCount();
    });

    $(document).on('change', '.check-item', function() {
        let row = $(this).closest('tr');
        if ($(this).is(':checked')) {
            row.css('background', '#dcfce7');
        } else {
            row.css('background', '');
        }
        updateSelectedCount();
    });

    $('tr.item-row').click(function(e) {
        if ($(e.target).is('input, select, button')) return;
        let checkbox = $(this).find('.check-item');
        checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
    });

    // ==========================================
    // NÚT XEM TRƯỚC (PREVIEW)
    // ==========================================
    $('#btn-preview').click(function() {
        let totalCost = 0; 
        let suppliers = {};
        let data = [];
        let hasError = false;

        $('.check-item:checked').each(function() {
            let row = $(this).closest('tr');
            let supplier_id = row.find('.sup-select').val();
            
            if (!supplier_id) {
                hasError = true;
                return false; 
            }

            let supplier_name = row.find('.sup-select option:selected').text();
            let product_name = row.find('.product-name').text().trim();
            let qty = parseFloat(row.find('.final-qty').val()) || 0;
            
            let priceText = row.find('td:nth-child(6)').text().replace(/\./g,'').trim();
            let price = parseFloat(priceText) || 0;

            let rowTotal = qty * price;
            totalCost += rowTotal;

            if (!suppliers[supplier_name]) suppliers[supplier_name] = [];
            suppliers[supplier_name].push({ 
                name: product_name, 
                qty: qty, 
                price: price, 
                total: rowTotal 
            });

            data.push({
                decision_id: row.data('id') || 0,
                product_id: row.data('product'),
                supplier: supplier_id,
                qty: qty
            });
        });

        if (hasError) {
            alert('Có sản phẩm chưa chọn nhà cung cấp! Vui lòng kiểm tra lại.');
            return;
        }

        if (data.length === 0) {
            alert('Vui lòng chọn ít nhất 1 sản phẩm để tạo phiếu nhập!');
            return;
        }

        let supplierHtml = Object.keys(suppliers).map(supplier => {
            let rows = suppliers[supplier].map(p => `
                <tr>
                    <td style="padding:8px; border-bottom:1px solid #eee;">${p.name}</td>
                    <td style="padding:8px; border-bottom:1px solid #eee; text-align:center;">${p.qty}</td>
                    <td style="padding:8px; border-bottom:1px solid #eee; text-align:right;">${new Intl.NumberFormat('vi-VN').format(p.price)} đ</td>
                    <td style="padding:8px; border-bottom:1px solid #eee; text-align:right; font-weight:600; color:#033d9a;">${new Intl.NumberFormat('vi-VN').format(p.total)} đ</td>
                </tr>
            `).join('');

            return `
                <div style="margin-bottom:20px;">
                    <b style="color:#164e63; font-size:16px;">📦 NCC: ${supplier}</b>
                    <table style="width:100%; border:1px solid #e2e8f0; margin-top:8px; border-collapse: collapse;">
                        <thead style="background:#f1f5f9;">
                            <tr>
                                <th style="padding:8px; text-align:left; border-bottom:2px solid #cbd5e1;">Sản phẩm</th>
                                <th style="padding:8px; text-align:center; border-bottom:2px solid #cbd5e1;">Số lượng</th>
                                <th style="padding:8px; text-align:right; border-bottom:2px solid #cbd5e1;">Đơn giá</th>
                                <th style="padding:8px; text-align:right; border-bottom:2px solid #cbd5e1;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>
            `;
        }).join('');

        supplierHtml += `
            <div style="margin-top:20px; padding-top:15px; border-top:2px dashed #cbd5e1; text-align:right; font-size:18px;">
                Tổng chi phí dự kiến: 
                <span style="color:#dc2626; font-weight:bold; font-size:24px; margin-left:10px;">
                    ${new Intl.NumberFormat('vi-VN').format(totalCost)} đ
                </span>
            </div>
        `;

        $('#preview-content').html(supplierHtml);
        $('#preview-modal').css('display','flex').hide().fadeIn();

        window.previewData = data;
    });

    // ==========================================
    // NÚT ĐÓNG MODAL
    // ==========================================
    $('#btn-close-preview').click(function() {
        $('#preview-modal').fadeOut();
    });

    // ==========================================
    // XÁC NHẬN LƯU SERVER
    // ==========================================
    $('#btn-confirm-preview').click(function() {
        if (!window.previewData) return;

        $.post("{{ route('aisuggestion.approve') }}", {
            _token: "{{ csrf_token() }}",
            items: window.previewData
        }, function(res){
            if(res.status) {
                location.reload(); 
            } else {
                alert("Lỗi: " + res.msg);
            }
        });
    });

const marketCanvas =
    document.getElementById(
        'marketTrendChart'
    );


if(marketCanvas){

    const trendLabels =
        @json(collect($marketTrend)->pluck('week')->values());

    const trendData =
        @json(collect($marketTrend)->pluck('total')->values());


    new Chart(
        marketCanvas,
        {

            type:'line',

            data:{

                labels: trendLabels,

                datasets:[{

                    label:'',

                    data: trendData,

                    borderWidth:3,

                    tension:0.35,

                    fill:true

                }]
            },


            options:{

                responsive:true,

                maintainAspectRatio:false,

                layout:{
                    padding:0
                },

                plugins:{

                    legend:{
                        display:false
                    },

                    tooltip:{

                        callbacks:{

                            label:function(ctx){

                                let current =
                                    ctx.raw;


                                let prev =
                                    ctx.dataIndex > 0
                                    ?
                                    ctx.dataset.data[
                                        ctx.dataIndex - 1
                                    ]
                                    :
                                    current;


                                let diff =
                                    prev > 0
                                    ?
                                    (
                                        (
                                            current-prev
                                        )
                                        /
                                        prev
                                        *
                                        100
                                    ).toFixed(1)
                                    :
                                    0;


                                let trend =
                                    diff > 0
                                    ?
                                    "📈 +" + diff + "%"

                                    :

                                    diff < 0
                                    ?
                                    "📉 " + diff + "%"

                                    :

                                    "➖ 0%";


                                return [

                                    "Tổng bán: "
                                    + current
                                    + " sản phẩm",

                                    "Xu hướng: "
                                    + trend
                                ];
                            }
                        }
                    }
                },


                scales:{

                    x:{
                        grid:{
                            display:false
                        }
                    },

                    y:{
                        beginAtZero:true
                    }

                }

            }

        }
    );
}





const topCanvas =
    document.getElementById(
        'topSellingChart'
    );


function applyAiFilter(){

    let action =
        $('#filter-action').val();

    let stockFilter =
        $('#filter-stock').val();


    $('.item-row').each(function(){

        let row =
            $(this);


        let forecast =
            parseInt(
                row.data('forecast')
            ) || 0;


        let orderQty =
            parseInt(
                row.data('order')
            ) || 0;


        let currentStock =
            parseFloat(
                row.data('stock')
            ) || 0;


        let target =
            parseFloat(
                row.data('target')
            ) || 1;


        let visible =
            true;


        /* ==========================
           AI ACTION
        ========================== */

        if(
            action === 'restock'
        ){

            visible =
                orderQty > 0;

        }


        if(
            action === 'signal'
        ){

            visible =
                forecast > 0;

        }



        /* ==========================
           STOCK
        ========================== */

        if(visible){

            // hết hàng
            if(
                stockFilter === 'empty'
            ){

                visible =
                    currentStock <= 0;

            }


            // sắp hết
            else if(
                stockFilter === 'low'
            ){

                visible =

                    currentStock <= target;

            }


            // còn hàng
            else if(
                stockFilter === 'ok'
            ){

                visible =

                    currentStock > target;

            }

        }


        row.toggle(
            visible
        );

    });


    /* ==========================
       ACTIVE CARD
    ========================== */

    $('.stock-card')

        .removeClass(
            'ring-2 ring-indigo-500'
        );


    if(
        stockFilter !== 'all'
    ){

        $(
            '[data-stock-card="'
            +
            stockFilter
            +
            '"]'
        )

        .addClass(
            'ring-2 ring-indigo-500'
        );

    }

}

// trigger
$('#filter-action')
.on(
    'change',
    applyAiFilter
);


$('#filter-stock')
$('#filter-stock')
.on(
    'change',
    applyAiFilter
);


/* click card */
$('.stock-card').click(function(){

    let filter =
        $(this).data(
            'stock-card'
        );


    let current =
        $('#filter-stock')
            .val();


    if(
        current === filter
    ){

        $('#filter-stock')
            .val(
                'all'
            );

    }
    else{

        $('#filter-stock')
            .val(
                filter
            );

    }


    applyAiFilter();

});

/* ==========================================
TAB SWITCH
========================================== */

$('.group-tab').click(function(){

    const target =
        $(this).data(
            'target'
        );



    /* 1. đổi nội dung */
    $('.suggestion-table')

        .addClass(
            'hidden'
        );


    $('#' + target)

        .removeClass(
            'hidden'
        );




    /* 2. reset toàn bộ tab */
    $('.group-tab')

        .removeClass(
            `
            bg-gradient-to-r
            from-blue-400
            to-blue-500
            text-white
            `
        )

        .addClass(
            `
            bg-slate-100
            text-slate-700
            hover:bg-slate-200
            `
        );




    /* 3. active tab hiện tại */
    $(this)

        .removeClass(
            `
            bg-slate-100
            text-slate-700
            hover:bg-slate-200
            `
        )

        .addClass(
            `
            bg-gradient-to-r
            from-blue-400
            to-blue-500
            text-white
            `
        );

});
});



</script>
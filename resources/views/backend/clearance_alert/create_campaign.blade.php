@extends('backend.layouts.master')

@section('content')
<div class="content">
    <div class="mt-8 mb-8">
        <h1 class="text-3xl font-semibold text-slate-800">Thiết lập chiến dịch xả hàng</h1>
        <p class="text-slate-500 mt-2">Thêm sản phẩm vào chương trình hiện có hoặc tạo chiến dịch mới dựa trên đề xuất AI.</p>
    </div>

    <form action="{{ route('clearance.campaign.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-12 gap-8">
            <div class="col-span-12 xl:col-span-8 space-y-6">
                
                <!-- Thông tin chương trình -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
                    <div class="mb-8">
                        <h3 class="text-2xl font-bold text-slate-800 mb-2">
                            Thông tin chương trình
                        </h3>
                        <p class="text-sm text-slate-500">
                            Chọn chiến dịch đang hoạt động hoặc tạo chiến dịch mới.
                        </p>
                    </div>
                    <div class="flex gap-3 mb-8 p-2 bg-slate-100 rounded-2xl w-fit">
                        <label class="cursor-pointer px-6 py-3 rounded-xl transition-all duration-200 has-[:checked]:bg-white has-[:checked]:shadow-md has-[:checked]:text-indigo-600 has-[:checked]:scale-105">
                            <input type="radio" name="program_type" value="existing" class="hidden" checked onchange="toggleProgramType('existing')">
                            <span class="text-sm font-semibold">
                                Chọn chương trình đã có
                            </span>
                        </label>
                        <label class="cursor-pointer px-6 py-3 rounded-xl transition-all duration-200 has-[:checked]:bg-white has-[:checked]:shadow-md has-[:checked]:text-emerald-600 has-[:checked]:scale-105">
                            <input type="radio" name="program_type" value="new" class="hidden" onchange="toggleProgramType('new')">
                            <span class="text-sm font-semibold">
                                Tạo chương trình mới
                            </span>
                        </label>
                    </div>

                    <div id="section_existing_program" class="space-y-4">
                        <label class="block text-base text-slate-600 font-semibold ">
                            DANH SÁCH CHƯƠNG TRÌNH ĐANG DIỄN RA
                        </label>

                        <select name="existing_program_id"
                                class="w-full rounded-2xl border border-indigo-100 bg-indigo-50 px-5 py-4 text-red-700 text-base font-medium  focus:border-indigo-500 focus:ring-indigo-500">
                            @if(isset($existingPrograms) && $existingPrograms->count() > 0)
                                @foreach($existingPrograms as $ep)
                                    <option value="{{ $ep->id }}">
                                        {{ $ep->name }} • Kết thúc {{ date('d/m/Y', strtotime($ep->end_date)) }}
                                    </option>
                                @endforeach
                            @else
                                <option value="">
                                    -- Chưa có chương trình nào đang chạy --
                                </option>
                            @endif
                        </select>
                    </div>

                    <div id="section_new_program" class="hidden space-y-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-3">
                                Tên chương trình mới
                            </label>
                            <input type="text" name="name" value="{{ $suggestedName }}" class="w-full rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-lg font-semibold text-slate-800 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>

                        <div class="grid md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-3">
                                    Ngày bắt đầu
                                </label>
                                <input type="date" name="start_date" value="{{ date('Y-m-d') }}" class="w-full rounded-2xl border border-slate-200 px-5 py-4 text-base">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-3">
                                    Ngày kết thúc
                                </label>
                                <input type="date"  name="end_date" value="{{ date('Y-m-d', strtotime('+7 days')) }}" class="w-full rounded-2xl border border-slate-200 px-5 py-4 text-base">
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Sản phẩm áp dụng -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
                    <h3 class="text-xl font-semibold text-slate-800 mb-6">Cấu hình sản phẩm xả hàng</h3>
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div class="grid grid-cols-12 gap-6 items-center">
                        <div class="col-span-12 md:col-span-5">
                            <div class="text-sm text-slate-500 mb-2">Sản phẩm</div>
                            <div class="flex items-center gap-4">
                                <img src="{{ $product->photo }}" class="w-16 h-16 rounded-2xl object-cover border border-slate-200 shadow-sm">
                                <div>
                                    <div class="font-semibold text-lg text-slate-800">{{ $product->title }}</div>
                                    <div class="text-sm text-slate-400 mt-1">AI clearance product</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-span-6 md:col-span-2 text-center">
                            <div class="text-sm text-slate-500 mb-1">Giá hiện tại</div>
                            <div class="font-semibold text-slate-800">{{ number_format($product->price ?? $product->price_out) }} đ</div>
                        </div>

                        <div class="col-span-6 md:col-span-2 text-center">
                            <div class="text-sm text-slate-500 mb-1 text-red-500">Giảm giá (%)</div>
                            <input type="number" name="discount_pct" id="input_discount" value="{{ $aiDiscount }}" min="0" max="100" class="w-full rounded-xl border-red-300 text-red-600 text-center font-bold">
                            <div class="text-[10px] text-slate-400 mt-1">AI đề xuất {{ $aiDiscount }}%</div>
                        </div>

                        <div class="col-span-12 md:col-span-3 text-right">
                            <div class="text-sm text-slate-500 mb-1">Giá sau giảm</div>
                            <div id="display_sale_price" class="text-2xl font-bold text-emerald-600"></div>
                        </div>

                        <div class="col-span-12">
                            <div id="gift_selected" class="ml-20 mt-2 space-y-3"></div>
                        </div>
                    </div>

                    <!-- Quà tặng kèm -->
                    <div class="mt-8 border-t pt-6">
                        <button type="button" id="btn_add_gift" class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 font-medium">
                            + Kèm quà tặng
                        </button>

                        <div id="gift_area" class="hidden mt-5">
                            <div class="text-sm text-slate-500 mb-2">Tìm kiếm sản phẩm quà tặng</div>
                            <input type="text" id="gift_search" placeholder="Nhập tên sản phẩm..." class="w-full rounded-xl border-slate-300 focus:ring-indigo-500">
                            <div id="gift_result" class="mt-4 space-y-2"></div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-4">
                    <a href="{{ route('clearance.alert.index') }}" class="px-6 py-3 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50">Hủy</a>
                    <button type="submit" class="px-8 py-3 rounded-xl bg-slate-900 text-white hover:bg-slate-800 transition-colors">Lưu chiến dịch</button>
                </div>
            </div>

            <!-- Sidebar hướng dẫn -->
            <div class="col-span-12 xl:col-span-4">
                <div class="bg-slate-900 rounded-2xl p-8 text-white sticky top-6">
                    <h3 class="text-xl font-semibold mb-5 text-indigo-400">Hướng dẫn nhanh</h3>
                    <div class="space-y-4 text-sm text-slate-300 leading-6">
                        <div class="flex gap-3">
                            <span class="text-emerald-400">✓</span>
                            <span>Bạn có thể gom nhiều sản phẩm xả hàng vào cùng 1 chương trình để dễ quản lý.</span>
                        </div>
                        <div class="flex gap-3">
                            <span class="text-emerald-400">✓</span>
                            <span>Mỗi sản phẩm trong cùng chương trình có thể có mức giảm giá và quà tặng khác nhau.</span>
                        </div>
                        <div class="flex gap-3">
                            <span class="text-emerald-400">✓</span>
                            <span>Hệ thống sẽ ưu tiên giá sale này trong thời gian chiến dịch diễn ra.</span>
                        </div>
                        <div class="pt-4 mt-4 border-t border-slate-700 text-xs text-amber-300">
                            ⚠ Lưu ý: Nếu sản phẩm đã có trong chương trình, việc lưu lại sẽ cập nhật mức giá mới nhất.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
/**
 * Chuyển đổi giữa tạo mới và chọn chương trình cũ
 */
function toggleProgramType(type) {
    const existingSection = document.getElementById('section_existing_program');
    const newSection = document.getElementById('section_new_program');
    const newInputs = newSection.querySelectorAll('input');

    if (type === 'new') {
        newSection.classList.remove('hidden');
        existingSection.classList.add('hidden');
        newInputs.forEach(i => i.setAttribute('required', 'true'));
    } else {
        newSection.classList.add('hidden');
        existingSection.classList.remove('hidden');
        newInputs.forEach(i => i.removeAttribute('required'));
    }
}

/**
 * Xử lý tính toán giá bán
 */
const inputDiscount = document.getElementById('input_discount');
const displaySalePrice = document.getElementById('display_sale_price');
const originalPrice = {{ $product->price ?? $product->price_out ?? 0 }};

function updatePrice() {
    const pct = inputDiscount.value || 0;
    const sale = originalPrice * (100 - pct) / 100;
    displaySalePrice.innerText = Math.round(sale).toLocaleString('vi-VN') + ' đ';
}

inputDiscount.addEventListener('input', updatePrice);
updatePrice(); // Chạy lần đầu khi load trang

/**
 * Xử lý quà tặng
 */
const btnGift = document.getElementById('btn_add_gift');
const giftArea = document.getElementById('gift_area');
const giftSearch = document.getElementById('gift_search');
const giftResult = document.getElementById('gift_result');
const giftSelected = document.getElementById('gift_selected');
let selectedGiftIds = [];

btnGift.onclick = () => giftArea.classList.toggle('hidden');

giftSearch.addEventListener('keyup', function() {
    if(this.value.length < 2) return; // Tìm từ 2 ký tự trở lên

    const formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('data', this.value);

    fetch("{{ route('product.search.gift') }}", {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        let html = '';
        res.msg.forEach(item => {
            if (selectedGiftIds.includes(item.id)) return;
            html += `
            <div onclick="selectGift(${item.id},'${item.title.replace(/'/g, "\\'")}','${item.photo}')"
                 class="flex items-center gap-3 p-3 border rounded-xl cursor-pointer hover:bg-slate-50 transition-all">
                <img src="${item.photo}" class="w-12 h-12 rounded-xl object-cover border">
                <div class="font-medium text-slate-700">${item.title}</div>
            </div>`;
        });
        giftResult.innerHTML = html;
    });
});

function selectGift(id, title, photo) {
    selectedGiftIds.push(id);
    giftSelected.innerHTML += `
        <div id="gift_${id}" class="flex items-center gap-4 bg-indigo-50 rounded-2xl px-4 py-3 w-full border border-indigo-100 animate-in fade-in slide-in-from-left-2">
            <input type="hidden" name="gift_product_ids[]" value="${id}">
            <img src="${photo}" class="w-12 h-12 rounded-xl object-cover shadow-sm">
            <div class="flex-1 text-sm font-medium text-slate-700">
                <span class="text-indigo-600 font-bold">Quà tặng:</span> ${title}
            </div>
            <button type="button" onclick="removeGift(${id})" class="text-red-400 hover:text-red-600 font-bold text-2xl px-2">
                ×
            </button>
        </div>
    `;
    giftSearch.value = '';
    giftResult.innerHTML = '';
}

function removeGift(id) {
    selectedGiftIds = selectedGiftIds.filter(x => x != id);
    const row = document.getElementById('gift_' + id);
    if (row) row.remove();
}
</script>
@endsection
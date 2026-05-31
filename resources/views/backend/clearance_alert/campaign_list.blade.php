@extends('backend.layouts.master')

@section('content')
<div class="content">
    <div class="intro-y flex items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">Danh sách chương trình xả hàng AI</h2>
        <a href="{{ route('clearance.alert.index') }}" class="btn btn-primary shadow-md mr-2">
            <i data-lucide="plus" class="w-4 h-4 mr-2"></i> Tạo mới từ Cảnh báo
        </a>
    </div>

    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
            <table class="table table-report -mt-2">
                <thead>
                    <tr>
                        <th class="whitespace-nowrap">TÊN CHƯƠNG TRÌNH</th>
                        <th class="text-center whitespace-nowrap">SỐ SẢN PHẨM</th>
                        <th class="text-center whitespace-nowrap">THỜI GIAN</th>
                        <th class="text-center whitespace-nowrap">THỜI HẠN</th>
                        <th class="text-center whitespace-nowrap">TRẠNG THÁI</th>
                        <th class="text-center whitespace-nowrap">HÀNH ĐỘNG</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($programs as $p)
                    <tr class="intro-x">
                        <td>
                            <a href="" class="font-medium whitespace-nowrap">{{ $p->name }}</a>
                            <div class="text-slate-500 text-xs mt-0.5">ID: #{{ $p->id }}</div>
                        </td>
                        <td class="text-center">
                            <div class="flex items-center justify-center text-blue-600 font-bold">
                                <i data-lucide="package" class="w-4 h-4 mr-1"></i> {{ $p->sale_items_count }}
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="text-xs">Từ: {{ $p->start_date->format('d/m/Y') }}</div>
                            <div class="text-xs mt-1">Đến: {{ $p->end_date->format('d/m/Y') }}</div>
                        </td>
                        <td class="text-center">
                            <div class="countdown-clock flex items-center justify-center gap-1.5" data-end="{{ $p->end_timestamp }}" data-status="{{ $p->status }}">

                                <span class="flex items-center justify-center min-w-[34px] h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-xs shadow-sm">00</span>

                                <span class="text-slate-300 font-bold text-xs">:</span>

                                <span class="flex items-center justify-center min-w-[34px] h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-xs shadow-sm">00</span>

                                <span class="text-slate-300 font-bold text-xs">:</span>

                                <span class="flex items-center justify-center min-w-[34px] h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-xs shadow-sm">00</span>

                                <span class="text-slate-300 font-bold text-xs">:</span>

                                <span class="flex items-center justify-center min-w-[34px] h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-xs shadow-sm">00</span>

                            </div>
                        </td>
                        <td class="w-40 text-center">
                            <div class="form-switch">
                                <input
                                    type="checkbox"
                                    class="form-check-input program-toggle"
                                    data-id="{{ $p->id }}"
                                    {{ $p->status == 'active' ? 'checked' : '' }}
                                    {{ $p->status == 'expired' ? 'disabled' : '' }}
                                >
                            </div>
                            <div class="text-xs mt-1 status-text">
                                @if($p->status == 'active')
                                    Đang chạy
                                @elseif($p->status == 'expired')
                                    Hết hạn
                                @else
                                    Đã dừng
                                @endif
                            </div>
                        </td>
                        <td class="table-report__action w-56">
                            <div class="flex justify-center items-center gap-3">
                               <a href="{{ route('clearance.campaign.detail',$p->id) }}" class="inline-flex items-center whitespace-nowrap px-4 py-2 rounded-xl text-slate-700 hover:text-indigo-700 font-medium">
                                    <i data-lucide="eye" class="w-4 h-4 mr-2"></i>
                                    Chi tiết
                                </a>
                                <form action="{{ route('clearance.campaign.delete',$p->id) }}"
                                    method="POST"
                                    class="m-0 p-0">
                                    @csrf
                                    <button type="submit"
                                            onclick="return confirm('Xóa chiến dịch này?');event.stopPropagation();"
                                            class="inline-flex items-center px-4 py-2 rounded-xl  text-red-600 hover:text-red-700 font-medium">
                                        <i data-lucide="trash-2" class="w-4 h-4 mr-2"></i>
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-10 text-slate-500">Chưa có chương trình nào được tạo.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const boxClass =
        "flex items-center justify-center min-w-[34px] h-8 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-xs shadow-sm";

    const sepClass =
        "text-slate-300 font-bold text-xs";


    function pad(n) {
        return String(n).padStart(2, "0");
    }


    function updateClock() {

        document
            .querySelectorAll(".countdown-clock")
            .forEach(function (el) {

                const end =
                    parseInt(el.dataset.end) * 1000;
                const status = el.dataset.status;
                let diff =
                    end - Date.now();


                if(status === 'expired'){

                    el.innerHTML =
                        '<span class="px-2 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-bold whitespace-nowrap">⛔ Hết hạn</span>';

                    return;
                }

                if(status === 'inactive'){

                    el.innerHTML =
                        '<span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-500 text-xs font-bold whitespace-nowrap">⏸ Đã dừng</span>';

                    return;
                }

                if(diff <= 0){

                    el.innerHTML =
                        '<span class="px-2 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-bold whitespace-nowrap">⛔ Hết hạn</span>';

                    return;
                }

                const days = Math.floor(diff / 86400000);
                diff %= 86400000;

                const hours = Math.floor(diff / 3600000);
                diff %= 3600000;

                const mins = Math.floor(diff / 60000);
                diff %= 60000;

                const secs = Math.floor(diff / 1000);


                el.innerHTML =

                    `<span class="${boxClass}">${pad(days)}</span>` +

                    `<span class="${sepClass}">:</span>` +

                    `<span class="${boxClass}">${pad(hours)}</span>` +

                    `<span class="${sepClass}">:</span>` +

                    `<span class="${boxClass}">${pad(mins)}</span>` +

                    `<span class="${sepClass}">:</span>` +

                    `<span class="${boxClass}">${pad(secs)}</span>`;

            });

    }


    updateClock();

    setInterval(updateClock, 1000);

});

document.querySelectorAll('.program-toggle').forEach(toggle => {

    toggle.addEventListener('change', function (e) {
        const id = toggle.dataset.id;
        const actionText =
            toggle.checked
                ? 'BẬT'
                : 'DỪNG';

        // =========================
        // CONFIRM
        // =========================
        if(!confirm(`Bạn muốn ${actionText} chương trình này?`)){

            toggle.checked = !toggle.checked;

            return;
        }

        // khóa tạm tránh spam click
        toggle.disabled = true;

            fetch(
                `{{ route('clearance.campaign.toggle',['id'=>'__ID__']) }}`
                    .replace('__ID__', id),
            {
            method: 'POST',

            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }

        })

        .then(res => res.json())

        .then(res => {

            console.log(res);
            const row =
                toggle.closest('tr');

            const clock =
                row.querySelector('.countdown-clock');

            const statusText =
                row.querySelector('.status-text');

            // =========================
            // SUCCESS
            // =========================
            if(res.success){

                // UPDATE TOGGLE UI
                toggle.checked =
                    res.status === 'active';

                // UPDATE CLOCK STATUS
                clock.dataset.status =
                    res.status;

                // UPDATE TEXT
                if(res.status === 'active'){

                    statusText.innerText =
                        'Đang chạy';

                }
                else if(res.status === 'expired'){

                    statusText.innerText =
                        'Hết hạn';

                    toggle.disabled = true;
                }
                else if(res.status === 'inactive'){

                    statusText.innerText =
                        'Đã dừng';
                }

                Toastify({

                    text: res.message,

                    duration: 2000,

                    gravity: "top",

                    position: "right",

                    backgroundColor: "#16a34a",

                }).showToast();

            }

            // =========================
            // FAIL
            // =========================
            else{

                if(res.status === 'expired'){

                    toggle.checked = false;

                    toggle.disabled = true;

                    const row = toggle.closest('tr');

                    const clock =
                        row.querySelector('.countdown-clock');

                    const statusText =
                        row.querySelector('.status-text');

                    clock.dataset.status = 'expired';

                    statusText.innerText = 'Hết hạn';
                }
                alert(res.message);
            }

        })

        .catch(() => {

            Toastify({

                text: 'Có lỗi xảy ra',

                duration: 2500,

                gravity: "top",

                position: "right",

                backgroundColor: "#dc2626",

            }).showToast();

        })

        .finally(() => {
                toggle.disabled = false;
        });

    });

});
</script>
@endsection
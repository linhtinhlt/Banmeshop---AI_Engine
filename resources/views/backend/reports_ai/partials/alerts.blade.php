<div class="bg-white p-6 rounded-2xl shadow">

    <div class="font-semibold mb-4">⚠️ Cảnh báo tồn kho</div>

    <div class="space-y-4">

        @foreach($alerts as $a)
            <div class="flex justify-between items-center border-b pb-2">

                <div>
                    <div class="font-medium">{{ $a->title }}</div>
                    <div class="text-sm text-gray-500">
                        Tồn {{ $a->age }} ngày
                    </div>
                </div>

                <span class="text-red-500 font-semibold text-sm">
                    Cần xả
                </span>

            </div>
        @endforeach

    </div>

</div>
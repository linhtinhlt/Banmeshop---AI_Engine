<div class="bg-white p-6 rounded-2xl shadow">

    <div class="font-semibold mb-4">📦 Hiệu quả đề xuất</div>

    <div class="space-y-4">

        @foreach($performance as $p)
            <div>
                <div class="flex justify-between text-sm mb-1">
                    <span>SP #{{ $p['product_id'] }}</span>
                    <span>{{ $p['rate'] }}%</span>
                </div>

                <div class="w-full bg-gray-200 rounded h-2">
                    <div class="bg-blue-500 h-2 rounded"
                         style="width: {{ $p['rate'] }}%"></div>
                </div>
            </div>
        @endforeach

    </div>

</div>
<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\ReplenishmentDecision; 
use App\Models\Product;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReceiptExport;
use App\Models\Inventory;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Services\ReplenishmentService;

class AiSuggestionController extends Controller
{
    // 1. Hiển thị trang Dashboard Đề xuất
public function index(ReplenishmentService $service)
{
    $detail = \App\Models\SettingDetail::find(1);
    $latestWeek = ReplenishmentDecision::max('forecast_week_start_date');
    $forecastStartDate =$latestWeek?\Carbon\Carbon::parse($latestWeek)->startOfWeek():null;
    $forecastEndDate = $forecastStartDate?$forecastStartDate->copy()->endOfWeek():null;
    $suppliers = User::where('role', 'supplier')->get();

    if (!$latestWeek) {
        return view('backend.ai_suggestion.index', [
            'suggestions' => collect(),
            'latestWeek' => null,
            'totalProducts' => 0,
            'totalQuantity' => 0,
            'totalEstimatedCost' => 0,
            'suppliers' => $suppliers,
            'active_menu' => 'ai_restock',
            'breadcrumb' => '',
            'detail' => $detail
        ]);
    }

    $baseQuery = ReplenishmentDecision::with('product')
        ->leftJoin(
            'product_classifications as pc',
            'replenishment_decisions.product_id',
            '=',
            'pc.product_id'
        )
        ->where('forecast_week_start_date', $latestWeek)
        ->where('forecast', '>', 0)
        ->select(
            'replenishment_decisions.*',
            'pc.abc_class',
            'pc.xyz_class'
        );


    // nhóm forecast thật
    $forecastSuggestions = (clone $baseQuery)
        ->whereNotIn(
            DB::raw("CONCAT(pc.abc_class, pc.xyz_class)"),
            ['BZ','CZ']
        )
        ->get();


    // nhóm signal
    $signalSuggestions = (clone $baseQuery)
        ->whereIn(
            DB::raw("CONCAT(pc.abc_class, pc.xyz_class)"),
            ['BZ','CZ']
        )
        ->get();


// mặc định load forecast trước
$suggestions = $forecastSuggestions;

    $totalQuantity = 0;
    $totalEstimatedCost = 0;

    $productIds = $suggestions->pluck('product_id');
    $salesData = $service->getSalesForMultipleProducts($productIds, $latestWeek);

    foreach ($suggestions as $item) {

        $group = strtoupper(($item->abc_class ?? '') . ($item->xyz_class ?? ''));
        $currentStock = Inventory::where(
            'product_id',
            $item->product_id
        )->sum('quantity');

        $item->current_stock = $currentStock;
        // 🔥 BZ CZ chỉ signal
        if (in_array($group, ['BZ', 'CZ'])) {

            $signal = intval($item->forecast);

            $item->sale_signal = $signal;
            $item->sale_signal_text = $signal == 1
                ? 'Có khả năng bán'
                : 'Không có tín hiệu';

            $item->suggest_qty = 0;

        } else {

            $item->sale_signal = null;
            $item->sale_signal_text = null;
            // tính số lượng đề xuất mới
            $item->suggest_qty = max(
                0,
                intval(
                    round(
                        ($item->target_level ?? 0) - ($item->opening_stock ?? 0)
                    )
                )
            );

            $price = $item->product->price_in ?? 0;
            $totalQuantity += $item->suggest_qty;
            $totalEstimatedCost += ($item->suggest_qty * $price);
        }

        // sales chart
        $sales = $salesData[$item->product_id] ?? collect();

        $weeksData = [];
        $startOfCurrentWeek = \Carbon\Carbon::parse($latestWeek)->startOfWeek();

        for ($i = 12; $i >= 1; $i--) {
            $wStart = $startOfCurrentWeek->copy()->subWeeks($i);
            $weekKey = $wStart->format('o-W');

            $weeksData[$weekKey] = [
                'week' => $wStart->format('d/m'),
                'total' => 0
            ];
        }

        foreach ($sales as $sale) {
            $saleWeekKey = \Carbon\Carbon::parse($sale->created_at)->format('o-W');

            if (isset($weeksData[$saleWeekKey])) {
                $weeksData[$saleWeekKey]['total'] += $sale->quantity;
            }
        }

        $item->weekly_sales = array_values($weeksData);

        $forecastRows = DB::table('replenishment_decisions')

            ->where(
                'product_id',
                $item->product_id
            )

            ->where(
                'forecast_week_start_date',
                '<',
                $latestWeek
            )

            ->orderBy(
                'forecast_week_start_date',
                'desc'
            )

            ->limit(12)

            ->get([
                'forecast_week_start_date',
                'forecast'
            ])

            ->reverse()

            ->values();


        $forecastWeeks = [];


        foreach($forecastRows as $row){

            $forecastWeeks[] = [

                'week' =>
                    \Carbon\Carbon::parse(
                        $row->forecast_week_start_date
                    )->format('d/m'),

                'total' =>
                    (int)$row->forecast

            ];

        }


        // nếu thiếu tuần thì pad 0 cho đủ 12
        while(
            count($forecastWeeks) < 12
        ){

            array_unshift(
                $forecastWeeks,
                [
                    'week' => '',
                    'total' => 0
                ]
            );

        }


        $item->weekly_forecasts = $forecastWeeks;
        $weekly = collect($item->weekly_sales);
        $last = $weekly->last()['total'] ?? 0;
        $avg = $weekly->avg('total') ?? 0;

        $item->trend = match (true) {
            $last > $avg => 'up',
            $last < $avg => 'down',
            default => 'same'
        };

        // color
        $xyz = strtoupper($item->xyz_class ?? '');

        $item->row_color = match ($xyz) {
            'X' => 'row-bg-red',
            'Y' => 'row-bg-yellow',
            'Z' => 'row-bg-green',
            default => ''
        };

        // supplier
        $item->last_supplier_id = DB::table('warehouse_in_details as d')
            ->join('warehouse_ins as w', 'd.doc_id', '=', 'w.id')
            ->where('d.product_id', $item->product_id)
            ->where('d.doc_type', 'wi')
            ->orderByDesc('d.doc_id')
            ->value('w.supplier_id');
    }
    foreach ($signalSuggestions as $item) {

    $xyz = strtoupper($item->xyz_class ?? '');

    // màu dòng
    $item->row_color = match ($xyz) {
        'X' => 'row-bg-red',
        'Y' => 'row-bg-yellow',
        'Z' => 'row-bg-green',
        default => ''
    };

    // NCC gần nhất
    $item->last_supplier_id = DB::table('warehouse_in_details as d')
        ->join('warehouse_ins as w', 'd.doc_id', '=', 'w.id')
        ->where('d.product_id', $item->product_id)
        ->where('d.doc_type', 'wi')
        ->orderByDesc('d.doc_id')
        ->value('w.supplier_id');
    }

    $totalProducts = $suggestions
        ->where('suggest_qty', '>', 0)
        ->count();

    $marketTrend = $service
    ->getMarketTrend12Weeks($latestWeek);


    $topSellingProducts = $service
        ->getTopSellingProducts($latestWeek);
    $stockSummary = [

        'empty' => 0,
        'danger' => 0,
        'low' => 0,
        'ok' => 0

    ];

foreach($suggestions as $item){

    $stock =
        $item->current_stock ?? 0;

    $target =
        max(
            1,
            $item->target_level ?? 1
        );

    if($stock <= 0){

        $stockSummary['empty']++;

    }
    elseif($stock <= $target * 0.3){

        $stockSummary['danger']++;

    }
    elseif($stock <= $target){

        $stockSummary['low']++;

    }
    else{

        $stockSummary['ok']++;

    }

}    
    
    $active_menu = 'ai_restock';

    $breadcrumb = '
    <li class="breadcrumb-item"><a href="#">/</a></li>
    <li class="breadcrumb-item active"> AI Đề xuất nhập hàng </li>';

    return view('backend.ai_suggestion.index', compact(
        'suggestions',
        'forecastSuggestions',
        'signalSuggestions',
        'stockSummary',
        'marketTrend',
        'topSellingProducts',
        'forecastStartDate',
        'forecastEndDate',  
        'latestWeek',
        'totalProducts',
        'totalQuantity',
        'totalEstimatedCost',
        'suppliers',
        'active_menu',
        'breadcrumb',
        'detail'
    ));
}
public function approve(Request $request)
{
    $items = $request->input('items');

    if (!$items || count($items) == 0) {
        return response()->json([
            'status' => false,
            'msg' => 'Không có sản phẩm'
        ]);
    }

    DB::beginTransaction();

    try {

        // 👉 GROUP THEO NCC
        $grouped = collect($items)->groupBy('supplier');

        foreach ($grouped as $supplierId => $rows) {

            // 👉 tạo phiếu tạm (để lấy ID)
            $receipt = StockReceipt::create([
                'receipt_code' => 'TEMP',
                'created_by'   => Auth::id(),
                'supplier_id'  => $supplierId
            ]);

            // 👉 update lại mã phiếu (KHÔNG TRÙNG)
            $receipt->update([
                'receipt_code' => 'PN-' . date('Ymd') . '-' . str_pad($receipt->id, 4, '0', STR_PAD_LEFT)
            ]);

            // 👉 thêm sản phẩm
            foreach ($rows as $it) {

                $product = Product::find($it['product_id']);

                if (!$product) continue;

                StockReceiptItem::create([
                    'receipt_id' => $receipt->id,
                    'product_id' => $product->id,
                    'quantity'   => $it['qty']
                ]);
            }
        }

        DB::commit();

        return response()->json([
            'status' => true,
            'msg' => 'Đã tạo phiếu nhập thành công'
        ]);

    } catch (\Exception $e) {

        DB::rollback();

        return response()->json([
            'status' => false,
            'msg' => $e->getMessage()
        ]);
    }
}

public function details(Request $request)
{
    // 👉 CASE 1: XEM CHI TIẾT
    if ($request->id) {

        $receipt = \App\Models\StockReceipt::with([
                'items.product',
                'supplier'
            ])
            ->findOrFail($request->id);

        $active_menu = 'ai_po';

        $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item">
                <a href="'.route('aisuggestion.details').'">Danh sách phiếu nhập hàng</a>
            </li>
            <li class="breadcrumb-item active">Chi tiết phiếu</li>
        ';

        return view('backend.ai_suggestion.receipt_show', compact(
            'receipt',
            'active_menu',
            'breadcrumb'
        ));
    }

    // 👉 CASE 2: DANH SÁCH
    $receipts = \App\Models\StockReceipt::with([
            'items.product',
            'supplier'
        ])
        ->orderByDesc('id')
        ->paginate(10);

    $active_menu = 'ai_po';

    $breadcrumb = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item active">Danh sách phiếu nhập hàng</li>
    ';

    return view('backend.ai_suggestion.receipt_index', compact(
        'receipts',
        'active_menu',
        'breadcrumb'
    ));
}
public function exportExcel($id)
{
    $receipt = StockReceipt::with([
        'items.product',
        'supplier'
    ])->findOrFail($id);

    $fileName =
        $receipt->receipt_code . '.xlsx';

    return Excel::download(
        new ReceiptExport($receipt),
        $fileName
    );
}
public function edit($id)
{
    $receipt = StockReceipt::with([
        'items.product',
        'supplier'
    ])->findOrFail($id);

    $warehouses = \App\Models\Warehouse::all();
    $bankaccounts = \App\Models\BankAccount::all();

    $active_menu = 'ai_po';

    // ✅ breadcrumb chuẩn giống các trang khác
    $breadcrumb = '
        <li class="breadcrumb-item">
            <a href="#">/</a>
        </li>
        <li class="breadcrumb-item">
            <a href="'.route('aisuggestion.details').'">Danh sách phiếu nhập hàng</a>
        </li>
        <li class="breadcrumb-item active">
            Chỉnh sửa phiếu nhập
        </li>
    ';

    return view('backend.ai_suggestion.edit', compact(
        'receipt',
        'warehouses',
        'bankaccounts',
        'active_menu',
        'breadcrumb'
    ));
}
public function update(Request $request, $id)
{
    $receipt = StockReceipt::findOrFail($id);

    DB::beginTransaction();

    try {

        $receipt->update([
            'supplier_id' => $request->supplier_id
        ]);

        StockReceiptItem::where('receipt_id', $id)->delete();

        foreach ($request->products as $p) {
            StockReceiptItem::create([
                'receipt_id' => $id,
                'product_id' => $p['id'],
                'quantity'   => $p['quantity']
            ]);
        }

        DB::commit();

        return response()->json([
            'status' => true,
            'msg' => 'Cập nhật thành công'
        ]);

    } catch (\Exception $e) {

        DB::rollback();

        return response()->json([
            'status' => false,
            'msg' => $e->getMessage()
        ]);
    }
}
public function delete($id)
{
    DB::beginTransaction();

    try {

        StockReceiptItem::where('receipt_id', $id)->delete();
        StockReceipt::destroy($id);

        DB::commit();

        return redirect()
            ->route('aisuggestion.details')
            ->with('success', 'Xóa thành công');

    } catch (\Exception $e) {

        DB::rollback();

        return redirect()
            ->back()
            ->with('error', $e->getMessage());
    }
}

public function getChartData(
    Request $request,
    ReplenishmentService $service
){
    $productId = $request->product_id;
    $latestWeek = $request->latest_week;

    $product = Product::find($productId);

    $class = DB::table('product_classifications')
        ->where('product_id', $productId)
        ->first();

    $weeklySales =
        $service->getLast12WeeksSales(
            $productId,
            $latestWeek
        );

    // lấy tồn thật từ inventories
    $stock = Inventory::where(
            'product_id',
            $productId
        )
        ->sum('quantity');

    return response()->json([

        'labels' =>
            collect($weeklySales)
                ->pluck('week'),

        'data' =>
            collect($weeklySales)
                ->pluck('total'),

        'stock' => $stock,

        'abc' => $class->abc_class ?? null,
        'xyz' => $class->xyz_class ?? null,

        'code' =>
            $product->code ?? '',

        'price_in' =>
            $product->price_in ?? 0
    ]);
}
}
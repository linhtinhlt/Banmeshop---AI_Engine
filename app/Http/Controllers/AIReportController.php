<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\ReplenishmentDecision; 
use App\Models\Product;
use App\Services\ReplenishmentService;

class AIReportController extends Controller
{

public function dashboard(Request $request)
{
    $active_menu = 'ai_report';

    $breadcrumb = '
        <li class="breadcrumb-item">
            <a href="'.route('admin').'">Dashboard</a>
        </li>
        <li class="breadcrumb-item active">
            AI Dashboard
        </li>
    ';

    // =============================
    // 🔥 WEEK
    // =============================
    $weeks = DB::table('replenishment_decisions')
        ->select('forecast_week_start_date')
        ->distinct()
        ->orderByDesc('forecast_week_start_date')
        ->pluck('forecast_week_start_date');

    $selectedWeek = $request->week ?? $weeks->first();

    // =============================
    // 🔥 KPI (REAL-TIME)
    // =============================

    $invSub = DB::table('inventories')
        ->select('product_id', DB::raw('SUM(quantity) as qty'))
        ->groupBy('product_id');

    $lastInSub = DB::table('warehouse_in_details')
        ->select('product_id', DB::raw('MIN(created_at) as first_in'))
        ->groupBy('product_id');

    $longStockCount = DB::table('products as p')
        ->leftJoinSub($invSub, 'inv', 'p.id', '=', 'inv.product_id')
        ->leftJoinSub($lastInSub, 'w', 'p.id', '=', 'w.product_id')
        ->whereRaw('COALESCE(inv.qty,0) > 0') // ✅ còn tồn
        ->whereRaw('DATEDIFF(NOW(), w.first_in) >= 30') // ✅ tồn lâu
        ->count();

    // 2. 🟢 SẢN PHẨM CÓ ĐỀ XUẤT
    $suggestCount = DB::table('replenishment_decisions as r')
        ->leftJoin('product_classifications as pc', 'r.product_id', '=', 'pc.product_id')
        ->where('r.forecast_week_start_date', $selectedWeek)
        ->whereNotIn(DB::raw("CONCAT(pc.abc_class, pc.xyz_class)"), ['BZ','CZ'])
        ->whereRaw("(COALESCE(r.forecast,0) + COALESCE(r.safety_stock,0) - COALESCE(r.opening_stock,0)) > 0")
        ->distinct('r.product_id')
        ->count('r.product_id');

    // 3. 🔵 FORECAST TUẦN
    $forecastTotal = DB::table('replenishment_decisions as r')
        ->leftJoin('product_classifications as pc', 'r.product_id', '=', 'pc.product_id')
        ->where('r.forecast_week_start_date', $selectedWeek)
        ->whereNotIn(DB::raw("CONCAT(pc.abc_class, pc.xyz_class)"), ['BZ','CZ'])
        ->sum('r.forecast');

    // =============================
    // 🔥 ĐẾM TỔNG SỐ LƯỢNG MẶT HÀNG (CHO TIÊU ĐỀ BIỂU ĐỒ)
    // =============================
    // 1. Tổng tất cả các nhóm được AI phân loại trong tuần đó (9 nhóm)
    $totalItemsCount = DB::table('product_classifications')
        ->count();

    // 2. Chỉ tính 7 nhóm (loại BZ, CZ)
    $analyzedItemsCount = DB::table('product_classifications')
        ->whereNotIn(DB::raw("CONCAT(abc_class, xyz_class)"), ['BZ', 'CZ'])
        ->count();

    // =============================
    // 🔥 CHART 4 TUẦN GẦN NHẤT (CHUẨN CN → T7)
// =============================
$last4Weeks = DB::table('replenishment_decisions')
    ->select('forecast_week_start_date')
    ->distinct()
    ->orderByDesc('forecast_week_start_date')
    ->limit(4)
    ->pluck('forecast_week_start_date');

$chartData = [];

foreach ($last4Weeks as $week) {

    // =============================
    // 📅 RANGE TUẦN (CN → T7)
    // =============================
    $start = \Carbon\Carbon::parse($week)->startOfDay();
    $end   = \Carbon\Carbon::parse($week)->addDays(6)->endOfDay();

    // =============================
    // 📊 FORECAST THEO PRODUCT
    // =============================
    $forecastRows = DB::table('replenishment_decisions as r')
        ->leftJoin('product_classifications as pc', 'r.product_id', '=', 'pc.product_id')
        ->where('r.forecast_week_start_date', $week)
        ->select('r.product_id', 'r.forecast','r.opening_stock','r.target_level', 'pc.abc_class', 'pc.xyz_class')
        ->get();

    $forecastMap = [];
    $supplyMap = [];
    $validProducts = [];
    foreach ($forecastRows as $row) {

        $group = strtoupper(
            ($row->abc_class ?? '') .
            ($row->xyz_class ?? '')
        );

        if (in_array($group, ['BZ', 'CZ'])) {
            continue;
        }

        $validProducts[$row->product_id] = true;

        $forecastMap[$row->product_id] = $row->forecast;

        $supplyMap[$row->product_id] = [

            'opening' =>
                (int) ($row->opening_stock ?? 0),

            'target' =>
                (int) ($row->target_level ?? 0)

        ];

    }

    $chartForecastTotal = array_sum($forecastMap);

    // =============================
    // 🔥 ACTUAL THEO PRODUCT
    // =============================
    $actualMap = DB::table('warehouseout_details')
        ->where('doc_type', 'wo')
        ->whereBetween('created_at', [$start, $end])
        ->select('product_id', DB::raw('SUM(quantity) as qty'))
        ->groupBy('product_id')
        ->pluck('qty', 'product_id')
        ->toArray();

    // =============================
    // 💰 REVENUE + 💸 PROFIT
    // =============================
    $woList = DB::table('warehouseout_details')
        ->where('doc_type', 'wo')
        ->whereBetween('created_at', [$start, $end])
        ->select('product_id', 'quantity', 'price', 'benefit')
        ->get();

    $actualRevenue = 0;
    $actualProfit = 0;

    $forecastRevenue = 0;
    $forecastProfit = 0;

    $suggestRevenue = 0;
    $suggestProfit = 0;
    $outsideAiSales = 0;

    foreach ($woList as $wo) {

        $productId = $wo->product_id;
        $qty = (int)$wo->quantity;

        // chỉ tính 7 nhóm
        if (!isset($validProducts[$productId])) {
            continue;
        }

        // bán ngoài AI
        if (($forecastMap[$productId] ?? 0) <= 0) {
            $outsideAiSales += $qty;
        }

        $price = $wo->price;

        $totalBenefit = abs(
            (float)$wo->benefit
        );

        $unitProfit =
            $qty > 0
                ? ($totalBenefit / $qty)
                : 0;

        // =====================
        // ACTUAL
        // =====================
        $actualRevenue += $qty * $price;
        $actualProfit += $qty * $unitProfit;

        // =====================
        // FORECAST
        // =====================
        $forecastQty =
            $forecastMap[$productId] ?? 0;

        $forecastSold =
            min($qty, $forecastQty);

        $forecastRevenue +=
            $forecastSold * $price;

        $forecastProfit +=
            $forecastSold * $unitProfit;

        // =====================
        // SUGGEST
        // =====================
        $suggestUsed = [];

        if (isset($supplyMap[$productId])) {

            $opening =
                $supplyMap[$productId]['opening'];

            $target =
                $supplyMap[$productId]['target'];

            $orderQty =
                max(0, $target - $opening);

            $available =
                $opening + $orderQty;

            $used =
                $suggestUsed[$productId] ?? 0;

            $remain =
                max(0, $available - $used);

            $suggestSold =
                min($qty, $remain);

            $suggestUsed[$productId] =
                $used + $suggestSold;

            $suggestRevenue +=
                $suggestSold * $price;

            $suggestProfit +=
                $suggestSold * $unitProfit;
        }
    }


    // =============================
    // 🎯 LOGIC ĐÚNG THEO PRODUCT
    // =============================
    
    
    $opening_total = 0;
    $suggest_total = 0;
    $available_total = 0;
    $suggest_match = 0;
    $suggest_unsold = 0;
    $suggest_stockout = 0;
    $actual_match = 0;
    $unsold = 0;
    $oversold = 0;

    foreach ($forecastMap as $productId => $fc) {

        $actual = $actualMap[$productId] ?? 0;

        // ✔ bán đúng (không vượt forecast)
        $actual_match += min($fc, $actual);

        // 📦 dư
        if ($fc > $actual) {
            $unsold += ($fc - $actual);
        }

        // ⚠ thiếu
        if ($actual > $fc) {
            $oversold += ($actual - $fc);
        }
    }

    foreach ($supplyMap as $productId => $stock) {

    $opening =
        $stock['opening'];

    $target =
        $stock['target'];

    // 1. tồn đầu
    $opening_total +=
        $opening;

    $orderQty = max(
        0,
        $target - $opening
    );

    // 2. AI đề xuất thật
    $suggest_total +=
        $orderQty;

    // 3. tồn có thể đáp ứng
    $available =
        $opening + $orderQty;

    $available_total +=
        $available;

    $actual =
        $actualMap[$productId] ?? 0;

        // 4. đáp ứng
    $served = min(
        $available,
        $actual
    );

    // đáp ứng
    $suggest_match +=
        $served;



}
    // =============================
    // 📦 TOTAL & MISSED
    // =============================
    // chỉ tính actual của nhóm AI (đã loại BZ/CZ)
    $actual_total = 0;

    foreach ($forecastMap as $productId => $fc) {

        $actual_total +=
            $actualMap[$productId] ?? 0;
    }
    $suggest_stockout = max(
        0,
        $actual_total - $suggest_match
    );
    $suggest_unsold = max(
        0,
        $available_total - $suggest_match
    );
    $actualFromAI = 0;
    foreach ($forecastMap as $productId => $fc) {
        $actualFromAI += $actualMap[$productId] ?? 0;
    }

    $missed = max(0, $actual_total - $actualFromAI);
    $forecastRevenueRate =
    $forecastRevenue > 0
        ? round(
            ( $forecastRevenue / $actualRevenue ) * 100,
            1
        )
        : 0;


    $forecastProfitRate =
        $forecastProfit > 0
            ? round(
                ( $forecastProfit / $actualProfit ) * 100,
                1
            )
            : 0;


    $suggestRevenueRate =
        $suggestRevenue > 0
            ? round(
                ( $suggestRevenue / $actualRevenue ) * 100,
                1
            )
            : 0;


    $suggestProfitRate =
        $suggestProfit > 0
            ? round(
                ( $suggestProfit / $actualProfit ) * 100,
                1
            )
            : 0;


    // =============================
    // PUSH DATA
    // =============================
    $chartData[] = [
        'week' => $week,

        'forecast' => $chartForecastTotal,
        'actual_match' => $actual_match,
        'actual_total' => $actual_total,

        'unsold' => $unsold,
        'oversold' => $oversold,
        'missed' => $missed,
        'outside_ai_sales' => $outsideAiSales,
        'opening_total' =>
            $opening_total,

        'suggest_total' =>
            $suggest_total,

        'available_total' =>
            $available_total,

        'suggest_match' =>
            $suggest_match,

        'suggest_unsold' =>
            $suggest_unsold,

        'suggest_stockout' =>
            $suggest_stockout,

        'suggest_service_rate' =>
            $actual_total > 0
                ? round(
                    ($suggest_match / $actual_total) * 100,
                    1
                )
                : 0,

        'forecast_revenue' =>
            $forecastRevenue,

        'forecast_profit' =>
            $forecastProfit,


        'suggest_revenue' =>
            $suggestRevenue,

        'suggest_profit' =>
            $suggestProfit,


        'actual_revenue' =>
            $actualRevenue,

        'actual_profit' =>
            $actualProfit,
        'forecast_revenue_rate' =>
            $forecastRevenueRate,

        'forecast_profit_rate' =>
            $forecastProfitRate,


        'suggest_revenue_rate' =>
            $suggestRevenueRate,

        'suggest_profit_rate' =>
            $suggestProfitRate,
        'service_rate' => $actual_total > 0? round(($actual_match / $actual_total) * 100,1): 0,
    ];
}

    // =============================
    // 🔥 ABC XYZ (9 NHÓM)
    // =============================
    $abcxyz = DB::table('product_classifications')
        ->select(
            DB::raw("CONCAT(abc_class, xyz_class) as group_name"),
            DB::raw("COUNT(*) as total")
        )
        ->groupBy('abc_class', 'xyz_class')
        ->pluck('total', 'group_name');

    // 👉 đảm bảo đủ 9 nhóm
    $groups = ['AX','AY','AZ','BX','BY','BZ','CX','CY','CZ'];
    $abcxyzFull = [];

    foreach ($groups as $g) {
        $abcxyzFull[$g] = $abcxyz[$g] ?? 0;
    }

    // =============================
    // 🔥 PERFORMANCE (HIỆU QUẢ AI)
    // =============================
    $performance = DB::table('replenishment_decisions as r')
        ->leftJoin('product_classifications as pc', 'r.product_id', '=', 'pc.product_id')
        ->select(
            'r.product_id',
            DB::raw('SUM(GREATEST(0,COALESCE(r.forecast,0) + COALESCE(r.safety_stock,0) - COALESCE(r.opening_stock,0))) as suggest'),
            DB::raw('SUM(r.forecast) as forecast')
        )
        ->where('r.forecast_week_start_date', $selectedWeek)
        ->whereNotIn(DB::raw("CONCAT(pc.abc_class, pc.xyz_class)"), ['BZ','CZ'])
        ->groupBy('r.product_id')
        ->limit(5)
        ->get()
        ->map(function ($item) {

            $rate = $item->suggest > 0
                ? round(($item->forecast / $item->suggest) * 100, 1)
                : 0;

            return [
                'product_id' => $item->product_id,
                'rate' => min($rate, 100)
            ];
        });

    // =============================
    // 🔥 ALERT (TOP TỒN LÂU)
    // =============================
    $alerts = DB::table('warehouse_in_details as d')
        ->join('products as p', 'p.id', '=', 'd.product_id')
        ->select(
            'p.title',
            DB::raw('DATEDIFF(NOW(), MIN(d.created_at)) as age')
        )
        ->groupBy('d.product_id', 'p.title')
        ->orderByDesc('age')
        ->limit(5)
        ->get();

 
    // =============================
    // VIEW
    // =============================
    return view('backend.reports_ai.dashboard', compact(
        'active_menu',
        'breadcrumb',
        'weeks',
        'selectedWeek',

        // KPI
        'longStockCount',
        'suggestCount',
        'forecastTotal',

        // đếm số lượng mặt hàng
        'totalItemsCount',
        'analyzedItemsCount',

        // Chart
        'chartData',

        // ABC XYZ
        'abcxyzFull',

        // Performance
        'performance',

        // Alerts
        'alerts'
    ));
}

public function groupDetailPage($group)
{
    // =========================
    // PARAM
    // =========================
    $abc = substr($group, 0, 1);
    $xyz = substr($group, 1, 1);

    // =========================
    // LẤY SẢN PHẨM THEO NHÓM
    // =========================
    $products = DB::table('product_classifications as pc')
        ->join('products as p', 'pc.product_id', '=', 'p.id')
        ->leftJoin('inventories as i', 'p.id', '=', 'i.product_id')
        ->select(
            'p.id',
            'p.title',
            DB::raw('COALESCE(SUM(i.quantity),0) as stock')
        )
        ->where('pc.abc_class', $abc)
        ->where('pc.xyz_class', $xyz)
        ->groupBy('p.id', 'p.title')
        ->get();

    // =========================
    // GỢI Ý AI
    // =========================
    $action = match ($group) {
        'AX' => '🔥 Bán rất tốt → Nên tăng nhập',
        'AY' => '👍 Ổn định → Duy trì',
        'AZ' => '⚠️ Tồn nhiều → Kiểm soát nhập',

        'BX' => '📈 Có thể tăng nhập',
        'BY' => '👌 Bình thường',
        'BZ' => '⚠️ Giảm nhập',

        'CX' => '💡 Có tiềm năng',
        'CY' => '🤔 Theo dõi',
        'CZ' => '❗ Bán chậm → Nên xả hàng',

        default => '📊 Theo dõi'
    };

    // =========================
    // BREADCRUMB (QUAN TRỌNG)
    // =========================
    $breadcrumb = '
        <li class="breadcrumb-item">
            <a href="'.route('admin').'">Dashboard</a>
        </li>
        <li class="breadcrumb-item">
            <a href="'.route('ai.reports').'">AI Dashboard</a>
        </li>
        <li class="breadcrumb-item active">
            Nhóm '.$group.'
        </li>
    ';

    // =========================
    // RETURN VIEW
    // =========================
    return view('backend.reports_ai.partials.group_detail', [
        'group' => $group,
        'products' => $products,
        'action' => $action,

        // 🔥 FIX LỖI CỦA BẠN
        'active_menu' => 'ai_dashboard',

        // 🔥 BREADCRUMB
        'breadcrumb' => $breadcrumb
    ]);
}

public function productChart($id, ReplenishmentService $service)
{
    // 👉 ép kiểu cho chắc
    $productId = (int) $id;

    // 👉 lấy tuần mới nhất
    $latestWeek = \App\Models\ReplenishmentDecision::max(
        'forecast_week_start_date'
    );

    if (!$latestWeek) {
        return response()->json([
            'labels' => [],
            'actual' => [],
            'forecast' => []
        ]);
    }

    // 🔥 FIX: dùng tuần bắt đầu từ CHỦ NHẬT
    $latestWeekCarbon = \Carbon\Carbon::parse($latestWeek)
        ->startOfWeek(\Carbon\Carbon::MONDAY);

    // 🔥 LẤY SALES
    $salesData = $service->getSalesForMultipleProducts(
        [$productId],
        $latestWeek
    );

    $sales = $salesData->get(
        $productId,
        collect()
    );

    // =========================
    // KHUNG 12 TUẦN
    // =========================
    $weeksData = [];

    for ($i = 12; $i >= 1; $i--) {

        $w = $latestWeekCarbon
            ->copy()
            ->subWeeks($i)
            ->startOfWeek(\Carbon\Carbon::MONDAY);

        $key = $w->format('o-W');

        $weeksData[$key] = [
            'week' => $w->format('d/m'),
            'actual' => 0,
            'forecast' => 0
        ];
    }

    // =========================
    // ACTUAL
    // =========================
    foreach ($sales as $s) {

        $saleWeek = \Carbon\Carbon::parse(
            $s->created_at
        )->startOfWeek(
            \Carbon\Carbon::MONDAY
        );

        $k = $saleWeek->format('o-W');

        if (isset($weeksData[$k])) {
            $weeksData[$k]['actual'] += (int) $s->quantity;
        }
    }

    // =========================
    // FORECAST
    // =========================
    $forecastRows = DB::table(
        'replenishment_decisions'
    )
        ->where('product_id', $productId)
        ->whereBetween(
            'forecast_week_start_date',
            [
                $latestWeekCarbon
                    ->copy()
                    ->subWeeks(12),

                $latestWeekCarbon
            ]
        )
        ->get();

    foreach ($forecastRows as $f) {

        $forecastWeek = \Carbon\Carbon::parse(
            $f->forecast_week_start_date
        )->startOfWeek(
            \Carbon\Carbon::MONDAY
        );

        $k = $forecastWeek->format('o-W');

        if (isset($weeksData[$k])) {
            $weeksData[$k]['forecast'] += (int) (
                $f->forecast ?? 0
            );
        }
    }

    // =========================
    // RETURN
    // =========================
    $weeksData = array_values(
        $weeksData
    );

    return response()->json([
        'labels' => array_column(
            $weeksData,
            'week'
        ),

        'actual' => array_column(
            $weeksData,
            'actual'
        ),

        'forecast' => array_column(
            $weeksData,
            'forecast'
        )
    ]);
}
}
<?php

namespace App\Services;

use App\Models\InventoryDetail;
use Carbon\Carbon;

class ReplenishmentService
{
    /**
     * @param int $productId ID của sản phẩm
     * @param string|null $referenceDate Ngày làm mốc (ví dụ: ngày bắt đầu của tuần dự báo)
     */
    public function getLast12WeeksSales($productId, $referenceDate = null)
    {
        // 1. Xác định mốc thời gian (Lấy ngày truyền vào, nếu không có thì lấy hiện tại)
        $refDate = $referenceDate ? Carbon::parse($referenceDate) : Carbon::now();
        $startOfCurrentWeek = $refDate->copy()->startOfWeek();

        // Khoảng thời gian quét: từ 12 tuần trước cho tới ngay trước tuần hiện tại
        $startDate = $startOfCurrentWeek->copy()->subWeeks(12);
        $endDate = $startOfCurrentWeek->copy()->subSeconds(1); 

        // 2. QUERY 1 LẦN DUY NHẤT LẤY TOÀN BỘ DATA TRONG 12 TUẦN 🚀
        // (Thay vì query 12 lần như code cũ)
        $sales = InventoryDetail::where('product_id', $productId)
            ->where('doc_type', 'wo') // Xuất bán
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get(['created_at', 'quantity']); // Chỉ lấy 2 cột cần thiết cho nhẹ bộ nhớ

        // 3. Chuẩn bị khung mảng 12 tuần (Gán tất cả bằng 0)
        $weeksData = [];
        for ($i = 12; $i >= 1; $i--) {
            $wStart = $startOfCurrentWeek->copy()->subWeeks($i);
            
            // Dùng định dạng "Năm-Tuần ISO" làm key gom nhóm (VD: 2026-15)
            $weekKey = $wStart->format('o-W'); 
            
            $weeksData[$weekKey] = [
                'week' => $wStart->format('d/m'),
                'total' => 0
            ];
        }

        // 4. Cộng dồn dữ liệu bán hàng thật vào đúng tuần
        foreach ($sales as $sale) {
            // Lấy năm-tuần của mỗi record bán hàng
            $saleWeekKey = $sale->created_at->format('o-W');
            
            // Nếu nó khớp với khung 12 tuần đã tạo thì cộng dồn số lượng
            if (isset($weeksData[$saleWeekKey])) {
                $weeksData[$saleWeekKey]['total'] += $sale->quantity;
            }
        }

        // Trả về mảng tuần tự (xóa các key gom nhóm)
        return array_values($weeksData);
    }

    public function getSalesForMultipleProducts($productIds, $referenceDate)
    {
        $refDate = $referenceDate ? Carbon::parse($referenceDate) : Carbon::now();
        $startOfCurrentWeek = $refDate->copy()->startOfWeek();

        $startDate = $startOfCurrentWeek->copy()->subWeeks(12);
        $endDate = $startOfCurrentWeek->copy()->subSeconds(1);

        return InventoryDetail::whereIn('product_id', $productIds)
            ->where('doc_type', 'wo')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get(['product_id', 'created_at', 'quantity'])
            ->groupBy('product_id');
    }

    public function getMarketTrend12Weeks($referenceDate)
{
    $refDate = Carbon::parse($referenceDate);
    $startOfCurrentWeek = $refDate->copy()->startOfWeek();
    $startDate = $startOfCurrentWeek->copy()->subWeeks(12);
    $endDate = $startOfCurrentWeek->copy()->subSeconds(1);
    $sales = InventoryDetail::where('doc_type', 'wo')
        ->whereBetween('created_at', [$startDate, $endDate])
        ->get([
            'created_at',
            'quantity'
        ]);
    $weeksData = [];
    for ($i = 12; $i >= 1; $i--) {
        $wStart = $startOfCurrentWeek
            ->copy()
            ->subWeeks($i);
        $weekKey = $wStart->format('o-W');
        $weeksData[$weekKey] = [
            'week' => $wStart->format('d/m'),
            'total' => 0
        ];
    }
    foreach ($sales as $sale) {
        $saleWeekKey = $sale->created_at->format('o-W');
        if(isset($weeksData[$saleWeekKey])){
            $weeksData[$saleWeekKey]['total']
                += $sale->quantity;
        }
    }
    return array_values($weeksData);
}



public function getTopSellingProducts($referenceDate)
{
    $refDate = Carbon::parse($referenceDate);
    $startOfCurrentWeek = $refDate->copy()->startOfWeek();
    $startDate = $startOfCurrentWeek->copy()->subWeeks(12);
    $endDate = $startOfCurrentWeek->copy()->subSeconds(1);
    return InventoryDetail::join(
            'products',
            'inventory_details.product_id',
            '=',
            'products.id'
        )
        ->where('doc_type','wo')
        ->whereBetween(
            'inventory_details.created_at',
            [$startDate,$endDate]
        )
        ->groupBy(
            'inventory_details.product_id',
            'products.title'
        )
        ->selectRaw("
            products.title,
            SUM(quantity) as total
        ")
        ->orderByDesc('total')
        ->limit(5)
        ->get();
}
}
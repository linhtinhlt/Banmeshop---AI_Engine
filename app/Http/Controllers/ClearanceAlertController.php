<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\SaleProgram; // Nhớ tạo Model cho bảng này nhé
use App\Models\SaleProgramItem;
use App\Services\InventoryWarningService;
use App\Models\Warehouse;
use Carbon\Carbon;

class ClearanceAlertController extends Controller
{
    public function warnings(Request $request, InventoryWarningService $service)
    {
        // =========================
        // PARAMS
        // =========================
        $whId   = (int) $request->get('wh_id', 1);
        $q      = trim($request->get('q', ''));
        $ageMin = (int) $request->get('age_min', 30);

        $filters = [
            'trend' => $request->get('trend', 'all'),
            'risk'  => $request->get('risk', 'all')
        ];

        $warehouses = Warehouse::where('status', 'active')->get();

        $weekStart = date('Y-m-d', strtotime('monday this week'));

        // =========================
        // 🔥 FORECAST (TUẦN ĐÓ)
        // =========================
        $forecastSub = DB::table('replenishment_decisions')
            ->select(
                'product_id',
                DB::raw('MAX(forecast) as forecast')
            )
            ->whereDate('forecast_week_start_date', $weekStart)
            ->groupBy('product_id');

        // =========================
        // 🔥 TỒN (SUM CHUẨN)
        // =========================
        $invSub = DB::table('inventories')
            ->select('product_id', DB::raw('SUM(quantity) as quantity'))
            ->where('wh_id', $whId)
            ->groupBy('product_id');

// =========================
// 🔥 LOAD NHẬP GẦN NHẤT
// (tuổi thật tính ở service)
// =========================
$lastInSub = DB::table(
    'warehouse_in_details'
)

    ->select(
        'product_id',

        DB::raw(
            'MAX(created_at) as last_in_at'
        )
    )

    ->where(
        'wh_id',
        $whId
    )

    ->where(
        'is_deleted',
        0
    )

    ->groupBy(
        'product_id'
    );

// =========================
// 🔥 LOAD NHẬP
// =========================
$fifoMap = DB::table(
    'warehouse_in_details'
)

    ->where(
        'wh_id',
        $whId
    )

    ->where(
        'is_deleted',
        0
    )

    ->orderBy(
        'created_at',
        'asc'
    )

    ->get()

    ->groupBy(
        'product_id'
    );


// =========================
// 🔥 LOAD XUẤT THỰC
// =========================
$moveMap = DB::table(
    'inventory_details'
)

    ->where(
        'wh_id',
        $whId
    )

    ->where(
        'operation',
        -1
    )

    ->orderBy(
        'created_at',
        'asc'
    )

    ->get()

    ->groupBy(
        'product_id'
    );

        // =========================
        // 🔥 KIỂM TRA SẢN PHẨM ĐANG TRONG CTKM (ACTIVE)
        // =========================
        $activeCampaignSub = DB::table('sale_program_items as spi')
            ->join('sale_programs as sp', 'spi.sale_program_id', '=', 'sp.id')
            ->where('sp.status', 'active')
            ->select('spi.product_id', DB::raw('MAX(sp.id) as active_campaign_id'))
            ->groupBy('spi.product_id');

        // =========================
        // BASE QUERY
        // =========================
        $baseQuery = DB::table('products')
            ->leftJoinSub($invSub, 'inv', 'products.id', '=', 'inv.product_id')
            ->leftJoinSub($lastInSub, 'wlast', 'products.id', '=', 'wlast.product_id')
            ->leftJoin('product_classifications as pc', 'products.id', '=', 'pc.product_id')
            ->leftJoinSub(
                $forecastSub,
                'fc',
                function ($join) {

                    $join->on(
                        'products.id',
                        '=',
                        'fc.product_id'
                    )

                    // BZ CZ không lấy forecast
                    ->whereRaw("
                        NOT (
                            pc.abc_class='B'
                            AND pc.xyz_class='Z'
                        )

                        AND NOT (
                            pc.abc_class='C'
                            AND pc.xyz_class='Z'
                        )
                    ");
                }
            )
                        
            // 🔥 THÊM DÒNG NÀY: Join với bảng kiểm tra CTKM
            ->leftJoinSub($activeCampaignSub, 'ac', 'products.id', '=', 'ac.product_id')

            ->whereRaw('COALESCE(inv.quantity, 0) > 0')

            ->select(
                'products.id',
                'products.title as name',
                'products.photo',

                DB::raw('COALESCE(products.price_in, 0) as price_in'),
                DB::raw('COALESCE(products.price, products.price_out, 0) as price_sell'),
                DB::raw('COALESCE(inv.quantity, 0) as stock'),
                DB::raw('COALESCE(fc.forecast, 0) as forecast'),

                'wlast.last_in_at',
                'pc.abc_class',
                'pc.xyz_class',
                
                // 🔥 THÊM DÒNG NÀY: Lấy ID của campaign đang chạy (nếu có)
                'ac.active_campaign_id'
            );

        // =========================
        // 🔥 FILTER TỒN LÂU
        // =========================
        if ($ageMin > 0) {
            $baseQuery->whereRaw("
                wlast.last_in_at IS NOT NULL
                AND DATEDIFF(NOW(), wlast.last_in_at) >= ?
            ", [$ageMin]);
        }

        // 🔍 SEARCH
        if ($q) {
            $baseQuery->where('products.title', 'like', "%$q%");
        }

        // =========================
        // 🔥 ALL DATA → STATS
        // =========================
        $allRows = (clone $baseQuery)->get();

        $allCollection = $allRows
            ->map(fn($item) =>
                $service->transformRow(
                    $item,
                    $filters,
                    $fifoMap,
                    $moveMap
            ))
            ->filter()
            ->values();

        $stats = $service->calcStats($allCollection);
        $stats['total_products'] = $allCollection->count();

        // =========================
        // 🔥 PAGINATE
        // =========================
        $rows = (clone $baseQuery)
            ->orderByRaw('DATEDIFF(NOW(), wlast.last_in_at) DESC')
            ->paginate(20)
            ->withQueryString();

        $collection = collect($rows->items())
            ->map(fn($item) => $service->transformRow($item, $filters, $fifoMap, $moveMap))
            ->filter()
            ->values();

        $rows->setCollection($collection);

        // =========================
        // VIEW
        // =========================
        return view('backend.clearance_alert.index', [
            'active_menu' => 'ai_warnings',

            'breadcrumb' => '
                <li class="breadcrumb-item"><a href="#">AI</a></li>
                <li class="breadcrumb-item active">Cảnh báo & xả hàng</li>
            ',

            'wh_id'      => $whId,
            'q'          => $q,
            'age_min'    => $ageMin,
            'trend'      => $filters['trend'],
            'risk'       => $filters['risk'],
            'warehouses' => $warehouses,

            'rows'  => $rows,
            'stats' => $stats,
        ]);
    }
   // ==========================================
    // 1. CHUYỂN SANG TRANG TẠO CHƯƠNG TRÌNH
    // ==========================================
    public function createCampaign(Request $request)
    {
        $productId = $request->get('product_id');
        $aiDiscount = $request->get('ai_pct', 0);

        $product = Product::findOrFail($productId);

        $suggestedName = "Chiến dịch xả hàng: ".$product->title;

        $existingPrograms = SaleProgram::where('status','active')
            ->orderBy('created_at','desc')
            ->get();

        $active_menu='ai_warnings';

        $breadcrumb='
            <li class="breadcrumb-item"><a href="#">AI</a></li>
            <li class="breadcrumb-item"><a href="'.route('clearance.alert.index').'">Cảnh báo & xả hàng</a></li>
            <li class="breadcrumb-item active">Tạo chiến dịch</li>
        ';

        return view('backend.clearance_alert.create_campaign',compact(
            'product',
            'suggestedName',
            'aiDiscount',
            'existingPrograms',
            'active_menu',
            'breadcrumb'
        ));
    }

    // ==========================================
    // 2. LƯU CHƯƠNG TRÌNH (VÀO CẢ 2 BẢNG)
    // ==========================================

    public function storeCampaign(Request $request)
    {
        $request->validate([
            'program_type'=>'required',
            'product_id'=>'required',
            'discount_pct'=>'required'
        ]);

        DB::beginTransaction();

        try{

            /*
            =====================
            PROGRAM
            =====================
            */
            if($request->program_type=='new'){

                $program=SaleProgram::create([
                    'name'=>$request->name,
                    'start_date'=>$request->start_date,
                    'end_date'=>$request->end_date,
                    'status'=>'active'
                ]);

            }else{

                $program=SaleProgram::findOrFail(
                    $request->existing_program_id
                );

            }


            /*
            =====================
            PRODUCT SALE
            =====================
            */
            $product=Product::findOrFail(
                $request->product_id
            );

            $originalPrice=
                $product->price ??
                $product->price_out;

            $costPrice=
                $product->price_in ?? 0;

            $salePrice=
                $originalPrice *
                (100-$request->discount_pct)/100;


            $saleItem=SaleProgramItem::create([

                'sale_program_id'=>$program->id,

                'product_id'=>$product->id,

                'item_type'=>'sale',

                'original_price'=>$originalPrice,

                'cost_price'=>$costPrice,

                'discount_pct'=>$request->discount_pct,

                'sale_price'=>$salePrice

            ]);


            /*
            =====================
            UPDATE GIÁ MỚI LUÔN
            =====================
            */
            $product->price =
                $salePrice;

            $product->save();

            /*
            =====================
            GIFTS
            =====================
            */
            if($request->gift_product_ids){

                foreach(
                    $request->gift_product_ids
                    as $giftId
                ){

                    SaleProgramItem::create([

                        'sale_program_id'=>$program->id,

                        'product_id'=>$giftId,

                        'item_type'=>'gift',

                        'parent_item_id'=>$saleItem->id,

                        'gift_qty'=>1

                    ]);

                }

            }


            /*
            =====================
            TRACKING
            =====================
            */
            $currentStock=DB::table('inventories')
                ->where('product_id',$product->id)
                ->sum('quantity');


            DB::table('sale_program_trackings')
                ->insert([

                    'sale_program_id'=>$program->id,

                    'sale_item_id'=>$saleItem->id,

                    'product_id'=>$product->id,

                    'wh_id'=>1,

                    'sale_price'=>$salePrice,

                    'cost_price'=>$costPrice,

                    'stock_start'=>$currentStock,

                    'stock_now'=>$currentStock,

                    'qty_sold'=>0,

                    'gift_qty_given'=>0,

                    'revenue_sale'=>0,

                    'capital_recovered'=>0,

                    'created_at'=>now(),

                    'updated_at'=>now()

                ]);


            DB::commit();

            return redirect()
                ->route('clearance.campaign.list');

        }catch(\Exception $e){

            DB::rollBack();

            dd($e->getMessage());

        }
    }

    // ==========================================
    // 3. XEM DANH SÁCH CHƯƠNG TRÌNH (KÈM SỐ LƯỢNG SP)
    // ==========================================
    public function campaignList()
    {
        SaleProgram::where('status','!=','expired')
        ->get()
        ->each(function($p){

            if(
                now()->gt(
                    Carbon::parse($p->end_date)
                        ->endOfDay()
                )
            ){
                $p->update([
                    'status'=>'expired'
                ]);
            }

        });
        // withCount('items') sẽ tự động tạo ra biến $program->items_count
        $programs = SaleProgram::withCount('saleItems')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function($p){

                $p->end_timestamp =
                    \Carbon\Carbon::parse(
                        $p->end_date
                    )
                    ->endOfDay()
                    ->timestamp;

                return $p;
            });
        
        // Khai báo menu active và breadcrumb
        $active_menu = 'ai_promotion'; 
        $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">AI</a></li>
            <li class="breadcrumb-item"><a href="'.route('clearance.alert.index').'">Cảnh báo & xả hàng</a></li>
            <li class="breadcrumb-item active" aria-current="page">Danh sách chương trình</li>
        ';

        return view('backend.clearance_alert.campaign_list', compact(
            'programs', 'active_menu', 'breadcrumb'
        ));
    }

    public function deleteCampaign($id)
    {
        try{

            // chỉ xóa nếu bảng thực sự tồn tại
            DB::table('sale_program_trackings')
                ->where('sale_program_id',$id)
                ->delete();

            DB::table('sale_program_items')
                ->where('sale_program_id',$id)
                ->delete();

            SaleProgram::where('id',$id)->delete();

            return redirect()
                ->route('clearance.campaign.list')
                ->with('success','Đã xóa chiến dịch thành công!');

        }catch(\Exception $e){

            dd($e->getMessage());

        }
    }

    public function campaignDetail($id)
    {
        $program = SaleProgram::findOrFail($id);

        /*
        ======================
        SALE PRODUCTS
        ======================
        */
        $items = DB::table('sale_program_trackings as t')

            ->join(
                'sale_program_items as i',
                't.sale_item_id',
                '=',
                'i.id'
            )

            ->join(
                'products as p',
                'i.product_id',
                '=',
                'p.id'
            )

            ->where(
                'i.item_type',
                'sale'
            )

            ->where(
                't.sale_program_id',
                $id
            )

            ->select(
                't.*',

                'i.id as item_id',

                'i.sale_price',

                'p.title',

                'p.photo'
            )

            ->get();


        /*
        ======================
        GIFTS
        ======================
        */
        foreach($items as $item){

            $item->gifts =

                DB::table('sale_program_items as g')

                ->join(
                    'products as p',
                    'g.product_id',
                    '=',
                    'p.id'
                )

                ->where(
                    'g.parent_item_id',
                    $item->item_id
                )

                ->where(
                    'g.item_type',
                    'gift'
                )

                ->select(
                    'g.*',

                    'p.title',

                    'p.photo'
                )

                ->get();

        }

        $totalStockStart = $items->sum('stock_start');
        $totalSold = $items->sum('qty_sold');

        $totalRevenue = $items->sum('revenue_sale');

        $totalRecover = $items->sum('capital_recovered');

        $totalProfit = $totalRevenue - $totalRecover;

        $totalCapitalLocked = $items->sum(
                fn($item) => $item->stock_start * $item->cost_price);

        $active_menu='ai_promotion';

        $breadcrumb='
            <li class="breadcrumb-item"><a href="#">AI</a></li>
            <li class="breadcrumb-item">
                <a href="'.route('clearance.campaign.list').'">
                    Chương trình
                </a>
            </li>
            <li class="breadcrumb-item active">
                Theo dõi chiến dịch
            </li>
        ';

        $program->end_timestamp =
            \Carbon\Carbon::parse(
                $program->end_date
            )
            ->endOfDay()
            ->timestamp;
        return view(
            'backend.clearance_alert.campaign_detail',

            compact(
                'program',
                'items',
                'totalStockStart',
                'totalSold',
                'totalRevenue',
                'totalRecover',
                'totalProfit',
                'totalCapitalLocked',

                'active_menu',
                'breadcrumb'
            )
        );
    }

 public function toggleStatus($id)
{
    $program = SaleProgram::findOrFail($id);

    // =========================
    // AUTO EXPIRED
    // ========================

    if(now()->gt(
        Carbon::parse($program->end_date)->endOfDay()
    ))
    {
        $program->status = 'expired';
        $program->save();

        return response()->json([
            'success' => true,
            'status' => 'expired',
            'message' => 'Chương trình đã hết hạn'
        ]);
    }

    // =========================
    // TOGGLE
    // =========================
    $program->status =
        $program->status == 'active'
        ? 'inactive'
        : 'active';

    // SAVE DB
    $program->save();

    return response()->json([

        'success' => true,

        'status'  => $program->status,

        'message' => $program->status == 'active'
                        ? 'Đã bật chương trình'
                        : 'Đã dừng chương trình'

    ]);
}
}
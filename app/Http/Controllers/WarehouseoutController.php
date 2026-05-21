<?php

namespace App\Http\Controllers;


use Illuminate\Support\Facades\DB;
use App\Models\Inventory;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Warehouseout;
use App\Models\SupTransaction; 
use App\Models\WarehouseoutDetail;
use App\Models\Bankaccount;
use App\Models\BankTransaction;
use App\Models\FreeTransaction;
use App\Models\UGroup;
use App\Models\User;
use App\Models\InventoryDetail;
use App\Models\OrderTrans;
use Illuminate\Support\Facades\Log;
use App\Services\WarehouseOutService;
use App\Services\InvoiceOutService;
class WarehouseoutController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $pagesize;
    public function __construct( )
    {
        $this->pagesize = env('NUMBER_PER_PAGE','20');
        $this->middleware('auth');
    }
    public function exportInvoiceFromWarehouseOut(Request $request)
    {
        // Kiểm tra quyền
        if (!$this->check_function('warout_add')) {
            return redirect()->route('unauthorized');
        }
         $id = $request->id;
        $warehouseOut = Warehouseout::find($id);

        if (!$warehouseOut) {
            return back()->with('error', 'Không tìm thấy phiếu xuất kho');
        }

        // Kiểm tra đã có hóa đơn chưa
        if ($warehouseOut->invoice) {
            return back()->with('error', 'Phiếu xuất đã có hóa đơn!');
        }

        try {
            $invoice = app(InvoiceOutService::class)->storeToDatabaseFromWarehouseOut($warehouseOut);
            $warehouseOut->invoice_id = $invoice->id;
            $warehouseOut->save();
            return redirect()->route('invoiceout.show', $invoice->id)
                ->with('success', 'Đã tạo bản nháp hóa đơn từ phiếu xuất kho.');
        } catch (\Exception $e) {
            return back()->with('error', 'Lỗi tạo hóa đơn: ' . $e->getMessage());
        }
    }
    public function publishItcctv(Request $request)
    {
        
        $func = "warout_add";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $this->validate($request,[
            'id'=>'numeric|required',
             
        ]);
        //
        $wo_id = $request->id;
        $wo = \App\Models\Warehouseout::find($wo_id);
        if(!$wo)
            return back()->with('error','Không tìm thấy dữ liệu');
        $helpController = new \App\Http\Controllers\HelpController();
        $re = $helpController->send_invoice($wo_id,$wo->uiid);
        //  dd($re);
        if($re)
        {
            $wo->is_global = 1;
            $wo->save();
            return redirect()->route('warehouseout.index')->with('success','Lưu thành công!');
        }
        else
        {
            return redirect()->route('warehouseout.index')->with('success','Lưu thất bại!');
        }
        
    }
    public function today(Request $request)
    {
        $func = "warout_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        //
        // dd($request->datepicker);
        $data['active_menu']="wo_list";
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item active" aria-current="page"> Danh sách xuất kho </li>';
        
        
        $data['date1']   = date("Y-m-d");
        $date1 = date("Y-m-d");
        $data['date2'] =  date("Y-m-d");
        $date2 = date("Y-m-d");
         
        if(isset($request->customer_id))
            $data['customer_id'] = $request->customer_id;
        else
            $data['customer_id'] = 0;
        $where = "";
        if($data['customer_id'] != 0)
        {
            $where=" customer_id = ".$data['customer_id'];
        }    
        
        if(isset($date1) && isset($date2) )
        {
            if($where != "")
                $where .= ' and ';
            $where.=" datediff( created_at , '".$date1."')>= 0 and datediff(created_at , '".$date2."')<= 0";
        }
        if($where != "")
            $where = " where ".$where;
        
        $query = " (select id from warehouseouts ".$where.") as b ";
        // dd($query);
        $data['warehouseouts'] = DB::table('warehouseouts')
        ->select ('warehouseouts.*'   )
        ->join(\DB::raw($query),'warehouseouts.id','=','b.id')
        ->orderBy('id','desc')
        ->paginate($this->pagesize)->withQueryString();


        // $data['warehouseouts']=warehouseout::orderBy('id','DESC')->paginate($this->pagesize);
        // $data['customers'] = \App\Models\User::where('role','customer')->orWhere('role','supcustomer')->get();
        return view('backend.warehouseouts.index', $data);
    }
    public function index(Request $request)
    {
        $func = "warout_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        //
        // dd($request->datepicker);
        $data['active_menu']="wo_list";
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item active" aria-current="page"> Danh sách xuất kho </li>';
    
        if (isset($request->date1)) {
            $data['date1'] = trim($request->date1); 
            $data['date1'] = str_replace('/', '-', $data['date1']); // Chuyển dấu "/" thành "-"
            
            // Chuyển đổi từ dd-mm-yyyy sang yyyy-mm-dd
            $parts = explode('-', $data['date1']);
            if (count($parts) === 3) {
                $data['date1'] = "{$parts[2]}-{$parts[1]}-{$parts[0]}"; 
            } else {
                $data['date1'] = date("Y-m-d", strtotime("-12 month")); // Mặc định nếu lỗi
            }
        } else {
            $data['date1'] = date("Y-m-d", strtotime("-12 month"));
        }
        
        if (isset($request->date2)) {
            $data['date2'] = trim($request->date2);
            $data['date2'] = str_replace('/', '-', $data['date2']);
            
            $parts = explode('-', $data['date2']);
            if (count($parts) === 3) {
                $data['date2'] = "{$parts[2]}-{$parts[1]}-{$parts[0]}";
            } else {
                $data['date2'] = date("Y-m-d"); // Mặc định nếu lỗi
            }
        } else {
            $data['date2'] = date("Y-m-d");
        }

      
         
        if(isset($request->customer_id))
            $data['customer_id'] = $request->customer_id;
        else
            $data['customer_id'] = 0;
        $where = "";
        if($data['customer_id'] != 0)
        {
            $where=" customer_id = ".$data['customer_id'];
        }    
        
        if( 1)
        {
            if($where != "")
                $where .= ' and ';
            $where.=" datediff( created_at , '". $data['date1']."')>= 0 and datediff(created_at , '". $data['date2']."')<= 0";
        }
        if($where != "")
            $where = " where ".$where;
        
        $query = " (select id from warehouseouts ".$where.") as b ";
        // dd($query);
        $data['warehouseouts'] = DB::table('warehouseouts')
        ->select ('warehouseouts.*'   )
        ->join(\DB::raw($query),'warehouseouts.id','=','b.id')
        ->orderBy('id','desc')
        ->paginate($this->pagesize)->withQueryString();


        // $data['warehouseouts']=warehouseout::orderBy('id','DESC')->paginate($this->pagesize);
        // $data['customers'] = \App\Models\User::where('role','customer')->orWhere('role','supcustomer')->get();
        return view('backend.warehouseouts.index', $data);

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        $func = "warout_add";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $active_menu="wo_add";
        $breadcrumb = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Ds xuất kho</a></li>
        <li class="breadcrumb-item active" aria-current="page"> thêm mới </li>';
        $warehouses = Warehouse::where('status','active')->orderBy('id','ASC')->get();
        $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
        $deliveries= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
        // $ugroups=UGroup::where('status','active')->orderBy('id','ASC')->get();
        $user = auth()->user();
        return view('backend.warehouseouts.create',compact('breadcrumb','active_menu', 'warehouses','bankaccounts','user','deliveries'));

    }

    public function createCampaign()
    {
        $func = "warout_add";

        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $active_menu = "wo_add";

        $breadcrumb = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item active">
            Bán hàng chiến dịch
        </li>';

        $warehouses =
            Warehouse::where('status','active')
                ->orderBy('id','ASC')
                ->get();

        $bankaccounts =
            Bankaccount::where('status','active')
                ->orderBy('id','ASC')
                ->get();

        $deliveries =
            User::where('role','delivery')
                ->where('status','active')
                ->orderBy('id','ASC')
                ->get();

        $user = auth()->user();


        return view(
            'backend.warehouseouts.create_campaign',
            compact(
                'breadcrumb',
                'active_menu',
                'warehouses',
                'bankaccounts',
                'user',
                'deliveries'
            )
        );
    }
    /**
     * Store a newly created resource in storage.
     */
    public function save_warehouseout(Request $request)
    {
        $func = "warout_add";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $data = $request->importDoc;
        // return $data;
        $customer = \App\Models\User::find($data['customer_id']);
        $deb_before = $customer->budget;

        $totalbankpaid = $data['paid_amount'];
        $totalbudgetpaid = 0;
        if($customer->budget > 0 && $data['paid_amount'] < $data['final_amount'])
        {
            if($customer->budget + $data['paid_amount']  >= $data['final_amount'])
            {
                $totalbudgetpaid = ( $data['final_amount'] - $data['paid_amount'] );
                $data['paid_amount']  =  $data['final_amount'];
                 
            }
            else
            {
                $data['paid_amount']  =  $data['paid_amount'] +  $customer->budget;
                $totalbudgetpaid  =  $customer->budget;
            }
        }
       
        if($data['paid_amount'] == $data['final_amount'])
            $data['is_paid'] = 1;
        else
            $data['is_paid'] = 0;
       
        $user = auth()->user();
        $data['vendor_id'] = $user->id;
        if ($data['discount_amount'] == null)
            $data['discount_amount']=0;
        if ($data['shipcost'] == null)
            $data['shipcost']=0;
        ///check product inventory//////
        $details = $request->products;
        foreach ($details as $detail)
        {
            
            $pro_inventory = Inventory::where('product_id',$detail['id'])->where('wh_id', $data['wh_id'])->first();
            if(!$pro_inventory || $pro_inventory->quantity < $detail['quantity'] )
            {
                // return 1;
                return response()->json(['msg'=>'Số lượng trong kho không đủ','status'=>false]);
            }
              ////update series for each product
              $series =  explode(",",  $detail['seri']);
              $count_n =0;
              if($detail['seri']!= '')
              {
                  $count_n =count($series );
              }
            
              
              $counts_n = \DB::select("select count(id) as tong from warehousein_detail_series where product_id = ".$detail['id'].' and is_sold = 0');

              $counts_n = $counts_n[0]->tong;
              if($count_n > $counts_n )
              {
                    // return 2;
                    return response()->json(['msg'=>'Số lượng seri trong đơn lớn hơn trong kho!','status'=>false]);
              }
              if($count_n > $detail['quantity'] )
              {
                    // return 3;
                    return response()->json(['msg'=>'số seri lớn hơn số trong kho','status'=>false]);
              }
              if($count_n > 0)
              {
                    foreach ($series as $seri)
                    {
                        $seri = trim($seri);
                        if ($seri == '')
                        continue;
                        $query ='select * from warehousein_detail_series where seri ="'.$seri.'" and is_sold = 0 and product_id ='.$detail['id'];
                        $rows = \DB::select($query);
                        if(count($rows) == 0)
                        {
                            // return 5;
                            return response()->json(['msg'=>'Số sp không seri lớn hơn số sp không seri trong kho','status'=>false]);
                        }
                            
                    } 
              }
             
              //so hang khong co seri ton kho
              $n_noseri = $pro_inventory->quantity - $counts_n ;
              //so hang khong co seri xuat kho
              $sold_noseri =$detail['quantity'] - $count_n;
              if($sold_noseri > $n_noseri) //neu so hang ban ko seri > so hàng tonkho thi false
              {
                    // return 4;
                    return response()->json(['msg'=>'Seri không có trong kho','status'=>false]);
              }

        }
        ///save product detail ////////////
        ////average price///////////////////
        \DB::beginTransaction();
        // try {
                $count_item = 0;
                foreach ($details as $detail)
                {
                    $count_item += $detail['quantity'];
                }
                $cost_extra = ($data['discount_amount'])/ $count_item ;
                $data['cost_extra'] = $cost_extra ;
                $data['bankpayment'] = $totalbankpaid;
                $data['debtbefore'] = $deb_before;
                $data['debtafter'] =  $deb_before - $data['final_amount'];

                $wo = Warehouseout::c_create($data);
            
                // return $wi;
                // dd($wo);
                ////////////////////////////////////
                foreach ($details as $detail)
                {
                    $product_detail['wo_id'] = $wo->id;
                    $product_detail['wh_id'] = $data['wh_id'];
                    $product_detail['product_id']= $detail['id'];
                    $product_detail['quantity'] = $detail['quantity'];
                    $product_detail['price'] = $detail['price'];
                    $product_detail['operation'] = -1;
                    $product_detail['doc_id'] = $wo->id;
                    //tim pre balance
                    $inv = \App\Models\Inventory::where('product_id',$detail['id'])
                        ->where('wh_id',$data['wh_id'])
                        ->first();
                    if( $inv)
                        $product_detail['prebalance'] =$inv->quantity;
                    else
                        $product_detail['prebalance'] = 0;
                    //save expired days
                    $product = Product::find($detail['id']);
                    $start_date = date('Y-m-d H:i:s');
                    if($product->expired)
                    {
                        $strday = '+' . $product->expired*30 .' days';
                        $end_date = date("Y-m-d 23:59:59", strtotime( $strday, strtotime($start_date)));
                        $product_detail['expired_at'] = $end_date;
                    }
                    $in_ids=array();

                    // return ($in_ids);
                    //decrease stock
                    ////update series for each product
                    $series =  explode(",",  $detail['seri']);
                    $count_n =0;
                    if($detail['seri']!= '')
                    {
                        $count_n =count($series );
                    }
                    $counts_n = \DB::select ("select count(id) as tong from warehousein_detail_series where product_id = ".$detail['id'].' and is_sold = 0'); 
                    $counts_n = $counts_n[0]->tong;
                    //so hang khong co seri xuat kho
                    $sold_noseri =$detail['quantity'] - $count_n;
                    Inventory::subProductInv($product_detail['product_id'], $data['wh_id'], $detail['quantity'], $product_detail['price'], $cost_extra);
                    $in_ids = Inventory::updateWarehouseLastIn($product_detail['product_id'], $data['wh_id'],$sold_noseri);
                    
                    foreach ($series as $seri)
                    {
                        $seri = trim ($seri);
                        if ($seri == '')
                            continue;
                        $wi_seri = \App\Models\WarehouseinDetailSeries::where('seri',$seri)
                            ->where('product_id',$detail['id'])->where('is_sold',0)->first();
                        $wi_seri->is_sold = 1;
                        $wi_seri->save();
                        $data_seri['wo_id'] = $wo->id;
                        $data_seri['seri'] = $seri;
                        $data_seri['product_id'] = $detail['id'];
                        $data_seri['in_id'] = $wi_seri->id;
                        $data_seri['doc_type'] = 'wo';
                        \App\Models\WarehouseoutDetailSeries::create($data_seri);
                        $detail_in = \App\Models\WarehouseInDetail::where('doc_id',$wi_seri->wi_id)
                        ->where('is_deleted',0)
                            ->where('product_id',$wi_seri->product_id)->first();
                        $in_id = Inventory::updateWarehouseInDetails($product_detail['product_id'], $data['wh_id'],$detail_in);
                        array_push($in_ids, $in_id);
                    }
                    $product_detail['in_ids'] = json_encode($in_ids);
                    $product_detail['doc_type']='wo'; //loai xuat la phieu xuat ban hang
                    WarehouseoutDetail::c_create($product_detail,$cost_extra);
                    InventoryDetail::create($product_detail);
                                    
                }
            
                ///create SupTransaction
                $sps = SupTransaction::createSubTrans($wo->id,'wo',-1,$data['final_amount'], $data['customer_id']);
             
                $wo->suptrans_id = $sps->id;
                ///create paid transaction
                if( $totalbankpaid > 0)
                {
                    $bank_doc = BankTransaction::insertBankTrans($user->id,$data['bank_id'],1,$wo->id,'wo',$totalbankpaid );
                    SupTransaction::createSubTrans($bank_doc->id,'fi',1, $totalbankpaid , $data['customer_id']); 
                    $in_ids=array();
                    $in_id = new \App\Models\Number();
                    $in_id->id = $bank_doc->id;
                    array_push($in_ids,$in_id);
                    $wo->paidtrans_ids = json_encode($in_ids);
        
                }
            ///create ship invocie ///////////
            if($data['shipcost'] > 0)
            {
                    $fts= FreeTransaction::addFreeTrans($data['shipcost'],$data['bank_id'],-1,'ship',$user->id);
                    $wo->shiptrans_id = $fts->id;
                    BankTransaction::insertBankTrans($user->id,$data['bank_id'],-1,$fts->id,'fi',$data['shipcost']);
            }
            //luu uiid cho phieu xuat
            $detail = \App\Models\SettingDetail::find(1);
            if($detail->itcctv_email != '')
            {
                    $md5string = md5($detail->itcctv_email . '_'.$wo->id);
                    $wo->uiid   = $formattedString = implode('-', str_split($md5string, 4));;
            }
            
            $wo->save();
            
            $content = 'thêm đơn bán hàng' ;
            \App\Models\Log::insertLogNew($content,$wo->id,'wo',$user->id);
            // return $wo;
            $html = $this->print_invoice($wo->id);
            DB::commit();
            return response()->json(['html'=> $html,'msg'=>'Thêm đơn hàng thành công!','status'=>true]);
        // }
        // catch (\Exception $e) {
        //     \DB::rollback(); // Quay lại trạng thái trước đó nếu có lỗi
        //     \Log::error('Lỗi khi lưu đơn xuất kho: ' . $e->getMessage());
        //     return response()->json(['msg'=>$e->getMessage(),'status'=>false]);
        //     // return response()->json(['status'=>false,'msg' => 'Có lỗi xảy ra khi lưu đơn xuất kho.'], 500);
        // }
    }
    
    public function store(Request $request, WarehouseOutService $service)
    {
        $func = "warout_add";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $result = $service->create($request);

        if (!$result['status']) {
            return response()->json([
                'msg' => $result['msg'],
                'status' => false
            ]);
        }

        // Tùy vào tình huống, bạn có thể chọn có hoặc không render HTML:
       
        $html = app(WarehouseoutController::class)->print_invoice($result['data']['warehouse_out_id']);
        return response()->json([
            'msg' => $result['msg'],
            'status' => true,
            'html' => $html
        ]);
       

        
    }

    // public function store(Request $request)
    // {
    //     //
    //     $this->validate($request,[
    //         'importDoc.final_amount'=>'numeric|required',
    //         'importDoc.discount_amount'=>'numeric|nullable',
    //         'importDoc.shipcost'=>'numeric|nullable',
    //         'importDoc.paid_amount'=>'numeric|required',
    //     ]);
    //     return $this->save_warehouseout($request);
    
        
       
    // }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $func = "warout_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $warehouseout = Warehouseout::find($id);
        if($warehouseout)
        {
// ///////////them code de hien qr online //////////////////
            $defaultbank = \App\Models\Bankaccount::where('is_default',1)->first();
            $customer = User::find($warehouseout->customer_id);
            $amount = $customer->budget;
            $order = null;
            if($amount <= 0 &&  $defaultbank )
            {
               
                $amount = - $amount;
                $order = OrderTrans::where('order_id',$warehouseout->customer_id)->where('item_code','budget')
                ->where('status','Unpaid')->orderBy('id','desc')->first();
                if(!$order)
                {
                    
                    $order = OrderTrans::create([
                        'code' => 'BUD' . str_pad($warehouseout->customer_id, 9, '0', STR_PAD_LEFT),
                        'item_code' => 'budget',
                        'order_id' => $warehouseout->customer_id,
                        'price' => $amount,
                        'status' => 'Unpaid',
                    ]);
                }
                else
                {
                    $order->price = $amount ;
                    $order->save();
                }
            }
// ///////////them code de hien qr online //////////////////
            // $sup_trans = \App\Models\SupTransaction::where('doc_type','wo')->where('doc_id',$warehouseout->id)->first();
          
            // if ( $amount_after_trans == $amount_before_trans && $amount_after_trans > 0 )
            // {
            //     $amount_after_trans = $amount_before_paid;
            // }
            $active_menu="wo_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Ds xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page"> Xem chi tiết</li>';
            if($warehouseout->status == 'active')
            {
                $sup_trans = \App\Models\SupTransaction::where('doc_type','wo')->where('doc_id',$warehouseout->id)->where('is_delete',0)->first();
            
                $paid_amount = $warehouseout->paid_amount;
                $buyer =  \App\Models\User::find($warehouseout->customer_id);
                 $amount_before_paid = $sup_trans->total  ;
   
                $amount_before_trans = $warehouseout->debtbefore;
                $amount_after_trans = $warehouseout->debtafter;
                $paid_amount = $warehouseout->bankpayment;
          
                $wo_details = WarehouseoutDetail::where('wo_id',$id)->where('is_deleted',0)->where('doc_type','wo')->get();
                foreach($wo_details as $wi_detail)
                {
                    $series = "";
                    $i = 0;
                    $wo_seris = \DB::select("select seri from warehouseout_detail_series where wo_id =".$wi_detail->wo_id ." and doc_type='wo' and product_id = ".$wi_detail->product_id );
                    foreach($wo_seris as $wo_seri)
                    {
                        if ($i > 0)
                            $series .= ",";
                        $series .= $wo_seri->seri;
                        $i ++;
                    }
                    $wi_detail->series = $series;
                }
                $in_ids = json_decode($warehouseout->returned_ids);
                $return_wos = null;
                $sum_return = 0;
                if($warehouseout->status =='active' && $in_ids && count($in_ids) > 0)
                {
                    // dd($in_ids);
                    $ids = collect($in_ids)->pluck('id')->toArray();
                    $return_wos =  \App\Models\Warehouseout::whereIn('id', $ids)->where('status','returned')->get();
                    foreach($return_wos as $return_wo)
                    {
                        $sum_return += $return_wo->final_amount;
                    }
                    foreach ($return_wos as $return_wo)
                    {
                        $return_wo->details = \App\Models\WarehouseoutDetail::where('wo_id',$return_wo->id)
                            ->where('is_deleted',0)->where('doc_type','wor')->get();
                            
                        foreach( $return_wo->details as $wi_detail)
                        {
                            $series = "";
                            $i = 0;
                            $wi_seris = \DB::select("select seri from warehouseout_detail_series where wo_id =".$wi_detail->wo_id ." and doc_type='wor' and product_id = ".$wi_detail->product_id );
                            foreach($wo_seris as $wo_seri)
                            {
                                if ($i > 0)
                                    $series .= ",";
                                $series .= $wo_seri->seri;
                                $i ++;
                            }
                            $wi_detail->series = $series;
                        }
                    }
                   
                }
                return view('backend.warehouseouts.show',compact('order','breadcrumb','warehouseout','active_menu','wo_details','amount_after_trans','amount_before_trans','amount_before_paid','paid_amount','sum_return','return_wos','defaultbank'));
            }
            else
            {
                if($warehouseout->status == 'returned' )
                {
                    // $sup_trans = \App\Models\SupTransaction::where('doc_type','wr')->where('doc_id',$warehouseout->id)->first();
                    $sup_trans = \App\Models\SupTransaction::whereIn('doc_type', ['wor', 'wr'])
                        ->where('doc_id', $warehouseout->id)
                        ->where('is_delete', 0)
                        ->first();

                    $paid_amount = $warehouseout->paid_amount;
                    $buyer =  \App\Models\User::find($warehouseout->customer_id);
                     $amount_before_paid = $sup_trans->total  ;
                    $amount_before_trans =  $sup_trans->total - $sup_trans->operation* $sup_trans->amount;
                    $amount_after_trans = $sup_trans->total   +  $warehouseout->paid_amount;
                    $amount_after_trans = $buyer->budget;

                    $wo_details = \App\Models\WarehouseoutDetail::where('wo_id',$id)->where('doc_type','wor')->where('is_deleted',0)->get();
                    foreach($wo_details as $wi_detail)
                    {
                        $series = "";
                        $i = 0;
                        $wi_seris = \DB::select("select seri from warehouseout_detail_series where wo_id =".$wi_detail->wo_id ." and doc_type='wor' and product_id = ".$wi_detail->product_id );
                        foreach($wi_seris as $wi_seri)
                        {
                            if ($i > 0)
                                $series .= ",";
                            $series .= $wi_seri->seri;
                            $i ++;
                        }
                        $wi_detail->series = $series;
                    }
                    $in_ids = json_decode($warehouseout->returned_ids);
                    $ids = collect($in_ids)->pluck('id')->toArray();
                    $original_wo = \App\Models\Warehouseout::whereIn('id', $ids)->where('status','active')->first();
                 
                    return view('backend.warehouseouts.showreturn',compact('breadcrumb','warehouseout','active_menu','wo_details','amount_after_trans','amount_before_trans','amount_before_paid','original_wo'));

                }
                else
                {
                    $dout = \App\Models\DOut::where('outid',$id)->orderBy('id','desc')->first();
                    return $this->showold( $dout->id);
                }
               
            }
           
           
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }
    }
    // public function copy_warehouseout($id)
    // {
    //     $old_wo = \App\Models\Warehouseout::with('details')->findOrFail($id);
    //     $dout = \App\Models\DOut::where('outid',$id)->orderBy('id','desc')->first();
    //     $wo_details = \App\Models\DOutdetail::where('wo_id',$id)->get();
    //     // Tạo dữ liệu mới dựa trên phiếu gốc
    //     $new_data = $old_wo->toArray();

    //     // Gỡ bỏ các trường không cần thiết
    //     unset($new_data['id'],  $new_data['suptrans_id'], $new_data['paidtrans_ids'], $new_data['shiptrans_id']);

    //     // Cập nhật lại thông tin cần thiết cho phiếu mới
    //     $new_data['created_at'] = now();
    //     $new_data['updated_at'] = now();
    //     $new_data['is_paid'] = 0;
    //     $new_data['paid_amount'] = 0;
    //     $new_data['debtbefore'] = \App\Models\User::find($old_wo->customer_id)->budget;
    //     $new_data['debtafter'] = $new_data['debtbefore'] - $new_data['final_amount'];
    //     $new_data['vendor_id'] = auth()->id();

    //     // Bắt đầu transaction
    //     \DB::beginTransaction();

    //     try {
    //         // Tạo phiếu xuất mới
    //         $new_wo = \App\Models\Warehouseout::create($new_data);

    //         // Lặp qua chi tiết sản phẩm và tạo mới
    //         foreach ($old_wo->details as $detail) {
    //             $new_detail = $detail->toArray();

    //             unset($new_detail['id'], $new_detail['created_at'], $new_detail['updated_at']);
    //             $new_detail['wo_id'] = $new_wo->id;
    //             $new_detail['doc_id'] = $new_wo->id;
    //             $new_detail['doc_type'] = 'wo';

    //             // Nếu có in_ids thì copy lại
    //             if ($detail->in_ids) {
    //                 $new_detail['in_ids'] = $detail->in_ids;
    //             }

    //             // Tạo chi tiết sản phẩm
    //             \App\Models\WarehouseoutDetail::create($new_detail);

    //             // Nếu có series, copy sang bảng series
    //             $series_list = \App\Models\WarehouseoutDetailSeries::where('wo_id', $old_wo->id)
    //                 ->where('product_id', $detail->product_id)->get();

    //             foreach ($series_list as $series) {
    //                 \App\Models\WarehouseoutDetailSeries::create([
    //                     'wo_id' => $new_wo->id,
    //                     'seri' => $series->seri,
    //                     'product_id' => $series->product_id,
    //                     'in_id' => $series->in_id,
    //                     'doc_type' => 'wo',
    //                 ]);
    //             }
    //         }

    //         // Log lại hành động
    //         $content = 'Copy phiếu xuất từ ID ' . $id;
    //         \App\Models\Log::insertLogNew($content, $new_wo->id, 'wo', auth()->id());

    //         \DB::commit();

    //         return response()->json(['status' => true, 'msg' => 'Copy phiếu xuất thành công', 'id' => $new_wo->id]);
    //     } catch (\Exception $e) {
    //         \DB::rollback();
    //         \Log::error('Lỗi copy phiếu xuất: ' . $e->getMessage());
    //         return response()->json(['status' => false, 'msg' => 'Lỗi copy phiếu xuất: ' . $e->getMessage()]);
    //     }
    // }
    public function showold(string $id)
    {
        //
        $func = "warout_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $warehouseout = \App\Models\DOut::find($id);
        if($warehouseout)
        {
            $active_menu="i_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Ds xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page"> Xem chi tiết</li>';
            $wo_details = \App\Models\DOutdetail::where('wo_id',$id)->get();
            return view('backend.warehouseouts.showold',compact('breadcrumb','warehouseout','active_menu','wo_details'));
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }
    }
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
        $func = "warout_edit";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

          $oldWO = WarehouseOut::find($id);
        if (!$oldWO   ) {
               return redirect()->back()->with('error', 'Không tìm thấy phiếu xuất !');
           
        }
        if($invoice_id = $oldWO->invoice )
        {
            return redirect()->back()->with('error', 'Đã có hóa đơn, hãy vào xóa hóa đơn!');
        }
        $warehouseout = Warehouseout::find($id);
        if($warehouseout && $warehouseout->status == 'returned')
        {
            return $this->editreturn( $id);
        }
        if($warehouseout && $warehouseout->status == 'active')
        {
            $active_menu="wo_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page"> điều chỉnh phiếu bán hàng </li>';
            $warehouses = Warehouse::where('status','active')->orderBy('id','ASC')->get();
            $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
            $deliveries= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
        
            $paid_trans = null;
            $ship_trans = null;
            $bank_id = 0;
            $ship_amount = 0;
            $bankpaid = 0;
            if($warehouseout->paidtrans_ids)
            {
                $id_ins = json_decode($warehouseout->paidtrans_ids); 
                foreach ($id_ins as $id_in)
                {
                    $paidtrans = BankTransaction::where('id',$id_in->id)->first();
                    $bank_id = $paidtrans->bank_id;
                    $bankpaid += $paidtrans->total;

                }
               
              
            }   
            if($warehouseout->shiptrans_id)
            {
                $shiptrans = FreeTransaction::where('id',$warehouseout->shiptrans_id)->first();
                $bank_id = $shiptrans->bank_id;
                $ship_amount = $shiptrans->total;
            }   
            $user = auth()->user();
          
                     
            return view('backend.warehouseouts.edit',compact('breadcrumb','warehouseout','active_menu','warehouses','bankaccounts','user','bank_id','ship_amount','deliveries','bankpaid'));
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }

    }

    public function editreturn(string $id)
    {
        //
        $func = "warout_edit";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

         
        $warehouseout = Warehouseout::find($id);
        if($warehouseout && $warehouseout->status == 'returned')
        {
            $active_menu="wo_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page"> điều chỉnh phiếu trả hàng </li>';
            $warehouses = Warehouse::where('status','active')->orderBy('id','ASC')->get();
            $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
            $deliveries= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
        
            $paid_trans = null;
            $ship_trans = null;
            $bank_id = 0;
            $ship_amount = 0;
            $bankpaid = 0;
            if($warehouseout->paidtrans_ids)
            {
                $id_ins = json_decode($warehouseout->paidtrans_ids); 
                foreach ($id_ins as $id_in)
                {
                    $paidtrans = BankTransaction::where('id',$id_in->id)->first();
                    $bank_id = $paidtrans->bank_id;
                    $bankpaid += $paidtrans->total;

                }
            }   
            if($warehouseout->shiptrans_id)
            {
                $shiptrans = FreeTransaction::where('id',$warehouseout->shiptrans_id)->first();
                $bank_id = $shiptrans->bank_id;
                $ship_amount = $shiptrans->total;
            }   
            $user = auth()->user();
            $returned_ids  = json_decode($warehouseout->returned_ids);
            $returned_id = $returned_ids[0]->id;
            $warehouseoutreturn = Warehouseout::find($returned_id);
         
            return view('backend.warehouseouts.editreturn',compact('breadcrumb','warehouseout','active_menu','warehouses','bankaccounts','user','bank_id','ship_amount','deliveries','warehouseoutreturn','bankpaid'));
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }

    }

    public function deliveryPrint($id)
    {
        $warehouseout = Warehouseout::find($id);
        if($warehouseout && $warehouseout->status == 'active')
        {
            $active_menu="wo_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page">phiếu gửi hàng </li>';
           
            return view('backend.warehouseouts.deprint',compact('breadcrumb','warehouseout','active_menu'));
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }
    }
    
    public function getOldProductList(Request $request)
    {
        $this->validate($request,[
            'wo_id'=>'numeric|required',
        ]);
        $wo = \App\Models\Warehouseout::find($request->wo_id);
        if($wo && $wo->status == 'active')
            return $this->getProductListnew($request);
        $wo = \App\Models\DOut::where('outid',$request->wo_id)->orderBy('version','desc')->first();
        $query = "(select id,photo, title,type, price_in,price_out,unit from products ) as p";
        $query1 = "(select product_id ,quantity from inventories where wh_id = ".$wo->wh_id.") as np";
        $products = DB::table('d_outdetails')
        ->select ('d_outdetails.price','d_outdetails.product_id','d_outdetails.quantity', 'p.title','p.photo','p.id','p.type','np.quantity as stock_qty', 'p.unit','p.price_in','p.price_out')
        ->where('wo_id', $wo->id)
        ->leftJoin(\DB::raw($query),'d_outdetails.product_id','=','p.id')
        ->leftJoin(\DB::raw($query1),'d_outdetails.product_id','=','np.product_id')
        ->orderBy('id','ASC')->get();
        foreach($products as $product)
        {
            
            $query = "select b.*,c.id as idg, c.title from (select id, price, ugroup_id from group_prices where product_id = ".$product->id
            ." ) as b left join (select id,title from u_groups) as c on b.ugroup_id = c.id  order by c.id ASC";
            $prices = DB::select($query) ;
      
            $product->groupprice=$prices;
            $oproductseris = \App\Models\WarehouseoutDetailSeries::where('product_id',$product->id)
            ->where('wo_id',$request->wo_id)->where('doc_type','wo')->get();
           $i = 0;
           $series = "";
            

           $iproductseris = \App\Models\WarehouseinDetailSeries::where('product_id',$product->id)
             ->where('is_sold',0)->get();
           
           // $series = "";
           foreach ($iproductseris as $productseri)
           {
               if ($i > 0)
                   $series .= ',';
               $series .= $productseri->seri;
               $i ++;
           }
           $product->series=$series;
        }
        return response()->json(['msg'=>$products,'status'=>true]);
    }
    public function getProductListnew(Request $request)
    {

        $this->validate($request,[
            'wo_id'=>'numeric|required',
        ]);
        $wo = Warehouseout::find($request->wo_id);
        $query = "(select id,photo, title,type,price_in,price_out,unit from products ) as p";
        $query1 = "(select product_id ,quantity from inventories where wh_id = ".$wo->wh_id.") as np";
               
        $products = DB::table('warehouseout_details')
        ->select ('warehouseout_details.price','warehouseout_details.product_id','warehouseout_details.quantity', 'p.title','p.photo','p.id','p.type','p.price_in','p.price_out','np.quantity as stock_qty','p.unit')
        ->where('wo_id',$request->wo_id)->where('doc_type','wo')->where('is_deleted',0)
        ->leftJoin(\DB::raw($query),'warehouseout_details.product_id','=','p.id')
        ->leftJoin(\DB::raw($query1),'warehouseout_details.product_id','=','np.product_id')
        ->orderBy('id','ASC')->get();
        foreach($products as $product)
        {
            $query = "select b.*,c.id as idg, c.title from (select id, price, ugroup_id from group_prices where product_id = ".$product->id
            ." ) as b left join (select id,title from u_groups) as c on b.ugroup_id = c.id  order by c.id ASC";
            $prices = DB::select($query) ;
      
            $product->groupprice=$prices;
            $oproductseris = \App\Models\WarehouseoutDetailSeries::where('product_id',$product->id)
             ->where('wo_id',$request->wo_id)->where('doc_type','wo')->get();
            $i = 0;
            $series = "";
           

            $iproductseris = \App\Models\WarehouseinDetailSeries::where('product_id',$product->id)
              ->where('is_sold',0)->get();
            
            // $series = "";
            foreach ($iproductseris as $productseri)
            {
                if ($i > 0)
                    $series .= ',';
                $series .= $productseri->seri;
                $i ++;
            }
            $product->series=$series;

        }
        return response()->json(['msg'=>$products,'status'=>true]);

    }
    public function getProductList(Request $request)
    {

        $this->validate($request,[
            'wo_id'=>'numeric|required',
        ]);
        $wo = Warehouseout::find($request->wo_id);
        $query = "(select id,photo, title,type,price_in,price_out,unit from products ) as p";
        $query1 = "(select product_id ,quantity from inventories where wh_id = ".$wo->wh_id.") as np";
               
        $products = DB::table('warehouseout_details')
        ->select ('warehouseout_details.price','warehouseout_details.product_id','warehouseout_details.qty_returned','warehouseout_details.quantity', 'p.title','p.photo','p.price_in','p.price_out','p.id','p.unit','p.type','np.quantity as stock_qty')
        ->where('wo_id',$request->wo_id)->where('doc_type','wo')->where('is_deleted',0)
        ->leftJoin(\DB::raw($query),'warehouseout_details.product_id','=','p.id')
        ->leftJoin(\DB::raw($query1),'warehouseout_details.product_id','=','np.product_id')
        ->orderBy('id','ASC')->get();
        foreach($products as $product)
        {
            $query = "select b.*,c.id as idg, c.title from (select id, price, ugroup_id from group_prices where product_id = ".$product->id
            ." ) as b left join (select id,title from u_groups) as c on b.ugroup_id = c.id  order by c.id ASC";
            $prices = DB::select($query) ;
      
            $product->groupprice=$prices;
            $oproductseris = \App\Models\WarehouseoutDetailSeries::where('product_id',$product->id)
             ->where('wo_id',$request->wo_id)->where('doc_type','wo')->get();
            $i = 0;
            $series = "";
            foreach ($oproductseris as $productseri)
            {
                if ($i > 0)
                    $series .= ',';
                $series .= $productseri->seri;
                $i ++;
            }
            $product->seri=$series;

            $iproductseris = \App\Models\WarehouseinDetailSeries::where('product_id',$product->id)
              ->where('is_sold',0)->get();
            
            // $series = "";
            foreach ($iproductseris as $productseri)
            {
                if ($i > 0)
                    $series .= ',';
                $series .= $productseri->seri;
                $i ++;
            }
            $product->series=$series;

        }
        return response()->json(['msg'=>$products,'status'=>true]);

    }
    public function getProductListReturn(Request $request)
    {

        $this->validate($request,[
            'wo_id'=>'numeric|required',
            'woold_id'=>'numeric|nullable',
        ]);
        $wo = Warehouseout::find($request->woold_id);
        $query = "(select id,photo, title,type from products ) as p";
        $query1 = "(select product_id ,quantity from inventories where wh_id = ".$wo->wh_id.") as np";
               
        $products = DB::table('warehouseout_details')
        ->select ('warehouseout_details.price','warehouseout_details.product_id','warehouseout_details.qty_returned','warehouseout_details.quantity', 'p.title','p.photo','p.id','p.type','np.quantity as stock_qty')
        ->where('wo_id',$request->woold_id)->where('doc_type','wo')->where('is_deleted',0)
        ->leftJoin(\DB::raw($query),'warehouseout_details.product_id','=','p.id')
        ->leftJoin(\DB::raw($query1),'warehouseout_details.product_id','=','np.product_id')
        ->orderBy('id','ASC')->get();
        foreach($products as $product)
        {
            $product->qty = 0;

            $query = "select b.*,c.id as idg, c.title from (select id, price, ugroup_id from group_prices where product_id = ".$product->id
            ." ) as b left join (select id,title from u_groups) as c on b.ugroup_id = c.id  order by c.id ASC";
            $prices = DB::select($query) ;
      
            $product->groupprice=$prices;
            $oproductseris = \App\Models\WarehouseoutDetailSeries::where('product_id',$product->id)
             ->where('wo_id',$request->woold_id)->where('doc_type','wo')->get();
            $i = 0;
            $series = "";
            foreach ($oproductseris as $productseri)
            {
                if ($i > 0)
                    $series .= ',';
                $series .= $productseri->seri;
                $i ++;
            }
            $product->series=$series;
            $product->seri='';
          

        }
        if (isset ( $request->wo_id))
        {
            $product->groupprice=$prices;
            $oproductseris = \App\Models\WarehouseoutDetailSeries::where('product_id',$product->id)
             ->where('wo_id',$request->wo_id)->where('doc_type','wor')->get();
            $i = 0;
            $series = "";
            foreach ($oproductseris as $productseri)
            {
                if ($i > 0)
                    $series .= ',';
                $series .= $productseri->seri;
                $i ++;
            }
            $product->seri=$series;

            $return_details = \App\Models\WarehouseoutDetail::where('wo_id',$request->wo_id)
            ->where('is_deleted',0)
            ->where('doc_type','wor')->get();
            foreach($return_details as $detail )
            {
                foreach($products as $product)
                {
                    if($detail->product_id == $product->id)
                    {
                        $product->qty = $detail->quantity;
                    }
                    
                }
    
            }
        }
        return response()->json(['msg'=>$products,'status'=>true]);

    }
    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, string $id, WarehouseOutService $service)
    {
        $func = "warout_edit";
        if (!$this->check_function($func)) {
            return redirect()->route('unauthorized');
        }

        $request->validate([
            'importDoc.final_amount'    => 'numeric|required',
            'importDoc.discount_amount' => 'numeric|nullable',
            'importDoc.shipcost'        => 'numeric|nullable',
            'importDoc.paid_amount'     => 'numeric|required',
        ]);
        
        $oldWO = WarehouseOut::find($id);
        if (!$oldWO   ) {
            return response()->json([
                'msg'    => 'Không tìm thấy phiếu xuất kho hợp lệ!',
                'status' => false
            ]);
             
        }
        if($invoice_id = $oldWO->invoice )
        {
            return response()->json([
                'msg'    => 'Đã có hóa đơn, hãy vào hóa đơn chỉnh sửa!',
                'status' => false
            ]);
        }
        
        $result = $service->update($request, $id);

        return response()->json([
            'msg'    => $result['msg'],
            'status' => $result['status']
        ]);
    }

    // public function update(Request $request, string $id)
    // {
    //     $func = "warout_edit";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $this->validate($request,[
    //         'importDoc.final_amount'=>'numeric|required',
    //         'importDoc.discount_amount'=>'numeric|nullable',
    //         'importDoc.shipcost'=>'numeric|nullable',
    //         'importDoc.paid_amount'=>'numeric|required',
    //     ]);
    //     // return $request->all();
    //     $data = $request->importDoc;
    //     $oldwarehouseout = WarehouseOut::find($id);
    //     // return $oldwarehouseout;
    //     if($data['id']==null || $data['id']==0 || $oldwarehouseout==null || $oldwarehouseout->status == 'return')
    //         return response()->json(['msg'=>'không tìm thấy!','status'=>false]);
       
    //     if($data['paid_amount'] == $data['final_amount'])
    //         $data['is_paid'] = 1;
    //     else
    //         $data['is_paid'] = 0;
       
    //     \DB::beginTransaction();
      
    //     //check detail product are exported
    //     $user = auth()->user();
    //     $data['vendor_id'] = $user->id;
    //     if ($data['discount_amount'] == null)
    //         $data['discount_amount']=0;
    //     if ($data['shipcost'] == null)
    //         $data['shipcost']=0;
    //     ///check product inventory//////
    //     $details = $request->products;
    //     foreach ($details as $detail)
    //     {
    //             ////delete old series
           
    //           //lay chi tiet xuat kho cu de kiem tra cung ton kho va so xuat kho moi
    //         $wo_detail = \App\Models\WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
    //         ->where('is_deleted',0)
    //           ->where('product_id',$detail['id'])->first();
           
    //         $pro_inventory = Inventory::where('product_id',$detail['id'])->where('wh_id', $data['wh_id'])->first();
    //         if(!$pro_inventory || $pro_inventory->quantity + $wo_detail->quantity < $detail['quantity'] ) //so sanh so luong ton kho hien tai va so luong phieu xuat kho cux nho hon so luong xuat kho moi
    //         {
    //                 return response()->json(['msg'=>'Số hàng xuất nhiều hơn trong kho a!' .$wo_detail->quantity ,'status'=>false]);
    //         }
           
    //         ////cap nhat seri trong warehousein nhu chua xuat de kiem tra thong tin moi
    //         $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
    //         foreach($wo_series as $wo_seri)
    //         {
    //                 $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //                 \DB::select($query);
    //         }
    //           ////update series for each product
    //           $series =  explode(",",  $detail['seri']);
    //           $count_n =0;
    //           if($detail['seri']!= '')
    //           {
    //               $count_n =count($series );
    //           }
    //           $counts_n = \DB::select("select count(id) as tong from warehousein_detail_series where product_id = ".$detail['id'].' and is_sold = 0');

    //           $counts_n = $counts_n[0]->tong;
    //           if($count_n > $counts_n )
    //           {
    //                 return response()->json(['msg'=>'Số hàng xuất có seri lớn hơn số có seri trong kho!','status'=>false]);
    //           }
    //           if($count_n > $detail['quantity'] )
    //           {
    //                 return response()->json(['msg'=>'Số series '.$count_n.' lơn hơn số số lượng trong đơn'.$detail['quantity'] .'!','status'=>false]);
    //           }
    //           foreach ($series as $seri)
    //           {
    //                 $seri = trim($seri);
    //                 if ($seri == '')
    //                 continue;
    //                 $query ='select * from warehousein_detail_series where seri ="'.$seri.'" and is_sold = 0 and product_id ='.$detail['id'];
    //                 $rows = \DB::select($query);
    //                 if(count($rows) == 0)
    //                 {
    //                     foreach($wo_series as $wo_seri) //neu co loi thi cap nhat da xuat lại nhu cũ và trả về
    //                     {
    //                             $query = 'update warehousein_detail_series set is_sold = 1 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //                             \DB::select($query);
    //                     }
    //                     return response()->json(['msg'=>'seri không có trong kho!','status'=>false]);
     
    //                 }
                        
    //           } 
    //           //so hang khong co seri ton kho
    //           $n_noseri = $pro_inventory->quantity - $counts_n + $wo_detail->quantity;
    //           //so hang khong co seri xuat kho
    //           $sold_noseri =$detail['quantity'] - $count_n;
    //           if($sold_noseri > $n_noseri) //neu so hang ban ko seri > so hàng tonkho thi false
    //           {
    //             return response()->json(['msg'=>'Số hàng xuất không seri lớn hơn số hàng không seri trong kho!','status'=>false]);
     
    //           }

    //     }
      
    //     $detailpros = WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
    //     ->where('is_deleted',0)->get();
    //     $bank_docs = BankTransaction::where('doc_id',$oldwarehouseout->id)
    //         ->where('doc_type','wo')->get();
        
    //     $sum_paid = 0;
    //     foreach ($bank_docs as $bank_doc)
    //     {
    //         $sum_paid += $bank_doc->total;
    //     }
    //     if($sum_paid != $oldwarehouseout->paid_amount )
    //     {
    //         return response()->json(['msg'=>'Đã có nhiều giao dịch trả tiền cho phiếu xuất hàng. Không thể thay đổi thông tin!','status'=>false]);
    //     }

    //     //delete all old product detail
    //     $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
    //     foreach($detailpros as $dtpro)
    //     {
    //         WarehouseoutDetail::deleteDetailProVersion($dtpro,$oldwarehouseout->cost_extra,$oldwarehouseout->wh_id,$dout->id); //them dout detail, them inventory detail, cn isdetelete = 1
    //     }
    //     ///delete sup trans 1 for importing
    //     SupTransaction::removeSubTrans($oldwarehouseout->suptrans_id,'dout',$dout->id);
    //     ///
    //      ///delete paid transaction
    //      $total_return = 0;
    //     if($oldwarehouseout->paidtrans_ids)
    //     {
    //         $in_ids = json_decode($oldwarehouseout->paidtrans_ids);
    //         foreach ($in_ids as $in_id)
    //         {
    //             $bank_doc = BankTransaction::find( $in_id->id );
                
    //             if($bank_doc)
    //             {
    //                 $total_return+= $bank_doc->total;
    //                 $suptrans = SupTransaction::where('doc_id',$bank_doc->id)->where('doc_type','fi')->first();
    //                 if($suptrans)
    //                     SupTransaction::removeSubTrans( $suptrans->id,'fo',$bank_doc->id);
    //                 BankTransaction::removeBankTrans($bank_doc);
    //             }
    //         }
    //     }
       
    //     ///delete ship invoice
    //    if($oldwarehouseout->shiptrans_id)
    //    {
    //         $fts = FreeTransaction::find($oldwarehouseout->shiptrans_id);
    //         if($fts)
    //         {
    //             $banktrans = BankTransaction::where('doc_type','fi')->where('doc_id',$fts->id)->first();
    //             if($banktrans)
    //                 BankTransaction::removeBankTrans($banktrans);
    //             $fts->delete();
    //         }
    //    }
    //      ////delete old series
    //    ////add series for each product
    //    $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
    //    foreach($wo_series as $wo_seri)
    //    {
    //         $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //         \DB::select($query);
    //    }
    //    $sql = "delete from warehouseout_detail_series where  doc_type='wo' and wo_id=". $oldwarehouseout->id;
    //    \DB::select($sql);
      
    //      ///save product detail ////////////
    //     ////average price///////////////////
    //      // return $data;
    //      $customer = \App\Models\User::find($data['customer_id']);
    //      $deb_before = $customer->budget;
    //      $totalbankpaid = $data['paid_amount'];
    //      $totalbudgetpaid = 0;
    //      if($customer->budget > 0 && $data['paid_amount'] < $data['final_amount'])
    //      {
    //          if($customer->budget + $data['paid_amount']  >= $data['final_amount'])
    //          {
    //              $totalbudgetpaid = ( $data['final_amount'] - $data['paid_amount'] );
    //              $data['paid_amount']  =  $data['final_amount'];
                  
    //          }
    //          else
    //          {
    //              $data['paid_amount']  =  $data['paid_amount'] +  $customer->budget;
    //              $totalbudgetpaid  =  $customer->budget;
    //          }
    //      }
        
    //      if($data['paid_amount'] == $data['final_amount'])
    //          $data['is_paid'] = 1;
    //      else
    //          $data['is_paid'] = 0;

    //     $details = $request->products;
    //     $count_item = 0;
    //     foreach ($details as $detail)
    //     {
    //         $count_item += $detail['quantity'];
    //     }
    //     $cost_extra = ($data['discount_amount'])/ $count_item ;
    //     $data['cost_extra'] = $cost_extra ;
    //     ///update sysaccount
    //     $oldwarehouseout->s_update_final_amount( $data['final_amount']);

    //     $oldwarehouseout->fill($data)->save();

    //     // return $wi;
    //     ////////////////////////////////////

    //     foreach ($details as $detail)
    //     {
    //         $product_detail['wo_id'] = $oldwarehouseout->id;
    //         $product_detail['wh_id'] = $data['wh_id'];
    //         $product_detail['product_id']= $detail['id'];
    //         $product_detail['quantity'] = $detail['quantity'];
    //         $product_detail['price'] = $detail['price'];
    //         $product = Product::find($detail['id']);
    //         $start_date = date('Y-m-d H:i:s');
    //         //tim prebalance cua san pham truoc khi xuat
    //         $inv = \App\Models\Inventory::where('product_id',$product_detail['product_id'])
    //             ->where('wh_id',$product_detail['wh_id'])
    //             ->first();
    //         if( $inv)
    //             $product_detail['prebalance'] =$inv->quantity;
    //         else
    //             $product_detail['prebalance'] = 0;
    //         //tinh ngay het han
    //         if($product->expired)
    //         {
    //             $strday = '+' . $product->expired*30 .' days';
    //             $end_date = date("Y-m-d 23:59:59", strtotime( $strday, strtotime($start_date)));
    //             $product_detail['expired_at'] = $end_date;
    //         }
    //         $in_ids=array();
    //        ////update series for each product
    //        $series =  explode(",",  $detail['seri']);
    //        $count_n =0;
    //        if($detail['seri']!= '')
    //        {
    //            $count_n =count($series );
    //        }
    //        $counts_n = \DB::select ("select count(id) as tong from warehousein_detail_series where product_id = ".$detail['id'].' and is_sold = 0'); 
    //        $counts_n = $counts_n[0]->tong;
    //        //so hang khong co seri ton kho
    //        $n_noseri = $pro_inventory->quantity - $counts_n ;
    //        //so hang khong co seri xuat kho
    //        $sold_noseri =$detail['quantity'] - $count_n;
    //        //giam so luong ton kho
    //        Inventory::subProductInv($product_detail['product_id'], $data['wh_id'], $detail['quantity'], $product_detail['price'], $cost_extra);
    //        //tim detail in voi san pham ko seri
    //        $in_ids = Inventory::updateWarehouseLastIn($product_detail['product_id'], $data['wh_id'],$sold_noseri);
    //        foreach ($series as $seri)
    //        {
    //            $seri = trim ($seri);
    //            if ($seri == '')
    //                 continue;
    //            $wi_seri = \App\Models\WarehouseinDetailSeries::where('seri',$seri)
    //                ->where('product_id',$detail['id'])->where('is_sold',0)->first();
    //            $wi_seri->is_sold = 1;
    //            $wi_seri->save();
    //            $data_seri['wo_id'] = $oldwarehouseout->id;
    //            $data_seri['seri'] = $seri;
    //            $data_seri['product_id'] = $detail['id'];
    //            $data_seri['in_id'] = $wi_seri->id;
    //            $data_seri['doc_type'] = 'wo';
    //            \App\Models\WarehouseoutDetailSeries::create($data_seri);
    //             //tim detailin cho seri
    //             $detail_in = \App\Models\WarehouseInDetail::where('doc_id',$wi_seri->wi_id)
    //             ->where('is_deleted',0)
    //                ->where('product_id',$wi_seri->product_id)->first();
    //             $in_id = Inventory::updateWarehouseInDetails($product_detail['product_id'], $data['wh_id'],$detail_in);
    //             array_push($in_ids, $in_id);
    //        }
    //        $product_detail['in_ids'] = json_encode($in_ids);
    //        $product_detail['doc_type']='wo'; //loai xuat la phieu xuat ban hang
    //        $product_detail['doc_id'] = $oldwarehouseout->id;
    //        $product_detail['operation'] = -1;
    //        WarehouseoutDetail::c_create($product_detail,$cost_extra);
    //        InventoryDetail::create($product_detail);

    //     }
        
             
    //     ///create SupTransaction
    //     $sps = SupTransaction::createSubTrans($oldwarehouseout->id,'wo',-1,$data['final_amount'], $data['customer_id']);
    //     $oldwarehouseout->suptrans_id = $sps->id;
    //     ///create paid transaction
    //     if( $totalbankpaid > 0)
    //     {
    //         $bank_doc = BankTransaction::insertBankTrans($user->id,$data['bank_id'],1,$oldwarehouseout->id,'wo', $totalbankpaid );
    //         SupTransaction::createSubTrans($bank_doc->id,'fi',1,  $totalbankpaid , $data['customer_id']); 
    //         $in_ids=array();
    //         $in_id = new \App\Models\Number();
    //         $in_id->id = $bank_doc->id;
    //         array_push($in_ids,$in_id);
    //         $oldwarehouseout->paidtrans_ids = json_encode($in_ids);
    //     }
    //     ///create ship invocie ///////////
    //     if($data['shipcost'] > 0)
    //     {
    //         $fts= FreeTransaction::addFreeTrans($data['shipcost'],$data['bank_id'],-1,'ship',$user->id);
    //         $oldwarehouseout->shiptrans_id = $fts->id;
    //         BankTransaction::insertBankTrans($user->id,$data['bank_id'],-1,$fts->id,'fi',$data['shipcost']);
    //     }
    //     $oldwarehouseout->version += 1;

    //     $oldwarehouseout->bankpayment  = $totalbankpaid;
    //     $oldwarehouseout->debtbefore  = $deb_before;
    //     $oldwarehouseout->debtafter =  $deb_before + $data['final_amount'];

    //     $oldwarehouseout->save();
    //     ///create log /////////////
    //     $content = 'cập nhật đơn bán hàng' ;
    //     \App\Models\Log::insertLogNew($content,$oldwarehouseout->id,'wo',$user->id);
    //     \DB::commit();
    //     return response()->json(['msg'=>'Cập nhật đơn hàng thành công!','status'=>true]);
    // }

    /**
     * Remove the specified resource from storage.
     */

    public function tra_kho_tam_thoi1( $id)
    {
         
        $oldwarehouseout = WarehouseOut::find($id);
        $wh_id = $oldwarehouseout->wh_id;
        $extraprice = $oldwarehouseout->extraprice;
        $user = auth()->user();
           //check detail product are exported
        $detailpros = WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
            ->where('is_deleted',0)->get();
        $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
        //tra lai kho tam thoi
        foreach ($detailpros as $detailpro)
        {
            $product = \App\Models\Product::where('id',$detailpro->product_id)->first();
            if($product->type=='normal')
            {
                if($product->sold ==$detailpro->quantity )
                {
                    $avg = 0;
                }
                else
                {
                    $avg =  $product->sold * $product->price_out - ($detailpro->price -$extraprice )*$detailpro->quantity;
                    $avg = $avg/($product->sold - $detailpro->quantity);
                }
                // Log::info(' $detailpro->quantity:'. $detailpro->quantity);
                // Log::info('  $product->sold:'.  $product->sold);
                $product->sold -= $detailpro->quantity;
                $product->stock += $detailpro->quantity;
                $product->price_out = $avg;
                
                $inventory = \App\Models\Inventory::where('product_id',$detailpro->product_id)
                    ->where('wh_id',$wh_id)->first();

                $prebalance = $inventory->quantity;

                $inventory->quantity += $detailpro->quantity;
                $product->save();
                $inventory->save();
                //return product to warehouseindetail
                $in_ids = json_decode($detailpro->in_ids);
                foreach ($in_ids as $in_id)
                {
                    $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                    $detail_in->qty_sold -= $in_id->qty;
                    $detail_in->benefit -= ($detailpro->price - $detail_in->price)*$in_id->qty; // xoa thi giamr lowi nhuan
                    //cap nhat lại cho outdetails outid xoa het so luong out trong in_ids
                    if ($detail_in->out_ids == null)
                    {
                        continue;
                    }
                    else
                    {
                        $out_ids = json_decode($detail_in->out_ids);
                        foreach ($out_ids as $out_id)
                        {
                            if($out_id->id == $detailpro->id)
                            {
                                $out_id->qty = 0;
                            }
                        }
                    }
                    $detail_in->out_ids = json_encode($out_ids);
                    //het cn xoa out_ids
                    $detail_in->save();
                } 
            }
            ///
        
            $data['doc_id']=   $dout->id;
            $data['wto_id'] =  $detailpro->wto_id;
            $data['product_id'] = $detailpro->product_id;
            $data['quantity'] = $detailpro->quantity;
            $data['price'] =$detailpro->price;
            $data['expired_at'] = $detailpro->expired_at;
            $data['in_ids'] =  $detailpro->in_ids;
            $doutdetail = \App\Models\DOutdetail::create($data);
            
            //tao warehouse in detail tương ứng ko có phiếu quản lý để theo dõi balance
            if(isset( $inventory))
                $datai['prebalance'] = $prebalance;
            else
                $datai['prebalance'] = 0;
            $datai['doc_id']=  $dout->id;
            $datai['doc_type'] =  'dout';
            $datai['wh_id'] =  $wh_id;
            $datai['product_id'] = $detailpro->product_id;
            $datai['quantity'] = $detailpro->quantity;
            $datai['operation'] = 1;
            // $datai['qty_sold'] = 0;
            $datai['price'] =$detailpro->price;
          
            \App\Models\InventoryDetail::create($datai);
            Log::info(' $detailpro->doc_id:'. $detailpro->wo_id);
            Log::info(' $detailpro->doc_type:'. $detailpro->doc_type);
            $oldinv_detail = \App\Models\InventoryDetail::where('doc_id',$detailpro->wo_id)
                ->where('doc_type',$detailpro->doc_type)->first();
            $oldinv_detail->doc_id =   $datai['doc_id'];
            $oldinv_detail->doc_type = $datai['doc_type'];
            $oldinv_detail->save();

            //cap nhat warehouse out wo_id về không để ko dc phiếu nào quản lý
            // $detailpro->delete();
            // $detailpro->is_deleted = 1; 
            $detailpro->save();
        }
        $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
        foreach($wo_series as $wo_seri)
        {
                $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
                \DB::select($query);
        }
        // $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
        // \DB::select($sql);
    }
     public function tra_kho_tam_thoi( $id)
    {
         
        $old_out_detail = WarehouseoutDetail::find($id);
        $wh_id = $old_out_detail->wh_id;
        $extraprice = 0;
        $oldwarehouseout = WarehouseOut::find( $old_out_detail->id);
        if ($oldwarehouseout)
        {
            $extraprice = $oldwarehouseout->extraprice;
        }    
        $user = auth()->user();
           //check detail product are exported
        $detailpros = WarehouseoutDetail::where('wo_id',$old_out_detail->wo_id)->where('doc_type','wo')
            ->where('is_deleted',0)->get();
        // $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
        //tra lai kho tam thoi
        // foreach ($detailpros as $detailpro)
        // {
        $detailpro = $old_out_detail ;
            $product = \App\Models\Product::where('id',$detailpro->product_id)->first();
            if($product->type=='normal')
            {
                if($product->sold ==$detailpro->quantity )
                {
                    $avg = 0;
                }
                else
                {
                    $avg =  $product->sold * $product->price_out - ($detailpro->price -$extraprice )*$detailpro->quantity;
                    $avg = $avg/($product->sold - $detailpro->quantity);
                }
                // Log::info(' $detailpro->quantity:'. $detailpro->quantity);
                // Log::info('  $product->sold:'.  $product->sold);
                $product->sold -= $detailpro->quantity;
                $product->stock += $detailpro->quantity;
                $product->price_out = $avg;
                
                $inventory = \App\Models\Inventory::where('product_id',$detailpro->product_id)
                    ->where('wh_id',$wh_id)->first();

                $prebalance = $inventory->quantity;

                $inventory->quantity += $detailpro->quantity;
                $product->save();
                $inventory->save();
                //return product to warehouseindetail
                $in_ids = json_decode($detailpro->in_ids);
                Log::info('trong tra_kho_tam_thoi');
                Log::info( $in_ids );
                foreach ($in_ids as $in_id)
                {
                    if($in_id->id==null)
                        continue;
                    $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                    
                    $detail_in->qty_sold -= $in_id->qty;
                    $detail_in->benefit -= ($detailpro->price - $detail_in->price)*$in_id->qty; // xoa thi giamr lowi nhuan
                    //cap nhat lại cho outdetails outid xoa het so luong out trong in_ids
                    if ($detail_in->out_ids == null)
                    {
                        continue;
                    }
                    else
                    {
                        $out_ids = json_decode($detail_in->out_ids);
                        foreach ($out_ids as $out_id)
                        {
                            if($out_id->id == $detailpro->id)
                            {
                                $out_id->qty = 0;
                            }
                        }
                    }
                    $detail_in->out_ids = json_encode($out_ids);
                    //het cn xoa out_ids
                    $detail_in->save();
                } 
            }
            ///
        
            // $data['doc_id']=   $dout->id;
            // $data['wto_id'] =  $detailpro->wto_id;
            // $data['product_id'] = $detailpro->product_id;
            // $data['quantity'] = $detailpro->quantity;
            // $data['price'] =$detailpro->price;
            // $data['expired_at'] = $detailpro->expired_at;
            // $data['in_ids'] =  $detailpro->in_ids;
            // $doutdetail = \App\Models\DOutdetail::create($data);
            
            //tao warehouse in detail tương ứng ko có phiếu quản lý để theo dõi balance
            if(isset( $inventory))
                $datai['prebalance'] = $prebalance;
            else
                $datai['prebalance'] = 0;
            $datai['doc_id']=  $detailpro->wo_id;
            $datai['doc_type'] = $detailpro->doc_type.'r' ;
            $datai['wh_id'] =  $wh_id;
            $datai['product_id'] = $detailpro->product_id;
            $datai['quantity'] = $detailpro->quantity;
            $datai['operation'] = 1;
            // $datai['qty_sold'] = 0;
            $datai['price'] =$detailpro->price;
          
            \App\Models\InventoryDetail::create($datai);
            Log::info(' $detailpro->doc_id:'. $detailpro->wo_id);
            Log::info(' $detailpro->doc_type:'. $detailpro->doc_type);
            $oldinv_detail = \App\Models\InventoryDetail::where('doc_id',$detailpro->wo_id)
                ->where('doc_type',$detailpro->doc_type)->first();
            $oldinv_detail->doc_id =   $datai['doc_id'];
            $oldinv_detail->doc_type = $datai['doc_type'];
            $oldinv_detail->save();

            //cap nhat warehouse out wo_id về không để ko dc phiếu nào quản lý
            // $detailpro->delete();
            // $detailpro->is_deleted = 1; 
            $detailpro->save();
        // }
        $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$detailpro->wo_id)->where('doc_type',$detailpro->doc_type )->get();
        Log::info('tra_kho_tam_thoi $detailpro->wo_id'.$detailpro->wo_id);
        foreach($wo_series as $wo_seri)
        {
             Log::info('tra_kho_tam_thoi $wo_seri');
             Log::info($wo_seri);
             Log::info('update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id);
                $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
                \DB::select($query);
        }
        // $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
        // \DB::select($sql);
    }
    public function phuc_hoi_tra_kho_tam_thoi( $id)
    {
        \DB::beginTransaction();
        $old_out_detail = WarehouseoutDetail::find($id);
        $wh_id = $old_out_detail->wh_id;
        $cost_extra = 0;
        $oldwarehouseout = WarehouseOut::find( $old_out_detail->id);
        if ($oldwarehouseout)
        {
            $cost_extra = $oldwarehouseout->extraprice;
        }    
        $user = auth()->user();
           //check detail product are exported
        $detailpro =  $old_out_detail;
        $product_detail['wh_id'] = $detailpro->wh_id;
        $product_detail['product_id']= $detailpro->product_id;
        $product_detail['price']= $detailpro->price;
        $product_detail['quantity']= $detailpro->quantity;
        $product_detail['doc_id']= $detailpro->wo_id;
            //tim pre balance
        $inv = \App\Models\Inventory::where('product_id',$detailpro->product_id)
            ->where('wh_id', $old_out_detail->wh_id)
            ->first();
        if( $inv)
            $product_detail['prebalance'] =$inv->quantity;
        else
            $product_detail['prebalance'] = 0;
        //save expired days
        $product = Product::find( $detailpro->product_id);
        $start_date = date('Y-m-d H:i:s');
        if($product->expired)
        {
            $strday = '+' . $product->expired*30 .' days';
            $end_date = date("Y-m-d 23:59:59", strtotime( $strday, strtotime($start_date)));
            $product_detail['expired_at'] = $end_date;
        }
        $in_ids=array();
        $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$old_out_detail->wo_id)->where('doc_type',$detailpro->doc_type )->get();
        $count_n = count($wo_series);
        $sold_noseri =$product_detail['quantity'] - $count_n;
        Inventory::subProductInv($detailpro->product_id, $product_detail['wh_id'], $product_detail['quantity'], $product_detail['price'], $cost_extra);
        
        $in_ids = Inventory::updateWarehouseLastIn($product_detail['product_id'], $wh_id,$sold_noseri);
        // Log::info('phuc_hoi_tra_kho_tam_thoi $id');

            foreach ($wo_series as $seri)
            {
                Log::info('productId'.$product_detail['product_id'].' - $seri'.$seri);
                $seri->seri = trim ($seri->seri);
                if ($seri->seri == '')
                    continue;
               
                $wi_seri = \App\Models\WarehouseinDetailSeries::where('seri',$seri->seri)->where('is_sold',0)
                    ->where('product_id',$seri->product_id) ->first();
                    Log::info($wi_seri);
                    // Log::info($product_detail['id']);
                $wi_seri->is_sold = 1;
                $wi_seri->save();
                // $data_seri['wo_id'] = $wo->id;
                // $data_seri['seri'] = $seri;
                // $data_seri['product_id'] = $detail['id'];
                // $data_seri['in_id'] = $wi_seri->id;
                // $data_seri['doc_type'] = 'wo';
                // \App\Models\WarehouseoutDetailSeries::create($data_seri);
                $detail_in = \App\Models\WarehouseInDetail::where('doc_id',$wi_seri->wi_id)
                ->where('is_deleted',0)
                    ->where('product_id',$wi_seri->product_id)->first();
                $in_id = Inventory::updateWarehouseInDetails($product_detail['product_id'], $wi_seri->wh_id,$detail_in);
                array_push($in_ids, $in_id);
            }
            $tong = 0;
            if ( $in_ids != null)
            {
                foreach ($in_ids as $in_id)
                {
                    Log::info('phuc_hoi_tra_kho_tam_thoi  '.$in_id->id.' - '.$in_id->qty );
                    if($in_id->qty > 0)
                    {
                        $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                        Log::info('phuc_hoi_tra_kho_tam_thoi $detail_in '.$detail_in->qty_sold );
                        $tong +=($product_detail['price'] -$detail_in->price - $cost_extra)  * $in_id->qty;
                        // \Log::info('$detail_in->benefit :'.$detail_in->benefit );
                        // \Log::info(" product_detail['price'] :".$product_detail['price'] );
                        $detail_in->benefit += ($product_detail['price'] - $detail_in->price- $cost_extra)*$in_id->qty;
                        // \Log::info('$detail_in->benefit :'.$detail_in->benefit );
                        //cn out_ids cho detail_in
                         if ($detail_in->out_ids == null)
                        {
                            $out_ids = array();
                            $out_id = new \App\Models\Number();
                            $out_id->id = $detailpro->id;
                            $out_id->qty =  $in_id->qty;
                            array_push($out_ids,$out_id);
                        }
                        else
                        {
                            $tim = 0;
                            $out_ids = json_decode($detail_in->out_ids);
                            
                            $out_id = new \App\Models\Number();
                            $out_id->id = $detailpro->id;
                            $out_id->qty =  $in_id->qty;
                            array_push($out_ids,$out_id);
                        }
                        $detail_in->out_ids = json_encode($out_ids);

                         Log::info('phuc_hoi_tra_kho_tam_thoi $detail_in '.$detail_in->qty_sold );
                        $detail_in->save();
                    }
                } 
                $product_detail['benefit'] = $tong;
            }
            else
            {
                $product_detail['benefit'] =( $product_detail['price'] - $cost_extra)  * $product_detail['quantity'];
            }
             $product_detail['operation'] = -1; 
            $product_detail['in_ids'] = json_encode($in_ids);
            $product_detail['doc_type']=$detailpro->doc_type  ; //loai xuat la phieu xuat ban hang
            // WarehouseoutDetail::c_create($product_detail,$cost_extra);
            InventoryDetail::create($product_detail);
            $detailpro->in_ids = $product_detail['in_ids'] ;
            $detailpro->benefit =  $product_detail['benefit'];
            $detailpro->save();

             
        
        $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$old_out_detail->wo_id)->where('doc_type',$old_out_detail->doc_type)->get();
        foreach($wo_series as $wo_seri)
        {
                $query = 'update warehousein_detail_series set is_sold = 1 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
                \DB::select($query);
        }
        \DB::commit();
      
        // $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
        // \DB::select($sql);
    }
     public function phuc_hoi_tra_kho_tam_thoi_1( $id)
    {
        $old_out_detail = WarehouseoutDetail::find($id);

        $oldwarehouseout = WarehouseOut::find($ $old_out_detail->id);
        $wh_id = $oldwarehouseout->wh_id;
        $extraprice = $oldwarehouseout->extraprice;
        $user = auth()->user();
           //check detail product are exported
        $detailpros = WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
            ->where('is_deleted',0)->get();
        $cost_extra = $oldwarehouseout->cost_extra;
     
        //tra lai kho tam thoi
        foreach ($detailpros as $detailpro)
        {           
            $product_detail['wh_id'] = $oldwarehouseout->wh_id;
            $product_detail['product_id']= $detailpro->product_id;
            $product_detail['price']= $detailpro->price;
            $product_detail['quantity']= $detailpro->quantity;
            $product_detail['doc_id']= $oldwarehouseout->id;
            //tim pre balance
            $inv = \App\Models\Inventory::where('product_id',$detailpro->product_id)
                ->where('wh_id', $oldwarehouseout->wh_id)
                ->first();
            if( $inv)
                $product_detail['prebalance'] =$inv->quantity;
            else
                $product_detail['prebalance'] = 0;
            //save expired days
            $product = Product::find( $detailpro->product_id);
            $start_date = date('Y-m-d H:i:s');
            if($product->expired)
            {
                $strday = '+' . $product->expired*30 .' days';
                $end_date = date("Y-m-d 23:59:59", strtotime( $strday, strtotime($start_date)));
                $product_detail['expired_at'] = $end_date;
            }
            $in_ids=array();
            $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
            $count_n = count($wo_series);
            $sold_noseri =$product_detail['quantity'] - $count_n;
            Inventory::subProductInv($detailpro->product_id, $product_detail['wh_id'], $product_detail['quantity'], $product_detail['price'], $cost_extra);
            
            $in_ids = Inventory::updateWarehouseLastIn($product_detail['product_id'], $wh_id,$sold_noseri);
            Log::info('phuc_hoi_tra_kho_tam_thoi $id');

            foreach ($wo_series as $seri)
            {
                $seri = trim ($seri);
                if ($seri == '')
                    continue;
                $wi_seri = \App\Models\WarehouseinDetailSeries::where('seri',$seri)
                    ->where('product_id',$detail['id'])->where('is_sold',0)->first();
                $wi_seri->is_sold = 1;
                $wi_seri->save();
                // $data_seri['wo_id'] = $wo->id;
                // $data_seri['seri'] = $seri;
                // $data_seri['product_id'] = $detail['id'];
                // $data_seri['in_id'] = $wi_seri->id;
                // $data_seri['doc_type'] = 'wo';
                // \App\Models\WarehouseoutDetailSeries::create($data_seri);
                $detail_in = \App\Models\WarehouseInDetail::where('doc_id',$wi_seri->wi_id)
                ->where('is_deleted',0)
                    ->where('product_id',$wi_seri->product_id)->first();
                $in_id = Inventory::updateWarehouseInDetails($product_detail['product_id'], $data['wh_id'],$detail_in);
                array_push($in_ids, $in_id);
            }
            $tong = 0;
            if ( $in_ids != null)
            {
                foreach ($in_ids as $in_id)
                {
                    Log::info('phuc_hoi_tra_kho_tam_thoi  '.$in_id->id.' - '.$in_id->qty );
                    if($in_id->qty > 0)
                    {
                        $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                        Log::info('phuc_hoi_tra_kho_tam_thoi $detail_in '.$detail_in->qty_sold );
                        $tong +=($product_detail['price'] -$detail_in->price - $cost_extra)  * $in_id->qty;
                        // \Log::info('$detail_in->benefit :'.$detail_in->benefit );
                        // \Log::info(" product_detail['price'] :".$product_detail['price'] );
                        $detail_in->benefit += ($product_detail['price'] - $detail_in->price- $cost_extra)*$in_id->qty;
                        // \Log::info('$detail_in->benefit :'.$detail_in->benefit );
                        //cn out_ids cho detail_in
                         if ($detail_in->out_ids == null)
                        {
                            $out_ids = array();
                            $out_id = new \App\Models\Number();
                            $out_id->id = $detailpro->id;
                            $out_id->qty =  $in_id->qty;
                            array_push($out_ids,$out_id);
                        }
                        else
                        {
                            $tim = 0;
                            $out_ids = json_decode($detail_in->out_ids);
                            
                            $out_id = new \App\Models\Number();
                            $out_id->id = $detailpro->id;
                            $out_id->qty =  $in_id->qty;
                            array_push($out_ids,$out_id);
                        }
                        $detail_in->out_ids = json_encode($out_ids);

                         Log::info('phuc_hoi_tra_kho_tam_thoi $detail_in '.$detail_in->qty_sold );
                        $detail_in->save();
                    }
                } 
                $product_detail['benefit'] = $tong;
            }
            else
            {
                $product_detail['benefit'] =( $product_detail['price'] - $cost_extra)  * $product_detail['quantity'];
            }
             $product_detail['operation'] = -1; 
            $product_detail['in_ids'] = json_encode($in_ids);
            $product_detail['doc_type']='wo'; //loai xuat la phieu xuat ban hang
            // WarehouseoutDetail::c_create($product_detail,$cost_extra);
            InventoryDetail::create($product_detail);
            $detailpro->in_ids = $product_detail['in_ids'] ;
            $detailpro->benefit =  $product_detail['benefit'];
            $detailpro->save();

             
        }
        $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
        foreach($wo_series as $wo_seri)
        {
                $query = 'update warehousein_detail_series set is_sold = 1 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
                \DB::select($query);
        }

      
        // $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
        // \DB::select($sql);
    }
    public function destroy(string $id, WarehouseOutService $service)
    {
        $func = "warout_delete";
        if (!$this->check_function($func) || !$this->checkRole(2)) {
            return redirect()->route('unauthorized');
        }
        $oldWO = WarehouseOut::find($id);
        if (!$oldWO   ) {
               return redirect()->back()->with('error', 'Không tìm thấy phiếu xuất !');
           
        }
        if($invoice_id = $oldWO->invoice )
        {
            return redirect()->back()->with('error', 'Đã có hóa đơn, hãy vào xóa hóa đơn!');
        }
        $result = $service->destroy($id);

        if ($result['status']) {
            return redirect()->route('warehouseout.index')->with('success', $result['msg']);
        } else {
            return redirect()->back()->with('error', $result['msg']);
        }
    }
    // public function destroy(string $id)
    // {
    //     $func = "warout_delete";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     //
    //        // return $request->all();
    //         if(!$this->checkRole(2))
    //         {
    //             return redirect()->route('unauthorized');
    //         }

    //         \DB::beginTransaction();
      
    //         $oldwarehouseout = WarehouseOut::find($id);
    //        // return $oldwarehouseout;
    //         if(  $oldwarehouseout==null || $oldwarehouseout->status == 'return')
    //             return back()->with('error','Không tìm thấy dữ liệu');
    //         $user = auth()->user();
    //        //check detail product are exported
    //         $detailpros = WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
    //         ->where('is_deleted',0)->get();
    //         $bank_docs = BankTransaction::where('doc_id',$oldwarehouseout->id)
    //            ->where('doc_type','wo')->get();
       
    //        //delete all old product detail
    //         $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
    //         foreach($detailpros as $dtpro)
    //         {
    //             WarehouseoutDetail::deleteDetailProVersion($dtpro,$oldwarehouseout->cost_extra,$oldwarehouseout->wh_id,$dout->id);
    //         }
            
    //        ///delete sup trans 1 for importing
    //        SupTransaction::removeSubTrans($oldwarehouseout->suptrans_id,'dout',$dout->id);
    //        ///
        
    //         ///delete paid transaction
    //         $total_return = 0;
    //        if($oldwarehouseout->paidtrans_ids)
    //        {
    //             $in_ids = json_decode($oldwarehouseout->paidtrans_ids);
    //             foreach ($in_ids as $in_id)
    //             {
    //                 $bank_doc = BankTransaction::find( $in_id->id );

    //                 if($bank_doc)
    //                 {
    //                     $total_return+= $bank_doc->total;
    //                     $suptrans = SupTransaction::where('doc_id',$bank_doc->id)->where('doc_type','fi')->first();
    //                     if($suptrans)
    //                         SupTransaction::removeSubTrans( $suptrans->id,'fo',$bank_doc->id);
    //                     BankTransaction::removeBankTrans($bank_doc);
    //                 }
    //             }
    //        }
    //     //    if ($total_return <  $oldwarehouseout->paid_amount)
    //     //     {
    //     //         $sps = SupTransaction::createSubTrans($oldwarehouseout->id,'wor',1,$oldwarehouseout->paid_amount- $total_return, $oldwarehouseout->customer_id);
                
    //     //     }
    //        ///delete ship invoice
        
         
    //       if($oldwarehouseout->shiptrans_id)
    //       {
    //            $fts = FreeTransaction::find($oldwarehouseout->shiptrans_id);
    //            if($fts)
    //            {
    //                $banktrans = BankTransaction::where('doc_type','fi')->where('doc_id',$fts->id)->first();
    //                if($banktrans)
    //                    BankTransaction::removeBankTrans($banktrans);
    //                $fts->delete();
    //            }
               
    //       }
    //     //   $content = 'delete warehouse out stock: '.$oldwarehouseout->wh_id.' total: '.$oldwarehouseout->final_amount;
    //     //   \App\Models\Log::insertLog($content,$user->id);

    //        ////delete old series
    //     ////delete series for each product
    //     $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
    //     foreach($wo_series as $wo_seri)
    //     {
    //             $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //             \DB::select($query);
    //     }
    //     $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
    //     \DB::select($sql);
        
    //     $content = 'xóa đơn bán hàng' ;
    //     \App\Models\Log::insertLogNew($content,$oldwarehouseout->id,'wo',$user->id);

    //     ///update sysaccount
    // //    $oldwarehouseout->s_update_final_amount( 0,true);
    //     //delete
    //     $oldwarehouseout->version += 1;
    //     $oldwarehouseout->status = "deleted";
    //     $oldwarehouseout->save();
    //     // if(!$oldwarehouseout->paidtrans_ids && $oldwarehouseout->paidtrans_ids!= '')
    //     // {
    //     //     SupTransaction::updatePaidAmount(1,$dout->paid_amount ,$dout->customer_id); 
    //     // }

    //     /***coi lai phan nay sau */
    //     // $paidbybudget =$dout->paid_amount - $total_return; //tinh so tien con lai da tra cho don ma chua xoa
    //     // if(!$oldwarehouseout->paidtrans_ids && $oldwarehouseout->paidtrans_ids!= '' && $paidbybudget > 0)
    //     // {
    //     //     //cap nhat paid amount cho cac phieu nhap
    //     //     SupTransaction::updatePaidAmount( 1,$paidbybudget  ,$din->supplier_id); 
    //     // }
    //      /***end*/

    //     \DB::commit();
    //     return redirect()->route('warehouseout.index')->with('success','Xóa thành công!'); 
    // }
   
    public function warehouseoutPaid($id)
    {
        // return $id;
        $func = "warout_edit";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $wo = Warehouseout::find($id);
         
        if( $wo)
        {
             $bankaccounts = Bankaccount::where('status','active')->get();
             $active_menu="wo_list";
             
             $breadcrumb = '
             <li class="breadcrumb-item"><a href="#">/</a></li>
             <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Ds xuất kho</a></li>
             <li class="breadcrumb-item active" aria-current="page">  </li>';
             return view('backend.warehouseouts.paid',compact('wo','breadcrumb','bankaccounts','active_menu'));
             
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }
    }
    public function warehouseoutSavePaid(Request $request)
    {
        $func = "warout_edit";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $this->validate($request,[
            'id'=>'numeric|required',
            'paid_amount'=>'numeric|required',
             
        ]);
        $data = $request->all();
        $wi = Warehouseout::find($data['id']);
        $user = auth()->user();
       
        if( $wi)
        {
             ///create paid transaction
            
            if($data['paid_amount'] > $wi->final_amount - $wi->paid_amount)
            {
                return back()->with('error','Số tiền trả lớn hơn số tiền nợ!');
            }
            if($data['paid_amount'] <=0 || $wi->is_paid == 1)
            {
                return back()->with('error','Số tiền trả không hợp lệ!');
            }
            $bankaccount = Bankaccount::find($data['bank_id']);
           
            
            $bank_doc = BankTransaction::insertBankTrans($user->id,$data['bank_id'], 1,$wi->id,'wo',$data['paid_amount']);
            $sup = SupTransaction::createSubTrans($bank_doc->id,'fi', 1, $data['paid_amount'], $wi->customer_id); 
            $wi->paid_amount += $data['paid_amount'];
            if($wi->paid_amount == $wi->final_amount)
                $wi->is_paid = true;

              //save ids in paid_ids
              $in_ids = array();
              if($wi->paidtrans_ids )
              {
                  $in_ids = json_decode($wi->paidtrans_ids);
              }
              $in_id = new \App\Models\Number();
              $in_id->id = $bank_doc->id;
              array_push($in_ids,$in_id);
              $wi->paidtrans_ids = json_encode($in_ids);
              
            $wi->save();
            ///create log /////////////
            $user = auth()->user();
            // $content = 'paid money for selling invoice: '.$data['id'].' total: '.$data['paid_amount'];
            // \App\Models\Log::insertLog($content,$user->id);
            $content = 'trả tiền cho đơn bán hàng' ;
            \App\Models\Log::insertLogNew($content,$sup->id,'supwo',$user->id);
  
            return redirect()->route('warehouseout.index')->with('success','Đã thêm thanh toán cho phiếu bán hàng!');
            
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }
    }
    // public function warehouseoutReturn(Request $request )
    // {
    //     //
    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $this->validate($request,[
    //         'id'=>'numeric|required',
            
    //     ]);
    //     $id = $request->id;
    //     $oldwarehouseout = Warehouseout::find( $id);
    //     // return $oldwarehousein;
    //     if( $oldwarehouseout==null || $oldwarehouseout->status == 'returned' )
    //         return back()->with('error','Không tìm thấy phiếu nhập kho!');
    //     $user = auth()->user();
    //     //check detail product are exported
    //     $detailpros = WarehouseoutDetail::where('wo_id', $id)->where('doc_type','wo')->where('is_deleted',0)->get();
        
    //     //return all old product detail
    //     $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
    //     foreach($detailpros as $dtpro)
    //     {
    //         WarehouseOutDetail::returnDetailPro($dtpro,$oldwarehouseout->cost_extra,$oldwarehouseout->wh_id, $dout->id );
    //     }
    //     ///add return sup trans 1 for importing
    //     // $sps = SupTransaction::createSubTrans($oldwarehouseout->id,'wo',+1,$oldwarehouseout->final_amount, $oldwarehouseout->customer_id);
    //     SupTransaction::removeSubTrans($oldwarehouseout->suptrans_id,'dout',$dout->id);
    //      ////delete series for each product
    //     $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
    //     foreach($wo_series as $wo_seri)
    //     {
    //             $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //             \DB::select($query);
    //     }
    //     $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
    //     \DB::select($sql);

        
    //     ///
    //     $oldwarehouseout->version += 1;
    //     $oldwarehouseout->status = 'returned';
    //     $oldwarehouseout->save();
    //    //lay gia tri paid amount cap nhat lai cac don (1 la huy don xuat)
    //    SupTransaction::updatePaidAmount(1,$dout->paid_amount,$dout->customer_id); 
     
         

    //     $content = 'trả đơn bán hàng' ;
    //     \App\Models\Log::insertLogNew($content,$oldwarehouseout->id,'rewo',$user->id);
       
       
    //     return redirect()->route('warehouseout.index')->with('success','Trả hàng thành công!');

    // }
    public function print_invoice($id)
    {
        $warehouseout = \App\Models\Warehouseout::find($id);
        $warehouseout = Warehouseout::find($id);
        
            // ///////////them code de hien qr online //////////////////
            $defaultbank = \App\Models\Bankaccount::where('is_default',1)->first();
            $customer = User::find($warehouseout->customer_id);
            $order = null;
            $amount = $customer->budget;
            if($amount <= 0 &&  $defaultbank )
            {
               
                $amount = - $amount;
                $order = OrderTrans::where('order_id',$warehouseout->customer_id)->where('item_code','budget')
                ->where('status','Unpaid')->orderBy('id','desc')->first();
                if(!$order)
                {
                    
                    $order = OrderTrans::create([
                        'code' => 'BUD' . str_pad($warehouseout->customer_id, 9, '0', STR_PAD_LEFT),
                        'item_code' => 'budget',
                        'order_id' => $warehouseout->customer_id,
                        'price' => $amount,
                        'status' => 'Unpaid',
                    ]);
                }
                else
                {
                    $order->price = $amount ;
                    $order->save();
                }
            }
            // ///////////them code de hien qr online //////////////////
        $wo_details = \App\Models\WarehouseoutDetail::where('wo_id',$id)->where('doc_type','wo')
            ->where('is_deleted',0)->get();
        foreach($wo_details as $wi_detail)
        {
            $series = "";
            $i = 0;
            $wo_seris = \DB::select("select seri from warehouseout_detail_series where wo_id =".$wi_detail->wo_id ." and product_id = ".$wi_detail->product_id );
            foreach($wo_seris as $wo_seri)
            {
                if ($i > 0)
                    $series .= ",";
                $series .= $wo_seri->seri;
                $i ++;
            }
            $wi_detail->series = $series;
        }
        $sup_trans = \App\Models\SupTransaction::where('doc_type','wo')->where('doc_id',$warehouseout->id)->first();
        // $paid_amount = $warehouseout->paid_amount;
        $amount_before_paid = $sup_trans->total  ;
        // $amount_before_trans =  $sup_trans->total - $sup_trans->operation* $sup_trans->amount;
        // $amount_after_trans = $sup_trans->total  +  $paid_amount;
        $amount_before_trans = $warehouseout->debtbefore;
        $amount_after_trans = $warehouseout->debtafter;
        $paid_amount = $warehouseout->bankpayment;
        $buyer =  \App\Models\User::find($warehouseout->customer_id);
        $amount_after_trans = $buyer->budget;
       
        $html =  view('backend.warehouseouts.show_p',compact('warehouseout','wo_details','amount_before_paid','amount_before_trans','amount_after_trans','defaultbank','order'))->render();
        return $html;
       
        
    }
    // public function warehouseoutReturnNew(Request $request )
    // {
    //     //
    //     $this->validate($request,[
    //         'id'=>'numeric|required',
            
    //     ]);
    //     $id = $request->id;
         
    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
        
    //     $oldwarehouseout = Warehouseout::find( $id);
    //     // return $oldwarehousein;
    //     if( $oldwarehouseout==null || $oldwarehouseout->status == 'returned' )
    //         return back()->with('error','Không tìm thấy phiếu nhập kho!');
    //     $user = auth()->user();
    //     //check detail product are exported
    //     $detailpros = WarehouseoutDetail::where('wo_id', $id)->where('doc_type','wo')->where('is_deleted',0)->get();
    //     //return all old product detail
    //     $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
    //     foreach($detailpros as $dtpro)
    //     {
    //         WarehouseOutDetail::returnDetailPro($dtpro,$oldwarehouseout->cost_extra,$oldwarehouseout->wh_id,$dout->id);
    //     }
    //     ///add return sup trans 1 for importing
    //     // $sps = SupTransaction::createSubTrans($oldwarehouseout->id,'wo',+1,$oldwarehouseout->final_amount, $oldwarehouseout->customer_id);
    //     SupTransaction::removeSubTrans($oldwarehouseout->suptrans_id,'dout',$dout->id);
    //     ///
    //    ////delete series for each product
    //     $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
    //     foreach($wo_series as $wo_seri)
    //     {
    //             $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //             \DB::select($query);
    //     }
    //     $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
    //     \DB::select($sql);
        
    //     $oldwarehouseout->version += 1;
    //     $oldwarehouseout->status = 'returned';
    //     $oldwarehouseout->save();

    //     //lay gia tri paid amount cap nhat lai cac don (1 la huy don xuat)
    //     SupTransaction::updatePaidAmount(1,$dout->paid_amount,$dout->customer_id); 
       
    //     $content = 'trả đơn bán hàng' ;
    //     \App\Models\Log::insertLogNew($content,$oldwarehouseout->id,'rewo',$user->id);
    //     // //////////tao view don hang moi de luu /////////////////
        
    //     $func = "warout_edit";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
         
    //     $warehouseout = Warehouseout::find($id);
    //     if($warehouseout && $warehouseout->status == 'returned')
    //     {
    //         $active_menu="wo_list";
    //         $breadcrumb = '
    //         <li class="breadcrumb-item"><a href="#">/</a></li>
    //         <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
    //         <li class="breadcrumb-item active" aria-current="page">tạo phiếu bán hàng </li>';
    //         $warehouses = Warehouse::where('status','active')->orderBy('id','ASC')->get();
    //         $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
    //         $deliveries= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
    //         $user = auth()->user();
    //         $ship_amount = 0;
    //         if($warehouseout->shiptrans_id)
    //         {
    //             $shiptrans = FreeTransaction::where('id',$warehouseout->shiptrans_id)->first();
    //             $bank_id = $shiptrans->bank_id;
    //             $ship_amount = $shiptrans->total;
    //         }  
    //         return view('backend.warehouseouts.returnedit',compact('breadcrumb','warehouseout','active_menu','warehouses','bankaccounts','user', 'deliveries','ship_amount'));
    //     }
    //     else
    //         return redirect()->route('warehouseout.index')->with('success','Trả hàng thành công!');

    // }
    
    public function warehouseoutNew($id )
    {
        // //////////tao view don hang moi de luu /////////////////
        
        $func = "warout_edit";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
         
        $warehouseout = Warehouseout::find($id);
        if($warehouseout  )
        {
            $active_menu="wo_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page">tạo phiếu bán hàng </li>';
            $warehouses = Warehouse::where('status','active')->orderBy('id','ASC')->get();
            $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
            $deliveries= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
            $user = auth()->user();
            $ship_amount = 0;
            $bank_id = 0;
            if($warehouseout->shiptrans_id)
            {
                $shiptrans = FreeTransaction::where('id',$warehouseout->shiptrans_id)->first();
                $bank_id = $shiptrans->bank_id;
                $ship_amount = $shiptrans->total;
            }  
            return view('backend.warehouseouts.copy',compact('breadcrumb','warehouseout','active_menu','warehouses','bankaccounts','user', 'deliveries','ship_amount','bank_id'));
        }
        else
            return redirect()->route('warehouseout.index')->with('error','Không tìm thấy!');

    }
    public function warehouseoutReturndetail(Request $request)
    {
        $func = "warout_return";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $this->validate($request,[
            'id'=>'numeric|required',
            
        ]);
        $id = $request->id;
        
        $oldWO = WarehouseOut::find($id);
        if (!$oldWO  || $oldWO->status === 'return') {
            return back()->with('error','Không tìm thấy phiếu xuất kho hợp lệ!');
        }
        // dd(  $invoice_id = $oldWO->invoice );
        if($invoice_id = $oldWO->invoice )
        {
            return back()->with('error','Đã có hóa đơn, hãy vào hóa đơn chỉnh sửa!!');
        }


        $warehouseout = Warehouseout::find($id);
        if($warehouseout && $warehouseout->status == 'active')
        {
            $active_menu="wo_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
            <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
            <li class="breadcrumb-item active" aria-current="page"> trả hàng </li>';
            $warehouses = Warehouse::where('status','active')->orderBy('id','ASC')->get();
            $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
            $deliveries= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
        
            $paid_trans = null;
            $ship_trans = null;
            $bank_id = 0;
            $ship_amount = 0;
            if($warehouseout->paidtrans_ids)
            {
                $id_ins = json_decode($warehouseout->paidtrans_ids); 
                $id_in = $id_ins[0];
                $paidtrans = BankTransaction::where('id',$id_in->id)->first();
                $bank_id = $paidtrans->bank_id;
            }   
            if($warehouseout->shiptrans_id)
            {
                $shiptrans = FreeTransaction::where('id',$warehouseout->shiptrans_id)->first();
                $bank_id = $shiptrans->bank_id;
                $ship_amount = $shiptrans->total;
            }   
            $user = auth()->user();
            
            return view('backend.warehouseouts.returndetail',compact('breadcrumb','warehouseout','active_menu','warehouses','bankaccounts','user','bank_id','ship_amount','deliveries'));
        }
        else
        {
            return back()->with('error','Không tìm thấy dữ liệu');
        }

    }
    // public function warehouseoutReturnall(Request $request )
    // {
    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $this->validate($request,[
    //         'id'=>'numeric|required',
            
    //     ]);
    //     $id = $request->id;
    //     $wo = Warehouseout::find( $id);
    //     if($wo && $wo->status == 'active')
    //     {
    //         $active_menu="wo_list";
    //         $breadcrumb = '
    //         <li class="breadcrumb-item"><a href="#">/</a></li>
    //         <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Danh sách xuất kho</a></li>
    //         <li class="breadcrumb-item active" aria-current="page"> trả hàng hoàn tiền </li>';
    //          $bankaccounts = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
    //         $user = auth()->user();
    //         return view('backend.warehouseouts.returnpaid',compact('breadcrumb','wo','active_menu', 'bankaccounts','user'));
    //     }
    //     else
    //     {
    //         return back()->with('error','Không tìm thấy dữ liệu');
    //     }
    // }
    // public function warehouseoutDestroyReturndetail(Request $request )
    // {
    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $oldwarehousein = \App\Models\Warehouseout::find($request->id);
    //     // return $oldwarehousein;
        
    //     if( $oldwarehousein->status != 'returned')
    //         return response()->json(['msg'=>'không tìm thấy!' ,'status'=>false]);
        
    //     $user = auth()->user();
    //    \DB::beginTransaction();
    //     //check detail product are exported
    //     $detailpros = \App\Models\WarehouseoutDetail::where('wo_id',$request->id)->where('doc_type','wor')
    //         ->where('is_deleted',0)->get();
    //     $flag = 0;
    //     foreach($detailpros as $dtpro)
    //     {
    //         if($dtpro->qty_sold > 0)
    //             $flag = 1;
            
    //     }
        
    //     if($flag == 1)
    //     {
    //         return response()->json(['msg'=>'Đã xuất kho hàng hóa trong phiếu nhập!','status'=>false]);
    //     }
       

    //     ////check detail ////////////
        
        
    //     ////////////////
    //     //delete all old product detail
      
    //     //tao mot ham log_chang cho return sau
    //     $returned_ids  = json_decode($oldwarehousein->returned_ids);
    //     $returned_id = $returned_ids[0]->id;
    //     $woold = Warehouseout::find($returned_id);
       
       
    //     $din = \App\Models\WarehouseOut::log_change($oldwarehousein);
    //     foreach($detailpros as $dtpro)
    //     {
    //         $wo_detail = \App\Models\WarehouseoutDetail::where('wo_id',$woold->id)->where('doc_type','wo')
    //         ->where('is_deleted',0)->where('product_id', $dtpro->product_id)->first();
    //         \App\Models\WarehouseoutDetail::deleteReturnDetailProVersion($dtpro, $wo_detail,$oldwarehousein->cost_extra,$oldwarehousein->wh_id,$din->id);
    //     }
    //     ///delete sup trans 1 for importing
    //     SupTransaction::removeSubTrans($oldwarehousein->suptrans_id,'dout',$din->id);

    //     ///
    //      ///delete paid transaction
    //     ///delete paid transaction
    //     ///tra lai tien cho cua hang xoa het bantrans, neu chua du thì tra vao budget
    //     $total_return = 0;
    //     if($oldwarehousein->paidtrans_ids)
    //     {
    //         $in_ids = json_decode($oldwarehousein->paidtrans_ids);
    //         foreach ($in_ids as $in_id)
    //         {
    //             $bank_doc = BankTransaction::find( $in_id->id );
    //             if($bank_doc)
    //             {
    //                 $total_return+= $bank_doc->total;
    //                 $suptrans = SupTransaction::where('doc_id',$bank_doc->id)->where('doc_type','fi')->first();
    //                 if($suptrans)
    //                 {
    //                     $fre_id_huy = BankTransaction::removeBankTrans($bank_doc);
    //                     SupTransaction::removeSubTrans( $suptrans->id,'fo',$bank_doc->id);
    //                 }    
                   
    //             }
    //         }
    //     }
        
    //     ///delete ship invoice
         
    //     if($oldwarehousein->shiptrans_id)
    //     {
    //         $fts = FreeTransaction::find($oldwarehousein->shiptrans_id);
    //         if($fts)
    //         {
    //             $banktrans = BankTransaction::where('doc_type','fi')->where('doc_id',$fts->id)->first();
    //             if($banktrans)
    //                 BankTransaction::removeBankTrans($banktrans);
    //             $fts->delete();
    //         }
    //     }
    //     ////delete old series
    //     ////add series for each product
    //     $wor_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehousein->id)->get();
    //     foreach($wor_series as $seri)
    //     {
    //         $wi_seri = \App\Models\WarehouseinDetailSeries::where('product_id',$seri->product_id)
    //             ->where('seri',$seri->seri)->where('is_sold',0)->first();
    //         $wi_seri->delete();
    //     }
    //     $sql = "delete from warehouseout_detail_series where doc_type='wor' and   wo_id=". $oldwarehousein->id;
    //     \DB::select($sql);
        
    //     $oldwarehousein->status='deleted';
    //     $oldwarehousein->version+= 1;
    //     $oldwarehousein->save();
    //    ///create log /////////////
    //     ///create log /////////////
    //     $content = 'xóa phiếu trả xuất hàng' ;
    //     \App\Models\Log::insertLogNew($content,$oldwarehousein->id,'wor',$user->id);
    //     \DB::commit();
    //    return redirect()->route('warehouseout.index')->with('sucess','Xóa thành công!');
    // }
    public function warehouseoutDestroyReturndetail(Request $request, WarehouseOutService $service)
    {
        $func = "warout_return";
        if (!$this->check_function($func)) {
            return redirect()->route('unauthorized');
        }
       

        $result = $service->destroyReturn($request->id);

        if (!$result['status']) {
            return back()->with('error', $result['msg']);
        }

        return redirect()->route('warehouseout.index')->with('success', $result['msg']);
    }
    public function warehouseoutUpdateReturndetail(Request $request, WarehouseOutService $service)
    {
        $func = "warout_return";
        if (!$this->check_function($func)) {
            return redirect()->route('unauthorized');
        }

        $request->validate([
            'importDoc.final_amount' => 'numeric|required',
            'importDoc.discount_amount' => 'numeric|nullable',
            'importDoc.shipcost' => 'numeric|nullable',
            'importDoc.paid_amount' => 'numeric|required',
        ]);
     

        $result = $service->updateReturn($request);

        return response()->json([
            'status' => $result['status'],
            'msg'    => $result['msg'],
        ]);
    }


    // public function warehouseoutUpdateReturndetail(Request $request )
    // {
    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $this->validate($request,[
    //         'importDoc.final_amount'=>'numeric|required',
    //         'importDoc.discount_amount'=>'numeric|nullable',
    //         'importDoc.shipcost'=>'numeric|nullable',
    //         'importDoc.paid_amount'=>'numeric|required',
    //     ]);

        
    //     $data = $request->importDoc;
    //     if ($data['discount_amount'] == null)
    //         $data['discount_amount']=0;
    //     if ($data['shipcost'] == null)
    //         $data['shipcost']=0;

        
       
            
    //     if($data['paid_amount']< $data['shipcost'] )
    //     {
    //         return response()->json(['msg'=>'Số tiền trả nhỏ hơn số tiền ship nhận hàng!','status'=>false]);
    //     }

    //     $oldwarehousein = \App\Models\Warehouseout::find($data['id']);

    //     $returned_ids  = json_decode($oldwarehousein->returned_ids);
    //     $returned_id = $returned_ids[0]->id;
    //     $woold = Warehouseout::find($returned_id);
    //     // return $oldwarehousein;
        
    //     if($data['id']==null || $data['id']==0 || $oldwarehousein==null || $oldwarehousein->status != 'returned')
    //         return response()->json(['msg'=>'không tìm thấy!'.$data['id'],'status'=>false]);
       
       
       
        
    //     $bank = \App\Models\Bankaccount::find($data['bank_id']);
    //     //dd($bank);
    //     if($data['paid_amount']< $data['shipcost'] )
    //     {
    //         return response()->json(['msg'=>'Số tiền trả nhỏ hơn số tiền ship nhận hàng!','status'=>false]);
    //     }
    //     if(!$bank || $bank->total < $data['paid_amount'] )
    //     {
    //         return response()->json(['msg'=>'Số tiền trong tài khoản không đủ thực hiện!','status'=>false]);
    //     }
    //     //tru tien ship de luu don hang dung voi nha cung cap
    //     $data['paid_amount'] -= $data['shipcost'];
    //     $data['final_amount'] -= $data['shipcost'];
    //     $user = auth()->user();
    //     $data['vendor_id'] = $user->id;
        
    //     \DB::beginTransaction();
        
    //     //check detail product are exported
    //     $detailpros = \App\Models\WarehouseoutDetail::where('wo_id',$data['id'])->where('doc_type','wor')
    //     ->where('is_deleted',0)->get();
    //     $flag = 0;
    //     // foreach($detailpros as $dtpro)
    //     // {
    //     //     if($dtpro->qty_sold > 0)
    //     //         $flag = 1;
            
    //     // }
    //     // if($flag == 1)
    //     // {
    //     //     return response()->json(['msg'=>'Đã xuất kho hàng hóa trong phiếu nhập!','status'=>false]);
    //     // }
    //     //kiem tra co nhieu giao dich rôi ko edit nua vi luc cap nhat se luu so tien da tra vào tk ngân hàng ko đúng so với trước kia
   
    //     /******thử nghiệm ko kiểm tra nhiều giao dịch cho edit  */
    //     /*    $bank_docs = BankTransaction::where('doc_id',$oldwarehousein->id)
    //         ->where('doc_type','wr')->get();
    //     $sum_paid = 0;
    //     foreach ($bank_docs as $bank_doc)
    //     {
    //         $sum_paid += $bank_doc->total;
    //     }
    //     if($sum_paid != $oldwarehousein->paid_amount )
    //     {
    //         return response()->json(['msg'=>'Đã có nhiều giao dịch trả tiền cho phiếu nhập hàng. Không thể thay đổi thông tin!','status'=>false]);
    //     }
    //         */
    //         /******end  thử nghiệm ko kiểm tra nhiều giao dịch cho edit  */
    //     ////check detail ////////////
    //     $olddetails = \App\Models\WarehouseInDetail::where('doc_id',$oldwarehousein->id)
    //     ->where('is_deleted',0)
    //     ->where('doc_type','wr')->get();
    //     //update old warehouseindetail to sold
    //     // foreach($olddetails as $olddetail)
    //     // {
    //     //     \DB::select('update warehousein_detail_series set is_sold = 1 where wi_id ='.
    //     //          $oldwarehousein->id . ' and doc_type="wr" and product_id = '. $olddetail->product_id);
    //     // }
    //     $details = $request->products;
    //     $count_item = 0;
    //     foreach ($details as $detail)
    //     {
    //         //check new series has been warehouse, exclude the old ones
    //         $series =  explode(",",  $detail['seri']); 
    //         $count_n =0;
    //         if($detail['seri']!= '')
    //         {
    //             $count_n =count($series );
    //         }
    //         if($count_n!= 0 && count($series ) != $detail['quantity'] )
    //         {
    //             return response()->json(['msg'=>'Số series '.$count_n.' khác số số lượng trong đơn'.$detail['quantity'] .'!','status'=>false]);
                 
    //         }
    //         foreach ($series as $seri)
    //         {

    //             $seri = trim ($seri);
    //             if ($seri == '')
    //                  continue;
    //             $wo_detail = \App\Models\WarehouseoutDetailSeries::where('wo_id',$woold->id)->where('doc_type','wo')
    //             ->where('seri',$seri)
    //             ->where('product_id',$detail['id'])->first();
               

    //             if (! $wo_detail  )
    //             {
                     
    //                 return response()->json(['msg'=>'Số seri '.$wo_detail ->id.' không có!','status'=>false]);
    //             }    
                
               
    //         }
    //     }
        
    //     ////////////////
    //     //delete all old product detail
      
    //     //tao mot ham log_chang cho return sau

       
       
    //     $din = \App\Models\WarehouseOut::log_change($oldwarehousein);
    //     foreach($detailpros as $dtpro)
    //     {
    //         $wo_detail = \App\Models\WarehouseoutDetail::where('wo_id',$woold->id)
    //         ->where('doc_type','wo')->where('is_deleted',0)->where('product_id', $dtpro->product_id)->first();
    //         // $wo_detail->qty_returned -= $dtpro->quantity ;
    //         // $wo_detail->save();

    //         \App\Models\WarehouseoutDetail::deleteReturnDetailProVersion($dtpro,$wo_detail,$oldwarehousein->cost_extra,$oldwarehousein->wh_id,$din->id);
    //     }
    //     ///delete sup trans 1 for importing
    //     SupTransaction::removeSubTrans($oldwarehousein->suptrans_id,'dout',$din->id);

    //     ///
    //      ///delete paid transaction
    //     ///delete paid transaction
    //     ///tra lai tien cho cua hang xoa het bantrans, neu chua du thì tra vao budget
    //     $total_return = 0;
    //     if($oldwarehousein->paidtrans_ids)
    //     {
    //         $in_ids = json_decode($oldwarehousein->paidtrans_ids);
    //         foreach ($in_ids as $in_id)
    //         {
    //             $bank_doc = BankTransaction::find( $in_id->id );
    //             if($bank_doc)
    //             {
    //                 $total_return+= $bank_doc->total;
    //                 $suptrans = SupTransaction::where('doc_id',$bank_doc->id)->where('doc_type','fi')->first();
    //                 if($suptrans)
    //                 {
    //                     $fre_id_huy = BankTransaction::removeBankTrans($bank_doc);
    //                     SupTransaction::removeSubTrans( $suptrans->id,'fo',$bank_doc->id);
    //                 }    
    //             }
    //         }
    //     }
        
    //     ///delete ship invoice
    //     if($oldwarehousein->shiptrans_id)
    //     {
    //         $fts = FreeTransaction::find($oldwarehousein->shiptrans_id);
    //         if($fts)
    //         {
    //             $banktrans = BankTransaction::where('doc_type','fi')->where('doc_id',$fts->id)->first();
    //             if($banktrans)
    //                 BankTransaction::removeBankTrans($banktrans);
    //             $fts->delete();
    //         }
    //     }
    //     ////khi tra hang ta them nhap seri vao vao nhap kho, gio cap nhat thi xoa seri nhap kho
    //     ////add series for each product
    //     $wor_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehousein->id)->get();
    //     foreach($wor_series as $seri)
    //     {
    //         $wi_seri = \App\Models\WarehouseinDetailSeries::where('product_id',$seri->product_id)
    //             ->where('seri',$seri->seri)->where('is_sold',0)->first();
    //         $wi_seri->delete();
    //     }
    //     $sql = "delete from warehouseout_detail_series where doc_type='wor' and   wo_id=". $oldwarehousein->id;
    //     \DB::select($sql);
    //     // $sql = "delete from warehousein_detail_series where doc_type='wi' and  is_sold = 0  and wi_id=". $woold->id;
    //     // \DB::select($sql);
      
        
    //     ///save new product detail ////////////
    //     ////kiem tra budget co dang no tien của hang ko, co thi bù trừ giá trị đơn nhập (- là thiếu tiền cửa hàng)///////////////////
    //     $totalbankpaid = $data['paid_amount'];
    //     $totalbudgetpaid = 0;
    //     $customer = \App\Models\User::find($data['customer_id']);
    //     $deb_before = $customer->budget;
    //     if($customer->budget < 0 && $data['paid_amount'] < $data['final_amount'])
    //     {
    //         if($data['paid_amount']  - $customer->budget   >= $data['final_amount'])
    //         {
    //             $totalbudgetpaid = ( $data['final_amount'] - $data['paid_amount'] );
    //             $data['paid_amount']  =  $data['final_amount'];
                    
    //         }
    //         else
    //         {
    //             $data['paid_amount']  =  $data['paid_amount'] -  $customer->budget;
    //             $totalbudgetpaid  =  - $customer->budget;
    //         }
    //     }
    //     if($data['paid_amount'] == $data['final_amount'])
    //         $data['is_paid'] = 1;
    //     else
    //         $data['is_paid'] = 0;


    //     $details = $request->products;
    //     $count_item = 0;
    //     foreach ($details as $detail)
    //     {
    //         $count_item += $detail['quantity'];
    //     }
    //     $cost_extra = ($data['shipcost'] -  $data['discount_amount'])/ $count_item ;
    //     $data['cost_extra'] = $cost_extra;

        
    //      //update sysaccount
    //     // $oldwarehousein->s_update_final_amount( $data['final_amount']);
    //     /////
    //     $data['bankpayment'] = $totalbankpaid;
    //     $data['debtbefore'] = $deb_before;
    //     $data['debtafter'] =  $deb_before + $data['final_amount'];

    //     $status = $oldwarehousein->fill($data)->save();
    //     //////////////////create detail //////////////////
    //     foreach ($details as $detail)
    //     {
    //         if($detail['quantity']<=0)
    //             continue;
    //         $product_detail['doc_id'] = $oldwarehousein->id;
    //         $product_detail['doc_type'] = 'wor';
    //         $product_detail['product_id']= $detail['id'];
    //         $product_detail['quantity'] = $detail['quantity'];
    //         $product_detail['price'] = $detail['price'];
    //         $product_detail['wh_id'] = $data['wh_id'];
    //         $product_detail['wo_id'] = $oldwarehousein->id;
    //         $inv = \App\Models\Inventory::where('product_id',$detail['id'])
    //             ->where('wh_id',$data['wh_id'])
    //             ->first();
    //         if($inv)
    //             $product_detail['prebalance'] =$inv->quantity;
    //         else
    //             $product_detail['prebalance'] = 0;
    //          //save expired days
    //          $product = Product::find($detail['id']);
    //          $start_date = date('Y-m-d H:i:s');
    //          if($product->expired)
    //          {
    //              $strday = '+' . $product->expired*30 .' days';
    //              $end_date = date("Y-m-d H:i:s", strtotime( $strday, strtotime($start_date)));
    //              $product_detail['expired_at'] = $end_date;
    //          }
    //          $product_detail['is_seri'] = $count_n>0?1:0;
    //         //  return $product_detail;
             
            
    //         //  return $product_detail;
    //         $old_detail_before_return =  \App\Models\WarehouseoutDetail::where('wo_id',$woold->id)
    //         ->where('is_deleted',0)
    //         ->where('doc_type','wo')
    //         ->where('product_id',$detail['id'])->first();
    //         \App\Models\WarehouseoutDetail::r_create($product_detail,$old_detail_before_return,$detail['seri'],$oldwarehousein->id );
    //         \App\Models\InventoryDetail::create($product_detail);
    //         //increase stock
    //         Inventory::addProduct_no_update_price($product_detail['product_id'], $data['wh_id'],$product_detail['quantity'], $product_detail['price'] ,$cost_extra);

    //     }
    //     ///create SupTransaction
    //     $sps = SupTransaction::createSubTrans($oldwarehousein->id,'wor',1,$data['final_amount'], $data['customer_id']);
    //     $oldwarehousein->suptrans_id = $sps->id;
    //     ///create paid transaction
    //     if($totalbankpaid> 0)
    //     {
    //         $bank_doc = BankTransaction::insertBankTrans($user->id,$data['bank_id'],-1,$oldwarehousein->id,'wor',$totalbankpaid);
    //         SupTransaction::createSubTrans($bank_doc->id,'fi',-1, $totalbankpaid, $data['customer_id']); 
    //         // $oldwarehousein->paidtrans_id = $bank_doc->id;
    //         $in_ids=array();
    //         $in_id = new \App\Models\Number();
    //         $in_id->id = $bank_doc->id;
    //         array_push($in_ids,$in_id);
    //         $oldwarehousein->paidtrans_ids = json_encode($in_ids);
    //     }
    //    ///create ship invocie ///////////
    //    if($data['shipcost'] > 0)
    //    {
    //         $fts= FreeTransaction::addFreeTrans($data['shipcost'],$data['bank_id'],-1,'ship',$user->id);
    //         $oldwarehousein->shiptrans_id = $fts->id;
    //         BankTransaction::insertBankTrans($user->id,$data['bank_id'],-1,$fts->id,'fi',$data['shipcost']);
    //    }
      
    //    $oldwarehousein->version+= 1;
    //    $oldwarehousein->save();
    //    ///create log /////////////
    //     ///create log /////////////
    //     $content = 'cập nhật phiếu trả hàng' ;
    //     \App\Models\Log::insertLogNew($content,$oldwarehousein->id,'wr',$user->id);
    //     \DB::commit();
    //    return response()->json(['msg'=>'Cập nhật thành công!','status'=>true]);
    // }

    public function warehouseoutSaveReturndetail(Request $request, WarehouseOutService $service)
    {
        $func = "warout_return";
        if (!$this->check_function($func)) {
            return redirect()->route('unauthorized');
        }

        $request->validate([
            'importDoc.final_amount' => 'numeric|required',
            'importDoc.discount_amount' => 'numeric|nullable',
            'importDoc.shipcost' => 'numeric|nullable',
            'importDoc.paid_amount' => 'numeric|required',
        ]);
        $id = $request->importDoc['id'];
        
        $oldWO = WarehouseOut::find($id);
        if (!$oldWO  || $oldWO->status === 'return') {
            return back()->with('error','Không tìm thấy phiếu xuất kho hợp lệ!');
        }
        if($invoice_id = $oldWO->invoice )
        {
            return back()->with('error','Đã có hóa đơn, hãy vào hóa đơn chỉnh sửa!!');
        }


        
        $result = $service->return($request);

        return response()->json([
            'msg' => $result['msg'],
            'status' => $result['status']
        ]);
    }


    // public function warehouseoutSaveReturndetail(Request $request )
    // {
    //     //

    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $this->validate($request,[
    //         'importDoc.final_amount'=>'numeric|required',
    //         'importDoc.discount_amount'=>'numeric|nullable',
    //         'importDoc.shipcost'=>'numeric|nullable',
    //         'importDoc.paid_amount'=>'numeric|required',
    //     ]);
    //     $data = $request->importDoc;
    //     if ($data['discount_amount'] == null)
    //         $data['discount_amount']=0;
    //     if ($data['shipcost'] == null)
    //         $data['shipcost']=0;

    //     $customer = \App\Models\User::find($data['customer_id']);
        
    //     $deb_before = $customer->budget;

    //     $totalbankpaid = $data['paid_amount'];
    //     $totalbudgetpaid = 0;
    //     if($customer->budget < 0 && $data['paid_amount'] < $data['final_amount'])
    //     {
    //         if($data['paid_amount']  - $customer->budget   >= $data['final_amount'])
    //         {
    //             $totalbudgetpaid = ( $data['final_amount'] - $data['paid_amount'] );
    //             $data['paid_amount']  =  $data['final_amount'];
                    
    //         }
    //         else
    //         {
    //             $data['paid_amount']  =  $data['paid_amount'] -  $customer->budget;
    //             $totalbudgetpaid  =  - $customer->budget;
    //         }
    //     }
        
    //     if($data['paid_amount'] == $data['final_amount'])
    //         $data['is_paid'] = 1;
    //     else
    //         $data['is_paid'] = 0;
       
    //     $bank = \App\Models\Bankaccount::find($data['bank_id']);
    //     //dd($bank);
    //     if($data['paid_amount']< $data['shipcost'] )
    //     {
    //         return response()->json(['msg'=>'Số tiền trả nhỏ hơn số tiền ship nhận hàng!','status'=>false]);
    //     }
    //     if((!$bank || $bank->total <$totalbankpaid  )   )
    //     {
    //         return response()->json(['msg'=>'Số tiền trong tài khoản không đủ thực hiện!','status'=>false]);
    //     }
    //     //
    //     // return $request->all();
       
    //     $user = auth()->user();
    //     $data['vendor_id'] = $user->id;
       
        
    //     ///save product detail ////////////
    //     ////check detail//////////////////
    //     \DB::beginTransaction();
    //     $oldwarehouseout = Warehouseout::find($data['id']);
    //     $details = $request->products;
    //     $count_item = 0;
    //     foreach ($details as $detail)
    //     {
    //         $count_item += $detail['quantity'];
    //         $series =  explode(",",  $detail['seri']); 
    //         $count_n =0;
    //         if($detail['seri']!= '')
    //         {
    //             $count_n =count($series );
    //         }
    //         if($count_n!= 0 && count($series ) != $detail['quantity'] )
    //         {
    //             return response()->json(['msg'=>'Số series '.$count_n.' khác số số lượng trong đơn'.$detail['quantity'] .'!','status'=>false]);
                 
    //         }
    //         $wo_detail = \App\Models\WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
    //         ->where('is_deleted',0)
    //         ->where('product_id',$detail['id'])->first();
    //         if($detail['quantity'] > $wo_detail->quantity - $wo_detail->qty_returned )
    //         {
    //             return response()->json(['msg'=>'Số lượng trả '.$detail['quantity'].' lơn hơn có thể trả !','status'=>false]);
                 
    //         }
    //         $series =  explode(",",  $detail['seri']);
    //         foreach ($series as $seri)
    //         {
    //             $seri = trim ($seri);
    //             if ($seri == '')
    //                  continue;
    //             $wo_detail = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
    //             ->where('seri',$seri)
    //             ->where('product_id',$detail['id'])->first();
    //             if (!$wo_detail)
    //             {
    //                 return response()->json(['msg'=>'Số seri '.$seri.' không  có!','status'=>false]);
    //             }
    //         }
    //     }
    //     $cost_extra = ($data['shipcost'] -  $data['discount_amount'])/ $count_item ;
    //     $data['cost_extra'] = $cost_extra ;
    //     $data['status']  = 'returned';
    //     $woold = $oldwarehouseout;

    //     $data['bankpayment'] = $totalbankpaid;
    //     $data['debtbefore'] = $deb_before;
    //     $data['debtafter'] =  $deb_before + $data['final_amount'] - $totalbankpaid;
    //     $in_ids=array();
    //     $in_id = new \App\Models\Number();
    //     $in_id->id = $woold->id;
    //     array_push($in_ids,$in_id);
    //     $data['returned_ids']   = json_encode($in_ids);
    //     $wi = Warehouseout::c_create($data);

    //     $in_ids=array();
    //     $in_id = new \App\Models\Number();
    //     $in_id->id = $wi->id;
    //     array_push($in_ids,$in_id);
    //     $woold->returned_ids = json_encode($in_ids);
    
    //     $woold->save();

       
    //     // return $wi;
    //     ///////////////////create detail /////////////////
    //     foreach ($details as $detail)
    //     {
    //         if( $detail['quantity'] <= 0)
    //             continue;
    //         $product_detail['doc_id'] = $wi->id;
    //         $product_detail['wo_id'] = $wi->id;
    //         $product_detail['doc_type'] = 'wor';
    //         $product_detail['product_id']= $detail['id'];
    //         $product_detail['quantity'] = $detail['quantity'];
    //         $product_detail['price'] = $detail['price'];
    //         $product_detail['wh_id'] = $data['wh_id'];
    //         $product_detail['operation'] = 1;
    //         $inv = \App\Models\Inventory::where('product_id',$detail['id'])
    //             ->where('wh_id',$data['wh_id'])
    //             ->first();
    //         if( $inv)
    //             $product_detail['prebalance'] =$inv->quantity;
    //         else
    //             $product_detail['prebalance'] = 0;
    //         //save expired days
    //         $product = Product::find($detail['id']);
    //         $start_date = date('Y-m-d H:i:s');
    //         if($product->expired)
    //         {
    //             $strday = '+' . $product->expired*30 .' days';
    //             $end_date = date("Y-m-d H:i:s", strtotime( $strday, strtotime($start_date)));
    //             $product_detail['expired_at'] = $end_date;
    //         }
    //         $product_detail['is_seri'] = $count_n>0?1:0;
    //         //  return $product_detail;
    //         $old_detail =  \App\Models\WarehouseoutDetail::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')
    //         ->where('is_deleted',0)->where('product_id',$detail['id'])->first();
    //         \App\Models\WarehouseoutDetail::r_create($product_detail,$old_detail,$detail['seri'],$wi->id);
    //         \App\Models\InventoryDetail::create($product_detail);
    //         //increase stock
    //         Inventory::addProduct_no_update_price($product_detail['product_id'], $data['wh_id'],$product_detail['quantity'], $product_detail['price'] ,$cost_extra);
    //     }

    //     ///create SupTransaction
    //     $sps = SupTransaction::createSubTrans($wi->id,'wor',1,$data['final_amount'], $data['customer_id']);
    //     $wi->suptrans_id = $sps->id;
    //     ///create paid transaction
    //     if($totalbankpaid> 0)
    //     {
    //         $bank_doc = BankTransaction::insertBankTrans($user->id,$data['bank_id'],-1,$wi->id,'wor',$totalbankpaid);
    //         SupTransaction::createSubTrans($bank_doc->id,'fi',-1, $totalbankpaid, $data['customer_id']); 
    //         $in_ids=array();
    //         $in_id = new \App\Models\Number();
    //         $in_id->id = $bank_doc->id;
    //         array_push($in_ids,$in_id);
    //         $wi->paidtrans_ids = json_encode($in_ids);
    //     }
    //    ///create ship invocie ///////////
    //    if($data['shipcost'] > 0)
    //    {
    //         $fts= FreeTransaction::addFreeTrans($data['shipcost'],$data['bank_id'],-1,'ship',$user->id);
    //         $wi->shiptrans_id = $fts->id;
    //         BankTransaction::insertBankTrans($user->id,$data['bank_id'],-1,$fts->id,'fi',$data['shipcost']);
    //    }
       
    //    $wi->save();

    // //    $paidbybudget =   $wi->final_amount - $wi->paid_amount; //tinh so tien con lai da tra cho don ma chua xoa
    // //    if($paidbybudget > 0)
    // //    {
    // //        //cap nhat paid amount cho cac phieu nhap
    // //        SupTransaction::updatePaidAmount( 1,$paidbybudget  ,$din->supplier_id); 
   
    // //    }

    //    ///create log /////////////
    //    $content = 'thêm phiếu trả hàng' ;
    //    \App\Models\Log::insertLogNew($content,$wi->id,'wor',$user->id);
    //    DB::commit();
    //    return response()->json(['msg'=>'Thêm đơn nhập kho thành công!','status'=>true]);

 
    // }

    // public function warehouseoutSaveReturnall(Request $request )
    // {
    //     //
    //     $func = "warout_return";
    //     if(!$this->check_function($func))
    //     {
    //         return redirect()->route('unauthorized');
    //     }
    //     $this->validate($request,[
    //         'id'=>'numeric|required',
    //         'bank_id'=>'numeric|required',
    //         'paid_amount'=>'numeric|required',
    //     ]);
    //     $data = $request->all();
    //     $id = $request->id;
    //     $oldwarehouseout = Warehouseout::find( $id);
    //     $bank = \App\Models\Bankaccount::find($data['bank_id']);
    //     if(   $data['paid_amount'] <= 0)
    //         return back()->with('error','Số tiền phải lớn hơn 0!');
    //     if(   $data['paid_amount'] > $oldwarehouseout->paid_amount)
    //         return back()->with('error','Số tiền không thể lơn hơn số tiền đã trả!');
    //     if( $bank==null || $bank->total < $data['paid_amount'])
    //         return back()->with('error','Tiền tài khoản không đủ để thực hiện!');
    //     // return $oldwarehousein;
    //     if( $oldwarehouseout==null || $oldwarehouseout->status != 'active' )
    //         return back()->with('error','Không tìm thấy phiếu nhập kho!');
    //     $user = auth()->user();
    //     //check detail product are exported
    //     $detailpros = WarehouseoutDetail::where('wo_id', $id)->where('is_deleted',0)->where('doc_type','wo')->get();
        
    //     //return all old product detail
    //     $dout = \App\Models\Warehouseout::log_change($oldwarehouseout);
    //     foreach($detailpros as $dtpro)
    //     {
    //         WarehouseOutDetail::returnDetailPro($dtpro,$oldwarehouseout->cost_extra,$oldwarehouseout->wh_id,$dout->id);
    //     }
    //     ///add return sup trans 1 for importing
    //     // $sps = SupTransaction::createSubTrans($oldwarehouseout->id,'wo',1,$oldwarehouseout->final_amount, $oldwarehouseout->customer_id);
    //     SupTransaction::removeSubTrans($oldwarehouseout->suptrans_id,'dout',$dout->id);
    //     ///add return money sup
    //     if($data['paid_amount'] > 0)
    //     {
    //         $bank_doc = BankTransaction::insertBankTrans($user->id,$data['bank_id'], -1,$oldwarehouseout->id,'wo',$data['paid_amount']);
    //         SupTransaction::createSubTrans($bank_doc->id,'fi', -1, $data['paid_amount'], $oldwarehouseout->customer_id); 
         
    //     }

    //     ////delete series for each product
    //     $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id',$oldwarehouseout->id)->where('doc_type','wo')->get();
    //     foreach($wo_series as $wo_seri)
    //     {
    //             $query = 'update warehousein_detail_series set is_sold = 0 where id = '.$wo_seri->in_id.' and product_id = '.$wo_seri->product_id;
    //             \DB::select($query);
    //     }
    //     $sql = "delete from warehouseout_detail_series where doc_type='wo' and wo_id=". $oldwarehouseout->id;
    //     \DB::select($sql);
        
    //     /////
        
    //     $oldwarehouseout->version += 1;
    //     $oldwarehouseout->status = 'returned';
    //     $oldwarehouseout->save();
    //     //lay gia tri paid amount cap nhat lai cac don (1 la huy don xuat)
    //     SupTransaction::updatePaidAmount(1,$dout->paid_amount - $data['paid_amount'],$dout->customer_id); 
    
    //    ///create log /////////////
    // //    $content = 'return warehouseout and paid id : '. $id.' total: '.$oldwarehouseout->final_amount;
    // //    \App\Models\Log::insertLog($content,$user->id);

    //    $content = 'trả đơn bán hàng và hoàn tiền' ;
    //    \App\Models\Log::insertLogNew($content,$oldwarehouseout->id,'rewo',$user->id);
      
    //    return redirect()->route('warehouseout.index')->with('success','Trả hàng thành công!');
    // }
    public function get_out_view()
    {
        $month = date('m');
    }
}

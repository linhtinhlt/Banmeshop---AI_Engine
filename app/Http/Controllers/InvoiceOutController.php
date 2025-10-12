<?php

namespace App\Http\Controllers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\VatInvoiceOut;
use App\Models\Warehouseout;
use App\Models\Warehouse;
use App\Models\Bankaccount;
use App\Models\User;
use App\Services\InvoiceOutService;
use App\Services\WarehouseOutService;
use App\Http\Requests\StoreInvoiceRequest;
use App\Services\InvoiceService;
use Illuminate\Support\Facades\Log;
use App\Models\VatInvoiceLog;
 
class InvoiceOutController extends Controller
{
    protected $invoiceService;
    protected $invervice;
    protected $pagesize;
    
    public function __construct(InvoiceOutService $invoiceService,InvoiceService $invService)
    {
        $this->invoiceService = $invoiceService;
        $this->invService = $invService;
        $this->pagesize = env('NUMBER_PER_PAGE','20');
        $this->middleware('auth');
    }

    public function index()
    {   
        $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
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
        
        $query = " (select id from vat_invoice_outs ".$where.") as b ";
        // dd($query);
        $data['invoices'] = \DB::table('vat_invoice_outs')
        ->select ('vat_invoice_outs.*'   )
        ->join(\DB::raw($query),'vat_invoice_outs.id','=','b.id')
        ->orderBy('id','desc')
        ->paginate($this->pagesize)->withQueryString();

        // $invoices = VatInvoiceOut::latest()->paginate(20);
        $data['active_menu']="in_list";
             
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item  " aria-current="page"><a href="'.route('warehouseout.index').'">Ds hóa đơn</a></li>
        <li class="breadcrumb-item active" aria-current="page">  </li>';

        return view('backend.invoices.index',$data);
         
    }

    public function show($id)
    {
          $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
             $data['active_menu']="in_list";
             
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item  " aria-current="page"><a href="'.route('invoiceout.index').'">Ds hóa đơn</a></li>
        <li class="breadcrumb-item active" aria-current="page">  </li>';
        
        $data['invoice'] = VatInvoiceOut::findOrFail($id);
        $wo = Warehouseout::find( $data['invoice']->wo_id);
        $data['wo'] = $wo ;
        $data['invoice']->details = $wo->details();
        return view('backend.invoices.show', $data);
    }
    public function edituser($id)
    {
        $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
             $data['active_menu']="in_list";
             
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item  " aria-current="page"><a href="'.route('invoiceout.index').'">Ds hóa đơn</a></li>
        <li class="breadcrumb-item active" aria-current="page"> Điều chỉnh thông tin khách hàng </li>';
        
        $data['invoice'] = VatInvoiceOut::findOrFail($id);
        $wo = Warehouseout::find( $data['invoice']->wo_id);
        $data['wo'] = $wo ;
        $data['customer'] = User::find($wo->customer_id) ;
        return view('backend.invoices.editcustomer', $data);
    }
    public function editwarehouse($id)
    {
        $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
             $data['active_menu']="in_list";
             
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item  " aria-current="page"><a href="'.route('invoiceout.index').'">Ds hóa đơn</a></li>
        <li class="breadcrumb-item active" aria-current="page"> Điều chỉnh thông tin hoá đơn </li>';
        
        $data['invoice'] = VatInvoiceOut::findOrFail($id);
        $warehouseout = Warehouseout::find( $data['invoice']->wo_id);
    
        $data['warehouseout'] = $warehouseout;
        if($warehouseout && $warehouseout->status == 'active')
        {
           
            $data['warehouses'] = Warehouse::where('status','active')->orderBy('id','ASC')->get();
           $data['bankaccounts'] = Bankaccount::where('status','active')->orderBy('id','ASC')->get();
            $data['deliveries']= User::where('role','delivery')->where('status','active')->orderBy('id','ASC')->get();
        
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
                $data['shiptrans']= $shiptrans;
            }   
            $user = auth()->user();
          
            $data['paid_trans']= $paid_trans;
            $data['bankpaid']= $bankpaid;
            $data['ship_amount']= $ship_amount;
            $data['bank_id']= $bank_id;
            $data['bankpaid']= $bankpaid;
            $data['user']=$user;
            $data['customer']=User::find($warehouseout->customer_id);
            return view('backend.invoices.edit',$data);
        }
        else
            return back()->with('error','Không tìm thấy dữ liệu!');
        
    }
    public function convertNumberToWords($number)
    {
        $units = ['','một','hai','ba','bốn','năm','sáu','bảy','tám','chín'];
        $levels = ['','nghìn','triệu','tỷ'];

        if ($number == 0) return 'Không đồng';

        $number = (string) $number;
        $chunks = [];
        $n = 0;
        while (strlen($number) > 0) {
            $chunks[] = substr($number, -3);
            $number = substr($number, 0, -3);
             $n += 1;
        }

        $words = [];
       
        foreach ($chunks as $i => $chunk) {
           
            $chunk = str_pad($chunk, 3, '0', STR_PAD_LEFT);
            $a = (int) $chunk[0]; // trăm
            $b = (int) $chunk[1]; // chục
            $c = (int) $chunk[2]; // đơn vị
            $temp = '';

           if ($a > 0) {
                $temp .= $units[$a] . ' trăm ';
            } elseif (($b > 0 || $c > 0) && $i != 0 && $i + 1< $n) {
                $temp .= 'không trăm ';
            }

            if ($b > 1) {
                $temp .= $units[$b] . ' mươi ';
                if ($c == 1) $temp .= 'mốt ';
                elseif ($c == 5) $temp .= 'lăm ';
                elseif ($c > 0) $temp .= $units[$c] . ' ';
            } elseif ($b == 1) {
                $temp .= 'mười ';
                if ($c == 5) $temp .= 'lăm ';
                elseif ($c > 0) $temp .= $units[$c] . ' ';
            } elseif ($a > 0&& $b == 0 && $c > 0) {
                $temp .= 'lẻ ' . $units[$c] . ' ';
            }elseif($b == 0 && $c > 0)
            {
                $temp .=   $units[$c] . ' ';
            }

            if (trim($temp) != '') {
                $words[] = trim($temp) . ' ' . $levels[$i];
            }
        }

        $words = array_reverse($words);
        $result = implode(' ', $words);
        $result = preg_replace('/\s+/', ' ', $result);

        return ucfirst(trim($result)) . ' đồng';
    }

    public function updatewarehouseout(Request $request, WarehouseOutService $service)
    {
        
        $func = "in_list";
        if (!$this->check_function($func)) {
            return redirect()->route('unauthorized');
        }
        
        $request->validate([
            'importDoc.final_amount'    => 'numeric|required',
            'importDoc.discount_amount' => 'numeric|nullable',
            'importDoc.shipcost'        => 'numeric|nullable',
            'importDoc.paid_amount'     => 'numeric|required',
        ]);

        \DB::beginTransaction();
        $wo = Warehouseout::find($request->importDoc['id']);
        // $invoice_id = $wo->invoice_id;
        $invoice_id = $wo->invoice->id;
        $invoice =VatInvoiceOut::findOrFail($invoice_id);
        if ($invoice->status == 0)
            return back()->with('error','Hóa đơn đã xóa');

        $actionType = "replace";
        $oldData = $invoice->toArray();
        $oldDetailIds = $invoice->details()->pluck('product_id')->toArray(); // giả sử mỗi sp có mã `code`
        $olduser_id = $wo->customer_id;

        $result = $service->update($request, $request->importDoc['id']);
        //lay thong tin moi sau khi cn

        $wo->refresh(); // lấy dữ liệu mới để log
        $newuser_id = $wo->customer_id;
       
        $invoice =  VatInvoiceOut::find($invoice_id);
        if($olduser_id != $newuser_id)
        {
                $newuser = \App\Models\User::find($newuser_id);
                $invoice->cus_name = $newuser->taxname;
                $invoice->cus_buyer = $newuser->full_name;
                $invoice->cus_address =  $newuser->taxaddress??  $newuser->address ;
                $invoice->cus_phone = $newuser->phone;
                $invoice->cus_tax_code = $newuser->taxcode;
                $invoice->nextaction = "replace";
        }
        $oldData = $invoice->toArray();
        $oldDetailIds = $invoice->details()->pluck('product_id')->toArray(); // giả sử mỗi sp có mã `code`
                
        $invoice->discount = $wo->discount_amount ?? 0;
        $invoice->vat_rate = $wo->vat_rate ?? 10;
        $invoice->vat_amount = $wo->vat_amount ?? 0;
        $invoice->total = $wo->final_amount - $invoice->vat_amount;
        $invoice->amount = $wo->final_amount;
        $invoice->amount_in_words =   $this->convertNumberToWords($wo->final_amount);
         
        $bank_id = $wo->bank_id;
        
        $invoice->payment_type = ($bank_id ==1?1: 4);
        if ($invoice->amount >= 20000000)
             $invoice->payment_type = 4;
        $invoice->nextaction =   $actionType ;
        $invoice->save();

        //cn moi
        $newData = $invoice->toArray();
        $newDetailIds = $invoice->details()->pluck('product_id')->toArray();

        $invoice->save();
        VatInvoiceLog::create([
            'invoice_id' => $invoice->id,
            'user_id'    => auth()->id(),
            'action'     => $actionType,
            'reason'     => 'Cập nhật thông tin từ phiếu xuất kho',
            'old_data'   => json_encode($oldData),
            'new_data'   => json_encode($newData),
        ]);
        \DB::commit();
         // === Lưu log thay đổi ===
        return response()->json([
            'msg'    => $result['msg'],
            'status' => $result['status']
        ]);

    }
    public function makeinvoice($id,WarehouseOutService $service)
    {
         $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
        $invoice_id = $id;
        $invoice =VatInvoiceOut::findOrFail($invoice_id);

        // $invoice = VatInvoiceOut::with('warehouseout.details.product')->findOrFail($vatInvoiceId);
        $service = new InvoiceService();
        $wo = Warehouseout::find($invoice->wo_id);
        $payload = [
            'init_invoice' => $invoice->symbol,
           
            'serial' => $invoice->serial,
            'date_export' => $invoice->date_export->format('Y-m-d'),
            'order_code' => $invoice->order_code,
            'currency' => $invoice->currency,
            'discount' => $invoice->discount,
           
            'vat_rate' => $invoice->vat_rate,
            'vat_amount' => $invoice->vat_amount,
            'total' => $invoice->total,
            'discount_amount' => $invoice->discount,
            'amount' => $invoice->amount,
            'amount_in_words' => $invoice->amount_in_words,
            'payment_type' => $invoice->payment_type,
            'cus_buyer' => $invoice->cus_buyer,
            'cus_name' => $invoice->cus_name,
            'cus_taxCode'=>$invoice->cus_tax_code,
            'cus_address' => $invoice->cus_address,
            'cus_phone' => $invoice->cus_phone,
            'detail' => ($wo->details())->map(function ($item, $i) {
                return [
                    'num' => $i + 1,
                    'name' => $item->title,
                    'code' => $item->code,
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'total' => $item->quantity * $item->price,
                    'feature' => $item->type=='normal' ? 1 : 0,
                ];
            })->toArray(),
            'autoSign' => 0,
            'returnXml' => 1,
        ];
       
        //tinh toan action type
        $oldData = $invoice->only([
            'cus_name', 'cus_buyer', 'cus_address', 'cus_phone',
            'discount', 'vat_rate', 'vat_amount', 'total', 'amount',
        ]);

        $newData = collect($payload)->only(array_keys($oldData));
        $hasCustomerChanged = $oldData != $newData->toArray();

        // So sánh chi tiết
        $oldDetails = $invoice->details()->map(function ($item) {
            return [
                'name'     => $item->title,
                'code'     => $item->code,
                'unit'     => $item->unit,
                'quantity' => $item->quantity,
                'price'    => $item->price,
                'total'    => $item->quantity * $item->price,
                'feature'  => $item->type == 'normal' ? 1 : 0,
            ];
        })->values()->toArray();

        $newDetails = $payload['detail'];
        // So sánh mảng detail (chỉ cần thay đổi 1 dòng cũng khác)
        $filteredNewDetails = array_map(function ($item) {
            unset($item['num']);
            return $item;
        }, $newDetails);

        $hasProductChanged = $oldDetails != $filteredNewDetails;
        
        if ($hasProductChanged) {
            $payload['action'] = 'replace';
            $invoice->nextaction = 'replace';
        } 
        elseif ($hasCustomerChanged) {
            $payload['action'] = 'adjust';
            $invoice->nextaction = 'adjust';
            $payload['invoice_type'] = 4; 
        } else {
            if($newData['amount'] != $oldData['amount'])
            {
                    $payload['action'] = 'adjust';
                    $invoice->nextaction = 'adjust';
                    if($newData['amount'] > $oldData['amount'])
                    {
                        $payload['invoice_type'] = 2; // Điều chỉnh tăng
                    }
                    else
                    {
                         $payload['invoice_type'] = 3; // Điều chỉnh tăng
                    }
            }
            $payload['action'] = '';
            $invoice->nextaction = '';
        }
        // dd(  $oldDetails , $newDetails , $hasProductChanged,$hasCustomerChanged,$newData['amount'] , $oldData['amount'], $payload['action']);
        if($payload['action'] != '')
        {
             if($invoice->id_signed == false)
            {
                $payload['action'] = 'update';
            }
        }
        $invoice->save();
        // dd(  $newDetails, $oldDetails,  $payload['action']);
        if($invoice->id_attr == null)
        {
             $payload['action'] = 'create';
        }
        else
        {

            $payload['id_attr'] = $invoice->id_attr;
            $payload['reference_id'] = $invoice->id_attr;
            
        }
        // dd(  $newDetails, $oldDetails,  $payload['action']);
       
            // dd($payload );
        if( $payload['action']!= '')
        {
              dd( $payload['action']);
            $response = $service->createInvoice($payload);
            dd( $response);
            if ($response['status'] != 200)
            {
                Log::error('PA Invoice Error', ['response' => $response]);
                throw new \Exception('Gửi hóa đơn tới hệ thống PA thất bại: ' . ($response['msg'] ?? 'Lỗi không xác định'));
            }
            else
            {
                $invoice->update([
                    'id_attr' => $response['id_attr'] ?? null,
                    'xml' => $response['xml'] ?? null,
                    // 'inv_serial' => $response['data']['inv_serial'] ?? null,
                    'lookup_code' => $response['lookup_code'] ?? null,
                    // 'view_url' => $response['data']['url_view'] ?? null,
                    'raw_response' => json_encode($response),
                    'is_signed' => $response['is_signed'] ?? false,
                    'nextaction' => '',
                ]);

            }
        }
            // echo $invoice->lookup_code;
        $lookup =  $service->lookupInvoice($invoice->lookup_code);
        
        if ( $lookup != '') {
            $invoice->pdf_url =  $lookup;
            $invoice->save();
        }
        
        
            
        //nếu đã ký thì hiện kí
        if($invoice->is_signed != true)
        {
            return back()->with('success','Đã tạo, cập nhật hoá đơn nhưng chưa ký');
        }
        else
        {
            return back()->with('success','Đã tạo, cập nhật hoá đơn và đã ký');
        }
    }
    
    public function updateuser(Request $request)
    {
        $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
        $customer_id = $request->customer_id;
        
        $invoice_id = $request->invoice_id;
        $invoice =VatInvoiceOut::findOrFail($invoice_id);
        if ($invoice->status == 0)
            return back()->with('error','Hóa đơn đã xóa');
        

        $user = User::find($customer_id);
        if($user)
        {
            $this->validate($request,[
                'full_name'=>'string|required',
                'description'=>'string|nullable',
                'address'=>'string|required',
                'status'=>'nullable|in:active,inactive',
            ]);
    
            $data = $request->all();
            
            $status = $user->fill($data)->save();
            
            if($status){
                $invoice =  VatInvoiceOut::find($invoice_id);
                $oldData = $invoice->toArray();
                $oldDetailIds = $invoice->details()->pluck('product_id')->toArray(); // giả sử mỗi sp có mã `code`
                $invoice->cus_name = $user->taxname;
                $invoice->cus_buyer = $user->full_name;
                $invoice->cus_address =  $user->taxaddress??  $user->address ;
                $invoice->cus_phone = $user->phone;
                $invoice->cus_tax_code = $user->taxcode;
                $invoice->nextaction = "replace";
                $invoice->save();
                 //cn moi
                $newData = $invoice->toArray();
                $newDetailIds = $invoice->details()->pluck('product_id')->toArray();

                $actionType= "replace";
                $invoice->save();
                VatInvoiceLog::create([
                    'invoice_id' => $invoice->id,
                    'user_id'    => auth()->id(),
                    'action'     => $actionType,
                    'reason'     => 'Cập nhật thông tin từ phiếu xuất kho',
                    'old_data'   => json_encode($oldData),
                    'new_data'   => json_encode($newData),
                ]);
                
                return redirect()->route('invoiceout.show',$invoice->id)->with('success','Cập nhật thành công');
            }
            else
            {
                return back()->with('error','Something went wrong!');
            }    
        }
    }
    public function create()
    {
        return view('backend.invoices.create');
    }

    public function store(StoreInvoiceRequest $request)
    {
         $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
        $invoice = $this->invoiceService->storeFromWarehouseOut($request->warehouseOutId);
        return redirect()->route('backend.invoices.show', $invoice->id)->with('success', 'Tạo hoá đơn thành công');
    }

    public function edit($id)
    {
         $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
        $invoice = VatInvoiceOut::findOrFail($id);
        return view('backend.invoices.edit', compact('invoice'));
    }

    public function update(Request $request, $id)
    {
         $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
        $invoice = $this->invoiceService->updateInvoice($id, $request->all());
        return redirect()->route('backend.invoices.show', $id)->with('success', 'Cập nhật hoá đơn thành công');
    }

    public function destroy(Request $request,$id)
    {
         $func = "in_list";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        } 
        $invoice = VatInvoiceOut::findOrFail($id);
        $delete_reason = $request->delete_reason;
         
        // if($invoice->is_signed)
        {
            $dateCancel = now()->toDateString();
            $response =  $this->invService->cancelInvoice($invoice->id_attr,  $delete_reason,  $dateCancel );
             echo 'cancel';
        }
        // else
        // {
        //     $response =  $this->invService->deleteInvoice($invoice->id_attr);
        //     echo 'delete';
        // }    
        // dd($response);
        if ($response && $response['status'] == 200)
        {
            $invoice->status = 0;
            $invoice->save();
            return redirect()->route('invoiceout.index')->with('success', 'Đã xoá hoá đơn');
        }
        else
        {
            if($response)
                return redirect()->route('invoiceout.index')->with('error', 'Lỗi xãy ra hóa đơn:'.$response['message']);
            else
                return redirect()->route('invoiceout.index')->with('error', 'Lỗi xãy ra hóa đơn: không xác định');
        }
    }

    public function sendToPA($id)
    {
        $result = $this->invoiceService->sendToPA($id);
        return redirect()->back()->with('success', 'Đã gửi hoá đơn đến PA');
    }
}
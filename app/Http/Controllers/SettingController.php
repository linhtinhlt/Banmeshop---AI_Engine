<?php

namespace App\Http\Controllers;
use App\Http\Controllers\HttpClient;
use Illuminate\Http\Request;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Client;
use Spatie\Sitemap\SitemapGenerator;
use Spatie\Sitemap\Tags\Url;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Faker\Factory as Faker;
use App\Models\User;
class SettingController extends Controller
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
    public function updateVersion12()
    {
        $c = 0;
        $wo_details = \App\Models\WarehouseoutDetail::where('doc_type', 'wo')
                ->where('is_deleted', 0)->get();
        echo '<br/> wo_details'. count($wo_details);;
        foreach ($wo_details as $wo_detail)
        {
             echo '<br/> wo_detail_id'.$wo_detail->id.' Detailout in_ids '.$wo_detail->in_ids;
            $raw = $wo_detail->in_ids;

            // Bỏ qua nếu rỗng hoặc rõ ràng không phải JSON
            if ($raw == null || $raw == '""' || trim($raw) == '') {
                continue;
            }

            $in_ids = json_decode($raw);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($in_ids)) {
                echo '<br/>❌ Lỗi JSON in_ids ở wo_detail_id: ' . $wo_detail->id;
                continue; // Nếu lỗi thì bỏ qua
            }
            $in_ids = json_decode($wo_detail->in_ids);
            foreach ($in_ids as $in_id)
            {
                if($in_id->qty > 0)
                {
                    echo '<br/>Detailout in_id '.$in_id->id;
                    $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                    if($detail_in == null)
                    {
                        echo "<br/>**** KHong tim thấy thứ ". $c;
                        $c += 1;
                        continue;
                    }
                    if ($detail_in->out_ids == null)
                    {
                        $out_ids = array();
                        $out_id = new \App\Models\Number();
                        $out_id->id = $wo_detail->id;
                        $out_id->qty =  $in_id->qty;
                        array_push($out_ids,$out_id);
                    }
                    else
                    {
                        $out_ids = json_decode($detail_in->out_ids);
                        $tim = 0;
                        foreach ($out_ids as $out_id)
                        {
                            if($out_id->id == $wo_detail->id)
                            {
                                $out_id->qty = $in_id->qty;
                                $tim = 1;
                            }
                        }
                        if ($tim == 0)
                        {
                            $out_id = new \App\Models\Number();
                            $out_id->id = $wo_detail->id;
                            $out_id->qty =  $in_id->qty;
                            array_push($out_ids,$out_id);
                        }
                    }
                    $detail_in->out_ids = json_encode($out_ids);
                    echo '<br/>Detail in out_id '.$detail_in->out_ids ;
                    $detail_in->save();
                }
            }
        }
          
        // \DB::beginTransaction();
        // $detail = \App\Models\SettingDetail::find(1);
        // if($detail->version == 1)
        // {

       
        //     //tao csdl moi tren nay

        //     //sau khi tao csdl thi cap nhat du lieu
        //     $data['detail_ins']=\DB::select(  ' select a.* , b.* from (select * from  warehouse_in_details  ) as a  left join (select id, code, supplier_id as user_id,wh_id from warehouse_ins  ) as b'
        //     .' on a.doc_id = b.id ');

        //     $data['detail_outs']=\DB::select(  ' select a.*, b.*  from (select id,wo_id as doc_id,product_id,price,quantity,created_at, prebalance,doc_type from  warehouseout_details  ) as a  left join (select id, code, customer_id as user_id,wh_id from warehouseouts   ) as b'
        //     .' on a.doc_id = b.id ');

        //     foreach($data['detail_outs'] as $detail_out)
        //     {
        //         $detail_out->quantity *= -1;
        //     }

        //     $data['detail_ins'] = array_merge($data['detail_ins'], $data['detail_outs']);
        //     usort( $data['detail_ins'], [$this, 'compareColumntang']);
        //     // dd( $data['detail_ins']);
        //     foreach($data['detail_ins'] as $detail)
        //     {
        //         $invdetail = [];
        //         if($detail->quantity < 0)
        //         {
        //             $invdetail['operation'] = -1;
        //             $invdetail['quantity'] =$detail->quantity * (-1);
        //         }
        //         else
        //         {
        //             $invdetail['operation'] = 1;
        //             $invdetail['quantity'] =$detail->quantity;
        //         }
        //         $invdetail['product_id'] = $detail->product_id;
        //         $invdetail['price'] = $detail->price;
        //         $invdetail['doc_id'] = $detail->doc_id;
        //         $invdetail['doc_type'] = $detail->doc_type;
        //         $invdetail['prebalance'] = $detail->prebalance;
        //         $invdetail['created_at'] = $detail->created_at;
        //         $invdetail['updated_at'] = $detail->created_at;
        //         $invdetail['wh_id'] = $detail->wh_id;
        //         if (! $invdetail['wh_id'])
        //             $invdetail['wh_id'] = 1;
        //         \App\Models\InventoryDetail::create($invdetail);

        //     }
        //     \DB::commit();
        // }
        // return redirect()->back()->with('success','cập nhật thành công!');

    }
    public function compareColumn($a, $b) {
        return $b->created_at <=> $a->created_at;
    }
    public function compareColumntang($a, $b) {
        return $a->created_at <=> $b->created_at;
    }
    public function testApi()
    {
       
        $user = \Auth::user(); // Hoặc lấy user theo ID
        
        // Tạo token
        $token = $user->createToken('PermanentToken')->accessToken;
        // Generate a new RSA key pair
        // $res = openssl_pkey_new(array(
        //     'private_key_bits' => 2048,  // Key size in bits
        //     'private_key_type' => OPENSSL_KEYTYPE_RSA, // Algorithm to use
        // ));

        // // Extract the private key
        // openssl_pkey_export($res, $privateKey);

        // // Extract the public key
        // $publicKey = openssl_pkey_get_details($res)['key'];
        echo $token;
        // $detail = \App\Models\SettingDetail::find(1);
        // $detail->private_key = $token;
        // $detail->public_key = '';
        // $detail->save();
        // return back()->with('success','Tạo key thành công!');
    
    
    }
    public function view_brand()
    {
       
        $tokenResponse = Http::post('https://itcctv.vn/api/v1/login', [
            'email' => env('USER_DATA') ,
            'password' =>env('PASS_DATA'),
        ]);
        
        if (!$tokenResponse->successful()) {
            return response()->json(['error' => 'Failed to get token'], 500);
        }
        else
        {
        //    echo $tokenResponse->json()['access_token'];
        //    return;
        }
    
        $accessToken = $tokenResponse->json()['token']['token'];
        // echo $accessToken;
        // return;
         
        $response = Http::withToken($accessToken)
                    ->post('https://itcctv.vn/api/v1/get_brand', [
                        // Add other POST data as needed
                    ]);
        
        // Check response status and handle errors
        if ($response->failed()) {
            Log::error('Request failed:', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            echo $response->status();
            echo $response->body();
            // Handle error accordingly
        }
        $responseData = "";
        if ($response->successful()) {
            // Request was successful, handle response
            $responseData = $response->json();
            // echo 'thành cong <br/>';
            // return $response->json();
        }
        if ($responseData != "")
        {
            $brands = $responseData['brands'];
            $i = 0;
            $data['brands'] = json_decode($brands);
        }

        $data['active_menu']="setting_list";
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
        <li class="breadcrumb-item active" aria-current="page"> Danh sách brand </li>';
        return view('backend.setting.dsbrand',$data);
        
    }
    public function nhap_san_pham_brand(Request $request)
    {
        $brand_id = $request->brand_id;
        $brand_name = $request->brand_name;
        $brand_photo = $request->brand_photo;
        $tokenResponse = Http::post('https://itcctv.vn/api/v1/login', [
            'email' => env('USER_DATA') ,
            'password' =>env('PASS_DATA'),
        ]);
        
        if (!$tokenResponse->successful()) {
            return response()->json(['error' => 'Failed to get token'], 500);
        }
        else
        {
        //    echo $tokenResponse->json()['access_token'];
        //    return;
        }
    
        $accessToken = $tokenResponse->json()['token']['token'];
        // echo $accessToken;
        // return;
         
        $response = Http::withToken($accessToken)
                    ->post('https://itcctv.vn/api/v1/get_product_brand', [
                        'brand_id' => $brand_id,
                        // Add other POST data as needed
                    ]);
        
        // Check response status and handle errors
        if ($response->failed()) {
            Log::error('Request failed:', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            echo $response->status();
            echo $response->body();
            // Handle error accordingly
        }
        $responseData = "";
        if ($response->successful()) {
            // Request was successful, handle response
            $responseData = $response->json();
            // echo 'thành cong <br/>';
            // return $response->json();
        }
        if ($responseData != "")
        {
            $brand = \App\Models\Brand::where('title',$brand_name)->first();
            if(!$brand)
            {
                $datac['title'] = $brand_name;
                $datac['photo'] = $brand_photo;
                $slug = Str::slug($request->input('title'));
                $slug_count = \App\Models\Brand::where('slug',$slug)->count();
                if($slug_count > 0)
                {
                    $slug .= time().'-'.$slug;
                }
                $datac['slug'] = $slug;
                $datac['status'] = 'active';
                $brand = \App\Models\Brand::create($datac);
            }
            $products = $responseData['products'];
            $i = 0;
            $products = json_decode($products);
        //    dd( $products);
            // return;
            foreach ($products as $product)
            {
                $data['id'] =   0;
                $data['code'] = $product->code   ;
                $data['barcode'] = $product->barcode  ;
                $data['title'] = $product->title   ;
                $data['slug'] = $product->slug   ;
                $data['summary'] = $product->summary  ;
                $data['description'] = $product->description  ;
                $data['stock'] = 0   ;
                $data['sold'] = 0 ;
                $data['price_in'] = $product->price_in  ;
                $data['price_avg'] = $product->price_avg   ;
                $data['price_out'] = $product->price_out  ;
                $data['price'] = $product->price   ;
                $data['hit'] = $product->hit   ;
                $data['brand_id'] = $brand->id  ;
                $data['cat_id'] = $product->cat_id   ;
                $data['parent_cat_id'] = $product->parent_cat_id  ;
                $data['photo'] = $product->photo  ;
                $data['size'] = $product->size   ;
                $data['weight'] = $product->weight   ;
                $data['expired'] = $product->expired  ;
                $data['is_sold'] = $product->is_sold  ;
                $data['type'] = $product->type   ;
                $data['feature'] = 0  ;
                $data['status'] = $product->status   ;

                $pro = \App\Models\Product::where('title',$data['title'])
                        ->orWhere('slug',$data['slug'])->first();
                if(!$pro)
                {
                    \App\Models\Product::create($data);
                    $i ++;
                    echo '<br/>THêm '.$data['title'];
                }
                else
                {
                    $pro->photo = $data['photo'];
                    $pro->save();
                    echo '<br/>Đã có '.$data['title'];
                }
            }
            
        }
        return redirect()->route('setting.update_data')->with('success',"Thêm " .$i." sản phẩm!");
     //   return response()->json(['error' => 'Failed to fetch data'], 500);
    }
    public function kiemtracongno()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $users = \App\Models\User::get();
        foreach($users as $user)
        {
            $sups= \App\Models\SupTransaction::where('supplier_id',$user->id)
            ->where('is_delete',0)->orderBy('id','desc')->get();
            $tongthu = 0;
            $tongchi = 0;
            $tong = 0;
            foreach ($sups as $sup )
            {
                if($sup->operation == -1)
                    $tongthu += $sup->amount;
                else
                    $tongchi += $sup->amount;

                $tong += $sup->operation*$sup->amount;
            }   
            $user->tong = $tong;                  
                                   
        }
        $data['users'] = $users;
        $data['active_menu']="setting_list";
        $data['breadcrumb'] = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
         
        ';
        return view('backend.reports.kiemtracongno',$data);
    }
    public function updateSitemap()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        // set_time_limit(20000);
        $sitemap = \Spatie\Sitemap\Sitemap::create();
        $i = 0;
        // Static pages
        $sitemap->add('/');
      
        $sitemap->add(route('front.product.hot'));
        $sitemap->add(route('front.categories.view'));
        
        $i = 7;
        // Dynamic pages
        $products = \App\Models\Product::where('status','active')->get();
        $tags = \App\Models\Tag::all();
        $blogs = \App\Models\Blog::where('status','active')->get();
        $cats = \App\Models\Category::where('status','active')->get();
        foreach ($cats as $cat) {
            $sitemap->add(route('front.product.cat',$cat->slug));
            $i ++;
        }
        foreach ($products as $product) {
            $sitemap->add(route('front.product.view',$product->slug));
            $i ++;
        }
        
        foreach ($tags as $tag) {
            $sitemap->add(route('front.tag.view',$tag->slug));
            $i ++;
        }
        
        foreach ($blogs as $blog) {
            $sitemap->add(route('front.page.view',$blog->slug));
            $i ++;
        }
        
      
        $sitemapPath = $_SERVER['DOCUMENT_ROOT'] . '/sitemap.xml';
        $sitemap->writeToFile($sitemapPath);
        return back()->with('success','Đã cập '.$i.' sitemap' );

    }
    public function capnhatanh()
    {
         
    }
    public function capnhatis_delete_suptrans()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $sups = \App\Models\SupTransaction::where('doc_type','wor')->orWhere('doc_type','wir')
            ->orWhere('doc_type','fo')->get();
        foreach($sups as $sup)
        {
            $sup->is_delete= 1;
            $sup->save();
        }

        $fos = \App\Models\SupTransaction::where('doc_type','fo')->get();
        foreach($fos as $fo)
        {
            $fis = \App\Models\SupTransaction::where('doc_type','fi')->where('doc_id',$fo->doc_id)->get();
            if(count($fis) > 1)
            {
                echo '<br/> nhieu hơn 1 fi cho doc_id '.$fo->id;
            }
            else
            {
                foreach($fis as $fi)
                {
                    
                    $fi->is_delete = 1;
                    $fi->save();
                    $fo->is_delete = 1;
                    $fo->save();
                    echo '<br/>cn $fi '.$fi->id;
                }
               
            }
        }

        $wis =  \App\Models\WarehouseIn::where('status','active')->get();
        foreach($wis as $wi)
        {
            $tranwis = \App\Models\SupTransaction::where('doc_type','wi')->where('doc_id',$wi->id)->orderBy('id','desc')->get();
            $i = 0;
            foreach($tranwis as $tranwi)
            {
                if($i > 0)
                {
                    $tranwi->is_delete = 1;
                    $tranwi->save();
                    echo '<br/>cn is delete $tranwi '.$tranwi->id;
                }
                $i ++;
                
            }
        }

        $wis =  \App\Models\WarehouseIn::where('status','<>','active')->get();
        foreach($wis as $wi)
        {
            $tranwis = \App\Models\SupTransaction::where('doc_type','wi')->where('doc_id',$wi->id)->orderBy('id','desc')->get();
            foreach($tranwis as $tranwi)
            {
                
                $tranwi->is_delete = 1;
                $tranwi->save();
                echo '<br/>cn is delete $tranwi '.$tranwi->id;
            }
        }

        $wos =  \App\Models\Warehouseout::where('status', 'active')->get();
        foreach($wos as $wo)
        {
            $tranwos = \App\Models\SupTransaction::where('doc_type','wo')->where('doc_id',$wo->id)->orderBy('id','desc')->get();
            $i = 0;
            foreach($tranwos as $tranwo)
            {
                if($i > 0)
                {
                    $tranwo->is_delete = 1;
                    $tranwo->save();
                    echo '<br/>cn is delete $tranwo '.$tranwo->doc_id;
                }
                $i ++;
            }
        }

        $wos =  \App\Models\Warehouseout::where('status','<>','active')->get();
        foreach($wos as $wo)
        {
            $tranwos = \App\Models\SupTransaction::where('doc_type','wo')->where('doc_id',$wo->id)->orderBy('id','desc')->get();
           
            foreach($tranwos as $tranwo)
            {
                $tranwo->is_delete = 1;
                $tranwo->save();
                echo '<br/>cn is delete $tranwo '.$tranwo->id;
            }
        }

    }
    public function capnhat_nguoidung()
    {
        $faker = Faker::create();

        $users = \App\Models\User::get(); // chọn 10 user đầu tiên

        foreach ($users as $user) {
            $user->full_name = $faker->name;
            $user->phone = $faker->phoneNumber;
            $user->save();
        }

        return response()->json(['message' => 'Updated 10 users successfully']);
    }
    public function updateRandomUserInfo($userId)
    {
        $faker = Faker::create();

        // Lấy user theo ID
        $user = \App\Models\User::find($userId);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Tạo tên và số điện thoại ngẫu nhiên
        $user->full_name = $faker->name;
        $user->phone = $faker->phoneNumber;

        // Lưu lại
        $user->save();

        return response()->json([
            'message' => 'User updated successfully',
            'data' => $user->only(['full_name', 'phone']),
        ]);
    }
    public function capnhat_phieutra_hang_theo_dlmoi()
    {
        $wos = \App\Models\Warehouseout::where('status','returned')->get();
        foreach ($wos as $wo)
        {
            echo 'cn wo'.$wo->id.'<br/>';
            $sup_trans = \App\Models\SupTransaction::where('doc_type','wr')->where('doc_id',$wo->id)->where('is_delete',0)->first();
            if($sup_trans)
            {
               
                $wo_details = \App\Models\WarehouseInDetail::where('doc_id', $sup_trans->doc_id)
                ->where('doc_type', 'wr')
                ->get();
            
                foreach ($wo_details as $wo_detail) {
                    $data = [
                        'wo_id' => $wo_detail->doc_id,
                        'doc_type' => 'wor',
                        'wh_id' => $wo_detail->wh_id,
                        'product_id' => $wo_detail->product_id,
                        'quantity' => $wo_detail->quantity,
                        'price' => $wo_detail->price,
                    ];
                
                    $exists = \App\Models\WarehouseoutDetail::where('wo_id', $data['wo_id'])
                        ->where('doc_type', $data['doc_type'])
                        ->where('wh_id', $data['wh_id'])
                        ->where('product_id', $data['product_id'])
                        ->where('quantity', $data['quantity'])
                        ->where('price', $data['price'])
                        ->exists(); // 🔥
                
                    if (!$exists) {
                        \App\Models\WarehouseoutDetail::create($data);
                    }
                }
                $sup_trans->doc_type="wor";
                $sup_trans->save();
            }
        }

        //chưa thấy wi returned cũ, nên không làm
        // $wis = \App\Models\WarehouseIn::where('status','returned')->get();
        // foreach ($wis as $wi)
        // {
        //     echo 'cn wo'.$wi->id.'<br/>';
        //     $sup_trans = \App\Models\SupTransaction::where('doc_type','wr')->where('doc_id',$wi->id)->where('is_delete',0)->first();
           
        //    if( $sup_trans ) echo 'sup_trans woi'.$sup_trans->id.'<br/>';
        //     // if($sup_trans)
        //     // {
               
        //     //     $wo_details = \App\Models\WarehouseInDetail::where('doc_id', $sup_trans->doc_id)
        //     //     ->where('doc_type', 'wr')
        //     //     ->get();
            
        //     //     foreach ($wo_details as $wo_detail) {
        //     //         $data = [
        //     //             'wo_id' => $wo_detail->doc_id,
        //     //             'doc_type' => 'wor',
        //     //             'wh_id' => $wo_detail->wh_id,
        //     //             'product_id' => $wo_detail->product_id,
        //     //             'quantity' => $wo_detail->quantity,
        //     //             'price' => $wo_detail->price,
        //     //         ];
                
        //     //         $exists = \App\Models\WarehouseoutDetail::where('wo_id', $data['wo_id'])
        //     //             ->where('doc_type', $data['doc_type'])
        //     //             ->where('wh_id', $data['wh_id'])
        //     //             ->where('product_id', $data['product_id'])
        //     //             ->where('quantity', $data['quantity'])
        //     //             ->where('price', $data['price'])
        //     //             ->exists(); // 🔥
                
        //     //         if (!$exists) {
        //     //             \App\Models\WarehouseoutDetail::create($data);
        //     //         }
        //     //     }
        //     //     $sup_trans->doc_type="wor";
        //     //     $sup_trans->save();
        //     // }
        // }
        

    }
    public function capnhat_loinhuan_wo()
    {
        $wis = \App\Models\WarehouseIn::where('status','<>','active')->get();
        foreach($wis as $wi)
        {
            $details = \App\Models\WarehouseInDetail::where('doc_id',$wi->id)->where('doc_type','wi')->get();
            foreach($details as $detail)
            {
                echo '<br/>wi_id: '.$wi->id;
                $detail->doc_id = 0;
                $detail->save();
            }
        }

        $wos = \App\Models\Warehouseout::where('status','<>','active')->get();
        foreach($wos as $wo)
        {
            $details = \App\Models\WarehouseoutDetail::where('wo_id',$wo->id)->where('doc_type','wo')->get();
            foreach($details as $detail)
            {
                echo '<br/>wo_id: '.$wo->id;
                $detail->wo_id = 0;
                $detail->save();
            }
        }
        \DB::select("update warehouse_in_details set benefit = 0");
        $details = \App\Models\WarehouseoutDetail::where('wo_id','<>',0)->where('doc_type','wo')->get();
        foreach($details as $detailpro)
        {
            $in_ids = array();
            if($detailpro->in_ids!= '')
                $in_ids = json_decode($detailpro->in_ids);
            
            $benefit = 0;
            if( $detailpro->in_ids != '""' && count($in_ids)> 0)
            {
                // dd($in_ids);
                foreach ($in_ids as $in_id)
                {
                    $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                    $benefit += ($detailpro->price - $detail_in->price)*$in_id->qty;
                    $detail_in->benefit += ($detailpro->price - $detail_in->price)*$in_id->qty;
                    $detail_in->save();
                } 
                if( $detailpro->benefit!= $benefit)
                {
                    echo '<br/> $detailpro->benefit '.$detailpro->benefit.' - benefit: '. $benefit;
                }
                $detailpro->benefit = $benefit;
                $detailpro->save();
            }
           
        }
    }
    public function updateInvPro()
    {
        // $this->capnhat_loinhuan_wo();
        $this->capnhat_phieutra_hang_theo_dlmoi();
    }
    public function viewUpdateData()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $active_menu='updatedata';
        $breadcrumb = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
         ';
        return view('backend.setting.updatedata',compact('breadcrumb', 'active_menu' ));
        
    }
    public function KiotIndex()
    { 
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $active_menu="kiot";
        $breadcrumb = '
        <li class="breadcrumb-item"><a href="#">/</a></li>
         ';
        return view('backend.kiot.index',compact('breadcrumb', 'active_menu' ));
    }
    public function KiotCategoryUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchCategoryUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' danh mục' );
      
    }
    public function updateBenefit()
    {
        $sql1 = "select * from warehouseout_details  ";
        $detail_outs = \App\Models\WarehouseoutDetail::get();
        $i = 0;
        foreach ($detail_outs as $detailout)
        {
            $in_ids = json_decode($detailout->in_ids );
            $tong = 0;
            if($in_ids)
            {
                foreach ($in_ids as $in_id)
                {
                    $detail_in = \App\Models\WarehouseInDetail::find($in_id->id);
                    if($detail_in)
                    {
                        $tong +=($detailout->price - $detail_in->price)  * $detailout->quantity ;
                    }
                } 
                $detailout->benefit  = $tong;
                $detailout->save();
                $i += 1;
            }
            else
            {
                $tong =$detailout->price * $detailout->quantity; 
                $detailout->benefit  = $tong;
                $detailout->save();
                $i += 1;
            }
            
        }
        return back()->with('success','Đã cập nhật ' .$i. ' chi tiết xuất' );
    }
    public function KiotProductUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchProductUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' sản phẩm' );
      
    }
    public function KiotCustomerUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchCustomerUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' khách hàng' );
      
    }

    public function KiotBranchUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchBranchUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' kho' );
      
    }
    public function KiotuserUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchUserUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' ngươi dùng' );
      
    }
    public function KiotBankUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchBankUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' tài khoản ngân hàng' );
      
    }
    public function KiotCustomerGroupUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchCustomerGroupUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' nhóm khách hàng' );
      
    }
    public function KiotWarehouseinupdateUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchWarehouseinUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' đơn nhập hàng' );
      
    }
    public function KiotWarehouseoutupdateUpdate()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchWarehouseoutUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' đơn bán hàng' );
      
    }
    public function KiotFlowUpdate ()
    {
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        $kiotController = new KiotController();
        $total = $kiotController->KiotBatchFlowUpdate();
        return back()->with('success','Đã cập nhật ' .$total. ' nhóm khách hàng' );
      
    }
    
    
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }

        $setting = \App\Models\SettingDetail::find(1);
        if($setting!= null)
        {
            $active_menu="setting_list";
            $breadcrumb = '
            <li class="breadcrumb-item"><a href="#">/</a></li>
             ';
            return view('backend.setting.edit',compact('breadcrumb','setting','active_menu' ));
    
        }
       
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
        $func = "site_setting";
        if(!$this->check_function($func))
        {
            return redirect()->route('unauthorized');
        }
        // return $request->all();
        $this->validate($request,[
            'company_name'=>'string|required',
            'phone'=>'string|required',
            'address'=>'string|required',
             
        ]);
        $setting = \App\Models\SettingDetail::find(1);
        // return $request->all();
        $data = $request->all();
        if(!$data['logo'])
        {
            $data['logo'] = asset('backend/assets/dist/images/profile-6.jpg');
        }
        $status = $setting->fill($data)->save();
        if($status){
            return redirect()->route('setting.edit',1);
        }
        else
        {
            return back()->with('error','Something went wrong!');
        }    
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

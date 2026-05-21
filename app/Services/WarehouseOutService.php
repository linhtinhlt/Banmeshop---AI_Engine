<?php
namespace App\Services;
 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\{User, Inventory, Warehouseout, WarehouseoutDetail, InventoryDetail, Product, SupTransaction, BankTransaction, FreeTransaction, SettingDetail, WarehouseinDetailSeries,WarehouseoutDetailSeries, WarehouseInDetail, Log};
 
class WarehouseOutService
{
    public function create(Request $request)
    {
        $data = $request->importDoc;
        $customer = User::find($data['customer_id']);
        $deb_before = $customer->budget;

        $totalbankpaid = $data['paid_amount'];
        $totalbudgetpaid = 0;

        if ($customer->budget > 0 && $data['paid_amount'] < $data['final_amount']) {
            if ($customer->budget + $data['paid_amount'] >= $data['final_amount']) {
                $totalbudgetpaid = $data['final_amount'] - $data['paid_amount'];
                $data['paid_amount'] = $data['final_amount'];
            } else {
                $data['paid_amount'] += $customer->budget;
                $totalbudgetpaid = $customer->budget;
            }
        }

        $data['is_paid'] = ($data['paid_amount'] == $data['final_amount']) ? 1 : 0;
        $user = auth()->user();
        $data['vendor_id'] = $user->id;
        $data['discount_amount'] = $data['discount_amount'] ?? 0;
        $data['shipcost'] = $data['shipcost'] ?? 0;
        if(!$data['vat_rate'])
             $data['vat_rate'] = 0;
        $details = $request->products;

        foreach ($details as $detail) {
            $pro_inventory = Inventory::where('product_id', $detail['id'])->where('wh_id', $data['wh_id'])->first();
            if (!$pro_inventory || $pro_inventory->quantity < $detail['quantity']) {
                return ['msg' => 'Số lượng trong kho không đủ', 'status' => false];
            }

            $series = explode(",", $detail['seri']);
            $count_n = ($detail['seri'] != '') ? count($series) : 0;

            $counts_n = DB::table('warehousein_detail_series')
                ->where('product_id', $detail['id'])
                ->where('is_sold', 0)
                ->count();

            if ($count_n > $counts_n) {
                return ['msg' => 'Số lượng seri trong đơn lớn hơn trong kho!', 'status' => false];
            }
            if ($count_n > $detail['quantity']) {
                return ['msg' => 'số seri lớn hơn số trong kho', 'status' => false];
            }

            if ($count_n > 0) {
                foreach ($series as $seri) {
                    $seri = trim($seri);
                    if ($seri == '') continue;

                    $check = WarehouseinDetailSeries::where('seri', $seri)
                        ->where('product_id', $detail['id'])
                        ->where('is_sold', 0)
                        ->first();

                    if (!$check) {
                        return ['msg' => 'Số sp không seri lớn hơn số sp không seri trong kho', 'status' => false];
                    }
                }
            }

            $n_noseri = $pro_inventory->quantity - $counts_n;
            $sold_noseri = $detail['quantity'] - $count_n;

            if ($sold_noseri > $n_noseri) {
                return ['msg' => 'Seri không có trong kho', 'status' => false];
            }
        }

        DB::beginTransaction();

        try {
            $count_item = array_sum(array_column($details, 'quantity'));
            $cost_extra = $count_item ? ($data['discount_amount'])/ $count_item : 0;

            $data['cost_extra'] = $cost_extra;
            $data['bankpayment'] = $totalbankpaid;
            $data['debtbefore'] = $deb_before;
            $data['debtafter'] = $deb_before - $data['final_amount'];

            $wo = Warehouseout::c_create($data);

            foreach ($details as $detail) {
            
                $this->createProductOutDetail($wo, $data, $detail, $cost_extra, $data['vat_rate']);
            }

            $sps = SupTransaction::createSubTrans($wo->id, 'wo', -1, $data['final_amount'], $data['customer_id']);
            $wo->suptrans_id = $sps->id;

            if ($totalbankpaid > 0) {
                $bank_doc = BankTransaction::insertBankTrans($user->id, $data['bank_id'], 1, $wo->id, 'wo', $totalbankpaid);
                SupTransaction::createSubTrans($bank_doc->id, 'fi', 1, $totalbankpaid, $data['customer_id']);
                $wo->paidtrans_ids = json_encode([['id' => $bank_doc->id]]);
            }

            if ($data['shipcost'] > 0) {
                $fts = FreeTransaction::addFreeTrans($data['shipcost'], $data['bank_id'], -1, 'ship', $user->id);
                $wo->shiptrans_id = $fts->id;
                BankTransaction::insertBankTrans($user->id, $data['bank_id'], -1, $fts->id, 'fi', $data['shipcost']);
            }

            $detailSetting = SettingDetail::find(1);
            if ($detailSetting && $detailSetting->itcctv_email != '') {
                $uiid = md5($detailSetting->itcctv_email . '_' . $wo->id);
                $wo->uiid = implode('-', str_split($uiid, 4));
            }

            $wo->save();

            \App\Models\Log::insertLogNew('thêm đơn bán hàng', $wo->id, 'wo', $user->id);
            DB::commit();

           return [
                'status' => true,
                'msg' => 'Tạo phiếu xuất kho thành công',
                'data' => [
                    'warehouse_out_id' => $wo->id
                ]
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Lỗi tạo phiếu xuất kho: ' . $e->getMessage());
            return ['status' => false, 'msg' => 'Lỗi khi tạo phiếu xuất kho: ' . $e->getMessage()];
        }
    }

    protected function createProductOutDetail($wo, $data, $detail, $cost_extra)
    {
        $actual_price = $detail['price'];

        $product_detail = [
            'wo_id' => $wo->id,
            'wh_id' => $data['wh_id'],
            'product_id' => $detail['id'],
            'quantity' => $detail['quantity'],
            'price' => $actual_price, // GHI ĐÈ GIÁ KM VÀO ĐÂY ĐỂ TÍNH LỢI NHUẬN
            'sale_program_id' => $detail['sale_program_id'] ?? null,
            'operation' => -1,
            'doc_id' => $wo->id,
            'doc_type' => 'wo',
        ];

        // --- CÁC LOGIC TỒN KHO VÀ SERIES (GIỮ NGUYÊN) ---
        $inv = Inventory::where('product_id', $detail['id'])->where('wh_id', $data['wh_id'])->first();
        $product_detail['prebalance'] = $inv ? $inv->quantity : 0;

        $product = Product::find($detail['id']);
        if ($product && $product->expired) {
            $end_date = now()->addDays($product->expired * 30)->endOfDay();
            $product_detail['expired_at'] = $end_date;
        }

        $series = explode(",", $detail['seri']);
        $count_n = ($detail['seri'] != '') ? count($series) : 0;
        $sold_noseri = $detail['quantity'] - $count_n;

        // Cập nhật tồn kho cũng phải dùng actual_price để tính giá vốn chính xác
        Inventory::subProductInv($detail['id'], $data['wh_id'], $detail['quantity'], $actual_price, $cost_extra );
        $in_ids = Inventory::updateWarehouseLastIn($detail['id'], $data['wh_id'], $sold_noseri);

        foreach ($series as $seri) {
            $seri = trim($seri);
            if ($seri == '') continue;

            $wi_seri = WarehouseinDetailSeries::where('seri', $seri)->where('product_id', $detail['id'])->where('is_sold', 0)->first();
            if($wi_seri) {
                $wi_seri->is_sold = 1;
                $wi_seri->save();

                WarehouseoutDetailSeries::create([
                    'wo_id' => $wo->id,
                    'seri' => $seri,
                    'product_id' => $detail['id'],
                    'in_id' => $wi_seri->id,
                    'doc_type' => 'wo',
                ]);

                $detail_in = WarehouseInDetail::where('doc_id', $wi_seri->wi_id)
                    ->where('is_deleted', 0)
                    ->where('product_id', $wi_seri->product_id)
                    ->first();

                $in_id = Inventory::updateWarehouseInDetails($detail['id'], $data['wh_id'], $detail_in);
                $in_ids[] = $in_id;
            }
        }

        $product_detail['in_ids'] = json_encode($in_ids);

        // Gọi Model để lưu (Chỉ truyền 2 tham số như bản cũ của bạn)
        WarehouseoutDetail::c_create($product_detail, $cost_extra);
        
        InventoryDetail::create($product_detail);

        // Cập nhật bảng theo dõi chiến dịch
        $this->updateCampaignTracking($detail['id'], $detail['quantity'], $actual_price);
    }

    protected function updateCampaignTracking(
        $productId,
        $qty,
        $salePrice
    )
    {

        $tracking = DB::table(
            'sale_program_trackings as t'
        )

            ->join(
                'sale_programs as sp',
                't.sale_program_id',
                '=',
                'sp.id'
            )


            // đúng sản phẩm
            ->where(
                't.product_id',
                $productId
            )


            // campaign active
            ->where(
                'sp.status',
                'active'
            )


            // còn tồn
            ->where(
                't.stock_now',
                '>',
                0
            )


            // chưa hết giờ
            ->where(
                'sp.end_timestamp',
                '>',
                time()
            )


            ->select(
                't.*'
            )

            ->first();



        if(!$tracking){

            return;

        }



        $product = Product::find(
            $productId
        );


        $costPrice =
            $product->price_in ?? 0;



        // tồn mới
        $newStock = max(

            0,

            $tracking->stock_now - $qty

        );



        // hết hàng → stop campaign
        if($newStock <= 0){

            DB::table(
                'sale_programs'
            )

            ->where(
                'id',
                $tracking->sale_program_id
            )

            ->update([

                'status' =>
                    'completed'

            ]);

        }



        // update tracking
        DB::table(
            'sale_program_trackings'
        )

        ->where(
            'id',
            $tracking->id
        )

        ->update([

            'qty_sold' =>

                $tracking->qty_sold + $qty,


            'stock_now' =>

                $newStock,


            'revenue_sale' =>

                $tracking->revenue_sale +

                ($qty * $salePrice),


            'capital_recovered' =>

                $tracking->capital_recovered +

                ($qty * $costPrice),


            'updated_at' =>

                now()

        ]);

    }
    protected function rollbackCampaignTracking($productId,$qty,$salePrice)
    {
        $tracking = DB::table('sale_program_trackings as t')
            ->join('sale_programs as sp','t.sale_program_id','=','sp.id')
            ->where('t.product_id',$productId)
            ->where('sp.status','active')
            ->select('t.*')
            ->first();

        
        if(!$tracking){
            return;
        }

        $product = Product::find($productId);

        $costPrice = $product->price_in ?? 0;

        DB::table('sale_program_trackings')
            ->where('id',$tracking->id)
            ->update([

                'qty_sold'=>
                    max(
                        0,
                        $tracking->qty_sold - $qty
                    ),

                'stock_now'=>
                    $tracking->stock_now + $qty,

                'revenue_sale'=>
                    max(
                        0,
                        $tracking->revenue_sale -
                        ($qty * $salePrice)
                    ),

                'capital_recovered'=>
                    max(
                        0,
                        $tracking->capital_recovered -
                        ($qty * $costPrice)
                    ),

                'updated_at'=>now()
            ]);
    }

    public function update(Request $request, string $id): array
    {

        $data = $request->importDoc;
        $details = $request->products;

        $oldWO = WarehouseOut::find($id);
        if (!$oldWO || $data['id'] != $id || $oldWO->status === 'return') {
            return ['status' => false, 'msg' => 'Không tìm thấy phiếu xuất kho hợp lệ!'];
        }
       
        $user = auth()->user();
        $data['vendor_id'] = $user->id;
        $data['is_paid'] = ($data['paid_amount'] == $data['final_amount']) ? 1 : 0;
        $data['discount_amount'] = $data['discount_amount'] ?? 0;
        $data['shipcost'] = $data['shipcost'] ?? 0;
        if(!$data['vat_rate'])
                    $data['vat_rate'] = 0;
        try {
            \DB::beginTransaction();

            // Bước 1: Kiểm tra tồn kho, số lượng, series
            foreach ($details as $detail) {
                $oldDetail = WarehouseoutDetail::where('wo_id', $oldWO->id)
                    ->where('product_id', $detail['id'])->where('doc_type', 'wo')->where('is_deleted', 0)->first();

                $inv = Inventory::where('product_id', $detail['id'])->where('wh_id', $data['wh_id'])->first();

                if (!$inv || $inv->quantity + $oldDetail->quantity < $detail['quantity']) {
                    return ['status' => false, 'msg' => "Số lượng xuất nhiều hơn tồn kho cho sản phẩm ID {$detail['id']}"];
                }

                // Khôi phục lại series đã bán
                $woSeries = WarehouseoutDetailSeries::where('wo_id', $oldWO->id)->where('doc_type', 'wo')->get();
                foreach ($woSeries as $seri) {
                    DB::update("UPDATE warehousein_detail_series SET is_sold = 0 WHERE id = ? AND product_id = ?", [$seri->in_id, $seri->product_id]);
                }

                // Kiểm tra series hợp lệ
                $series = array_filter(explode(',', $detail['seri'] ?? ''));
                $seriAvailable = DB::table('warehousein_detail_series')->where('product_id', $detail['id'])->where('is_sold', 0)->count();

                if (count($series) > $seriAvailable || count($series) > $detail['quantity']) {
                    return ['status' => false, 'msg' => "Series sản phẩm {$detail['id']} không hợp lệ hoặc vượt số lượng"];
                }

                foreach ($series as $seri) {
                    $seri = trim($seri);
                    $exists = DB::table('warehousein_detail_series')
                        ->where('seri', $seri)
                        ->where('product_id', $detail['id'])
                        ->where('is_sold', 0)
                        ->exists();
                    if (!$exists) {
                        // Khôi phục lại trạng thái series nếu lỗi
                        foreach ($woSeries as $seriOld) {
                            DB::update("UPDATE warehousein_detail_series SET is_sold = 1 WHERE id = ? AND product_id = ?", [$seriOld->in_id, $seriOld->product_id]);
                        }
                        return ['status' => false, 'msg' => "Seri '{$seri}' không tồn tại hoặc đã bán"];
                    }
                }

                // Kiểm tra hàng không seri
                $seri_count = count($series);
                $noseri_stock = $inv->quantity - $seriAvailable + $oldDetail->quantity;
                $noseri_out = $detail['quantity'] - $seri_count;

                if ($noseri_out > $noseri_stock) {
                    return ['status' => false, 'msg' => "Sản phẩm ID {$detail['id']}: số lượng không seri vượt quá tồn kho"];
                }
            }

            // Bước 2: Kiểm tra giao dịch cũ đã thanh toán chưa
            $bank_docs = BankTransaction::where('doc_id', $oldWO->id)->where('doc_type', 'wo')->get();
            $total_paid = $bank_docs->sum('total');

            if ($total_paid != $oldWO->paid_amount) {
                return ['status' => false, 'msg' => 'Đã có giao dịch thanh toán, không thể cập nhật phiếu xuất kho'];
            }

            // Bước 3: Xoá dữ liệu cũ
            $dout = WarehouseOut::log_change($oldWO);
            $oldDetails = WarehouseoutDetail::where('wo_id', $oldWO->id)->where('doc_type', 'wo')->where('is_deleted', 0)->get();
            foreach ($oldDetails as $item) {

                $this->rollbackCampaignTracking(
                    $item->product_id,
                    $item->quantity,
                    $item->price
                );

                WarehouseoutDetail::deleteDetailProVersion(
                    $item,
                    $oldWO->cost_extra,
                    $oldWO->wh_id,
                    $dout->id
                );
            }
            SupTransaction::removeSubTrans($oldWO->suptrans_id, 'dout', $dout->id);

            if ($oldWO->paidtrans_ids) {
                foreach (json_decode($oldWO->paidtrans_ids) as $item) {
                    $bank = BankTransaction::find($item->id);
                    if ($bank) {
                        SupTransaction::removeSubTransByDoc('fi', $bank->id);
                        BankTransaction::removeBankTrans($bank);
                    }
                }
            }

            if ($oldWO->shiptrans_id) {
                $fts = FreeTransaction::find($oldWO->shiptrans_id);
                if ($fts) {
                    $bank = BankTransaction::where('doc_type', 'fi')->where('doc_id', $fts->id)->first();
                    if ($bank) BankTransaction::removeBankTrans($bank);
                    $fts->delete();
                }
            }

            // Khôi phục seri trong kho và xoá chi tiết seri cũ
            foreach ($woSeries as $seri) {
                DB::update("UPDATE warehousein_detail_series SET is_sold = 0 WHERE id = ? AND product_id = ?", [$seri->in_id, $seri->product_id]);
            }
            DB::table('warehouseout_detail_series')->where('doc_type', 'wo')->where('wo_id', $oldWO->id)->delete();

            // Bước 4: Cập nhật phiếu xuất với dữ liệu mới
            $customer = \App\Models\User::find($data['customer_id']);
            $deb_before = $customer->budget;
            $totalbankpaid = $data['paid_amount'];

            if ($customer->budget > 0 && $data['paid_amount'] < $data['final_amount']) {
                if ($customer->budget + $data['paid_amount'] >= $data['final_amount']) {
                    $data['paid_amount'] = $data['final_amount'];
                } else {
                    $data['paid_amount'] += $customer->budget;
                }
            }
            $data['is_paid'] = ($data['paid_amount'] == $data['final_amount']) ? 1 : 0;

            $count_item = array_sum(array_column($details, 'quantity'));
            $cost_extra = $count_item > 0 ? ($data['discount_amount'] / $count_item) : 0;
            $data['cost_extra'] = $cost_extra;

            $oldWO->s_update_final_amount($data['final_amount']);
            $oldWO->fill($data);
            $oldWO->version += 1;
            $oldWO->save();

            // Bước 5: Tạo lại chi tiết sản phẩm
            foreach ($details as $detail) {
                $this->createProductOutDetail($oldWO, $data, $detail, $cost_extra);
            }

            // Bước 6: Giao dịch công nợ, thanh toán, ship
            $oldWO->suptrans_id = SupTransaction::createSubTrans($oldWO->id, 'wo', -1, $data['final_amount'], $data['customer_id'])->id;

            if ($totalbankpaid > 0) {
                $bank = BankTransaction::insertBankTrans($user->id, $data['bank_id'], 1, $oldWO->id, 'wo', $totalbankpaid);
                SupTransaction::createSubTrans($bank->id, 'fi', 1, $totalbankpaid, $data['customer_id']);
                $oldWO->paidtrans_ids = json_encode([['id' => $bank->id]]);
            }

            if ($data['shipcost'] > 0) {
                $fts = FreeTransaction::addFreeTrans($data['shipcost'], $data['bank_id'], -1, 'ship', $user->id);
                BankTransaction::insertBankTrans($user->id, $data['bank_id'], -1, $fts->id, 'fi', $data['shipcost']);
                $oldWO->shiptrans_id = $fts->id;
            }

            $oldWO->bankpayment = $totalbankpaid;
            $oldWO->debtbefore = $deb_before;
            $oldWO->debtafter = $deb_before + $data['final_amount'];
            $oldWO->save();

            Log::insertLogNew('Cập nhật đơn hàng', $oldWO->id, 'wo', $user->id);

            \DB::commit();
            return ['status' => true, 'msg' => 'Cập nhật phiếu xuất kho thành công'];
        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Lỗi update phiếu xuất kho: ' . $e->getMessage());
            return ['status' => false, 'msg' => 'Lỗi: ' . $e->getMessage()];
        }
    }
    
    

    public function destroy(string $id): array
    {
        $wo = \App\Models\WarehouseOut::find($id);

        if (!$wo || $wo->status === 'return') {
            return ['status' => false, 'msg' => 'Không tìm thấy dữ liệu hoặc phiếu đã trả hàng'];
        }

        try {
            \DB::beginTransaction();

            $user = auth()->user();

            // Ghi log thay đổi
            $dout = \App\Models\WarehouseOut::log_change($wo);

            // Xóa chi tiết sản phẩm
            $details = WarehouseoutDetail::where(
                    'wo_id',
                    $wo->id
                )
                ->where('doc_type','wo')
                ->where('is_deleted',0)
                ->get();

            foreach ($details as $dtpro) {

                $this->rollbackCampaignTracking(
                    $dtpro->product_id,
                    $dtpro->quantity,
                    $dtpro->price
                );

                WarehouseoutDetail::deleteDetailProVersion(
                    $dtpro,
                    $wo->cost_extra,
                    $wo->wh_id,
                    $dout->id
                );
            }

            // Xoá giao dịch công nợ
            \App\Models\SupTransaction::removeSubTrans($wo->suptrans_id, 'dout', $dout->id);

            // Xoá giao dịch thanh toán
            $total_return = 0;
            if ($wo->paidtrans_ids) {
                foreach (json_decode($wo->paidtrans_ids) as $in_id) {
                    $bank_doc = \App\Models\BankTransaction::find($in_id->id);
                    if ($bank_doc) {
                        $total_return += $bank_doc->total;
                        $suptrans = \App\Models\SupTransaction::where('doc_id', $bank_doc->id)->where('doc_type', 'fi')->first();
                        if ($suptrans) {
                            \App\Models\SupTransaction::removeSubTrans($suptrans->id, 'fo', $bank_doc->id);
                        }
                        \App\Models\BankTransaction::removeBankTrans($bank_doc);
                    }
                }
            }

            // Xoá giao dịch ship
            if ($wo->shiptrans_id) {
                $fts = \App\Models\FreeTransaction::find($wo->shiptrans_id);
                if ($fts) {
                    $bank = \App\Models\BankTransaction::where('doc_type', 'fi')->where('doc_id', $fts->id)->first();
                    if ($bank) \App\Models\BankTransaction::removeBankTrans($bank);
                    $fts->delete();
                }
            }

            // Khôi phục series đã bán
            $wo_series = \App\Models\WarehouseoutDetailSeries::where('wo_id', $wo->id)->where('doc_type', 'wo')->get();
            foreach ($wo_series as $seri) {
                \DB::update("UPDATE warehousein_detail_series SET is_sold = 0 WHERE id = ? AND product_id = ?", [$seri->in_id, $seri->product_id]);
            }
            \DB::table('warehouseout_detail_series')->where('doc_type', 'wo')->where('wo_id', $wo->id)->delete();

            // Cập nhật trạng thái phiếu xuất
            $wo->status = 'deleted';
            $wo->version += 1;
            $wo->save();

            \App\Models\Log::insertLogNew('xóa đơn bán hàng', $wo->id, 'wo', $user->id);

            \DB::commit();
            return ['status' => true, 'msg' => 'Xóa thành công!'];
        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Lỗi xóa phiếu xuất kho: ' . $e->getMessage());
            return ['status' => false, 'msg' => 'Lỗi: ' . $e->getMessage()];
        }
    }
    public function return(Request $request): array
    {
        $data = $request->importDoc;
        $details = $request->products;

        $customer = \App\Models\User::find($data['customer_id']);
        $user = auth()->user();
        $data['vendor_id'] = $user->id;
        $data['discount_amount'] = $data['discount_amount'] ?? 0;
        $data['shipcost'] = $data['shipcost'] ?? 0;

        $deb_before = $customer->budget;
        $totalbankpaid = $data['paid_amount'];
        $totalbudgetpaid = 0;

        if ($customer->budget < 0 && $data['paid_amount'] < $data['final_amount']) {
            if ($data['paid_amount'] - $customer->budget >= $data['final_amount']) {
                $totalbudgetpaid = ($data['final_amount'] - $data['paid_amount']);
                $data['paid_amount'] = $data['final_amount'];
            } else {
                $data['paid_amount'] = $data['paid_amount'] - $customer->budget;
                $totalbudgetpaid = -$customer->budget;
            }
        }

        $data['is_paid'] = ($data['paid_amount'] == $data['final_amount']) ? 1 : 0;

        $bank = \App\Models\Bankaccount::find($data['bank_id']);
        if (!$bank || $bank->total < $totalbankpaid) {
            return ['status' => false, 'msg' => 'Số tiền trong tài khoản không đủ thực hiện!'];
        }
        if ($data['paid_amount'] < $data['shipcost']) {
            return ['status' => false, 'msg' => 'Số tiền trả nhỏ hơn tiền ship nhận hàng!'];
        }

        $oldwarehouseout = \App\Models\WarehouseOut::find($data['id']);
        if (!$oldwarehouseout) {
            return ['status' => false, 'msg' => 'Không tìm thấy phiếu xuất kho gốc'];
        }

        \DB::beginTransaction();

        // Kiểm tra số lượng và series
        $count_item = 0;
        foreach ($details as $detail) {
            $count_item += $detail['quantity'];

            $series = array_filter(explode(",", $detail['seri'] ?? ''));
            if (count($series) != 0 && count($series) != $detail['quantity']) {
                return ['status' => false, 'msg' => "Số series không khớp số lượng sản phẩm ID {$detail['id']}"];
            }

            $wo_detail = \App\Models\WarehouseoutDetail::where('wo_id', $oldwarehouseout->id)
                ->where('product_id', $detail['id'])->where('is_deleted', 0)->first();

            if (!$wo_detail || $detail['quantity'] > ($wo_detail->quantity - $wo_detail->qty_returned)) {
                return ['status' => false, 'msg' => "Số lượng trả lớn hơn số có thể trả cho sản phẩm ID {$detail['id']}"];
            }

            foreach ($series as $seri) {
                $seri = trim($seri);
                if ($seri === '') continue;

                $seri_exist = \App\Models\WarehouseoutDetailSeries::where('wo_id', $oldwarehouseout->id)
                    ->where('product_id', $detail['id'])
                    ->where('seri', $seri)
                    ->where('doc_type', 'wo')
                    ->first();

                if (!$seri_exist) {
                    return ['status' => false, 'msg' => "Seri {$seri} không tồn tại trong đơn xuất"];
                }
            }
        }

        $cost_extra = ($count_item > 0) ? ($data['shipcost'] - $data['discount_amount']) / $count_item : 0;
        $data['cost_extra'] = $cost_extra;
        $data['status'] = 'returned';
        $data['bankpayment'] = $totalbankpaid;
        $data['debtbefore'] = $deb_before;
        $data['debtafter'] = $deb_before + $data['final_amount'] - $totalbankpaid;

        // Gắn link giữa đơn trả và đơn gốc
        $in_ids = [['id' => $oldwarehouseout->id]];
        $data['returned_ids'] = json_encode($in_ids);

        $wi = \App\Models\WarehouseOut::c_create($data);

        // Cập nhật đơn gốc để biết đã có trả hàng
        $oldwarehouseout->returned_ids = json_encode([['id' => $wi->id]]);
        $oldwarehouseout->save();

        // Tạo chi tiết sản phẩm
        foreach ($details as $detail) {
            if ($detail['quantity'] <= 0) continue;

            $product_detail = [
                'doc_id' => $wi->id,
                'wo_id' => $wi->id,
                'doc_type' => 'wor',
                'product_id' => $detail['id'],
                'quantity' => $detail['quantity'],
                'price' => $detail['price'],
                'wh_id' => $data['wh_id'],
                'operation' => 1,
            ];

            $inv = \App\Models\Inventory::where('product_id', $detail['id'])->where('wh_id', $data['wh_id'])->first();
            $product_detail['prebalance'] = $inv ? $inv->quantity : 0;

            $product = \App\Models\Product::find($detail['id']);
            if ($product && $product->expired) {
                $product_detail['expired_at'] = now()->addDays($product->expired * 30);
            }

            $product_detail['is_seri'] = count(array_filter(explode(",", $detail['seri'] ?? ''))) > 0 ? 1 : 0;

            $old_detail = \App\Models\WarehouseoutDetail::where('wo_id', $oldwarehouseout->id)
                ->where('product_id', $detail['id'])
                ->where('is_deleted', 0)
                ->first();

            \App\Models\WarehouseoutDetail::r_create($product_detail, $old_detail, $detail['seri'], $wi->id);
            \App\Models\InventoryDetail::create($product_detail);

            // Cộng tồn kho
            \App\Models\Inventory::addProduct_no_update_price(
                $product_detail['product_id'],
                $data['wh_id'],
                $product_detail['quantity'],
                $product_detail['price'],
                $cost_extra
            );

            $this->rollbackCampaignTracking(
                $detail['id'],
                $detail['quantity'],
                $detail['price']
            );
        }

        // Tạo công nợ
        $wi->suptrans_id = \App\Models\SupTransaction::createSubTrans($wi->id, 'wor', 1, $data['final_amount'], $data['customer_id'])->id;

        // Tạo giao dịch thanh toán
        if ($totalbankpaid > 0) {
            $bank_doc = \App\Models\BankTransaction::insertBankTrans($user->id, $data['bank_id'], -1, $wi->id, 'wor', $totalbankpaid);
            \App\Models\SupTransaction::createSubTrans($bank_doc->id, 'fi', -1, $totalbankpaid, $data['customer_id']);
            $wi->paidtrans_ids = json_encode([['id' => $bank_doc->id]]);
        }

        // Tạo phí ship nếu có
        if ($data['shipcost'] > 0) {
            $fts = \App\Models\FreeTransaction::addFreeTrans($data['shipcost'], $data['bank_id'], -1, 'ship', $user->id);
            \App\Models\BankTransaction::insertBankTrans($user->id, $data['bank_id'], -1, $fts->id, 'fi', $data['shipcost']);
            $wi->shiptrans_id = $fts->id;
        }

        $wi->save();
        \App\Models\Log::insertLogNew('thêm phiếu trả hàng', $wi->id, 'wor', $user->id);

        \DB::commit();
        return ['status' => true, 'msg' => 'Thêm đơn nhập kho thành công!'];
    }

    
     public function updateReturn(Request $request): array
    {
        $data = $request->importDoc;

        if ($data['discount_amount'] == null) $data['discount_amount'] = 0;
        if ($data['shipcost'] == null) $data['shipcost'] = 0;

        if ($data['paid_amount'] < $data['shipcost']) {
            return ['msg' => 'Số tiền trả nhỏ hơn số tiền ship nhận hàng!', 'status' => false];
        }

        $edittingReturn = Warehouseout::find($data['id']);
        if (!$edittingReturn || $edittingReturn->status != 'returned') {
            return ['msg' => 'không tìm thấy!' . $data['id'], 'status' => false];
        }

        $returned_ids = json_decode($edittingReturn->returned_ids);
        $returned_id = $returned_ids[0]->id;
        $previousWarehouseout = Warehouseout::find($returned_id);

        $bank = \App\Models\Bankaccount::find($data['bank_id']);
        if (!$bank || $bank->total < $data['paid_amount']) {
            return ['msg' => 'Số tiền trong tài khoản không đủ thực hiện!', 'status' => false];
        }

        $data['paid_amount'] -= $data['shipcost'];
        $data['final_amount'] -= $data['shipcost'];

        $user = auth()->user();
        $data['vendor_id'] = $user->id;

        DB::beginTransaction();

        $detailpros = WarehouseoutDetail::where('wo_id', $data['id'])
            ->where('doc_type', 'wor')
            ->where('is_deleted', 0)->get();

        $details = $request->products;
        $count_item = 0;
        foreach ($details as $detail) {
            $series = explode(",", $detail['seri']);
            $count_n = ($detail['seri'] != '') ? count($series) : 0;
            if ($count_n != 0 && $count_n != $detail['quantity']) {
                return ['msg' => 'Số series ' . $count_n . ' khác số số lượng trong đơn' . $detail['quantity'] . '!', 'status' => false];
            }
            foreach ($series as $seri) {
                $seri = trim($seri);
                if ($seri == '') continue;
                $wo_detail = WarehouseoutDetailSeries::where('wo_id', $previousWarehouseout->id)
                    ->where('doc_type', 'wo')
                    ->where('seri', $seri)
                    ->where('product_id', $detail['id'])->first();
                if (!$wo_detail) {
                    return ['msg' => 'Số seri không có!', 'status' => false];
                }
            }
        }

        $din = Warehouseout::log_change($edittingReturn);
        foreach ($detailpros as $dtpro) {

            $this->updateCampaignTracking(
                $dtpro->product_id,
                $dtpro->quantity,
                $dtpro->price
            );

            $wo_detail = WarehouseoutDetail::where(
                    'wo_id',
                    $previousWarehouseout->id
                )
                ->where('doc_type','wo')
                ->where('is_deleted',0)
                ->where('product_id',$dtpro->product_id)
                ->first();

            WarehouseoutDetail::deleteReturnDetailProVersion(
                $dtpro,
                $wo_detail,
                $edittingReturn->cost_extra,
                $edittingReturn->wh_id,
                $din->id
            );
        }

        SupTransaction::removeSubTrans($edittingReturn->suptrans_id, 'dout', $din->id);

        if ($edittingReturn->paidtrans_ids) {
            $in_ids = json_decode($edittingReturn->paidtrans_ids);
            foreach ($in_ids as $in_id) {
                $bank_doc = BankTransaction::find($in_id->id);
                if ($bank_doc) {
                    $suptrans = SupTransaction::where('doc_id', $bank_doc->id)->where('doc_type', 'fi')->first();
                    if ($suptrans) {
                        BankTransaction::removeBankTrans($bank_doc);
                        SupTransaction::removeSubTrans($suptrans->id, 'fo', $bank_doc->id);
                    }
                }
            }
        }

        if ($edittingReturn->shiptrans_id) {
            $fts = FreeTransaction::find($edittingReturn->shiptrans_id);
            if ($fts) {
                $banktrans = BankTransaction::where('doc_type', 'fi')->where('doc_id', $fts->id)->first();
                if ($banktrans) BankTransaction::removeBankTrans($banktrans);
                $fts->delete();
            }
        }

        $wor_series = WarehouseoutDetailSeries::where('wo_id', $edittingReturn->id)->get();
        foreach ($wor_series as $seri) {
            $wi_seri = WarehouseinDetailSeries::where('product_id', $seri->product_id)
                ->where('seri', $seri->seri)
                ->where('is_sold', 0)->first();
            if ($wi_seri) $wi_seri->delete();
        }

        DB::delete("delete from warehouseout_detail_series where doc_type='wor' and wo_id = ?", [$edittingReturn->id]);

        $totalbankpaid = $data['paid_amount'];
        $customer = User::find($data['customer_id']);
        $deb_before = $customer->budget;

        if ($customer->budget < 0 && $data['paid_amount'] < $data['final_amount']) {
            if ($data['paid_amount'] - $customer->budget >= $data['final_amount']) {
                $data['paid_amount'] = $data['final_amount'];
            } else {
                $data['paid_amount'] -= $customer->budget;
            }
        }

        $data['is_paid'] = ($data['paid_amount'] == $data['final_amount']) ? 1 : 0;

        $count_item = array_reduce($details, fn($sum, $item) => $sum + $item['quantity'], 0);
        $cost_extra = ($data['shipcost'] - $data['discount_amount']) / $count_item;
        $data['cost_extra'] = $cost_extra;
        $data['bankpayment'] = $totalbankpaid;
        $data['debtbefore'] = $deb_before;
        $data['debtafter'] = $deb_before + $data['final_amount'];

        $edittingReturn->fill($data)->save();

        foreach ($details as $detail) {
            if ($detail['quantity'] <= 0) continue;

            $product_detail = [
                'doc_id' => $edittingReturn->id,
                'doc_type' => 'wor',
                'product_id' => $detail['id'],
                'quantity' => $detail['quantity'],
                'price' => $detail['price'],
                'wh_id' => $data['wh_id'],
                'wo_id' => $edittingReturn->id,
                'prebalance' => Inventory::where('product_id', $detail['id'])->where('wh_id', $data['wh_id'])->value('quantity') ?? 0,
                'expired_at' => null,
                'is_seri' => ($detail['seri'] != '') ? 1 : 0,
            ];

            $product = Product::find($detail['id']);
            if ($product && $product->expired) {
                $product_detail['expired_at'] = now()->addDays($product->expired * 30)->endOfDay();
            }

            $old_detail = WarehouseoutDetail::where('wo_id', $previousWarehouseout->id)
                ->where('is_deleted', 0)
                ->where('doc_type', 'wo')
                ->where('product_id', $detail['id'])->first();

            WarehouseoutDetail::r_create($product_detail, $old_detail, $detail['seri'], $edittingReturn->id);
            InventoryDetail::create($product_detail);
            Inventory::addProduct_no_update_price($product_detail['product_id'], $data['wh_id'], $product_detail['quantity'], $product_detail['price'], $cost_extra);
        }

        $sps = SupTransaction::createSubTrans($edittingReturn->id, 'wor', 1, $data['final_amount'], $data['customer_id']);
        $edittingReturn->suptrans_id = $sps->id;

        if ($totalbankpaid > 0) {
            $bank_doc = BankTransaction::insertBankTrans($user->id, $data['bank_id'], -1, $edittingReturn->id, 'wor', $totalbankpaid);
            SupTransaction::createSubTrans($bank_doc->id, 'fi', -1, $totalbankpaid, $data['customer_id']);
            $edittingReturn->paidtrans_ids = json_encode([['id' => $bank_doc->id]]);
        }

        if ($data['shipcost'] > 0) {
            $fts = FreeTransaction::addFreeTrans($data['shipcost'], $data['bank_id'], -1, 'ship', $user->id);
            $edittingReturn->shiptrans_id = $fts->id;
            BankTransaction::insertBankTrans($user->id, $data['bank_id'], -1, $fts->id, 'fi', $data['shipcost']);
        }

        $edittingReturn->version++;
        $edittingReturn->save();

        Log::insertLogNew('cập nhật phiếu trả hàng', $edittingReturn->id, 'wr', $user->id);
        DB::commit();

        return ['msg' => 'Cập nhật thành công!', 'status' => true];
    }
    public function destroyReturn($id): array
    {
        $oldwarehousein = Warehouseout::find($id);

        if (!$oldwarehousein || $oldwarehousein->status !== 'returned') {
            return ['status' => false, 'msg' => 'Không tìm thấy phiếu trả hợp lệ!'];
        }

        $user = auth()->user();

        DB::beginTransaction();

        $detailpros = WarehouseoutDetail::where('wo_id', $id)
            ->where('doc_type', 'wor')
            ->where('is_deleted', 0)
            ->get();

        foreach ($detailpros as $dtpro) {
            if ($dtpro->qty_sold > 0) {
                return ['status' => false, 'msg' => 'Đã xuất kho hàng hóa trong phiếu nhập!'];
            }
        }

        $returned_ids = json_decode($oldwarehousein->returned_ids);
        $returned_id = $returned_ids[0]->id;
        $woold = Warehouseout::find($returned_id);

        $din = WarehouseOut::log_change($oldwarehousein);

        foreach ($detailpros as $dtpro) {

            $this->updateCampaignTracking(
                $dtpro->product_id,
                $dtpro->quantity,
                $dtpro->price
            );

            $wo_detail = WarehouseoutDetail::where(
                    'wo_id',
                    $woold->id
                )
                ->where('doc_type','wo')
                ->where('is_deleted',0)
                ->where('product_id',$dtpro->product_id)
                ->first();

            WarehouseoutDetail::deleteReturnDetailProVersion(
                $dtpro,
                $wo_detail,
                $oldwarehousein->cost_extra,
                $oldwarehousein->wh_id,
                $din->id
            );
        }

        SupTransaction::removeSubTrans($oldwarehousein->suptrans_id, 'dout', $din->id);

        if ($oldwarehousein->paidtrans_ids) {
            $in_ids = json_decode($oldwarehousein->paidtrans_ids);
            foreach ($in_ids as $in_id) {
                $bank_doc = BankTransaction::find($in_id->id);
                if ($bank_doc) {
                    $suptrans = SupTransaction::where('doc_id', $bank_doc->id)->where('doc_type', 'fi')->first();
                    if ($suptrans) {
                        BankTransaction::removeBankTrans($bank_doc);
                        SupTransaction::removeSubTrans($suptrans->id, 'fo', $bank_doc->id);
                    }
                }
            }
        }

        if ($oldwarehousein->shiptrans_id) {
            $fts = FreeTransaction::find($oldwarehousein->shiptrans_id);
            if ($fts) {
                $banktrans = BankTransaction::where('doc_type', 'fi')->where('doc_id', $fts->id)->first();
                if ($banktrans) {
                    BankTransaction::removeBankTrans($banktrans);
                }
                $fts->delete();
            }
        }

        $wor_series = WarehouseoutDetailSeries::where('wo_id', $oldwarehousein->id)->get();
        foreach ($wor_series as $seri) {
            $wi_seri = WarehouseinDetailSeries::where('product_id', $seri->product_id)
                ->where('seri', $seri->seri)
                ->where('is_sold', 0)
                ->first();
            if ($wi_seri) {
                $wi_seri->delete();
            }
        }

        DB::delete("delete from warehouseout_detail_series where doc_type='wor' and wo_id = ?", [$oldwarehousein->id]);

        $oldwarehousein->status = 'deleted';
        $oldwarehousein->version += 1;
        $oldwarehousein->save();

        Log::insertLogNew('xóa phiếu trả xuất hàng', $oldwarehousein->id, 'wor', $user->id);

        DB::commit();

        return ['status' => true, 'msg' => 'Xóa phiếu trả hàng thành công!'];
    }
}

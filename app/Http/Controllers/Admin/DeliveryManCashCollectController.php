<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use App\Model\DeliveryMan;
use App\Model\DeliveryManTransaction;
use App\Model\DeliverymanWallet;
use App\Traits\CommonTrait;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use function App\CPU\translate;
use App\CPU\BackEndHelper;
use Illuminate\Support\Facades\DB;
use Session;
use App\User;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Model\HappyHour;
use App\Model\HappyHourProduct;

class DeliveryManCashCollectController extends Controller
{
    public function collect_cash($id)
    {
        $delivery_man = DeliveryMan::with('wallet')->find($id);
        $transactions = $delivery_man->transactions()->latest()->paginate(Helpers::pagination_limit());

        return view('admin-views.delivery-man.earning-statement.collect-cash', compact('delivery_man', 'transactions'));
    }

    public function cash_receive(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|gt:0',
        ]);

        $wallet = DeliverymanWallet::where('delivery_man_id', $id)->first();

        if (empty($wallet) || BackEndHelper::currency_to_usd($request->input('amount'))  > $wallet->cash_in_hand) {
            Toastr::warning(translate('receive_amount_can_not_be_more_than_cash_in_hand!'));
            return back();
        }

        $wallet->cash_in_hand -= $request->input('amount');
        DeliveryManTransaction::create([
            'delivery_man_id' => $id,
            'user_id'         => 0,
            'user_type'       => 'admin',
            'credit'           => BackEndHelper::currency_to_usd($request->input('amount')),
            'transaction_type' => 'cash_in_hand'
        ]);

        if ($wallet->save()) {
            Toastr::success(translate('Amount_receive_successfully!'));
            return back();
        }
        Toastr::error(translate('Amount_receive_failed!'));
        return back();
    }
    
    
    public function collect_cash_in_hand_report(Request $request)
    {
        try{
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $query_param = [];
            $delivery_man_id=$request['delivery_man__id'];
            $from = $request['from'];
            $to = $request['to'];
            $query_param = [ 'start_date' => $from,'end_date' => $to ];
            
            
            $data = DB::table('delivery_men as dm')
                ->join('delivery_man_transactions as dmt', 'dm.id', '=', 'dmt.delivery_man_id')
                ->select( 'dmt.*')
                ->when(!empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                    $dateQuery->whereDate('dmt.created_at', '>=',$from)
                        ->whereDate('dmt.created_at', '<=',$to);
                })
                ->when($delivery_man_id,function($q) use($delivery_man_id){
                    $q->when($delivery_man_id == 'all', function($q){
                        return $q;
                    })
                        ->when(!empty($delivery_man_id), function($delivery_man_idd) use($delivery_man_id) {
                        $delivery_man_idd->where('dmt.delivery_man_id', '=',$delivery_man_idd);
                        });
                })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
                ->paginate(Helpers::pagination_limit())->appends($query_param);
               
            return view('admin-views.report.cash-in-hand-report',compact('delivery_man_id','from','to','data'));
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
    
    public function collect_cash_in_hand_report_export(Request $request)
    {
        try{
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $query_param = [];
            $delivery_man_id=$request['delivery_man__id'];
            $from = $request['from'];
            $to = $request['to'];
            $query_param = [ 'start_date' => $from,'end_date' => $to ];
            
            
            $data = DB::table('delivery_men as dm')
                ->join('delivery_man_transactions as dmt', 'dm.id', '=', 'dmt.delivery_man_id')
                ->select( 'dmt.*')
                ->when(!empty($from) && !empty($to), function($dateQuery) use($from, $to) {
                    $dateQuery->whereDate('dmt.created_at', '>=',$from)
                        ->whereDate('dmt.created_at', '<=',$to);
                })
                ->when($delivery_man_id,function($q) use($delivery_man_id){
                    $q->when($delivery_man_id == 'all', function($q){
                        return $q;
                    })
                        ->when(!empty($delivery_man_id), function($delivery_man_idd) use($delivery_man_id) {
                        $delivery_man_idd->where('dmt.delivery_man_id', '=',$delivery_man_idd);
                        });
                })->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
                ->paginate(Helpers::pagination_limit())->appends($query_param);
                
              $storage = array();
              foreach ($data as $item) {
                  $storage[] = [
                    'Delivery Man Info'=>DeliveryMan::where('id',$item->delivery_man_id)->first()->f_name.' '.DeliveryMan::where('id',$item->delivery_man_id)->first()->l_name,
                    'User Type' => $item->user_type,
                    'Transaction Id' => $item->transaction_id??'',
                    'Debit' => Helpers::set_symbol($item->debit),
                    'Credit'=>Helpers::set_symbol($item->credit),
                    'Transaction Type' =>  $item->transaction_type,
                    'Date' => date('d M Y H:i:s',strtotime($item->created_at)),
                ];
              }
              
            return (new FastExcel($storage))->download('Cash_In_hand_report.xlsx');
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
    
    
    public function offers_and_deals_report(Request $request)
    {
        try {
            $from = $request->input('from');
            $to = $request->input('to');
            $reportType = $request->input('report_type');
            $reportSelection = $request->input('report_selection');
            
            $branch_id=Session::get('admin_branch_id') ?? 1;
    
            $query_param = [
                'start_date' => $from,
                'end_date' => $to,
                'report_type' => $reportType,
                'report_selection' => $reportSelection
            ];
    
            $data = collect(); // Default empty collection
    
            if ($reportType == 'happy_hours_deal') {
                if($reportSelection == 'summary'){
                    
                    
                    
                    try {
                        $data = DB::table('happy_hours as hh')
                            ->join('happy_hours_products as hhp', 'hhp.happy_hour_id', '=', 'hh.id')
                            ->join('products as pr', 'pr.id', '=', 'hhp.product_id')
                            ->join('order_details as od', 'od.product_id', '=', 'pr.id')
                            ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                                $query->whereDate('hh.start_time', '>=', $from)
                                      ->whereDate('hh.start_time', '<=', $to);
                            })
                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                return $query->where('od.branch_id', $branch_id);
                            })
                            ->select(
                                'hh.id',
                                'hh.title',
                                'hh.start_time',
                                'hh.end_time',
                                DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                                DB::raw('SUM((od.price + od.tax - od.discount) * od.qty) as sales_amount'),
                                DB::raw('ROUND(SUM((od.price + od.tax - od.discount) * od.qty) / NULLIF(COUNT(DISTINCT od.order_id),0),2) as avg_order_value'),
                                DB::raw('GROUP_CONCAT(DISTINCT pr.name SEPARATOR ", ") as all_products'),
                                DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                                DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                            )
                            ->groupBy('hh.id', 'hh.title', 'hh.start_time', 'hh.end_time')
                            ->get();
                    } catch (\Exception $ex) {
                        \Log::error('Report Detail Error: ' . $ex->getMessage());
                    
                        return response()->json([
                            'success' => false,
                            'message' => $ex->getMessage()
                        ]);
                    }

                    
                    // $data = HappyHour::with([
                    //     'products.product:id,name', // you need product name later
                    // ])
                    // ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                    //     $query->whereDate('start_time', '>=', $from)
                    //           ->whereDate('end_time', '<=', $to);
                    // })
                    // ->where('deal_type', 'happy_hours')
                    // ->latest()->get() 
                    // ->appends($query_param);
                    
                }elseif ($reportSelection == 'detail') {
                    try {
                        $data = DB::table('order_details as od')
                            ->join('products as pr', 'pr.id', '=', 'od.product_id')
                            ->join('happy_hours_products as hhp', 'hhp.product_id', '=', 'pr.id')
                            ->join('happy_hours as hh', 'hh.id', '=', 'hhp.happy_hour_id')
                            ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                                $query->whereDate('hh.start_time', '<=', $to)
                                      ->whereDate('hh.start_time', '>=', $from);
                            })
                            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                                return $query->where('od.branch_id', $branch_id);
                            })
                            ->select(
                                'hh.title',
                                'od.order_id',
                                'hh.start_time',
                                'hh.end_time',
                                'pr.name',
                                'pr.unit_price',
                                'pr.tax',
                                'pr.discount as pr_discount',
                                'hhp.discount_type',
                                'hhp.discount',
                                'hhp.discount_amount',
                                DB::raw('
                                    ROUND(
                                        CASE 
                                            WHEN hhp.discount_type = "percent" 
                                                THEN ((pr.unit_price + pr.tax) * hhp.discount / 100)
                                            ELSE (hhp.discount)
                                        END,
                                    2) AS after_discount_price
                                '),
                                DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                                DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                            )
                            ->groupBy('od.product_id', 'od.price')
                            ->get();
                    } catch (\Exception $ex) {
                        // Option 1: Log error
                        \Log::error('Report Detail Error: ' . $ex->getMessage());
                
                        // Option 2: Return error response
                        return response()->json([
                            'success' => false,
                            'message' => $ex->getMessage()
                        ]);
                    }
                
                    // return $data;
                }
                
            } 
             elseif ($reportType == 'order_value_promo') {
                if($reportSelection == 'summary'){
                     
            $data = DB::table('orders as ord')
                ->join('order_details as od', 'od.order_id', '=', 'ord.id')
                ->join('products as pr', 'pr.id', '=', 'od.product_id')
                ->join('users as us', 'us.id', '=', 'ord.customer_id')
                ->join('order_value_promos as ovp', 'ovp.id', '=', 'ord.order_value_promo_id')
                ->leftjoin('deleted_free_products as dfp', 'dfp.order_id', '=', 'od.order_id')
                ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                    $query->whereDate('ord.created_at', '<=', $to)
                          ->whereDate('ord.created_at', '>=', $from);
                })
                
                // ->where('pr.free_product_status', 1)
                ->selectRaw('
                    ord.id as order_id,
                    us.f_name,
                    us.l_name,
                    ovp.start_time,
                    ovp.end_time,
                    ord.order_amount,
                    ord.payment_method,
                    ord.order_status,
                    GROUP_CONCAT(DISTINCT pr.name SEPARATOR ", ") as product_names,
                    GROUP_CONCAT(
                        DISTINCT JSON_UNQUOTE(JSON_EXTRACT(dfp.product_details, "$.name"))
                        SEPARATOR ", "
                    ) as deleted_product_names,
                    GROUP_CONCAT(DISTINCT ovp.quantity SEPARATOR ", ") as promo_quantities
                ')
                ->groupBy(
                    'ord.id',
                    'us.f_name',
                    'us.l_name',
                    'ovp.start_time',
                    'ovp.end_time',
                    'ord.order_amount',
                    'ord.payment_method',
                    'ord.order_status',
                )
                ->paginate(Helpers::pagination_limit());
               
                                
                }elseif($reportSelection == 'detail'){
                   
           
                 $data = DB::table('order_details as od')
                    ->join('orders as ord', 'ord.id', '=', 'od.order_id')
                    ->join('products as pr', 'pr.id', '=', 'od.product_id')
                    ->join('users as us', 'us.id', '=', 'ord.customer_id')
                    ->join('order_value_promos as ovp', 'ovp.id', '=', 'ord.order_value_promo_id')
                    ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                        $query->whereDate('ord.created_at', '<=', $to)
                          ->whereDate('ord.created_at', '>=', $from);
                    })
                    
                    ->select(
                        'ord.id as order_id',
                        'us.f_name',
                        'us.l_name',
                        'ovp.start_time',
                        'ovp.end_time',
                        'ord.order_amount',
                        'ord.payment_method',
                        'ord.order_status',
                        'pr.name as product_name',
                        'pr.unit_price',
                        'pr.tax',
                        'pr.discount',
                        'ovp.*'
                    )
                    ->paginate(Helpers::pagination_limit());
            
                    // Post-process each item
                    $data->getCollection()->transform(function ($item) {
                        // --- Promo product names ---
                        $productIds = json_decode($item->product_id ?? '[]', true); // from ovp.product_id
                        $promoProductNames = [];
                    
                        if (!empty($productIds)) {
                            $promoProductNames = DB::table('products')
                                ->whereIn('id', $productIds)
                                ->pluck('name')
                                ->toArray();
                        }
                    
                        // --- Deleted free product names ---
                        $deletedProductNames = [];
                        if (!empty($item->deleted_product_details)) {
                            // product_details might be a single JSON or an array of JSONs
                            $details = json_decode($item->deleted_product_details, true);
                    
                            if (is_array($details)) {
                                if (isset($details[0])) {
                                    // multiple records
                                    foreach ($details as $detail) {
                                        if (!empty($detail['name'])) {
                                            $deletedProductNames[] = $detail['name'];
                                        }
                                    }
                                } elseif (!empty($details['name'])) {
                                    // single record
                                    $deletedProductNames[] = $details['name'];
                                }
                            }
                        }
                    
                        // Attach both fields
                        $item->promo_product_names   = $promoProductNames;
                        $item->deleted_product_names = $deletedProductNames;
                    
                        return $item;
                    });

                             
                }
                
            } 
            elseif ($reportType == 'coupons') {
                if($reportSelection == 'summary'){
                 $data = DB::table('coupons as cp')
                        ->join('orders as od', 'od.coupon_code', '=', 'cp.code')
                        ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                            $query->whereDate('od.created_at', '>=', $from)
                                  ->whereDate('od.created_at', '<=', $to);
                        })
                        ->select(
                            'cp.code',
                            DB::raw('MAX(cp.id) as id'),
                            DB::raw('MAX(cp.title) as title'),
                            DB::raw('MAX(cp.coupon_type) as coupon_type'),
                            DB::raw('MAX(cp.discount) as discount'),
                            DB::raw('MAX(cp.discount_type) as discount_type'),
                            DB::raw('MAX(cp.min_purchase) as min_purchase'),
                            DB::raw('MAX(cp.start_date) as start_date'),
                            DB::raw('MAX(cp.expire_date) as expire_date'),
                            DB::raw('SUM(od.order_amount) as order_amount'),
                            DB::raw('COUNT(od.id) as order_count')
                        )
                        ->groupBy('cp.code')
                        ->get();
                        
                }elseif($reportSelection == 'detail'){
                    
                    $data = DB::table('coupons as cp')
                    ->join('orders as od', 'od.coupon_code', '=', 'cp.code')
                    ->join('users as ur', 'ur.id', '=', 'od.customer_id')
                    ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                        $query->whereDate('od.created_at', '>=', $from)
                              ->whereDate('od.created_at', '<=', $to);
                    })
                    ->select(
                        'cp.*',
                        'od.id as order_id',
                        'ur.f_name',
                        'ur.l_name',
                        'od.order_amount',
                        'od.coupon_code'
                    )->get();
                   
                    
                }
                

            } elseif ($reportType == 'flash_deals') {
                if($reportSelection == 'summary'){
                     
                       $data = DB::table('flash_deals as fd')
                        ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
                        ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
                        ->join('order_details as od', 'od.product_id', '=', 'fdp.product_id')
                        ->join('orders as ods', 'ods.id', '=', 'od.order_id')
                        ->where('fd.deal_type', 'flash_deal')
                        ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                            $query->whereDate('fd.start_date', '>=', $from)
                                  ->whereDate('fd.start_date', '<=', $to);
                        })
                        ->select(
                            'fd.id as flash_deal_id',
                            'fd.title',
                            'fd.start_date as start_time',
                            'fd.end_date as end_time',
                            'fdp.product_id',
                            'fdp.discount',
                            'fdp.discount_type',
                            'pd.name as product_name',
                            'pd.id as pr_id',
                            DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                            DB::raw('SUM(od.price + od.tax) as sales_amount'),
                            DB::raw('SUM((od.price + od.tax - od.discount)) as total_amount'),
                            DB::raw('SUM(od.discount) as total_discount'),
                            DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                            DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                        )
                        ->groupBy('fd.id', 'fdp.product_id','od.price')
                        ->get();
                            
                       
                        
                }elseif($reportSelection == 'detail'){
                    
                       $data = DB::table('flash_deals as fd')
                            ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
                            ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
                            ->join('order_details as od', 'od.product_id', '=', 'fdp.product_id')
                            ->join('orders as ods', 'ods.id', '=', 'od.order_id')
                            ->where('fd.deal_type', 'flash_deal')
                            ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                                $query->whereDate('fd.start_date', '>=', $from)
                                      ->whereDate('fd.start_date', '<=', $to);
                            })
                            ->select(
                                'fd.id as deal_id',
                                'fd.title',
                                'fd.start_date as start_time',
                                'fd.end_date as end_time',
                                'fdp.product_id',
                                'fdp.discount',
                                'fdp.discount_type',
                                'pd.name as product_name',
                                'pd.id as pr_id',
                                DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                                DB::raw('SUM(od.price + od.tax - od.discount) as sales_amount'),
                                DB::raw('SUM(od.price + od.tax) as total_amount'),
                                DB::raw('SUM(od.discount) as total_discount'),
                                DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                                DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty'),
                            )
                            ->groupBy('fd.id', 'fd.title', 'fd.start_date', 'fd.end_date', 'fdp.product_id', 'fdp.discount', 'fdp.discount_type', 'pd.name', 'pd.id')
                            ->get();

                    
                    
                 }
            }elseif ($reportType == 'featured_deal') {
                if($reportSelection == 'summary'){
                     
                      $data = DB::table('flash_deals as fd')
                        ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
                        ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
                        ->join('order_details as od', 'od.product_id', '=', 'fdp.product_id')
                        ->join('orders as ods', 'ods.id', '=', 'od.order_id')
                        ->where('fd.deal_type', 'feature_deal')
                        ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                            $query->whereDate('fd.start_date', '>=', $from)
                                  ->whereDate('fd.start_date', '<=', $to);
                        })
                        ->select(
                            'fd.id as deal_id',
                            'fd.title',
                            'fd.start_date as start_time',
                            'fd.end_date as end_time',
                            'fdp.product_id',
                            'fdp.discount',
                            'fdp.discount_type',
                            'pd.name as product_name',
                            'pd.id as pr_id',
                            DB::raw('SUM(od.price + od.tax) as sales_amount'),
                            DB::raw('SUM((od.price + od.tax) - od.discount) as total_amount'),
                            DB::raw('SUM(od.discount) as total_discount'),
                            DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                            DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                            DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                        )
                        ->groupBy(
                            'fd.id',
                            'fd.title',
                            'fd.start_date',
                            'fd.end_date',
                            'fdp.product_id',
                            'fdp.discount',
                            'fdp.discount_type',
                            'pd.name',
                            'pd.id'
                        )
                        ->get();

                        
                }elseif($reportSelection == 'detail'){
                    
                      $data = DB::table('flash_deals as fd')
                        ->join('flash_deal_products as fdp', 'fdp.flash_deal_id', '=', 'fd.id')
                        ->join('products as pd', 'pd.id', '=', 'fdp.product_id')
                        ->join('order_details as od', 'od.product_id', '=', 'fdp.product_id')
                        ->join('orders as ods', 'ods.id', '=', 'od.order_id')
                        ->join('users as ur', 'ur.id', '=', 'od.customer_id')
                        ->where('fd.deal_type', 'feature_deal')
                        ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                            $query->whereDate('fd.start_date', '>=', $from)
                                  ->whereDate('fd.start_date', '<=', $to);
                        })
                        ->select(
                            'fd.id as deal_id',
                            'fd.title',
                            'fd.start_date as start_time',
                            'fd.end_date as end_time',
                            'fdp.product_id',
                            'fdp.discount',
                            'fdp.discount_type',
                            'pd.name as product_name',
                            'pd.id as pr_id',
                            'ur.f_name',
                            'ur.l_name',
                            'ods.payment_method',
                            DB::raw('SUM(od.qty) as qty'),
                            DB::raw('COUNT(DISTINCT od.order_id) as unique_orders_count'),
                            DB::raw('SUM(od.price + od.tax) as sales_amount'),
                            DB::raw('SUM((od.price*od.qty) + od.tax) as total_amount'),
                            DB::raw('SUM(od.discount) as total_discount'),
                            DB::raw('SUM(((od.price*od.qty) + od.tax) - od.discount) as net_amount'),
                            DB::raw('SUM(CASE WHEN od.max_order_status = 1 THEN od.qty ELSE 0 END) as regular_qty'),
                            DB::raw('SUM(CASE WHEN od.max_order_status = 0 THEN od.qty ELSE 0 END) as offer_qty')
                        )
                        ->groupBy(
                            'fd.id', 'fd.title', 'fd.start_date', 'fd.end_date',
                            'fdp.product_id', 'fdp.discount', 'fdp.discount_type',
                            'pd.name', 'pd.id',
                            'ur.f_name', 'ur.l_name',
                            'ods.payment_method'
                        )
                        ->get();

                    
                    
                }
            }

          // return $data;
    
            return view('admin-views.report.offers-and-deals-report', compact('from', 'to', 'data', 'reportType', 'reportSelection'));
    
        } catch (\Exception $ex) {
            \Brian2694\Toastr\Facades\Toastr::warning('Something went wrong while generating the report.');
            return back();
        }
    }
}

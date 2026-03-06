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
use App\Model\Product;

class ELGroceryReportController extends Controller
{
    public function el_grocery_report(Request $request)
    {
        try{
            $query_param = [];
            $from = $request['from'];
            $to = $request['to'];
            $query_param = [ 'start_date' => $from,'end_date' => $to ];
            
            
            $data = DB::table('products as p')
                ->leftJoin('categories as cat', 'cat.id', '=', 'p.category_id') // category
                ->leftJoin('categories as subcat', 'subcat.id', '=', 'p.sub_category_id') // subcategory
                // Add other joins like delivery_man_track if required
                ->select(
                    'p.*',
                    'cat.name as category_name',
                    'subcat.name as subcategory_name'
                )
                ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                    $query->whereDate('p.created_at', '>=', $from)
                          ->whereDate('p.created_at', '<=', $to);
                })
                ->paginate(Helpers::pagination_limit())
                ->appends($query_param);

            
            return view('admin-views.report.el-grocery-report',compact('from','to','data'));
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
    
    public function el_grocery_report_export(Request $request)
    {
        try{
            $query_param = [];
            $from = $request['from'];
            $to = $request['to'];
            $query_param = [ 'start_date' => $from,'end_date' => $to ];
            
            
            $data = DB::table('products as p')
                ->leftJoin('categories as cat', 'cat.id', '=', 'p.category_id') // category
                ->leftJoin('categories as subcat', 'subcat.id', '=', 'p.sub_category_id') // subcategory
                // Add other joins like delivery_man_track if required
                ->select(
                    'p.*',
                    'cat.name as category_name',
                    'subcat.name as subcategory_name'
                )
                ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
                    $query->whereDate('p.created_at', '>=', $from)
                          ->whereDate('p.created_at', '<=', $to);
                })
                ->get();
                
              $storage = array();
              foreach ($data as $item) {
                 
                  $storage[] = [
                    'Barcode'=> $item->code ?? '',
                    'Product Name' => $item->name ?? '',
                    'Category' => $item->category_name ??'',
                    'Subcategory' => $item->subcategory_name ??'',
                    "Availability'=> $item->current_stock > 0 ? 'In-Stock' : 'Out of Stock',
                    'SKU Type' =>  'Regular' ??'',
                    'Stock Quantity' => $item->current_stock ??'',
                    'price' => $item->unit_price ??'',
                    'WAS Price' => '',
                    'Start Date' => '',
                    'End Date' => ''
                ];
              }
              
            return (new FastExcel($storage))->download('el_grocery_report.xlsx');
            
        }catch(\Exception $ex){
            Toastr::warning('');
            return back();
        }
        

    }
}

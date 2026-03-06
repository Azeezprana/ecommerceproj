<?php

namespace App\Http\Controllers\Branch;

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
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;


class InstamartReportController extends Controller
{
    public function instamart_report(Request $request)
    {
        try {
            $from = $request->input('from');
            $to = $request->input('to');
    
            $query_param = [
                'start_date' => $from,
                'end_date' => $to
            ];
    
            $data = Product::select('products.*') // You need to select full product model for accessors
                ->join('categories as cat', 'cat.id', '=', 'products.category_id')
                ->leftJoin('categories as subcat', 'subcat.id', '=', 'products.sub_category_id')
                ->addSelect(
                    'cat.name as category_name',
                    'subcat.name as subcategory_name'
                )
                ->when($from, fn($q) => $q->whereDate('products.created_at', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('products.created_at', '<=', $to))
                ->paginate(Helpers::pagination_limit())
                ->appends($query_param);
    
            return view('branch-views.report.insta-mart-report', compact('from', 'to', 'data'));
    
        } catch (\Exception $ex) {
            \Toastr::warning('Something went wrong. Please try again.');
            \Log::error('InstaMart Report Error: '.$ex->getMessage());
            return back();
        }
    }
    
    public function instamart_report_export(Request $request)
    {
        try {
            $from = $request['from'];
            $to = $request['to'];
            $query_param = ['start_date' => $from, 'end_date' => $to];
            
            $data = Product::select('products.*') // You need to select full product model for accessors
                ->join('categories as cat', 'cat.id', '=', 'products.category_id')
                ->leftJoin('categories as subcat', 'subcat.id', '=', 'products.sub_category_id')
                ->addSelect(
                    'cat.name as category_name',
                    'subcat.name as subcategory_name'
                )
                ->when($from, fn($q) => $q->whereDate('products.created_at', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('products.created_at', '<=', $to))->get();
    
            // $data = DB::table('products as p')
            //     ->leftJoin('categories as cat', 'cat.id', '=', 'p.category_id')
            //     ->leftJoin('categories as subcat', 'subcat.id', '=', 'p.sub_category_id')
            //     ->select(
            //         'p.id', 'p.name', 'p.code', 'p.category_id', 'p.sub_category_id',
            //         'p.status', 'p.unit_price', 'p.discount', 'p.discount_type','p.tax','p.tax_model',
            //         'p.current_stock', 'p.created_at', 'p.updated_at',
            //         'cat.name as category_name',
            //         'subcat.name as subcategory_name'
            //     )
            //     ->when(!empty($from) && !empty($to), function ($query) use ($from, $to) {
            //         $query->whereDate('p.created_at', '>=', $from)
            //               ->whereDate('p.created_at', '<=', $to);
            //     })
            //     ->get();
    
            $storage = [];
           
    
            foreach ($data as $item) {
                $taxPercent = $item->tax; // Set fixed or dynamic if needed
                $taxModel = $item->tax_model; // Adjust if tax is stored in DB
                $unitPrice = $item->unit_price ?? 0;
                
                $discount_two = json_decode($item->resolved_discount_json, true);
                $discount = $discount_two['discount'] ?? 0;
                $discountType = $discount_two['discount_type'] == 'flat' ? 'flat' : 'percentage';
                
                $startDate = isset($discount_two['start_date']) ? Carbon::parse($discount_two['start_date'])->addDay()->toDateTimeString() : '';
                $endDate = isset($discount_two['end_date']) ? Carbon::parse($discount_two['end_date'])->addDay()->toDateTimeString() : '';
                
               
    
                // Discounted Price
                $discountedPrice = ($discountType === 'percentage')
                    ? $unitPrice - ($unitPrice * $discount / 100)
                    : $unitPrice - $discount;
    
                // Final Price (after tax if tax is exclude)
                $finalPrice = $taxModel === 'exclude'
                    ? $discountedPrice + ($discountedPrice * $taxPercent / 100)
                    : $discountedPrice;
    
                // Was Price (before discount, include tax if excluded)
                $wasPrice = $discount > 0
                    ? ($taxModel === 'exclude'
                        ? $unitPrice + ($unitPrice * $taxPercent / 100)
                        : $unitPrice)
                    : '';
    
                $storage[] = [
                    'Barcode'         => $item->code ?? '',
                    'Product Name'    => $item->name ?? '',
                    'Category'        => $item->category_name ?? '',
                    'Subcategory'     => $item->subcategory_name ?? '',
                    'availability'    => $item->status == 1
                        ? ($item->current_stock > 0 ? 'in stock' : 'out of stock')
                        : 'Out of Stock',
                    'SKU Type'        => $discount > 0 ? 'Promotion' : 'Regular',
                    'Stock Quantity'  => $item->status == 1
                        ? ($item->current_stock > 0 ? $item->current_stock : 0)
                        : 0,
                    'price'           => number_format($finalPrice, 2),
                    'WAS Price'       => $wasPrice ? number_format($wasPrice, 2) : '',
                    'Start Date'      => $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : '',
                    'End Date'        => $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : '',
                ];
            }
    
            return (new \Rap2hpoutre\FastExcel\FastExcel($storage))->download('insta_mart_report.xlsx');
    
        } catch (\Exception $ex) {
            Toastr::warning('Report export failed: ' . $ex->getMessage());
            return back();
        }
    }

    
    public function instamart_report_export_auto_csv(Request $request)
    {
        try {
            $from = $request['from'] ? date('Y-m-d', strtotime($request['from'])) : null;
            $to = $request['to'] ? date('Y-m-d', strtotime($request['to'])) : null;
    
            $data = Product::select('products.*') // You need to select full product model for accessors
                ->join('categories as cat', 'cat.id', '=', 'products.category_id')
                ->leftJoin('categories as subcat', 'subcat.id', '=', 'products.sub_category_id')
                ->addSelect(
                    'cat.name as category_name',
                    'subcat.name as subcategory_name'
                )
                ->when($from, fn($q) => $q->whereDate('products.created_at', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('products.created_at', '<=', $to))->get();
    
            $storage = [];
            
    
            foreach ($data as $item) {
                $taxPercent = $item->tax; // Set fixed or dynamic if needed
                $taxModel = $item->tax_model; // Adjust if tax is stored in DB
                $unitPrice = $item->unit_price ?? 0;
                $discount_two = json_decode($item->resolved_discount_json, true);
                $discount = $discount_two['discount'] ?? 0;
                $discountType = $discount_two['discount_type'] == 'flat' ? 'flat' : 'percentage';
                
                $startDate = isset($discount_two['start_date']) ? Carbon::parse($discount_two['start_date'])->addDay()->toDateTimeString() : '';
                $endDate = isset($discount_two['end_date']) ? Carbon::parse($discount_two['end_date'])->addDay()->toDateTimeString() : '';
    
                // Discounted price
                $discountedPrice = ($discountType === 'percentage')
                    ? $unitPrice - ($unitPrice * $discount / 100)
                    : $unitPrice - $discount;
    
                // Final price (include tax if excluded)
                $finalPrice = $taxModel === 'exclude'
                    ? $discountedPrice + ($discountedPrice * $taxPercent / 100)
                    : $discountedPrice;
    
                // Was price (unit price + tax if excluded), only if discount exists
                $wasPrice = $discount > 0
                    ? ($taxModel === 'exclude'
                        ? $unitPrice + ($unitPrice * $taxPercent / 100)
                        : $unitPrice)
                    : '';
    
                $storage[] = [
                    'Barcode'          => $item->code ?? '',
                    'Product Name'     => $item->name ?? '',
                    'Category'         => $item->category_name ?? '',
                    'Subcategory'      => $item->subcategory_name ?? '',
                    'availability'     => $item->status == 1
                        ? ($item->current_stock > 0 ? 'in stock' : 'out of stock')
                        : 'Out of Stock',
                    'SKU Type'         => $discount > 0 ? 'Promotion' : 'Regular',
                    'Stock Quantity'   => $item->status == 1
                        ? ($item->current_stock > 0 ? $item->current_stock : 0)
                        : 0,
                    'price'            => number_format($finalPrice, 2),
                    'WAS Price'        => $wasPrice ? number_format($wasPrice, 2) : '',
                    'Start Date'      => $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : '',
                    'End Date'        => $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : '',
                ];
            }
    
            $fileName = 'instamart_report_' . now()->format('Y_m_d_His') . '.csv';
            $fileName2 = 'el_grocery_report_' . now()->format('Y_m_d_His') . '.csv';
            $filePath = storage_path('app/instashopreports/' . $fileName);
            $filePath2 = storage_path('app/reports/' . $fileName2);
    
            if (!file_exists(dirname($filePath))) {
                mkdir(dirname($filePath), 0755, true);
            }
            
            if (!file_exists(dirname($filePath2))) {
                mkdir(dirname($filePath2), 0755, true);
            }
    
            (new \Rap2hpoutre\FastExcel\FastExcel($storage))->export($filePath);
            (new \Rap2hpoutre\FastExcel\FastExcel($storage))->export($filePath2);
    
            Toastr::success('Report saved successfully at: ' . $filePath.' '.$filePath2);
            return response()->json(['message' => 'Report saved successfully at: ' . $filePath. ' ' .$filePath2]);
    
        } catch (\Exception $ex) {
            return response()->json(['message' => 'Report error: ' . $ex->getMessage()]);
        }
    }

}

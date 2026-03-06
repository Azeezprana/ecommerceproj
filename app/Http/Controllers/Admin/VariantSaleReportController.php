<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Model\Product;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProfitMarginExport;
use App\Model\Attribute;
use Illuminate\Pagination\LengthAwarePaginator;
use App\CPU\Helpers;

use Exception;

class VariantSaleReportController extends Controller
{
    public function variant_sale_report(Request $request)
    {
        try {
            $branch_id = session()->get('admin_branch_id') ?? 1;
            $search = $request->input('search');
            $from = $request->input('from') ?? date('Y-m-01');
            $to = $request->input('to') ?? date('Y-m-d');
            $productid = $request->input('product_id');
            $type = 'in_house';

            // Get Products
            $products = Product::with(['attributes'])
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('branch_id', $branch_id);
                })
                ->when($type === 'in_house', function ($q) {
                    $q->where('added_by', 'admin');
                })
                ->when($type !== 'in_house', function ($q) use ($request) {
                    $q->where('added_by', 'seller')->where('request_status', $request->status);
                })
                ->whereNotNull('variation')
                ->where('variation', '!=', '[]')
                ->whereNotNull('choice_options')
                ->where('choice_options', '!=', '[]')
                ->whereNotNull('attributes')
                ->where('attributes', '!=', '[]')
                ->latest()
                ->get();

            // Raw Sales Data
            $variantSalesRaw = DB::table('order_details as od')
                ->join('products as p', 'p.id', '=', 'od.product_id')
                ->join('branches as b', 'od.branch_id', '=', 'b.id')
                ->select(
                    DB::raw("DATE_FORMAT(od.created_at, '%d-%b-%Y %h:%i%p') as DateRange"),
                    'b.name as BranchName',
                    'p.name as ProductName',
                    'od.product_id as ProductSKU',
                    'od.variant as VariantName',
                    'od.price as MRP',
                    'od.price as SalePrice',
                    'od.qty as Qty',
                    'od.discount as Discount',
                    DB::raw('(od.price - od.discount) as TotalPrice'),
                    'p.tax as TaxPercent',
                    'od.tax as TaxAmt',
                    DB::raw('Round(((od.qty * ((od.price) - od.discount)) + od.tax + od.platform_charges),2) as TotalSales'),
                    'od.product_details',
                    'od.variation'
                )
                ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                    return $query->where('od.branch_id', $branch_id);
                })
                ->whereNotNull('od.variant')
                ->where('od.variant', '!=', '')
                ->when($from && $to, function ($query) use ($from, $to) {
                    return $query->whereBetween(DB::raw('DATE(od.created_at)'), [$from, $to]);
                })
                ->when(is_array($productid) && !in_array('all', $productid), function ($query) use ($productid) {
                    return $query->whereIn('od.product_id', $productid);
                })
                ->orderBy('od.created_at', 'asc')
                ->get();

            // Format sales data with attributes
            $variantSalesFormatted = [];

            foreach ($variantSalesRaw as $sale) {
                $attributeNames = ['', '', ''];
                $variantValues = ['', '', ''];
            
                if (!empty($sale->variation)) {
                    $variantData = json_decode($sale->variation, true);
                    if (is_array($variantData)) {
                        $i = 0;
                        foreach ($variantData as $key => $value) {
                            if ($i < 3) {
                                $attributeNames[$i] = $key;
                                $variantValues[$i] = $value;
                                $i++;
                            } else {
                                break;
                            }
                        }
                    }
                }
            
                $variantSalesFormatted[] = [
                    'BranchName'     => $sale->BranchName,
                    'DateRange'      => $sale->DateRange,
                    'ProductName'    => $sale->ProductName,
                    'ProductSKU'     => $sale->ProductSKU,
                    'AttributeName1' => $attributeNames[0] ?? '',
                    'AttributeName2' => $attributeNames[1] ?? '',
                    'AttributeName3' => $attributeNames[2] ?? '',
                    'VariantName1'   => $variantValues[0] ?? '',
                    'VariantName2'   => $variantValues[1] ?? '',
                    'VariantName3'   => $variantValues[2] ?? '',
                    'MRP'            => round($sale->MRP, 2),
                    'SalePrice'      => round($sale->SalePrice, 2),
                    'Qty'            => round($sale->Qty, 2),
                    'Discount'       => round($sale->Discount, 2),
                    'TotalPrice'     => round($sale->TotalPrice, 2),
                    'TaxPercent'     => round($sale->TaxPercent, 2),
                    'TaxAmt'         => round($sale->TaxAmt, 2),
                    'TotalSales'     => round($sale->TotalSales, 2),
                ];

            }

            $page = $request->input('page', 1);
            $perPage = Helpers::pagination_limit();
            $offset = ($page - 1) * $perPage;
            $pagedData = array_slice($variantSalesFormatted, $offset, $perPage);

            $variantSales = new LengthAwarePaginator(
                $pagedData,
                count($variantSalesFormatted),
                $perPage,
                $page,
                ['path' => url()->current(), 'query' => $request->query()]
            );
        } catch (Exception $exception) {
            Toastr::error($exception->getMessage());
            return redirect()->back();
        }

        return view("admin-views.report.variant-sale-report", compact(
            'from',
            'to',
            'search',
            'productid',
            'products',
            'variantSales'
        ));
    }
    
    

    
    public function variant_sale_report_export(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $from = $request->input('from');
        $to = $request->input('to');
        $productid = $request->input('product_id');
    
        // Raw Sales Data
        $variantSalesRaw = DB::table('order_details as od')
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->join('branches as b', 'od.branch_id', '=', 'b.id')
            ->select(
                DB::raw("DATE_FORMAT(od.created_at, '%d-%b-%Y %h:%i%p') as DateRange"),
                'b.name as BranchName',
                'p.name as ProductName',
                'od.product_id as ProductSKU',
                'od.variant as VariantName',
                'od.price as MRP',
                'od.price as SalePrice',
                'od.qty as Qty',
                'od.discount as Discount',
                DB::raw('(od.price - od.discount) as TotalPrice'),
                'p.tax as TaxPercent',
                'od.tax as TaxAmt',
                DB::raw('Round(((od.qty * ((od.price) - od.discount)) + od.tax + od.platform_charges),2) as TotalSales'),
                'od.variation'
            )
            ->whereNotNull('od.variant')
            ->where('od.variant', '!=', '')
            ->when($from && $to, function ($query) use ($from, $to) {
                return $query->whereBetween(DB::raw('DATE(od.created_at)'), [$from, $to]);
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('od.branch_id', $branch_id);
            })
            ->when(is_array($productid) && !in_array('all', $productid), function ($query) use ($productid) {
                return $query->whereIn('od.product_id', $productid);
            })
            ->orderBy('od.created_at', 'asc')
            ->get();
    
        // Format sales data
        $variantSalesFormatted = [];
    
        foreach ($variantSalesRaw as $sale) {
            $attributeNames = ['', '', ''];
            $variantValues = ['', '', ''];
    
            if (!empty($sale->variation)) {
                $variantData = json_decode($sale->variation, true);
    
                if (is_array($variantData)) {
                    $i = 0;
                    foreach ($variantData as $key => $value) {
                        if ($i < 3) {
                            $attributeNames[$i] = $key;
                            $variantValues[$i] = $value;
                            $i++;
                        } else {
                            break;
                        }
                    }
                }
            }
    
            $variantSalesFormatted[] = [
                'BranchName'     => $sale->BranchName,
                'DateRange'      => $sale->DateRange,
                'ProductName'    => $sale->ProductName,
                'ProductSKU'     => $sale->ProductSKU,
                'AttributeName1' => $attributeNames[0] ?? '',
                'AttributeName2' => $attributeNames[1] ?? '',
                'AttributeName3' => $attributeNames[2] ?? '',
                'VariantName1'   => $variantValues[0] ?? '',
                'VariantName2'   => $variantValues[1] ?? '',
                'VariantName3'   => $variantValues[2] ?? '',
                'MRP'            => round($sale->MRP, 2),
                'SalePrice'      => round($sale->SalePrice, 2),
                'Qty'            => round($sale->Qty, 2),
                'Discount'       => round($sale->Discount, 2),
                'TotalPrice'     => round($sale->TotalPrice, 2),
                'TaxPercent'     => round($sale->TaxPercent, 2),
                'TaxAmt'         => round($sale->TaxAmt, 2),
                'TotalSales'     => round($sale->TotalSales, 2),
            ];
        }
    
        // Prepare final data for Excel export
        $data = [];
        $serial = 1;
        foreach ($variantSalesFormatted as $item) {
            $data[] = [
                'S.No' => $serial++,
                'Date Range' => $item['DateRange'],
                'Branch Name' => $item['BranchName'],
                'Product Name' => $item['ProductName'],
                'Product ID/SKU' => $item['ProductSKU'],
                'Attribute Name 1' => $item['AttributeName1'],
                'Attribute Name 2' => $item['AttributeName2'],
                'Attribute Name 3' => $item['AttributeName3'],
                'Variant Name 1' => $item['VariantName1'],
                'Variant Name 2' => $item['VariantName2'],
                'Variant Name 3' => $item['VariantName3'],
                'MRP' => $item['MRP'],
                'Sale Price' => $item['SalePrice'],
                'Qty' => $item['Qty'],
                'Discount' => $item['Discount'],
                'Total Price' => $item['TotalPrice'],
                'Tax (%)' => $item['TaxPercent'] !== null ? (string) $item['TaxPercent'] : '0',
                'Tax Amount' => $item['TaxAmt'] !== null ? (string) $item['TaxAmt'] : '0',
                'Total Sales' => $item['TotalSales'],
            ];
        }
    
        // Excel headers
        $headers = [
            'S.No',
            'Date Range',
            'Branch Name',
            'Product Name',
            'Product ID/SKU',
            'Attribute Name 1',
            'Attribute Name 2',
            'Attribute Name 3',
            'Variant Name 1',
            'Variant Name 2',
            'Variant Name 3',
            'MRP',
            'Sale Price',
            'Qty',
            'Discount',
            'Total Price',
            'Tax (%)',
            'Tax Amount',
            'Total Sales',
        ];
    
        // Download Excel
        return Excel::download(
            new ProfitMarginExport($data, $headers, 'Variant Wise Report'),
            'variant_sale_report.xlsx'
        );
    }


}
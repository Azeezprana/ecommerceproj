<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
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
use \Carbon\Carbon;
use App\Model\Cart;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class AbandonedCartController extends Controller
{
   

    public function abondoned_cart_index(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;
        $search = $request->input('search');
        $from = $request->input('from') ?? 'Y-m-d';
        $to = $request->input('to') ?? 'Y-m-d';
        $current_time = date('Y-m-d H:i:s');
        $abandonedCarts = DB::table('carts')
            ->join('users', 'carts.customer_id', '=', 'users.id')
            ->join('branches', 'branches.id', '=', 'carts.branch_id')
            ->join('products', 'carts.product_id', '=', 'products.id')
            ->select(
                'branches.name as BranchName',
                'carts.cart_group_id',
                DB::raw("CONCAT(users.f_name, ' ', users.l_name) as customer_name"),
                'users.email',
                'users.phone',
                DB::raw("MIN(carts.created_at) as cart_created"),
                DB::raw("MAX(carts.updated_at) as cart_abandoned"),
                DB::raw("GROUP_CONCAT(products.name SEPARATOR ', ') as product_names"),
                DB::raw("GROUP_CONCAT(carts.quantity SEPARATOR ', ') as quantities"),
                DB::raw("GROUP_CONCAT(carts.price SEPARATOR ', ') as prices"),
                DB::raw("SUM(carts.quantity * carts.price) as cart_total")
            )
            //->whereRaw('TIMESTAMPDIFF(MINUTE, carts.created_at, carts.updated_at) > 10') // Abandonment rule
            ->whereRaw('TIMESTAMPDIFF(MINUTE, carts.created_at, ?) > 10', [$current_time]) // Fixed use of $current_time
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('users.f_name', 'like', "%{$search}%")
                      ->orWhere('users.l_name', 'like', "%{$search}%")
                      ->orWhere('users.email', 'like', "%{$search}%")
                      ->orWhere('users.phone', 'like', "%{$search}%");
                });
            })
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('carts.branch_id', $branch_id);
            })
            ->when($from, fn($q) => $q->whereDate('carts.created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('carts.created_at', '<=', $to))
            ->groupBy('carts.cart_group_id','users.email', 'users.phone')
            ->orderByDesc('cart_created')
            ->paginate(Helpers::pagination_limit())
            ->appends(['search'=>$request['search'],'from'=>$request['from'],'to'=>$request['to']]);
        return view('admin-views.report.abandoned-cart-report', compact('abandonedCarts', 'search', 'from', 'to'));
    }

    
    
    public function export_abandoned_cart_data(Request $request)
    {
        $search = $request->input('search');
        $from = $request->input('from');
        $to = $request->input('to');
        $current_time = date('Y-m-d H:i:s');
        $abandonedCarts = DB::table('carts')
            ->join('users', 'carts.customer_id', '=', 'users.id')
            ->join('products', 'carts.product_id', '=', 'products.id')
            ->select(
                'carts.cart_group_id',
                DB::raw("CONCAT(users.f_name, ' ', users.l_name) as customer_name"),
                'users.email',
                'users.phone',
                DB::raw("MIN(carts.created_at) as cart_created"),
                DB::raw("MAX(carts.updated_at) as cart_abandoned"),
                DB::raw("GROUP_CONCAT(products.name SEPARATOR ', ') as product_names"),
                DB::raw("GROUP_CONCAT(carts.quantity SEPARATOR ', ') as quantities"),
                DB::raw("GROUP_CONCAT(carts.price SEPARATOR ', ') as prices"),
                DB::raw("SUM(carts.quantity * carts.price) as cart_total")
            )
            //->whereRaw('TIMESTAMPDIFF(MINUTE, carts.created_at, carts.updated_at) > 10')
            ->whereRaw('TIMESTAMPDIFF(MINUTE, carts.created_at, ?) > 10', [$current_time]) // Fixed use of $current_time
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('users.f_name', 'like', "%{$search}%")
                        ->orWhere('users.l_name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%")
                        ->orWhere('users.phone', 'like', "%{$search}%");
                });
            })
            ->when($from, fn($q) => $q->whereDate('carts.created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('carts.created_at', '<=', $to))
            ->groupBy('carts.cart_group_id', 'users.f_name', 'users.l_name', 'users.email', 'users.phone')
            ->orderByDesc('cart_created')
            ->get();
    
        if ($abandonedCarts->isEmpty()) {
            return back()->with('warning', 'No data found to export.');
        }
    
        // Prepare data
        // $data[] = [
        //     // 'Cart Group ID',
        //     'Customer Name',
        //     'Email',
        //     'Phone',
        //     'Cart Created',
        //     'Cart Abandoned',
        //     'Product Names',
        //     'Quantities',
        //     'Prices',
        //     'Cart Total'
        // ];
    
        foreach ($abandonedCarts as $cart) {
            $data[] = [
                $cart->customer_name,
                $cart->email,
                $cart->phone,
                date('d-M-Y H:i:s', strtotime($cart->cart_created)),
                date('d-M-Y H:i:s', strtotime($cart->cart_abandoned)),
               str_replace(',', "\n", $cart->product_names),
                $cart->quantities,
                $cart->prices,
                number_format($cart->cart_total, 2)
            ];
        }
        
        // Generate Excel with styling
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Abandoned Cart');
        $sheet->fromArray($data, null, 'A2'); // Start from A2 to leave A1 for header
        
        // Add headers manually
        $headers = ['Customer Name', 'Email', 'Phone', 'Cart Created', 'Cart Abandoned', 'Products', 'Quantities', 'Prices', 'Cart Total'];
        $sheet->fromArray($headers, null, 'A1');
        
        // Style header
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFFFFF00'], // Light blue
            ],
        ];
        $columnCount = count($headers);
        $sheet->getStyle("A1:" . chr(64 + $columnCount) . "1")->applyFromArray($headerStyle);
        
        // Force column C (Phone) to be text
        $highestRow = count($data) + 1; // including header
        for ($row = 2; $row <= $highestRow; $row++) {
            $sheet->getCell('C' . $row)->setValueExplicit($sheet->getCell('C' . $row)->getValue(), DataType::TYPE_STRING);
        }
        
        // Download Excel
        $fileName = 'Abandoned_cart_report_' . date('Ymd_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), $fileName);
        $writer->save($tempPath);
        
        return response()->download($tempPath, $fileName)->deleteFileAfterSend(true);
    }
    
    
}

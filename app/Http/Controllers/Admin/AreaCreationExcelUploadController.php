<?php
 
namespace App\Http\Controllers\Admin;  
use App\CPU\Helpers;
use App\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use Rap2hpoutre\FastExcel\FastExcel;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\DB;
use App\User;
use App\Model\DairyRoute;
 
 
class AreaCreationExcelUploadController extends BaseController
{
   
    public function area_creation_excel_upload_view()
    {
        return view('admin-views.excel_upload_management.area_creation_excel_upload');
    }  
 
    public function area_creation_export_excel(Request $request)
    {
        try {
 
            // 1️⃣ Fetch data with Eloquent
            $customers = User::with([
                    'address:id,customer_id,address',
                    'route:id,route'
                ])
                ->select('id', 'f_name', 'l_name', 'route_id')
                ->get()
                ->map(function ($user) {
                    return (object)[    
                        'customer_code'     => $user->id,
                        'customer_name'     => trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? '')),
                        'customer_address'  => $user->address->address ?? '',
                        'area_name'         => $user->route->route ?? '',
                    ];
                });
 
            // 2️⃣ Clear previous output
            if (ob_get_length()) ob_end_clean();
 
            // 3️⃣ Create sheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
           
            $isDist = Helpers::get_business_settings('is_distribution_app');
            $areaOrRouteName = $isDist ? 'Area Name(*30)' : 'Route Name(*30)';
 
            // 4️⃣ Headers
            $headers = [
                'Customer Code (*4)',
                'Customer Name (*50)',
                'Customer Address (150)',
                $areaOrRouteName,
            ];
            $sheet->fromArray([$headers], null, 'A1');
 
            // 5️⃣ Style
            $sheet->getStyle('A1:D1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF4A86E8'],
                ]
            ]);
 
            // 6️⃣ Auto-size
            foreach (range('A', 'D') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
 
            // 7️⃣ Fill rows
            $row = 2;
            foreach ($customers as $cust) {
                $sheet->setCellValue("A$row", $cust->customer_code);
                $sheet->setCellValue("B$row", $cust->customer_name);
                $sheet->setCellValue("C$row", $cust->customer_address);
                $sheet->setCellValue("D$row", $cust->area_name);
                $row++;
            }
 
            // 8️⃣ File headers
          //  $fileName = "Area_Creation_Excel_Upload.xlsx";
            $fileName = $isDist ? 'Area_Creation_Excel_Upload.xlsx' : 'Route_Creation_Excel_Upload.xlsx';
 
            header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
            header("Content-Disposition: attachment; filename=\"$fileName\"");
            header("Cache-Control: max-age=0");
            header("Pragma: public");
 
            // 9️⃣ Output file
            $writer = new Xlsx($spreadsheet);
            $writer->save("php://output");
            exit;
 
        } catch (\Exception $e) {
            Toastr::error('Failed: ' . $e->getMessage());
            return back();
        }
    }
 
 
    public function area_creation_excel_import_data(Request $request)
    {
       
        // 1️⃣ Validate file
        if (!$request->hasFile('area_creation_file')) {
            Toastr::error('Please select an Excel file.');
            return back();
        }
 
        try {
            $collections = (new \Rap2hpoutre\FastExcel\FastExcel)->import($request->file('area_creation_file'));
        } catch (\Exception $e) {
            Toastr::error('Invalid Excel file format.');
            return back();
        }
 
        // 2️⃣ Max rows check
        $maxRows = (int)(Helpers::get_business_settings('max_excel_import_rows') ?? 10000);
        $rowsCount = count($collections);
 
        if ($rowsCount === 0) {
            Toastr::error('Excel file is empty.');
            return back();
        }
        if ($rowsCount > $maxRows) {
            Toastr::error("Max {$maxRows} rows allowed. You uploaded {$rowsCount} rows.");
            return back();
        }
        $isDist = Helpers::get_business_settings('is_distribution_app');
        $areaOrRouteName = $isDist ? 'Area Name(*30)' : 'Route Name(*30)';
        // 3️⃣ Required headers
        $requiredHeaders = [
            'Customer Code (*4)',
            'Customer Name (*50)',
            'Customer Address (150)',
            $areaOrRouteName
        ];
 
        $firstRow = $collections->first();
        if (!$firstRow) {
            Toastr::error('Invalid or empty file.');
            return back();
        }
 
        $uploadedHeaders = array_keys($firstRow);
 
        foreach ($requiredHeaders as $header) {
            if (!in_array($header, $uploadedHeaders)) {
                Toastr::error("Missing required column: $header");
                return back();
            }
        }
 
        $validRows = [];
        $invalidRows = [];
        $rowNum = 1;
 
        // Load all customers once
        $validCustomers = DB::table('users')->pluck('name', 'id') ->toArray();
 
        foreach ($collections as $row) {
            $rowNum++;
            $customerCode = trim($row['Customer Code (*4)'] ?? '');
            $customerName = trim($row['Customer Name (*50)'] ?? '');
            $customerAddress = trim($row['Customer Address (150)'] ?? '');          
            $area = trim($row[$areaOrRouteName] ?? '');
 
 
            // $error = null;
 
            // // 4️⃣ Validation
           
            // //cusotmerCode
            // if ($customerCode == '') {
            //     $error = "Customer Code is required.";
            // } elseif (!preg_match('/^\d+$/', $customerCode)) {
            //     $error = "Customer Code must contain only digits.";
            // }
            // elseif (!array_key_exists($customerCode, $validCustomers)) {
            //   $error = "Customer Code {$customerCode} does not exist.";
            // }
 
 
            // // Customer Name
            // if ($customerName == '') {
            //     $error = "Customer Name is required.";
            // } elseif (strlen($customerName) > 50) {
            //     $error = "Customer Name must not exceed 50 characters.";
            // }
 
            // // Customer Address
            // elseif ($customerAddress == '') {
            //     $error = "Customer Address is required.";
            // } elseif (strlen($customerAddress) > 150) {
            //     $error = "Customer Address must not exceed 150 characters.";
            // }
 
            // // Area
            // elseif ($area == '') {
            //     $error = "Area is required.";
            // } elseif (strlen($area) > 30) {
            //     $error = "Area must not exceed 30 characters.";
            // }
            
            
            $errors = [];

            // CUSTOMER CODE
            if ($customerCode == '') {
                $errors[] = "Customer Code is required.";
            } 
            if (!preg_match('/^\d+$/', $customerCode)) {
                $errors[] = "Customer Code must contain only digits.";
            }
            if ($customerCode !== '' && !array_key_exists($customerCode, $validCustomers)) {
                $errors[] = "Customer Code {$customerCode} does not exist.";
            }
            
            // CUSTOMER NAME
            if ($customerName == '') {
                $errors[] = "Customer Name is required.";
            }
            if (strlen($customerName) > 50) {
                $errors[] = "Customer Name must not exceed 50 characters.";
            }
            
            // CUSTOMER ADDRESS
            if ($customerAddress == '') {
                $errors[] = "Customer Address is required.";
            }
            if (strlen($customerAddress) > 150) {
                $errors[] = "Customer Address must not exceed 150 characters.";
            }
            
            // AREA
            if ($area == '') {
                $errors[] = "Area is required.";
            }
            if (strlen($area) > 30) {
                $errors[] = "Area must not exceed 30 characters.";
            }
 
            if ($errors) {
                $invalidRows[] = [
                    'error' => implode(" | ", $errors),
                    'customer_code' => $customerCode,
                    'customer_name' => $customerName,
                    'customer_address' => $customerAddress,
                    'area' => $area,
                ];
                continue;
            }
 
            // 5️⃣ If valid
            $validRows[] = [
                'customer_code' => $customerCode,
                'customer_name' => $customerName,
                'customer_address' => $customerAddress,
                'area' => $area,
            ];
        }
 
        // 6️⃣ Save results in session for summary page (optional)
        session([
            'valid_area_creation_rows' => $validRows,
            'invalid_area_creation_rows' => $invalidRows,
        ]);
 
        // 7️⃣ Return to a result page (you can replace view name)
 
        return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
    }
 
    // SAVE (POST)
    // public function area_creation_excel_upload_save(Request $request)
    // {
    //     $validRows = session('valid_area_creation_rows', []);
 
    //     if (empty($validRows)) {
    //         Toastr::warning('No valid data to update.');
    //         return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
    //     }
 
    //     try {
    //         foreach ($validRows as $item) {
    //             $customerId = $item['customer_code'];
    //             $areaName   = trim($item['area']);
 
    //             $route = DairyRoute::firstOrCreate(
    //                 ['route' => $areaName],
    //                 [
    //                     'branch_id'  => 1,
    //                     'status'     => 1,
    //                 ]
    //             );
 
    //             User::where('id', $customerId)->update([
    //                 'route_id' => $route->id,
    //                 'updated_at' => now(),
    //             ]);
    //         }
 
    //         // Clear session
    //         session()->forget('valid_area_creation_rows');
    //         session()->forget('invalid_area_creation_rows');
 
    //         Toastr::success(count($validRows) . ' customer(s) updated successfully!');
    //         // Redirect to safe GET page (do not use redirect()->back())
    //         return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
 
    //     } catch (\Exception $e) {
    //         Toastr::error('Error: ' . $e->getMessage());
    //         return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
    //     }
    // }
 
    public function area_creation_excel_upload_save(Request $request)
    {
        $validRows = session('valid_area_creation_rows', []);
 
        if (empty($validRows)) {
            Toastr::warning('No valid data to update.');
            return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
        }
 
        try {
            $isDist = Helpers::get_business_settings('is_distribution_app');
            $areaOrRouteLabel = $isDist ? 'Area Name' : 'Route Name';
 
            foreach ($validRows as $item) {
 
                $customerId = $item['customer_code'];
                $areaName   = trim($item['area']);
 
                $route = DairyRoute::firstOrCreate(
                    ['route' => $areaName],
                    [
                        'branch_id'  => 1,
                        'status'     => 1,
                    ]
                );
 
                User::where('id', $customerId)->update([
                    'route_id'   => $route->id,
                    'updated_at' => now(),
                ]);
            }
 
            // Store rows temporarily for download route
            session(['excel_download_rows' => $validRows]);
 
            // Clear validation tables
            session()->forget('valid_area_creation_rows');
            session()->forget('invalid_area_creation_rows');
 
            // SUCCESS MESSAGE
            Toastr::success(count($validRows) . ' customer(s) updated successfully!');
 
            return redirect()
                ->route('admin.excel_upload_management.area_creation_excel_upload')
                ->with('download_excel', true);
 
        } catch (\Exception $e) {
            Toastr::error('Error: ' . $e->getMessage());
            return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
        }
    }
 
    public function download_saved_excel()
    {
        $rows = session('excel_download_rows', []);
 
        if (empty($rows)) {
            Toastr::warning('No data available for download.');
            return back();
        }
 
        $isDist = Helpers::get_business_settings('is_distribution_app');
        $areaOrRouteLabel = $isDist ? 'Area Name' : 'Route Name';
 
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
 
        $sheet->fromArray([
            ['Customer Code', 'Customer Name', 'Customer Address', $areaOrRouteLabel]
        ], null, 'A1');
 
        $row = 2;
        foreach ($rows as $item) {
            $sheet->setCellValue("A{$row}", $item['customer_code']);
            $sheet->setCellValue("B{$row}", $item['customer_name']);
            $sheet->setCellValue("C{$row}", $item['customer_address']);
            $sheet->setCellValue("D{$row}", $item['area']);
            $row++;
        }
 
        $fileName = $isDist ? 'Area_Creation_Saved_Data.xlsx' : 'Route_Creation_Saved_Data.xlsx';
 
        // Remove from session after download
        session()->forget('excel_download_rows');
 
        // Send file
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$fileName\"");
        header('Cache-Control: max-age=0');
 
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save("php://output");
        exit;
    }
 
    public function area_creation_excel_upload_reset()
    {
        session()->forget('valid_area_creation_rows');
        session()->forget('invalid_area_creation_rows');
        return redirect()->route('admin.excel_upload_management.area_creation_excel_upload');
    }
 
 
}
 
 
<?php

namespace App\Http\Controllers\Admin;

use App\CPU\Helpers;
use App\Http\Controllers\Controller;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MediaSalesReportController extends Controller
{
    /**
     * -----------------------------------------------------------------------------
     *  VIEW: MEDIA SALES REPORT FILTER PAGE
     * -----------------------------------------------------------------------------
     */
    public function index(Request $request)
    {
        // Default today
        $from = $request->input('from', date('Y-m-d'));
        $to   = $request->input('to', date('Y-m-d'));

        return view('admin-views.report.media-sales-report', compact('from', 'to'));
    }



    /**
     * -----------------------------------------------------------------------------
     * EXPORT: MEDIA SALES REPORT TO EXCEL
     * -----------------------------------------------------------------------------
     */
    public function export(Request $request)
    {
        $branch_id = session()->get('admin_branch_id') ?? 1;

        $fromDate = date('Y-m-d', strtotime($request->input('from')));
        $toDate   = date('Y-m-d', strtotime($request->input('to')));

        $reportName = 'Media_Sales_Report_' . now()->format('Y_m_d_H_i') . '.xlsx';

        // Query media sales summary
        $data = DB::table('orders')
            ->selectRaw("
                JSON_UNQUOTE(JSON_EXTRACT(shipping_address_data, '$.city')) AS city,
                payment_method AS payment_mode,
                SUM(order_amount + discount_amount) AS gross_sale,
                SUM(discount_amount) AS coupon_usage,
                SUM(order_amount) AS net_sales
            ")
            ->when($branch_id !== 'all', function ($query) use ($branch_id) {
                return $query->where('branch_id', $branch_id);
            })
            ->whereBetween(DB::raw('DATE(created_at)'), [$fromDate, $toDate])
            ->whereNotIn('order_status', ['canceled', 'failed', 'returned'])
            ->groupBy('city', 'payment_method')
            ->get();

        if ($data->isEmpty()) {
            Toastr::error(translate('Data Not available...!'));
            return back();
        }

        // Summary totals
        $data->push((object) [
            'city'         => 'Total',
            'payment_mode' => '',
            'gross_sale'   => $data->sum('gross_sale'),
            'coupon_usage' => $data->sum('coupon_usage'),
            'net_sales'    => $data->sum('net_sales'),
        ]);

        // Build Excel
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header row with dates
        $dateInfo = "From Date: {$request->input('from')} | To Date: {$request->input('to')}";
        $sheet->setCellValue('A1', $dateInfo);
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFill()
            ->setFillType('solid')
            ->getStartColor()->setARGB('E0FFFF');

        // Table headings
        $headings = ['Location', 'Payment Mode', 'Gross Sale (AED)', 'Coupon Usage (AED)', 'Net Sales (AED)'];
        $sheet->fromArray($headings, null, 'A2');
        $sheet->getStyle('A2:E2')->getFont()->setBold(true);
        $sheet->getStyle('A2:E2')->getFill()
            ->setFillType('solid')
            ->getStartColor()->setARGB('FFFF00');

        // Data rows
        $rowNumber = 3;

        foreach ($data as $row) {
            $sheet->setCellValue("A{$rowNumber}", $row->city);
            $sheet->setCellValue("B{$rowNumber}", $row->payment_mode);
            $sheet->setCellValue("C{$rowNumber}", number_format($row->gross_sale, 2));
            $sheet->setCellValue("D{$rowNumber}", number_format($row->coupon_usage, 2));
            $sheet->setCellValue("E{$rowNumber}", number_format($row->net_sales, 2));

            // Bold total row
            if (strtolower($row->city) === 'total') {
                $sheet->getStyle("A{$rowNumber}:E{$rowNumber}")->getFont()->setBold(true);
            }

            $rowNumber++;
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $reportName);
    }
}

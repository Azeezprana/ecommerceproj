<?php

namespace App\Exports;

use DB;
use Maatwebsite\Excel\Concerns\{
    FromCollection,
    WithHeadings,
    WithStyles,
    WithMapping,
    ShouldAutoSize
};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;

class LoyaltyPointsExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    ShouldAutoSize
{
    protected $from, $to, $branch_id;

    public function __construct($from, $to, $branch_id)
    {
        $this->from      = $from;
        $this->to        = $to;
        $this->branch_id = $branch_id;
    }

    /* ===============================
     | DATA QUERY
     |===============================*/
    public function collection()
    {
        return DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.customer_id')

            ->leftJoin('loyalty_point_transactions as lp_earn', function ($join) {
                $join->on('lp_earn.reference', '=', 'o.id')
                     ->where('lp_earn.transaction_type', '=', 'order_place');
            })

            ->leftJoin('loyalty_point_transactions as lp_redeem', function ($join) {
                $join->on('lp_redeem.reference', '=', 'o.id')
                     ->where('lp_redeem.transaction_type', '=', 'point_to_order');
            })

            ->select(
                'o.id',
                'o.customer_id',
                'u.f_name',
                'u.l_name',
                'u.email',
                'u.phone',
                'u.country_code',
                'o.order_platform',
                'o.created_at',
                'o.order_amount',
                DB::raw('IFNULL(lp_earn.credit,0) as earned'),
                DB::raw('IFNULL(lp_redeem.debit,0) as redeemed'),
                DB::raw('IF(lp_redeem.debit > 0, "Yes", "No") as reward_applied'),
                'o.loyalty_amount_paid',
                DB::raw('(IFNULL(lp_redeem.debit,0) + IFNULL(lp_redeem.balance,0)) as before_points'),
                DB::raw('IFNULL(lp_redeem.balance,0) as after_points')
            )
            ->when($this->branch_id !== 'all', fn ($q) =>
                $q->where('o.branch_id', $this->branch_id)
            )
            ->whereBetween(DB::raw('DATE(o.created_at)'), [$this->from, $this->to])
            ->orderBy('o.created_at', 'desc')
            ->get();
    }

    /* ===============================
     | MAP ROW DATA
     |===============================*/
    public function map($row): array
    {
        return [
            $row->id,
            $row->customer_id,
            $row->f_name . ' ' . $row->l_name,
            $row->email,
            $row->country_code . $row->phone,
            ucfirst($row->order_platform),
            date('d M Y H:i:s', strtotime($row->created_at)),
            $row->order_amount,
            $row->earned,
            $row->redeemed,
            $row->reward_applied,
            $row->loyalty_amount_paid,
            $row->before_points,
            $row->after_points,
        ];
    }

    /* ===============================
     | HEADERS
     |===============================*/
    public function headings(): array
    {
        return [
            'Order ID',
            'Customer ID',
            'Customer Name',
            'Email Address',
            'Customer Mobile Number',
            'Order From',
            'Order Date',
            'Order Amount',
            'Loyalty Points Earned',
            'Loyalty Points Redeemed',
            'Reward Applied (Yes/No)',
            'Reward Amount',
            'Availability Loyalty Points Before Order',
            'Availability Loyalty Points After Order',
        ];
    }

    /* ===============================
     | STYLES
     |===============================*/
    public function styles(Worksheet $sheet)
    {
        $highestRow    = $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn();

        // Header style
        $sheet->getStyle('A1:' . $highestColumn . '1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '2F80ED'],
            ],
            'alignment' => [
                'horizontal' => 'center',
                'vertical'   => 'center',
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        // All cell borders
        $sheet->getStyle(
            'A1:' . $highestColumn . $highestRow
        )->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // Freeze header row
        $sheet->freezePane('A2');
    }
}

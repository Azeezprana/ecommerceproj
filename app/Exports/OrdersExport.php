<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OrdersExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return array_keys($this->data[0] ?? []);
    }

    public function styles(Worksheet $sheet)
    {
        // Style header
        $sheet->getStyle('A1:Z1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1:Z1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFDDEBF7');

        // Set borders
        $sheet->getStyle('A1:Z' . (count($this->data) + 1))
            ->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Set alignment
        $sheet->getStyle('A1:Z' . (count($this->data) + 1))
            ->getAlignment()->setVertical('center')->setHorizontal('left');

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 12,
            'B' => 15,
            'C' => 15,
            'D' => 20,
            'E' => 20,
            'F' => 25,
            'G' => 25,
            'H' => 25,
            'I' => 20,
            'J' => 20,
        ];
    }
}

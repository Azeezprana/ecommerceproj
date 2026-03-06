<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProfitMarginExport implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $records;
    protected $headers;
    protected $sheetTitle;

    public function __construct(array $records, array $headers, $sheetTitle = 'Profit Margin')
    {
        $this->records = $records;
        $this->headers = $headers;
        $this->sheetTitle = $sheetTitle;
    }

    public function collection()
    {
        return collect($this->records);
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFFF00'] // Yellow
            ],
        ]);

        return [];
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }
}